<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';require_once __DIR__.'/../includes/functions.php';

$q=trim((string)($_GET['q']??''));$type=trim((string)($_GET['type']??''));$brandId=max(0,(int)($_GET['brand']??0));$transmission=trim((string)($_GET['transmission']??''));
$fuel=trim((string)($_GET['fuel']??''));$seats=(int)($_GET['seats']??0);$max=max(0,(float)($_GET['max_price']??100000));
$sort=(string)($_GET['sort']??'price_asc');$cityId=(int)($_GET['city']??0);$requestedCityName=$cityId>0?'':'India · demo fleet';if($cityId>0){$cityNameQuery=db()->prepare('SELECT name FROM cities WHERE id=? AND is_active=1');$cityNameQuery->execute([$cityId]);$requestedCityName=(string)($cityNameQuery->fetchColumn()?:'India · demo fleet').' · demo fleet';}$hostRating=max(0,min(5,(float)($_GET['host_rating']??0)));
$delivery=($_GET['delivery']??'')==='1';$rentalType=(string)($_GET['rental_type']??'daily');
$start=trim((string)($_GET['start_at']??''));$end=trim((string)($_GET['end_at']??''));
if(($start!==''||$end!=='')&&(!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/',$start)||!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/',$end)||$end<=$start||strtotime($start)<time()))json_out(['html'=>'','count'=>0,'message'=>'Set a valid future trip start and end time.'],422);
if($rentalType==='daily'&&$start!==''&&((strtotime($end)-strtotime($start))/86400)>7)json_out(['html'=>'','count'=>0,'message'=>'Daily drives are for trips up to 7 days. Choose a subscription for longer journeys.'],422);
if($rentalType==='subscription'&&$start!==''&&((strtotime($end)-strtotime($start))/86400)<7)json_out(['html'=>'','count'=>0,'message'=>'Choose at least 7 days for a subscription.'],422);
if(!in_array($rentalType,['daily','subscription','weekday_pass'],true))json_out(['html'=>'','count'=>0,'message'=>'Choose a supported trip type.'],422);

$sql="SELECT c.*,b.name brand_name,ca.name category_name,COALESCE(h.rating,0) host_rating,COALESCE(ci.name,?) city_name,pa.name pickup_area_name,COALESCE(l.delivery_fee,0) delivery_fee,k.name km_plan_name,
 (SELECT ROUND(AVG(r.rating),1) FROM reviews r WHERE r.car_id=c.id AND r.approved=1) car_rating
 FROM cars c JOIN brands b ON b.id=c.brand_id JOIN categories ca ON ca.id=c.category_id
 LEFT JOIN host_car_listings l ON l.car_id=c.id LEFT JOIN hosts h ON h.id=l.host_id LEFT JOIN cities ci ON ci.id=l.city_id LEFT JOIN pickup_areas pa ON pa.id=l.pickup_area_id LEFT JOIN km_plans k ON k.id=l.km_plan_id
 WHERE c.status='available' AND c.daily_rate<=? AND (l.id IS NULL OR l.verification_status='approved')
 AND NOT EXISTS(SELECT 1 FROM car_documents cd WHERE cd.car_id=c.id AND (cd.status IN('rejected','expired') OR cd.expires_on<=CURDATE()))";
