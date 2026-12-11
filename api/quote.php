<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';
require_once __DIR__.'/../includes/functions.php';
require_once __DIR__.'/../includes/booking_pricing.php';

try{
    $quote=booking_quote(db(),(int)($_GET['car_id']??0),(string)($_GET['start_at']??''),(string)($_GET['end_at']??''),strtoupper(trim((string)($_GET['coupon']??''))));
    json_out(['days'=>$quote['days'],'daily_rate'=>$quote['daily_rate'],'base'=>$quote['base'],'discount'=>$quote['discount'],'tax'=>$quote['tax'],'deposit'=>$quote['deposit'],'total'=>$quote['total'],'coupon_message'=>$quote['coupon_message']]);
}catch(RuntimeException $exception){
    json_out(['message'=>$exception->getMessage()],422);
}catch(Throwable $exception){
    error_log('Booking quote error: '.$exception->getMessage());
    json_out(['message'=>'Could not calculate the price. Check the database setup and try again.'],500);
}
