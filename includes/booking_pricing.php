<?php
declare(strict_types=1);

function booking_datetime(string $value):?DateTimeImmutable {
    if(!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/',$value))return null;
    $date=DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i',$value);
    return $date?:null;
}
function rental_days(DateTimeImmutable $start,DateTimeImmutable $end):int {
    $seconds=$end->getTimestamp()-$start->getTimestamp();return max(1,(int)ceil($seconds/86400));
}
function booking_quote(PDO $pdo,int $carId,int $cityId,string $startText,string $endText,string $rentalType,string $pickupOption,int $planId,array $addonIds,string $couponCode):array {
    $start=booking_datetime($startText);$end=booking_datetime($endText);$now=new DateTimeImmutable('now');
    if(!$start||!$end||$start<=$now||$end<=$start)throw new RuntimeException('Choose valid future trip start and end times.');
    if(!in_array($rentalType,['daily','subscription','weekday_pass'],true))throw new RuntimeException('Choose a supported car rental type.');
    if(!in_array($pickupOption,['self_pickup','home_delivery','airport'],true))throw new RuntimeException('Choose a valid pickup option.');
    $days=rental_days($start,$end);if($rentalType==='daily'&&$days>7)throw new RuntimeException('Daily drives are limited to 7 days. Choose a subscription for a longer trip.');
    if($rentalType==='subscription'&&$days<7)throw new RuntimeException('Subscriptions need at least 7 rental days.');
    if($rentalType==='weekday_pass'&&($start->format('N')!=='1'||$days>5))throw new RuntimeException('Weekday Pass must start on Monday and run no longer than five days.');
    if(!$cityId||!(int)$pdo->query('SELECT COUNT(*) FROM cities WHERE id='.(int)$cityId.' AND is_active=1')->fetchColumn())throw new RuntimeException('Choose one of the supported pickup cities.');
    $carQ=$pdo->prepare("SELECT c.daily_rate,l.city_id,l.delivery_fee,l.security_deposit FROM cars c LEFT JOIN host_car_listings l ON l.car_id=c.id AND l.verification_status='approved' WHERE c.id=? AND c.status='available' AND (NOT EXISTS(SELECT 1 FROM host_car_listings x WHERE x.car_id=c.id) OR l.id IS NOT NULL) AND NOT EXISTS(SELECT 1 FROM car_documents d WHERE d.car_id=c.id AND (d.status IN('rejected','expired') OR d.expires_on<=CURDATE()))");$carQ->execute([$carId]);$car=$carQ->fetch();if(!$car)throw new RuntimeException('This vehicle is not available.');
    if($car['city_id']&& (int)$car['city_id']!==$cityId)throw new RuntimeException('This vehicle is listed in another pickup city.');
    $planQ=$pdo->prepare('SELECT id,name,distance_km,extra_km_rate,price_per_day FROM km_plans WHERE id=? AND is_active=1');$planQ->execute([$planId]);$plan=$planQ->fetch();if(!$plan)throw new RuntimeException('Choose a valid kilometre plan.');
    $base=(float)$car['daily_rate']*$days+(float)$plan['price_per_day']*$days;
    if($rentalType==='weekday_pass'&&$plan['distance_km']&& (int)$plan['distance_km']>200)$base-=(float)$plan['price_per_day']*$days;
    $addonsTotal=0.0;$validAddons=[];$addonIds=array_values(array_unique(array_filter(array_map('intval',$addonIds))));
    if($addonIds){$marks=implode(',',array_fill(0,count($addonIds),'?'));$addonQ=$pdo->prepare("SELECT id,name,daily_rate FROM addons WHERE active=1 AND id IN($marks)");$addonQ->execute($addonIds);foreach($addonQ as $addon){$addonsTotal+=(float)$addon['daily_rate']*$days;$validAddons[]=$addon;}}
    $delivery=0.0;if($pickupOption!=='self_pickup'){$delivery=(float)$car['delivery_fee'];if($delivery<=0)throw new RuntimeException('This host does not offer delivery for the selected pickup option.');if($pickupOption==='airport')$delivery=round($delivery*1.25,2);}
    $subtotal=$base+$addonsTotal+$delivery;$discount=0.0;$coupon=null;$couponMessage='';
    if($couponCode!==''){$cq=$pdo->prepare('SELECT * FROM coupons WHERE code=? AND active=1 AND (starts_at IS NULL OR starts_at<=CURDATE()) AND (ends_at IS NULL OR ends_at>=CURDATE()) AND (max_uses IS NULL OR uses<max_uses)');$cq->execute([$couponCode]);$coupon=$cq->fetch();if($coupon){if($subtotal<(float)$coupon['min_booking_amount'])throw new RuntimeException('Your booking does not meet the minimum amount for this coupon.');$discount=$coupon['discount_type']==='percent'?$subtotal*(float)$coupon['discount_value']/100:(float)$coupon['discount_value'];if(!empty($coupon['max_discount']))$discount=min($discount,(float)$coupon['max_discount']);$discount=min($subtotal,round($discount,2));$couponMessage='Coupon applied.';}else{$couponMessage='Coupon is invalid or expired.';}}
    $tax=round(($subtotal-$discount)*TAX_RATE,2);$deposit=(float)$car['security_deposit'];$total=round($subtotal-$discount+$tax+$deposit,2);
    return ['start'=>$start,'end'=>$end,'days'=>$days,'base'=>round($base,2),'addons'=>$addonsTotal,'delivery'=>$delivery,'discount'=>$discount,'tax'=>$tax,'deposit'=>$deposit,'total'=>$total,'coupon'=>$coupon,'coupon_message'=>$couponMessage,'plan'=>$plan,'valid_addons'=>$validAddons,'rental_type'=>$rentalType,'pickup_option'=>$pickupOption];
}
