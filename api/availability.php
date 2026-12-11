<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';require_once __DIR__.'/../includes/functions.php';
$id=(int)($_GET['car_id']??0);$startAt=trim((string)($_GET['start_at']??''));$endAt=trim((string)($_GET['end_at']??''));
if(!$id||!preg_match('/^\\d{4}-\\d{2}-\\d{2}T\\d{2}:\\d{2}$/',$startAt)||!preg_match('/^\\d{4}-\\d{2}-\\d{2}T\\d{2}:\\d{2}$/',$endAt)||$endAt<=$startAt||strtotime($startAt)<time()){
 json_out(['available'=>false,'message'=>'Choose valid future pick-up and return dates.'],422);
}
$startSql=str_replace('T',' ',$startAt).':00';$endSql=str_replace('T',' ',$endAt).':00';
$carQuery=db()->prepare("SELECT id FROM cars WHERE id=? AND status='available'");$carQuery->execute([$id]);
if(!$carQuery->fetch())json_out(['available'=>false,'message'=>'This car is currently unavailable.']);
$busyQuery=db()->prepare("SELECT id FROM bookings WHERE car_id=? AND status IN('pending','confirmed') AND starts_at<? AND ends_at>? LIMIT 1");$busyQuery->execute([$id,$endSql,$startSql]);
$available=!$busyQuery->fetch();
json_out(['available'=>$available,'message'=>$available?'Available for these dates.':'Not available for these dates.']);
