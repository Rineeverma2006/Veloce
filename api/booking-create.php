<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';require_once __DIR__.'/../includes/functions.php';require_once __DIR__.'/../includes/booking_pricing.php';require_once __DIR__.'/../includes/mailer.php';
if($_SERVER['REQUEST_METHOD']!=='POST')json_out(['message'=>'Method not allowed.'],405);verify_csrf();
if(!current_user()){
    $query=['page'=>'booking'];
    foreach(['car_id','city_id','start_at','end_at','rental_type','pickup_location','pickup_option','km_plan_id','coupon_code'] as $key){if(isset($_POST[$key])&&is_scalar($_POST[$key]))$query[$key]=(string)$_POST[$key];}
    if(isset($_POST['pickup_location'])&&is_scalar($_POST['pickup_location']))$query['pickup_area']=(string)$_POST['pickup_location'];
    $_SESSION['after_login']='index.php?'.http_build_query($query);
    $_SESSION['booking_login_notice']='Please log in to book. Your car and trip details will be ready when you return.';
    json_out(['message'=>'Sign in before reserving this car.','redirect'=>url('index.php?page=login')],401);
}
$uid=(int)current_user()['id'];$id=(int)($_POST['car_id']??0);$cityId=(int)($_POST['city_id']??0);$startText=trim((string)($_POST['start_at']??''));$endText=trim((string)($_POST['end_at']??''));
$rental=(string)($_POST['rental_type']??'daily');$pickupOption=(string)($_POST['pickup_option']??'self_pickup');$planId=(int)($_POST['km_plan_id']??0);$pickup=trim((string)($_POST['pickup_location']??''));$pay=(string)($_POST['payment_method']??'card');$outcome=(string)($_POST['payment_outcome']??'success');$code=strtoupper(trim((string)($_POST['coupon_code']??'')));
if(strlen($pickup)<2||strlen($pickup)>190||!in_array($pay,['card','upi','cash'],true)||!in_array($outcome,['success','failure'],true))json_out(['message'=>'Check the pickup details and payment choice.'],422);
$driver=db()->prepare("SELECT status,licence_expiry,date_of_birth FROM driver_verifications WHERE user_id=? ORDER BY id DESC LIMIT 1");$driver->execute([$uid]);$verification=$driver->fetch();
if(!$verification||$verification['status']!=='approved')json_out(['message'=>'An approved driver verification is required before you can reserve.','redirect'=>url('index.php?page=verification')],403);
$pdo=db();$pdo->beginTransaction();
try{
    // Lock the vehicle row, then re-check bookings and host blackout dates in the same transaction.
    $lock=$pdo->prepare("SELECT c.id,c.daily_rate,c.model,b.name brand_name,l.city_id,l.delivery_fee,l.security_deposit FROM cars c JOIN brands b ON b.id=c.brand_id LEFT JOIN host_car_listings l ON l.car_id=c.id AND l.verification_status='approved' WHERE c.id=? AND c.status='available' FOR UPDATE");$lock->execute([$id]);$car=$lock->fetch();if(!$car)throw new RuntimeException('This vehicle is no longer available.');
    $quote=booking_quote($pdo,$id,$cityId,$startText,$endText,$rental,$pickupOption,$planId,$_POST['addons']??[],$code);
    if($verification['licence_expiry']<$quote['end']->format('Y-m-d'))throw new RuntimeException('Your licence must remain valid through the full return date.');
    $busy=$pdo->prepare("SELECT COUNT(*) FROM bookings WHERE car_id=? AND status IN('pending','confirmed','active') AND COALESCE(starts_at,CONCAT(pickup_date,' 00:00:00'))<? AND COALESCE(ends_at,CONCAT(return_date,' 00:00:00'))>? FOR UPDATE");$busy->execute([$id,$quote['end']->format('Y-m-d H:i:s'),$quote['start']->format('Y-m-d H:i:s')]);
    $blackout=$pdo->prepare('SELECT COUNT(*) FROM car_blackout_dates WHERE car_id=? AND starts_at<? AND ends_at>?');$blackout->execute([$id,$quote['end']->format('Y-m-d H:i:s'),$quote['start']->format('Y-m-d H:i:s')]);if((int)$busy->fetchColumn()||(int)$blackout->fetchColumn())throw new RuntimeException('This car is already reserved or blocked during part of that time.');
    $drop=$pickup;$status=$outcome==='success'?'pending':'rejected';$tax=$quote['tax'];$total=$quote['total'];$days=$quote['days'];$start=$quote['start'];$end=$quote['end'];$baseDate=$start->format('Y-m-d');$endDate=$end->format('Y-m-d');$coDriver=null;
    $coPhone=preg_replace('/\D/','',(string)($_POST['codriver_phone']??''));if($coPhone!==''){
        if(strlen($coPhone)===12&&str_starts_with($coPhone,'91'))$coPhone=substr($coPhone,2);if(!preg_match('/^[6-9][0-9]{9}$/',$coPhone))throw new RuntimeException('Enter a valid co-driver Indian mobile number.');
        $cq=$pdo->prepare("SELECT u.id,v.id verification_id,v.licence_expiry FROM users u JOIN driver_verifications v ON v.user_id=u.id WHERE REPLACE(REPLACE(u.phone,' ',''),'-','')=? AND u.status='active' AND v.status='approved' ORDER BY v.id DESC LIMIT 1");$cq->execute(['+91'.$coPhone]);$coDriver=$cq->fetch();
        if(!$coDriver||(int)$coDriver['id']===$uid||$coDriver['licence_expiry']<$end->format('Y-m-d'))throw new RuntimeException('The co-driver must have a separate account with approved, current driver verification.');
    }
    $insert=$pdo->prepare("INSERT INTO bookings(user_id,car_id,city_id,rental_type,starts_at,ends_at,km_plan_id,pickup_option,codriver_user_id,pickup_date,return_date,pickup_location,dropoff_location,days,base_amount,addons_amount,delivery_fee,deposit_amount,discount_amount,promo_code,tax_amount,gst_amount,total_amount,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $insert->execute([$uid,$id,$cityId,$rental,$start->format('Y-m-d H:i:s'),$end->format('Y-m-d H:i:s'),$planId,$pickupOption,$coDriver['id']??null,$baseDate,$endDate,$pickup,$drop,$days,$quote['base'],$quote['addons'],$quote['delivery'],$quote['deposit'],$quote['discount'],$quote['coupon']?$code:null,$tax,$tax,$total,$status]);$bookingId=(int)$pdo->lastInsertId();
    if($coDriver){$pdo->prepare('INSERT INTO co_drivers(booking_id,user_id,verification_id,status) VALUES(?,?,?,\'approved\')')->execute([$bookingId,$coDriver['id'],$coDriver['verification_id']]);}
    foreach($quote['valid_addons'] as $addon){$stmt=$pdo->prepare('INSERT INTO booking_addons(booking_id,addon_id,quantity,unit_price) VALUES(?,?,?,?)');$stmt->execute([$bookingId,$addon['id'],$days,$addon['daily_rate']]);}
    if($quote['coupon']&&$outcome==='success')$pdo->prepare('UPDATE coupons SET uses=uses+1 WHERE id=?')->execute([$quote['coupon']['id']]);
    $paymentStatus=$outcome==='success'?'simulated':'failed';$ref='TEST-'.strtoupper(bin2hex(random_bytes(6)));
    $pdo->prepare('INSERT INTO payments(booking_id,amount,method,status,transaction_ref) VALUES(?,?,?,?,?)')->execute([$bookingId,$total,$pay,$paymentStatus,$ref]);
    if($outcome==='success')$pdo->prepare('INSERT INTO notifications(user_id,type,title,body,action_url) VALUES(?,?,?,?,?)')->execute([$uid,'booking_created','Reservation received','Your reservation request #'.$bookingId.' is saved. The host will confirm it.','index.php?page=dashboard']);
    $pdo->commit();audit_event($outcome==='success'?'booking.created':'payment.test_failed','booking',$bookingId,['method'=>$pay,'rental_type'=>$rental]);
    if($outcome==='success')queue_user_email($uid,'Booking request received · VELOCE','booking',['heading'=>'Your drive request is in','message'=>'Your booking request #'.$bookingId.' was saved. The host will confirm it.','details'=>($car['brand_name'].' '.$car['model'])."\n".$start->format('d M Y, H:i').' – '.$end->format('d M Y, H:i')."\nPickup: ".$pickup."\nTotal: ₹".number_format($total,0,'.',',')]);
    $_SESSION['last_booking']=$bookingId;json_out(['message'=>$outcome==='success'?'Reservation created. Payment is simulated.':'The simulated payment failed; no reservation was confirmed.','redirect'=>url($outcome==='success'?'index.php?page=success&id='.$bookingId:'index.php?page=payment-failed&id='.$bookingId)]);
}catch(RuntimeException $e){if($pdo->inTransaction())$pdo->rollBack();json_out(['message'=>$e->getMessage()],422);}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('Booking creation error: '.$e->getMessage());json_out(['message'=>'Reservation could not be saved. Refresh and try again.'],500);}
