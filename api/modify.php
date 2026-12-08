<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';require_once __DIR__.'/../includes/functions.php';require_once __DIR__.'/../includes/booking_pricing.php';require_user();
if($_SERVER['REQUEST_METHOD']!=='POST')go('index.php?page=dashboard');verify_csrf();
$id=(int)($_POST['booking_id']??0);$startText=trim((string)($_POST['start_at']??''));$endText=trim((string)($_POST['end_at']??''));$pickup=trim((string)($_POST['pickup_location']??''));
$pdo=db();$q=$pdo->prepare("SELECT b.*,c.daily_rate,COALESCE(b.city_id,l.city_id,(SELECT id FROM cities WHERE slug='mumbai')) booking_city_id FROM bookings b JOIN cars c ON c.id=b.car_id LEFT JOIN host_car_listings l ON l.car_id=c.id WHERE b.id=? AND b.user_id=? AND b.status IN('pending','confirmed')");$q->execute([$id,current_user()['id']]);$booking=$q->fetch();
$fail=static function(string $message)use($id):never{$_SESSION['dashboard_notice']=$message;go('index.php?page=dashboard&status=upcoming');};
if(!$booking||strlen($pickup)<2||strlen($pickup)>190)$fail('This booking cannot be changed, or the pickup location is invalid.');
$oldStart=new DateTimeImmutable($booking['starts_at']?:$booking['pickup_date'].' 10:00:00');if($oldStart<=new DateTimeImmutable('now'))$fail('A trip that has already started cannot be modified.');
if(!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/',$startText)||!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/',$endText))$fail('Choose valid trip start and end times.');
$start=booking_datetime($startText);$end=booking_datetime($endText);if(!$start||!$end||$start<=new DateTimeImmutable('now')||$end<=$start)$fail('Choose future dates with the return after pickup.');
try{
 $driver=$pdo->prepare("SELECT status,licence_expiry FROM driver_verifications WHERE user_id=? ORDER BY id DESC LIMIT 1");$driver->execute([current_user()['id']]);$verification=$driver->fetch();
 if(!$verification||$verification['status']!=='approved'||$verification['licence_expiry']<$end->format('Y-m-d'))$fail('Your approved licence must remain valid through the new return date.');
 $addons=$pdo->prepare('SELECT addon_id FROM booking_addons WHERE booking_id=?');$addons->execute([$id]);$addonIds=array_map('intval',array_column($addons->fetchAll(),'addon_id'));
 $quote=booking_quote($pdo,(int)$booking['car_id'],(int)$booking['booking_city_id'],$startText,$endText,(string)($booking['rental_type']??'daily'),(string)($booking['pickup_option']??'self_pickup'),(int)($booking['km_plan_id']??0),$addonIds,(string)($booking['promo_code']??''));
 $pdo->beginTransaction();$lock=$pdo->prepare('SELECT id FROM cars WHERE id=? FOR UPDATE');$lock->execute([$booking['car_id']]);
 $busy=$pdo->prepare("SELECT COUNT(*) FROM bookings x WHERE x.car_id=? AND x.id<>? AND x.status IN('pending','confirmed','active') AND COALESCE(x.starts_at,CONCAT(x.pickup_date,' 00:00:00'))<? AND COALESCE(x.ends_at,CONCAT(x.return_date,' 00:00:00'))>?");$busy->execute([$booking['car_id'],$id,$end->format('Y-m-d H:i:s'),$start->format('Y-m-d H:i:s')]);
 $blocked=$pdo->prepare('SELECT COUNT(*) FROM car_blackout_dates WHERE car_id=? AND starts_at<? AND ends_at>?');$blocked->execute([$booking['car_id'],$end->format('Y-m-d H:i:s'),$start->format('Y-m-d H:i:s')]);
 if((int)$busy->fetchColumn()||(int)$blocked->fetchColumn())throw new RuntimeException('The car is not available for the revised trip dates.');
 $update=$pdo->prepare('UPDATE bookings SET city_id=COALESCE(city_id,?),starts_at=?,ends_at=?,pickup_date=?,return_date=?,pickup_location=?,dropoff_location=?,days=?,base_amount=?,addons_amount=?,delivery_fee=?,deposit_amount=?,discount_amount=?,tax_amount=?,gst_amount=?,total_amount=? WHERE id=? AND user_id=?');
 $update->execute([$booking['booking_city_id'],$start->format('Y-m-d H:i:s'),$end->format('Y-m-d H:i:s'),$start->format('Y-m-d'),$end->format('Y-m-d'),$pickup,$pickup,$quote['days'],$quote['base'],$quote['addons'],$quote['delivery'],$quote['deposit'],$quote['discount'],$quote['tax'],$quote['tax'],$quote['total'],$id,current_user()['id']]);
 $pdo->prepare('DELETE FROM booking_addons WHERE booking_id=?')->execute([$id]);foreach($quote['valid_addons'] as $addon){$pdo->prepare('INSERT INTO booking_addons(booking_id,addon_id,quantity,unit_price) VALUES(?,?,?,?)')->execute([$id,$addon['id'],$quote['days'],$addon['daily_rate']]);}
 $pdo->prepare("UPDATE payments SET amount=? WHERE booking_id=? AND status='simulated'")->execute([$quote['total'],$id]);
 $hostQ=$pdo->prepare('SELECT h.user_id FROM host_car_listings l JOIN hosts h ON h.id=l.host_id WHERE l.car_id=?');$hostQ->execute([$booking['car_id']]);$hostUser=$hostQ->fetchColumn();if($hostUser)$pdo->prepare("INSERT INTO notifications(user_id,type,title,body,action_url) VALUES(?,?,?,?,?)")->execute([$hostUser,'booking_modified','Trip details changed','Renter updated dates or pickup details for booking #'.$id,'index.php?page=host']);
 $pdo->commit();audit_event('booking.modified','booking',$id,['start'=>$start->format(DATE_ATOM),'end'=>$end->format(DATE_ATOM)]);$_SESSION['dashboard_notice']='Trip dates and pickup details updated. New estimate: '.money($quote['total']).'.';
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$fail($e instanceof RuntimeException?$e->getMessage():'Could not update this booking. Please try again.');}
go('index.php?page=dashboard&status=upcoming');
