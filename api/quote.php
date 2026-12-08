<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';require_once __DIR__.'/../includes/functions.php';require_once __DIR__.'/../includes/booking_pricing.php';
$selected=$_GET['addons']??[];if(!is_array($selected))$selected=[$selected];
try{$quote=booking_quote(db(),(int)($_GET['car_id']??0),(int)($_GET['city_id']??0),(string)($_GET['start_at']??''),(string)($_GET['end_at']??''),(string)($_GET['rental_type']??'daily'),(string)($_GET['pickup_option']??'self_pickup'),(int)($_GET['km_plan_id']??0),$selected,strtoupper(trim((string)($_GET['coupon']??''))));json_out(['days'=>$quote['days'],'base'=>$quote['base'],'extras'=>round($quote['addons']+$quote['plan']['price_per_day']*$quote['days'],2),'delivery'=>$quote['delivery'],'discount'=>$quote['discount'],'tax'=>$quote['tax'],'deposit'=>$quote['deposit'],'total'=>$quote['total'],'coupon_message'=>$quote['coupon_message']]);}
catch(RuntimeException $e){json_out(['message'=>$e->getMessage()],422);}catch(Throwable $e){error_log('Booking quote error: '.$e->getMessage());json_out(['message'=>'Could not calculate that estimate. Please try again.'],500);}
