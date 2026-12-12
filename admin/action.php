<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';
require_once __DIR__.'/../includes/functions.php';
require_once __DIR__.'/../includes/mailer.php';
require_admin();
if($_SERVER['REQUEST_METHOD']!=='POST')go('admin/dashboard.php');
verify_csrf();
$id=(int)($_POST['id']??0);$action=(string)($_POST['action']??'');$p=db();

switch($action){
    case 'car_create':
        $brand=(int)($_POST['brand_id']??0);$cat=(int)($_POST['category_id']??0);$model=trim((string)($_POST['model']??''));$year=(int)($_POST['year']??date('Y'));$rate=(float)($_POST['daily_rate']??0);$transmission=(string)($_POST['transmission']??'Manual');$fuel=(string)($_POST['fuel_type']??'Petrol');$seats=(int)($_POST['seats']??5);$image=trim((string)($_POST['image_url']??''));
        if(!$brand||!$cat||strlen($model)<2||strlen($model)>100||$rate<=0||$year<2000||$year>(int)date('Y')+1||!in_array($transmission,['Manual','Automatic'],true)||!in_array($fuel,['Petrol','Diesel','Electric','Hybrid'],true)||$seats<1||$seats>12||($image!==''&&(!filter_var($image,FILTER_VALIDATE_URL)||!in_array(strtolower((string)parse_url($image,PHP_URL_SCHEME)),['http','https'],true)))){$_SESSION['admin_notice']='Check the car details, price, image URL and specifications.';break;}
        try{$p->beginTransaction();$add=$p->prepare('INSERT INTO cars(brand_id,category_id,model,year,daily_rate,transmission,fuel_type,seats,luggage,horsepower,mileage_kmpl,tagline,description,image_url,status,featured) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,\'available\',?)');$add->execute([$brand,$cat,$model,$year,$rate,$transmission,$fuel,$seats,max(0,(int)($_POST['luggage']??3)),max(0,(int)($_POST['horsepower']??100)),($_POST['mileage_kmpl']??'')!==''?(float)$_POST['mileage_kmpl']:null,trim((string)($_POST['tagline']??'Ready for your next journey')),trim((string)($_POST['description']??'')),$image?:null,isset($_POST['featured'])?1:0]);$carId=(int)$p->lastInsertId();
            if(isset($_FILES['image_file'])&&($_FILES['image_file']['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_OK){$tmp=(string)$_FILES['image_file']['tmp_name'];$size=(int)$_FILES['image_file']['size'];$mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);$extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];if($size>0&&$size<=UPLOAD_MAX_BYTES&&isset($extensions[$mime])){$dir=__DIR__.'/../uploads/cars';if(!is_dir($dir)&&!mkdir($dir,0755,true)&&!is_dir($dir))throw new RuntimeException('Upload folder could not be created.');$filename='car-'.$carId.'-'.bin2hex(random_bytes(8)).'.'.$extensions[$mime];if(move_uploaded_file($tmp,$dir.'/'.$filename)){$path='uploads/cars/'.$filename;$p->prepare('UPDATE cars SET image_url=? WHERE id=?')->execute([$path,$carId]);$p->prepare('INSERT INTO car_images(car_id,image_path,alt_text,sort_order) VALUES(?,?,?,0)')->execute([$carId,$path,$model]);}}}
            $p->commit();audit_event('admin.car_created','car',$carId,['model'=>$model,'daily_rate'=>$rate]);$_SESSION['admin_notice']='Car added to the public Veloce fleet.';
        }catch(Throwable $error){if($p->inTransaction())$p->rollBack();error_log('Admin car create failed: '.$error->getMessage());$_SESSION['admin_notice']='Could not add the car. Check duplicate model names, category and image format.';}go('admin/cars.php');
    case 'car_bulk':
        $ids=array_values(array_unique(array_filter(array_map('intval',(array)($_POST['car_ids']??[])),static fn($v)=>$v>0)));if(!$ids){$_SESSION['admin_notice']='Select at least one car first.';go('admin/cars.php');}if(count($ids)>100){$_SESSION['admin_notice']='Bulk actions are limited to 100 cars at a time.';go('admin/cars.php');}$bulk=(string)($_POST['bulk_action']??'');$marks=implode(',',array_fill(0,count($ids),'?'));
        if(in_array($bulk,['activate','maintenance','retire'],true)){$status=['activate'=>'available','maintenance'=>'maintenance','retire'=>'retired'][$bulk];$p->prepare('UPDATE cars SET status=? WHERE id IN ('.$marks.')')->execute(array_merge([$status],$ids));}
        elseif($bulk==='price_percent'){$percent=max(-90,min(300,(float)($_POST['price_percent']??0)));$p->prepare('UPDATE cars SET daily_rate=ROUND(daily_rate*(1+?/100),2) WHERE id IN ('.$marks.')')->execute(array_merge([$percent],$ids));}
        elseif($bulk==='delete'){$deleted=0;foreach($ids as $carId){$refs=$p->prepare('SELECT (SELECT COUNT(*) FROM bookings WHERE car_id=?)+(SELECT COUNT(*) FROM host_car_listings WHERE car_id=?)');$refs->execute([$carId,$carId]);if((int)$refs->fetchColumn()===0){$p->prepare('DELETE FROM cars WHERE id=?')->execute([$carId]);$deleted+=$p->rowCount();}}$_SESSION['admin_notice']=$deleted.' unused car(s) deleted. Cars with bookings or host listings were kept.';audit_event('admin.car_bulk_delete','car',null,['ids'=>$ids,'deleted'=>$deleted]);go('admin/cars.php');}
        else{$_SESSION['admin_notice']='Choose a supported bulk action.';go('admin/cars.php');}audit_event('admin.car_bulk_'.$bulk,'car',null,['ids'=>$ids]);$_SESSION['admin_notice']='Bulk change applied to '.count($ids).' car(s).';go('admin/cars.php');
    case 'user_role':
        $role=(string)($_POST['role']??'');if(!in_array($role,['renter','host'],true)){$role='renter';}$target=$p->prepare('SELECT id,email,role FROM users WHERE id=?');$target->execute([$id]);$account=$target->fetch();if(!$account||strtolower((string)$account['email'])===current_admin_email()){$_SESSION['admin_notice']='The configured administrator role cannot be changed here.';break;}$p->beginTransaction();try{$p->prepare('UPDATE users SET role=? WHERE id=?')->execute([$role,$id]);$p->prepare('DELETE ur FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=? AND r.name<>?')->execute([$id,$role]);$p->prepare('INSERT IGNORE INTO user_roles(user_id,role_id) SELECT ?,id FROM roles WHERE name=?')->execute([$id,$role]);if($role==='host')$p->prepare("INSERT INTO hosts(user_id,display_name,status) SELECT id,name,'draft' FROM users WHERE id=? ON DUPLICATE KEY UPDATE display_name=VALUES(display_name)")->execute([$id]);$p->commit();audit_event('admin.user_role','user',$id,['role'=>$role]);$_SESSION['admin_notice']='User role updated.';}catch(Throwable $error){if($p->inTransaction())$p->rollBack();$_SESSION['admin_notice']='Could not update the user role.';}break;
    case 'announcement_add':
        $title=trim((string)($_POST['title']??''));$message=trim((string)($_POST['message']??''));if($title===''||strlen($title)>160||$message===''||strlen($message)>500){$_SESSION['admin_notice']='Enter an announcement title and a message of 500 characters or less.';break;}$start=trim((string)($_POST['starts_at']??''));$end=trim((string)($_POST['ends_at']??''));$start=$start?date('Y-m-d H:i:s',strtotime($start)):null;$end=$end?date('Y-m-d H:i:s',strtotime($end)):null;if($start&&$end&&$end<=$start){$_SESSION['admin_notice']='The end time must be after the start time.';break;}$p->prepare('INSERT INTO site_announcements(title,message,active,starts_at,ends_at,created_by_user_id) VALUES(?,?,1,?,?,?)')->execute([$title,$message,$start,$end,current_user()['id']??null]);$announcementId=(int)$p->lastInsertId();audit_event('admin.announcement_created','announcement',$announcementId);$_SESSION['admin_notice']='Announcement published on the homepage.';break;
    case 'announcement_toggle':
        $p->prepare('UPDATE site_announcements SET active=1-active WHERE id=?')->execute([$id]);audit_event('admin.announcement_toggled','announcement',$id);$_SESSION['admin_notice']='Announcement visibility updated.';break;
    case 'booking_status':
        $status=(string)($_POST['status']??'');
        if(in_array($status,['pending','confirmed','active','completed','rejected','cancelled'],true)){
            $p->beginTransaction();
            $bookingQuery=$p->prepare('SELECT user_id,status FROM bookings WHERE id=? FOR UPDATE');
            $bookingQuery->execute([$id]);$booking=$bookingQuery->fetch();
            if($booking&&$booking['status']!==$status){
                $p->prepare('UPDATE bookings SET status=? WHERE id=?')->execute([$status,$id]);
                $title='Booking '.ucfirst($status);
                $body='Booking #V'.str_pad((string)$id,6,'0',STR_PAD_LEFT).' status changed from '.ucfirst((string)$booking['status']).' to '.ucfirst($status).'.';
                $p->prepare('INSERT INTO notifications(user_id,type,title,body,action_url) VALUES(?,?,?,?,?)')->execute([$booking['user_id'],'booking_status',$title,$body,'index.php?page=dashboard&booking_id='.$id]);
                $p->commit();
                audit_event('admin.booking_status','booking',$id,['status'=>$status]);
                queue_user_email((int)$booking['user_id'],$title.' · VELOCE','notice',['heading'=>$title,'message'=>$body,'details'=>'Open My bookings to see the reservation details.']);
            }else{$p->commit();}
        }
        break;
    case 'car_status':
        $p->prepare("UPDATE cars SET status=IF(status='available','maintenance','available') WHERE id=?")->execute([$id]);audit_event('admin.car_status','car',$id);break;
    case 'car_add':
        $brand=(int)($_POST['brand_id']??0);$cat=(int)($_POST['category_id']??0);$model=trim((string)($_POST['model']??''));$rate=(float)($_POST['daily_rate']??0);
        if($brand&&$cat&&$model&&$rate>0){$p->prepare("INSERT INTO cars(brand_id,category_id,model,year,daily_rate,tagline,description) VALUES(?,?,?,YEAR(CURDATE()),?,'Ready for your next journey','A VELOCE vehicle, maintained for a comfortable and confident drive.')")->execute([$brand,$cat,$model,$rate]);audit_event('admin.car_created','car',(int)$p->lastInsertId(),['model'=>$model]);}break;
    case 'user_toggle':
        $p->prepare("UPDATE users SET status=IF(status='active','blocked','active') WHERE id=? AND LOWER(email)<>?")->execute([$id,current_admin_email()]);audit_event('admin.user_status','user',$id);break;
    case 'message_close':
        $p->prepare("UPDATE contact_messages SET status='closed' WHERE id=?")->execute([$id]);audit_event('admin.message_closed','contact_message',$id);break;
    case 'review_toggle':
        $p->prepare('UPDATE reviews SET approved=1-approved WHERE id=?')->execute([$id]);audit_event('admin.review_toggled','review',$id);break;
    case 'coupon_add':
        $code=strtoupper(preg_replace('/[^A-Z0-9_-]/','',(string)($_POST['code']??'')));$type=(string)($_POST['discount_type']??'percent');$value=(float)($_POST['discount_value']??0);
        if($code&&in_array($type,['percent','fixed'],true)&&$value>0){$p->prepare('INSERT INTO coupons(code,discount_type,discount_value,ends_at) VALUES(?,?,?,?)')->execute([$code,$type,$value,$_POST['ends_at']?:null]);audit_event('admin.coupon_created','coupon',(int)$p->lastInsertId(),['code'=>$code]);}break;
}
if(in_array($action,['announcement_add','announcement_toggle'],true))go('admin/announcements.php');if(in_array($action,['car_create','car_bulk'],true))go('admin/cars.php');go('admin/dashboard.php?tab='.(['booking_status'=>'bookings','car_status'=>'cars','car_add'=>'cars','user_toggle'=>'users','user_role'=>'users','message_close'=>'messages','review_toggle'=>'reviews','coupon_add'=>'coupons'][$action]??'overview'));
