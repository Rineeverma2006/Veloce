<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';require_once __DIR__.'/../includes/functions.php';
$id=(int)($_GET['car_id']??0);$startAt=trim((string)($_GET['start_at']??''));$endAt=trim((string)($_GET['end_at']??''));
if($startAt!==''||$endAt!==''){
 if(!$id||!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/',$startAt)||!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/',$endAt)||$endAt<=$startAt||strtotime($startAt)<time())json_out(['available'=>false,'message'=>'Choose a valid future trip time.'],422);
 $startSql=str_replace('T',' ',$startAt).':00';$endSql=str_replace('T',' ',$endAt).':00';
}else{
 $pickup=(string)($_GET['pickup']??'');$return=(string)($_GET['return']??'');
 if(!$id||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$pickup)||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$return)||$return<=$pickup||$pickup<date('Y-m-d'))json_out(['available'=>false,'message'=>'Choose a valid date range.'],422);
 $startSql=$pickup.' 00:00:00';$endSql=$return.' 00:00:00';
}
$q=db()->prepare("SELECT c.status,l.verification_status FROM cars c LEFT JOIN host_car_listings l ON l.car_id=c.id WHERE c.id=? AND NOT EXISTS(SELECT 1 FROM car_documents d WHERE d.car_id=c.id AND (d.status IN('rejected','expired') OR d.expires_on<=CURDATE()))");$q->execute([$id]);$car=$q->fetch();
if(!$car||$car['status']!=='available'||($car['verification_status']!==null&&$car['verification_status']!=='approved'))json_out(['available'=>false,'message'=>'This vehicle is currently unavailable.']);
$sql="SELECT EXISTS(SELECT 1 FROM bookings b WHERE b.car_id=? AND b.status IN ('pending','confirmed','active') AND COALESCE(b.starts_at,CONCAT(b.pickup_date,' 00:00:00'))<? AND COALESCE(b.ends_at,CONCAT(b.return_date,' 00:00:00'))>?) OR EXISTS(SELECT 1 FROM car_blackout_dates x WHERE x.car_id=? AND x.starts_at<? AND x.ends_at>?)";
$q=db()->prepare($sql);$q->execute([$id,$endSql,$startSql,$id,$endSql,$startSql]);$free=!(bool)$q->fetchColumn();
json_out(['available'=>$free,'message'=>$free?'Available for your selected trip.':'Already reserved or blocked for some of these hours.']);
