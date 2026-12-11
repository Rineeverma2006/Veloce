<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';require_once __DIR__.'/../includes/functions.php';

$search=trim((string)($_GET['q']??''));$type=trim((string)($_GET['type']??''));$transmission=trim((string)($_GET['transmission']??''));
$fuel=trim((string)($_GET['fuel']??''));$maxPrice=max(0,(float)($_GET['max_price']??100000));$sort=(string)($_GET['sort']??'price_asc');
$start=trim((string)($_GET['start_at']??''));$end=trim((string)($_GET['end_at']??''));$pickupArea=trim((string)($_GET['pickup_area']??''));$availability='1=1';$params=[];
if($start!==''||$end!==''){
    if(!preg_match('/^\\d{4}-\\d{2}-\\d{2}T\\d{2}:\\d{2}$/',$start)||!preg_match('/^\\d{4}-\\d{2}-\\d{2}T\\d{2}:\\d{2}$/',$end)||$end<=$start||strtotime($start)<time()){
        json_out(['html'=>'','count'=>0,'message'=>'Choose valid future pick-up and return dates.'],422);
    }
    $startSql=str_replace('T',' ',$start).':00';$endSql=str_replace('T',' ',$end).':00';
    $availability="NOT EXISTS(SELECT 1 FROM bookings busy WHERE busy.car_id=c.id AND busy.status IN('pending','confirmed','active') AND COALESCE(busy.starts_at,CONCAT(busy.pickup_date,' 00:00:00'))<? AND COALESCE(busy.ends_at,CONCAT(busy.return_date,' 00:00:00'))>?)";
    $params[]=$endSql;$params[]=$startSql;
}
$sql="SELECT c.*,b.name brand_name,ca.name category_name,($availability) AS is_available FROM cars c JOIN brands b ON b.id=c.brand_id JOIN categories ca ON ca.id=c.category_id WHERE c.status='available' AND c.daily_rate<=?";
$params[]=$maxPrice;
if($search!==''){$sql.=' AND (c.model LIKE ? OR b.name LIKE ?)';$params[]='%'.$search.'%';$params[]='%'.$search.'%';}
if($type!==''){$sql.=' AND ca.name=?';$params[]=$type;}
if($transmission!==''){$sql.=' AND c.transmission=?';$params[]=$transmission;}
if($fuel!==''){$sql.=' AND c.fuel_type=?';$params[]=$fuel;}
$order=['price_asc'=>'c.daily_rate ASC','price_desc'=>'c.daily_rate DESC','name'=>'b.name ASC,c.model ASC','featured'=>'c.featured DESC,c.daily_rate ASC'];
$sql.=' ORDER BY '.($order[$sort]??$order['price_asc']).',c.id LIMIT 60';
$stmt=db()->prepare($sql);$stmt->execute($params);$cars=$stmt->fetchAll();
$savedCars=[];
if(current_user()){$savedQuery=db()->prepare('SELECT car_id FROM wishlist WHERE user_id=?');$savedQuery->execute([current_user()['id']]);$savedCars=array_map('intval',$savedQuery->fetchAll(PDO::FETCH_COLUMN));}
ob_start();foreach($cars as $car):$detailUrl='index.php?page=car&id='.(int)$car['id'];$bookUrl='index.php?page=booking&car_id='.(int)$car['id'];if($start!==''){$detailUrl.='&start_at='.urlencode($start).'&end_at='.urlencode($end);$bookUrl.='&start_at='.urlencode($start).'&end_at='.urlencode($end);}if($pickupArea!==''){$detailUrl.='&pickup_area='.urlencode($pickupArea);$bookUrl.='&pickup_area='.urlencode($pickupArea);}$available=(bool)$car['is_available'];$saved=in_array((int)$car['id'],$savedCars,true);?>
<article class="car-card">
<a class="car-image" href="<?=e(url($detailUrl))?>"><img loading="lazy" src="<?=e(car_image($car))?>" alt="<?=e($car['brand_name'].' '.$car['model'])?>"><span class="car-category"><?=e($car['category_name'])?></span></a>
<div class="car-info"><div><small><?=e($car['brand_name'])?></small><h3><?=e($car['model'])?></h3></div><button class="save-car-button <?=$saved?'is-saved':''?>" type="button" data-save-car="<?=e($car['id'])?>" data-wishlist-url="<?=e(url('api/wishlist.php'))?>" aria-pressed="<?=$saved?'true':'false'?>" aria-label="<?=$saved?'Remove saved car':'Save car'?>"><i class="fa-<?=$saved?'solid':'regular'?> fa-heart"></i></button></div>
<div class="car-meta"><span><?=e($car['transmission'])?></span><span><?=e($car['fuel_type'])?></span><span><?=e($car['seats'])?> seats</span></div>
<div class="car-availability <?= $available?'is-available':'is-unavailable' ?>"><?= $available?'Available':'Not available' ?></div>
<div class="car-price"><strong><?=money($car['daily_rate'])?></strong><span> / day</span>
<?php if($available):?><a href="<?=e(url($bookUrl))?>">Book <i class="fa-solid fa-arrow-right"></i></a><?php else:?><span class="book-disabled" aria-disabled="true">Book</span><?php endif?>
</div>
</article>
<?php endforeach;$html=ob_get_clean();json_out(['html'=>$html,'count'=>count($cars),'message'=>count($cars)?'':'No cars match these filters.']);