$params=[$requestedCityName,$max];
if($q!==''){$sql.=' AND (c.model LIKE ? OR b.name LIKE ?)';array_push($params,'%'.$q.'%','%'.$q.'%');}
if($brandId>0){$sql.=' AND c.brand_id=?';$params[]=$brandId;}
if($type!==''){$sql.=' AND ca.name=?';$params[]=$type;}
if($transmission!==''){$sql.=' AND c.transmission=?';$params[]=$transmission;}
if($fuel!==''){$sql.=' AND c.fuel_type=?';$params[]=$fuel;}
if($seats>0){$sql.=' AND c.seats>=?';$params[]=$seats;}
if($cityId>0){$sql.=' AND (l.city_id=? OR l.id IS NULL)';$params[]=$cityId;}
// A free-form pickup area is a requested handover point, not an inventory filter.
// Listings only store city-level demo locations, so filtering by an exact typed
// neighbourhood/airport would incorrectly hide every available city car.
$pickupArea=trim((string)($_GET['pickup_area']??''));
if($hostRating>0){$sql.=' AND COALESCE(h.rating,0)>=?';$params[]=$hostRating;}
if($delivery)$sql.=' AND COALESCE(l.delivery_fee,0)>0';
if($start!==''){
 $startSql=str_replace('T',' ',$start).':00';$endSql=str_replace('T',' ',$end).':00';
 $sql.=" AND NOT EXISTS(SELECT 1 FROM bookings x WHERE x.car_id=c.id AND x.status IN('pending','confirmed','active') AND COALESCE(x.starts_at,CONCAT(x.pickup_date,' 00:00:00'))<? AND COALESCE(x.ends_at,CONCAT(x.return_date,' 00:00:00'))>?)";
 array_push($params,$endSql,$startSql);
 $sql.=' AND NOT EXISTS(SELECT 1 FROM car_blackout_dates z WHERE z.car_id=c.id AND z.starts_at<? AND z.ends_at>?)';array_push($params,$endSql,$startSql);
}
$order=['price_asc'=>'c.daily_rate ASC','price_desc'=>'c.daily_rate DESC','rating'=>'car_rating DESC,c.daily_rate ASC','distance'=>$cityId>0?'CASE WHEN ci.id=? THEN 0 WHEN ci.id IS NULL THEN 1 ELSE 2 END,c.daily_rate ASC':'c.daily_rate ASC','name'=>'b.name,c.model','featured'=>'c.featured DESC,car_rating DESC,c.id'];
$sql.=' ORDER BY '.($order[$sort]??$order['price_asc']);if($sort==='distance'&&$cityId>0)$params[]=$cityId;
$page=max(1,(int)($_GET['page']??1));$pageSize=20;$offset=($page-1)*$pageSize;
$sql.=' LIMIT '.($pageSize+1).' OFFSET '.(int)$offset;$stmt=db()->prepare($sql);$stmt->execute($params);$cars=$stmt->fetchAll();$hasMore=count($cars)>$pageSize;if($hasMore)array_pop($cars);
$favorites=[];if($uid=(int)(current_user()['id']??0)){$fav=db()->prepare('SELECT car_id FROM wishlist WHERE user_id=?');$fav->execute([$uid]);$favorites=array_map('intval',array_column($fav->fetchAll(),'car_id'));}
ob_start();foreach($cars as $car):$saved=in_array((int)$car['id'],$favorites,true);?>
<article class="car-card"><a href="<?=e(url('index.php?page=car&id='.$car['id'].($start!==''?'&start_at='.urlencode($start).'&end_at='.urlencode($end):'').($pickupArea!==''?'&pickup_area='.urlencode($pickupArea):'')))?>" class="car-image"><img loading="lazy" src="<?=e(car_image($car))?>" alt="<?=e($car['brand_name'].' '.$car['model'])?>"><span class="car-category"><?=e($car['category_name'])?></span></a>
<div class="car-info"><div><small><?=e($car['brand_name'])?></small><h3><?=e($car['model'])?></h3></div><button class="heart-btn <?=$saved?'active':''?>" data-car="<?=e($car['id'])?>" aria-label="Save car"><i class="fa-<?=$saved?'solid':'regular'?> fa-heart"></i></button></div>
<div class="car-meta"><span><?=e($car['transmission'])?></span><span><?=e($car['seats'])?> seats</span><span><?=e($car['fuel_type'])?></span></div>
<div class="car-host-line"><span class="car-rating">★ <?=e($car['car_rating']?:'New')?></span><span class="car-location"><i class="fa-solid fa-location-dot"></i> <?=e($car['city_name']?:'India · host pickup')?></span></div>
<div class="car-price"><strong><?=money($car['daily_rate'])?></strong><span> / day</span><a href="<?=e(url('index.php?page=car&id='.$car['id'].($start!==''?'&start_at='.urlencode($start).'&end_at='.urlencode($end):'').($pickupArea!==''?'&pickup_area='.urlencode($pickupArea):'')))?>">View details <i class="fa-solid fa-arrow-right"></i></a></div></article>
<?php endforeach;$html=ob_get_clean();json_out(['html'=>$html,'count'=>count($cars),'page'=>$page,'has_more'=>$hasMore,'message'=>count($cars)?'':'No vehicles match the trip and filters.']);
