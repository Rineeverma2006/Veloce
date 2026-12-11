<?php
declare(strict_types=1);

function booking_datetime(string $value):?DateTimeImmutable {
    if(!preg_match('/^\\d{4}-\\d{2}-\\d{2}T\\d{2}:\\d{2}$/',$value))return null;
    $date=DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i',$value);
    return $date&&$date->format('Y-m-d\\TH:i')===$value?$date:null;
}

function rental_days(DateTimeImmutable $start,DateTimeImmutable $end):int {
    return max(1,(int)ceil(($end->getTimestamp()-$start->getTimestamp())/86400));
}

function booking_quote(PDO $pdo,int $carId,string $startText,string $endText,string $couponCode=''):array {
    $start=booking_datetime($startText);
    $end=booking_datetime($endText);
    $now=new DateTimeImmutable('now');
    if(!$start||!$end||$start<=$now||$end<=$start)throw new RuntimeException('Choose valid future pick-up and return dates.');
    $carQuery=$pdo->prepare("SELECT id,model,daily_rate,security_deposit FROM cars WHERE id=? AND status='available'");
    $carQuery->execute([$carId]);
    $car=$carQuery->fetch();
    if(!$car)throw new RuntimeException('This car is no longer available.');
    $days=rental_days($start,$end);
    $base=round((float)$car['daily_rate']*$days,2);
    $discount=0.0;
    $coupon=null;
    $couponMessage='';
    if($couponCode!==''){
        $couponQuery=$pdo->prepare('SELECT * FROM coupons WHERE code=? AND active=1 AND (starts_at IS NULL OR starts_at<=CURDATE()) AND (ends_at IS NULL OR ends_at>=CURDATE()) AND (max_uses IS NULL OR uses<max_uses)');
        $couponQuery->execute([$couponCode]);
        $coupon=$couponQuery->fetch()?:null;
        if($coupon){
            $discount=$coupon['discount_type']==='percent'?$base*(float)$coupon['discount_value']/100:(float)$coupon['discount_value'];
            if(isset($coupon['max_discount']))$discount=min($discount,(float)$coupon['max_discount']);
            $discount=round(min($base,$discount),2);
            $couponMessage='Coupon applied.';
        }else{
            $couponMessage='Coupon is invalid or expired.';
        }
    }
    $tax=round(($base-$discount)*TAX_RATE,2);
    $deposit=(float)$car['security_deposit'];
    $total=round($base-$discount+$tax+$deposit,2);
    return ['car'=>$car,'start'=>$start,'end'=>$end,'days'=>$days,'daily_rate'=>(float)$car['daily_rate'],'base'=>$base,'discount'=>$discount,'tax'=>$tax,'deposit'=>$deposit,'total'=>$total,'coupon'=>$coupon,'coupon_message'=>$couponMessage];
}
