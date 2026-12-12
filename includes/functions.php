<?php
declare(strict_types=1);
require_once __DIR__.'/../config/db.php';
function e(mixed $v):string{return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function verification_status_label(string $status):string{return match($status){'approved'=>'Verified','pending'=>'Submitted for verification','submitted'=>'Submitted for verification','under_review'=>'Under review','not_submitted'=>'Not submitted','changes_requested'=>'Changes requested',default=>ucwords(str_replace('_',' ',$status))};}
function url(string $p=''):string{return (APP_URL!==''?APP_URL:BASE_URL).'/'.ltrim($p,'/');}
function go(string $p):never{header('Location: '.url($p));exit;}
/** Accept only known local pages and query fields before saving a post-login return path. */
function safe_auth_destination(string $candidate):?string{
    if($candidate===''||str_contains($candidate,"\r")||str_contains($candidate,"\n")||str_starts_with($candidate,'//'))return null;
    $parts=parse_url($candidate);if($parts===false||isset($parts['scheme'])||isset($parts['host'])||isset($parts['fragment']))return null;
    $path=ltrim((string)($parts['path']??''),'/');if($path!=='index.php')return null;
    parse_str((string)($parts['query']??''),$query);$page=(string)($query['page']??'');
    $allowed=['home','dashboard','host','ticket','success','payment-failed','verification','host-verification','booking'];if(!in_array($page,$allowed,true))return null;
    $safe=['page'=>$page];
    foreach(['id','booking_id','car_id','city_id','tab','status','start_at','end_at','pickup_area','location','pickup','dropoff'] as $key){if(!isset($query[$key])||!is_scalar($query[$key]))continue;$value=(string)$query[$key];
        if($key==='id'&&ctype_digit($value)&&(int)$value>0)$safe[$key]=(string)(int)$value;
        elseif($key==='booking_id'&&ctype_digit($value)&&(int)$value>0)$safe[$key]=(string)(int)$value;
        elseif(in_array($key,['car_id','city_id'],true)&&ctype_digit($value)&&(int)$value>0)$safe[$key]=(string)(int)$value;
        elseif(in_array($key,['start_at','end_at'],true)&&preg_match('/^\\d{4}-\\d{2}-\\d{2}T\\d{2}:\\d{2}$/',$value))$safe[$key]=$value;
        elseif(in_array($key,['pickup','dropoff'],true)&&preg_match('/^\\d{4}-\\d{2}-\\d{2}$/',$value))$safe[$key]=$value;
        elseif(in_array($key,['pickup_area','location'],true)&&strlen($value)<=190&&!str_contains($value,"\r")&&!str_contains($value,"\n"))$safe[$key]=$value;
        elseif($key==='tab'&&in_array($value,['bookings','favorites','profile','overview','users','messages','reviews','coupons','cars'],true))$safe[$key]=$value;
        elseif($key==='status'&&in_array($value,['upcoming','active','past','cancelled','all'],true))$safe[$key]=$value;
    }
    return 'index.php?'.http_build_query($safe,'','&',PHP_QUERY_RFC3986);
}
function set_auth_destination(string $candidate):void{$safe=safe_auth_destination($candidate);if($safe!==null)$_SESSION['after_login']=$safe;}
function take_auth_destination(string $fallback='index.php?page=home'):string{
    $candidate=(string)($_SESSION['after_login']??'');unset($_SESSION['after_login']);
    if($candidate==='')$candidate=(string)($_GET['next']??'');
    return safe_auth_destination($candidate)??$fallback;
}
function csrf():string{if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return $_SESSION['csrf'];}
function verify_csrf():void{if(!hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')){http_response_code(419);exit('Session expired. Refresh and try again.');}}
function current_user():?array{return $_SESSION['user']??null;}
function configured_admin_email():string{return strtolower(trim((string)(getenv('ADMIN_EMAIL')?:'')));}
/** Promote only the configured, already verified account. */
function promote_configured_admin(int $userId):bool{
    $adminEmail=configured_admin_email();if($userId<1||$adminEmail===''||!filter_var($adminEmail,FILTER_VALIDATE_EMAIL))return false;
    $q=db()->prepare('SELECT id,email,email_verified_at,status,role FROM users WHERE id=?');$q->execute([$userId]);$user=$q->fetch();
    if(!$user||$user['status']!=='active'||strtolower((string)$user['email'])!==$adminEmail||empty($user['email_verified_at']))return false;
    if($user['role']!=='admin'){
        $pdo=db();$pdo->beginTransaction();
        try{$pdo->prepare("UPDATE users SET role='admin' WHERE id=?")->execute([$userId]);$pdo->prepare('DELETE ur FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=? AND r.name<>\'admin\'')->execute([$userId]);$pdo->prepare("INSERT IGNORE INTO user_roles(user_id,role_id) SELECT ?,id FROM roles WHERE name='admin'")->execute([$userId]);$pdo->commit();}
        catch(Throwable $error){if($pdo->inTransaction())$pdo->rollBack();throw $error;}
    }
    return true;
}
function require_user():void{
    $user=current_user();
    if(!$user){$requested=(string)($_SERVER['REQUEST_URI']??'');$path=parse_url($requested,PHP_URL_PATH);$query=parse_url($requested,PHP_URL_QUERY);$candidate=basename((string)$path)==='index.php'?'index.php'.($query?'?'.$query:''):'';set_auth_destination($candidate);$_SESSION['auth_notice']=($_GET['page']??'')==='booking'?'Please log in to book. Your car and trip details are saved.':'Please sign in to continue. You will return to the page you requested.';go('index.php?page=login&required=1');}
    $q=db()->prepare('SELECT status,role FROM users WHERE id=?');$q->execute([(int)$user['id']]);$record=$q->fetch();
    if(!$record||$record['status']!=='active'){unset($_SESSION['user']);session_regenerate_id(true);go('index.php?page=login&blocked=1');}
    $_SESSION['user']['role']=$record['role'];
}
function require_role(string ...$roles):void{require_user();if(!in_array($_SESSION['user']['role']??'renter',$roles,true)){http_response_code(403);exit('This area is not available to your account role.');}}
function admin_master_session_valid():bool{
    $email=strtolower(trim((string)($_SESSION['admin_master_email']??'')));
    $proof=(string)($_SESSION['admin_master_proof']??'');
    $password=(string)(getenv('ADMIN_ACCESS_PASSWORD')?:'');
    return $password!==''&&filter_var($email,FILTER_VALIDATE_EMAIL)&&$proof!==''&&hash_equals(hash_hmac('sha256',$email,$password),$proof);
}
function current_admin_email():string{
    return strtolower(trim((string)($_SESSION['admin']['email']??configured_admin_email())));
}
function require_admin():void{
    if(admin_master_session_valid()){
        $email=strtolower(trim((string)$_SESSION['admin_master_email']));$pdo=db();
        $q=$pdo->prepare('SELECT id,name,email,role,active FROM admins WHERE LOWER(email)=? LIMIT 1');$q->execute([$email]);$admin=$q->fetch();
        if(!$admin){$name=substr((string)strstr($email,'@',true),0,120)?:'VELOCE Admin';$randomHash=password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT);$pdo->prepare("INSERT INTO admins(name,email,password_hash,role,active) VALUES(?,?,?,'super_admin',1)")->execute([$name,$email,$randomHash]);$q->execute([$email]);$admin=$q->fetch();}
        elseif((int)$admin['active']!==1){$pdo->prepare("UPDATE admins SET active=1,role='super_admin' WHERE id=?")->execute([$admin['id']]);$admin['active']=1;$admin['role']='super_admin';}
        if(!$admin){http_response_code(403);exit('Administrator identity could not be prepared.');}
        $_SESSION['admin']=['id'=>(int)$admin['id'],'name'=>$admin['name'],'email'=>$admin['email'],'role'=>'super_admin'];
    }else{
        $user=current_user();
        if(!$user){$_SESSION['admin_after_login']=true;$_SESSION['auth_notice']='Sign in with your administrator account to open the control room.';go('admin/login.php');}
        $userId=(int)$user['id'];
        if(!promote_configured_admin($userId)){http_response_code(403);exit('Administrator access is limited to the configured administrator account.');}
        $q=db()->prepare('SELECT id,name,email,role,active FROM admins WHERE email=? LIMIT 1');$q->execute([configured_admin_email()]);$admin=$q->fetch();
        if(!$admin){$randomHash=password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT);$insert=db()->prepare("INSERT INTO admins(name,email,password_hash,role,active) SELECT name,email,?,'super_admin',1 FROM users WHERE id=? AND role='admin'");$insert->execute([$randomHash,$userId]);$q->execute([configured_admin_email()]);$admin=$q->fetch();}
        elseif((int)$admin['active']!==1){db()->prepare("UPDATE admins SET active=1,role='super_admin' WHERE id=?")->execute([$admin['id']]);$admin['active']=1;$admin['role']='super_admin';}
        if(!$admin){http_response_code(403);exit('Administrator identity could not be prepared.');}
        $_SESSION['admin']=['id'=>(int)$admin['id'],'name'=>$admin['name'],'email'=>$admin['email'],'role'=>'super_admin'];
    }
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
        'booking_status'=>'booking.manage','car_status','car_add','car_create','car_bulk'=>'car.manage','user_toggle','user_role'=>'user.manage',
        'message_close'=>'support.manage','review_toggle'=>'review.manage','coupon_add'=>'coupon.manage','announcement_add','announcement_toggle'=>'dashboard.manage',default=>'dashboard.read'};
    if($script==='admin-stats.php')return 'dashboard.read';
    if($script==='cars.php')return isset($_POST['action'])&&$_POST['action']!=='search'?'car.manage':'car.read';
    if($script==='announcements.php')return 'dashboard.manage';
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
/** Persistent IP/email throttling, shared by login and OTP requests. */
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
    // Use a photo tied to the exact model when one is registered. Never fill
    // a card with an unrelated body-style photo just to avoid an empty image.
    static $modelPhotos=null;
    $modelPhotos??=require __DIR__.'/../config/car_images.php';
    $model=trim((string)($c['model']??''));
    if(isset($modelPhotos[$model]['src'])&&filter_var($modelPhotos[$model]['src'],FILTER_VALIDATE_URL))return $modelPhotos[$model]['src'];
    $candidate=(string)($c['image_url']??'');
    $host=strtolower((string)(parse_url($candidate,PHP_URL_HOST)?:''));
    if($candidate!==''&&!preg_match('~(^|\.)carwale\.com$|(^|\.)aeplcdn\.com$~i',$host))return $candidate;
    return url('api/placeholder-car.php?model='.rawurlencode(trim((string)($c['brand_name']??'').' '.$model)).'&body='.rawurlencode((string)($c['category_name']??'Car')));
}
function category_image(array $category,int $i=0):string{if(!empty($category['image_url'])){$host=strtolower((string)(parse_url((string)$category['image_url'],PHP_URL_HOST)?:''));if(!preg_match('~(^|\.)carwale\.com$|(^|\.)aeplcdn\.com$~i',$host))return (string)$category['image_url'];}$photos=[1,8,5,3,13,11];$types=['Sedan'=>0,'SUV'=>1,'Coupe'=>2,'Sports'=>3,'Electric'=>4,'Hatchback'=>5,'MUV'=>1];$slot=$types[$category['name']??'']??($i%count($photos));return url('assets/img/cars/photo-'.str_pad((string)$photos[$slot],2,'0',STR_PAD_LEFT).'.webp');}
function json_out(array $d,int $s=200):never{http_response_code($s);header('Content-Type: application/json; charset=utf-8');echo json_encode($d,JSON_UNESCAPED_SLASHES);exit;}
function days_between(string $a,string $b):int{return max(1,(int)(new DateTimeImmutable($a))->diff(new DateTimeImmutable($b))->days);}
function money(float|int|string $amount,int $decimals=0):string{$n=number_format((float)$amount,$decimals,'.','');[$whole,$fraction]=array_pad(explode('.',$n,2),2,'');$tail=substr($whole,-3);$head=substr($whole,0,-3);if($head!==''){$groups=[];while(strlen($head)>2){array_unshift($groups,substr($head,-2));$head=substr($head,0,-2);}if($head!=='')array_unshift($groups,$head);$tail=implode(',',$groups).','.$tail;}return '₹'.$tail.($decimals?'.'.$fraction:'');}

