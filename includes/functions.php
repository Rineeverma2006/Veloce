<?php
declare(strict_types=1);
require_once __DIR__.'/../config/db.php';
function e(mixed $v):string{return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function url(string $p=''):string{return BASE_URL.'/'.ltrim($p,'/');}
function go(string $p):never{header('Location: '.url($p));exit;}
function safe_return_path(mixed $path):?string{
    if(!is_string($path)||$path===''||str_contains($path,"\r")||str_contains($path,"\n")||str_contains($path,'\\'))return null;
    $parts=parse_url($path);
    if($parts===false||isset($parts['scheme'])||isset($parts['host'])||isset($parts['fragment']))return null;
    $localPath=$parts['path']??'';
    if($localPath!==''&&$localPath!=='index.php')return null;
    if(str_starts_with($path,'//')||str_starts_with($path,'/'))return null;
    return $path;
}
function csrf():string{if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return $_SESSION['csrf'];}
function verify_csrf():void{if(!hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')){http_response_code(419);exit('Session expired. Refresh and try again.');}}
function current_user():?array{return $_SESSION['user']??null;}
function require_user():void{
    $user=current_user();
    if(!$user){
        $query=(string)($_SERVER['QUERY_STRING']??'');
        $target=safe_return_path('index.php'.($query!==''?'?'.$query:''));
        if($target!==null&&in_array((string)($_GET['page']??''),['booking','success','dashboard','verification'],true))$_SESSION['after_login']=$target;
        go('index.php?page=login');
    }
    $q=db()->prepare('SELECT status,role FROM users WHERE id=?');$q->execute([(int)$user['id']]);$record=$q->fetch();
    if(!$record||$record['status']!=='active'){unset($_SESSION['user']);session_regenerate_id(true);go('index.php?page=login&blocked=1');}
    $_SESSION['user']['role']=$record['role'];
}
function require_role(string ...$roles):void{require_user();if(!in_array($_SESSION['user']['role']??'renter',$roles,true)){http_response_code(403);exit('This area is not available to your account role.');}}
function require_admin():void{
    if(empty($_SESSION['admin']['id']))go('admin/index.php');
    $q=db()->prepare('SELECT name,email,role,active FROM admins WHERE id=?');$q->execute([(int)$_SESSION['admin']['id']]);$admin=$q->fetch();
    if(!$admin||!(int)$admin['active']){unset($_SESSION['admin']);session_regenerate_id(true);go('admin/index.php');}
    $_SESSION['admin']=array_merge(['id'=>(int)$_SESSION['admin']['id']],$admin);
    $permission=admin_permission_for_request();
    if($permission!==null&&!admin_has_permission($permission)){http_response_code(403);exit('This administrator role cannot access this area.');}
}
function admin_permission_for_request():?string{
    $script=basename((string)($_SERVER['SCRIPT_NAME']??''));
    if($script==='dashboard.php')return match((string)($_GET['tab']??'overview')){
        'users'=>'user.read','messages'=>'support.read','reviews'=>'review.manage','coupons'=>'coupon.manage',
        'cars'=>'car.read','bookings'=>'booking.read',default=>'dashboard.read'};
    if($script==='export.php')return 'reports.export';
    if($script==='bookings.php'||$script==='booking-table.php')return 'booking.read';
    if($script==='car-edit.php')return 'car.manage';
    if($script==='catalog.php')return 'catalog.manage';
    if($script==='action.php')return match((string)($_POST['action']??'')){
        'booking_status'=>'booking.manage','car_status','car_add'=>'car.manage','user_toggle'=>'user.manage',
        'message_close'=>'support.manage','review_toggle'=>'review.manage','coupon_add'=>'coupon.manage',default=>'dashboard.read'};
    if($script==='admin-stats.php')return 'dashboard.read';
    return null;
}
function admin_has_permission(string $permission):bool{
    $role=$_SESSION['admin']['role']??'super_admin';if($role==='super_admin')return true;
    $q=db()->prepare('SELECT 1 FROM admin_role_permissions rp JOIN permissions p ON p.id=rp.permission_id WHERE rp.role=? AND p.permission_key=?');
    $q->execute([$role,$permission]);return (bool)$q->fetchColumn();
}
/** New admin endpoints call this explicit guard at the top of the route. */
function require_admin_permission(string $permission):void{
    require_admin();
    if(!admin_has_permission($permission)){http_response_code(403);exit('You do not have permission to perform this action.');}
}
function request_ip_binary():?string{$ip=$_SERVER['REMOTE_ADDR']??'';return filter_var($ip,FILTER_VALIDATE_IP)?inet_pton($ip):null;}
/** Persistent IP/email throttling for signup and password login. */
function auth_rate_limit(string $subject,string $action,int $limit=8,int $windowMinutes=15):bool{
    $hash=hash('sha256',strtolower(trim($subject)));$pdo=db();
    $sql='INSERT INTO auth_rate_limits(subject_hash,action,window_started_at,hits) VALUES(?,?,UTC_TIMESTAMP(),1) ON DUPLICATE KEY UPDATE hits=IF(window_started_at < DATE_SUB(UTC_TIMESTAMP(),INTERVAL '.(int)$windowMinutes.' MINUTE),1,hits+1),window_started_at=IF(window_started_at < DATE_SUB(UTC_TIMESTAMP(),INTERVAL '.(int)$windowMinutes.' MINUTE),UTC_TIMESTAMP(),window_started_at)';
    $pdo->prepare($sql)->execute([$hash,$action]);$q=$pdo->prepare('SELECT hits FROM auth_rate_limits WHERE subject_hash=? AND action=?');$q->execute([$hash,$action]);return (int)$q->fetchColumn()<=$limit;
}
function audit_event(string $action,string $entityType,?int $entityId=null,array $details=[]):void{
    try{$q=db()->prepare('INSERT INTO audit_logs(actor_user_id,actor_admin_id,action,entity_type,entity_id,details_json,ip_address) VALUES(?,?,?,?,?,?,?)');
        $q->execute([current_user()['id']??null,$_SESSION['admin']['id']??null,$action,$entityType,$entityId,$details?json_encode($details,JSON_UNESCAPED_SLASHES):null,request_ip_binary()]);}catch(Throwable $e){error_log('Audit event failed: '.$e->getMessage());}
}
function car_image(array $c,int $i=0):string{
    if(!empty($c['image_url']))return (string)$c['image_url'];
    static $modelPhotos=null;
    if($modelPhotos===null)$modelPhotos=require __DIR__.'/../config/car_images.php';
    $model=(string)($c['model']??'');
    $aliases=[
        'innova'=>'Innova Hycross ZX(O)',
        'ertiga'=>'Ertiga ZXi+',
        'baleno'=>'Baleno Alpha',
        'creta'=>'Creta SX(O)',
        'nexon ev'=>'Nexon EV Empowered+',
        'xuv700'=>'XUV700 AX7',
    ];
    $photoKey=$aliases[strtolower(trim($model))]??$model;
    if(isset($modelPhotos[$photoKey]['src']))return $modelPhotos[$photoKey]['src'];
    $brand=htmlspecialchars((string)($c['brand_name']??'VELOCE'),ENT_QUOTES|ENT_XML1,'UTF-8');
    $label=htmlspecialchars($model!==''?$model:'Car photo not set',ENT_QUOTES|ENT_XML1,'UTF-8');
    $svg='<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 800"><rect width="1200" height="800" fill="#111419"/><path d="M0 560h1200v240H0z" fill="#1b2027"/><path d="M0 620h1200" stroke="#c8cdd3" stroke-opacity=".2" stroke-width="2"/><text x="72" y="110" fill="#c8cdd3" font-family="Arial,sans-serif" font-size="24" letter-spacing="6">'.$brand.'</text><text x="72" y="650" fill="#f4f5f7" font-family="Arial,sans-serif" font-size="52">'.$label.'</text><text x="74" y="704" fill="#aeb6c0" font-family="Arial,sans-serif" font-size="22" letter-spacing="3">CAR PHOTO NOT SET</text></svg>';
    return 'data:image/svg+xml;charset=UTF-8,'.rawurlencode($svg);
}
function category_image(array $category,int $i=0):string{if(!empty($category['image_url']))return (string)$category['image_url'];$photos=['photo-1606300605158-684f9d9a89b8','photo-1564844215058-149dcedd814c','photo-1552519507-da3b142c6e3d','photo-1777755259294-14e60d6c4352','photo-1564379905581-4d1322edd283','photo-1714225317039-d685f0e1cd38'];$types=['Sedan'=>0,'SUV'=>1,'Coupe'=>2,'Sports'=>3,'Electric'=>4,'Hatchback'=>5];$slot=$types[$category['name']??'']??($i%count($photos));return 'https://images.unsplash.com/'.$photos[$slot].'?auto=format&fit=crop&w=900&q=85';}
function json_out(array $d,int $s=200):never{http_response_code($s);header('Content-Type: application/json; charset=utf-8');echo json_encode($d,JSON_UNESCAPED_SLASHES);exit;}
function days_between(string $a,string $b):int{return max(1,(int)(new DateTimeImmutable($a))->diff(new DateTimeImmutable($b))->days);}
function money(float|int|string $amount,int $decimals=0):string{$n=number_format((float)$amount,$decimals,'.','');[$whole,$fraction]=array_pad(explode('.',$n,2),2,'');$tail=substr($whole,-3);$head=substr($whole,0,-3);if($head!==''){$groups=[];while(strlen($head)>2){array_unshift($groups,substr($head,-2));$head=substr($head,0,-2);}if($head!=='')array_unshift($groups,$head);$tail=implode(',',$groups).','.$tail;}return '₹'.$tail.($decimals?'.'.$fraction:'');}
