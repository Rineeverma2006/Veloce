<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';
require_once __DIR__.'/../includes/functions.php';
require_once __DIR__.'/../includes/booking_pricing.php';

if($_SERVER['REQUEST_METHOD']!=='POST')json_out(['message'=>'Method not allowed.'],405);
verify_csrf();
$carId=(int)($_POST['car_id']??0);
$startText=trim((string)($_POST['start_at']??''));
$endText=trim((string)($_POST['end_at']??''));
if(!current_user()){
    $_SESSION['after_login']='index.php?page=booking&car_id='.$carId.'&start_at='.urlencode($startText).'&end_at='.urlencode($endText);
    json_out(['message'=>'Login to continue with this booking.','redirect'=>url('index.php?page=login')],401);
}
$pickup=trim((string)($_POST['pickup_location']??''));
$paymentMethod=(string)($_POST['payment_method']??'');
$couponCode=strtoupper(trim((string)($_POST['coupon_code']??'')));
if(strlen($pickup)<2||strlen($pickup)>190||!in_array($paymentMethod,['upi','card','cash'],true))json_out(['message'=>'Check the pickup location and simulated payment method.'],422);
$start=booking_datetime($startText);
$end=booking_datetime($endText);
if(!$start||!$end)json_out(['message'=>'Choose valid future pick-up and return dates.'],422);
$userId=(int)current_user()['id'];
$pdo=db();
$pdo->beginTransaction();
try{
    $carLock=$pdo->prepare("SELECT id FROM cars WHERE id=? AND status='available' FOR UPDATE");
    $carLock->execute([$carId]);
    if(!$carLock->fetch())throw new RuntimeException('This car is no longer available. Choose another car.');
    $userQuery=$pdo->prepare("SELECT status FROM users WHERE id=? FOR UPDATE");
    $userQuery->execute([$userId]);
    $account=$userQuery->fetch();
    if(!$account||$account['status']!=='active')throw new RuntimeException('This account is unavailable. Contact the administrator.');
    $verificationQuery=$pdo->prepare("SELECT status,licence_expiry FROM driver_verifications WHERE user_id=? ORDER BY id DESC LIMIT 1 FOR UPDATE");
    $verificationQuery->execute([$userId]);
    $verification=$verificationQuery->fetch();
    if(!$verification||$verification['status']!=='approved'||$verification['licence_expiry']<$end->format('Y-m-d'))throw new RuntimeException('Your driving licence needs current admin approval before booking.',403);
    $quote=booking_quote($pdo,$carId,$startText,$endText,$couponCode);
    $overlap=$pdo->prepare("SELECT id FROM bookings WHERE car_id=? AND status IN('pending','confirmed') AND starts_at<? AND ends_at>? FOR UPDATE");
    $overlap->execute([$carId,$end->format('Y-m-d H:i:s'),$start->format('Y-m-d H:i:s')]);
    if($overlap->fetch())throw new RuntimeException('This car is not available for those dates. Choose another date range.');
    if($quote['coupon']){
        $couponUpdate=$pdo->prepare('UPDATE coupons SET uses=uses+1 WHERE id=? AND active=1 AND (max_uses IS NULL OR uses<max_uses)');
        $couponUpdate->execute([$quote['coupon']['id']]);
        if($couponUpdate->rowCount()!==1)throw new RuntimeException('That coupon has reached its usage limit.');
    }
    $insert=$pdo->prepare("INSERT INTO bookings(user_id,car_id,starts_at,ends_at,pickup_date,return_date,pickup_location,dropoff_location,days,base_amount,addons_amount,discount_amount,promo_code,tax_amount,gst_amount,deposit_amount,total_amount,status) VALUES(?,?,?,?,?,?,?,?,?,?,0,?,?,?,?,?,?,'pending')");
    $insert->execute([$userId,$carId,$start->format('Y-m-d H:i:s'),$end->format('Y-m-d H:i:s'),$start->format('Y-m-d'),$end->format('Y-m-d'),$pickup,$pickup,$quote['days'],$quote['base'],$quote['discount'],$quote['coupon']?$couponCode:null,$quote['tax'],$quote['tax'],$quote['deposit'],$quote['total']]);
    $bookingId=(int)$pdo->lastInsertId();
    $reference='DEMO-'.strtoupper(bin2hex(random_bytes(6)));
    $payment=$pdo->prepare("INSERT INTO payments(booking_id,amount,method,status,transaction_ref) VALUES(?,?,?,'simulated',?)");
    $payment->execute([$bookingId,$quote['total'],$paymentMethod,$reference]);
    $pdo->commit();
    audit_event('booking.created','booking',$bookingId,['payment_method'=>$paymentMethod]);
    $_SESSION['last_booking']=$bookingId;
    json_out(['message'=>'Booking saved. Payment was simulated.','redirect'=>url('index.php?page=success&id='.$bookingId)]);
}catch(RuntimeException $exception){
    if($pdo->inTransaction())$pdo->rollBack();
    $status=$exception->getCode()===403?403:422;
    json_out(['message'=>$exception->getMessage(),'redirect'=>$status===403?url('index.php?page=verification'):null],$status);
}catch(Throwable $exception){
    if($pdo->inTransaction())$pdo->rollBack();
    error_log('Booking creation error: '.$exception->getMessage());
    json_out(['message'=>'The booking could not be saved. Check the database setup and try again.'],500);
}
