<?php
require_user();
$user=current_user();
$tab=($_GET['tab']??'bookings')==='favorites'?'favorites':'bookings';
$verificationQuery=db()->prepare('SELECT status FROM driver_verifications WHERE user_id=? ORDER BY id DESC LIMIT 1');
$verificationQuery->execute([$user['id']]);
$verificationStatus=(string)($verificationQuery->fetchColumn()?:'not_submitted');
$bookingsQuery=db()->prepare('SELECT b.*,c.model,br.name brand_name FROM bookings b JOIN cars c ON c.id=b.car_id JOIN brands br ON br.id=c.brand_id WHERE b.user_id=? ORDER BY b.created_at DESC');
$bookingsQuery->execute([$user['id']]);
$bookings=$bookingsQuery->fetchAll();
$favoritesQuery=db()->prepare('SELECT c.*,b.name brand_name,ca.name category_name FROM wishlist w JOIN cars c ON c.id=w.car_id JOIN brands b ON b.id=c.brand_id JOIN categories ca ON ca.id=c.category_id WHERE w.user_id=? ORDER BY w.created_at DESC');
$favoritesQuery->execute([$user['id']]);
$favorites=$favoritesQuery->fetchAll();
?>
<section class="page-hero"><div class="container"><div class="eyebrow">YOUR VELOCE ACCOUNT</div><h1><?= $tab==='favorites'?'Saved':'My' ?> <em><?= $tab==='favorites'?'Cars.':'Bookings.' ?></em></h1><p><?= $tab==='favorites'?'Cars you have saved for later.':'Review your reservations, payment status, and invoices.' ?></p></div></section>
<section class="section pt-0"><div class="container">
<nav class="dashboard-tabs" aria-label="Account pages"><a href="<?=e(url('index.php?page=dashboard'))?>">My Bookings</a><a href="<?=e(url('index.php?page=dashboard&tab=favorites'))?>">Saved Cars (<?=count($favorites)?>)</a></nav>
<?php if($tab==='favorites'):?>
<?php if(!$favorites):?><div class="empty-state"><h2>No saved cars yet.</h2><p>Save cars from the Cars page to compare them later.</p><a class="btn-gold" href="<?=e(url('index.php?page=fleet'))?>">Browse cars</a></div><?php else:?><div class="fleet-grid saved-car-grid"><?php foreach($favorites as $car):?><article class="car-card"><a class="car-image" href="<?=e(url('index.php?page=car&id='.(int)$car['id']))?>"><img src="<?=e(car_image($car))?>" alt="<?=e($car['brand_name'].' '.$car['model'])?>"><span class="car-category"><?=e($car['category_name'])?></span></a><div class="car-info"><div><small><?=e($car['brand_name'])?></small><h3><?=e($car['model'])?></h3></div><button class="save-car-button is-saved" type="button" data-save-car="<?=e($car['id'])?>" data-wishlist-url="<?=e(url('api/wishlist.php'))?>" aria-pressed="true" aria-label="Remove saved car"><i class="fa-solid fa-heart"></i></button></div><div class="car-meta"><span><?=e($car['transmission'])?></span><span><?=e($car['fuel_type'])?></span><span><?=e($car['seats'])?> seats</span></div><div class="car-price"><strong><?=money($car['daily_rate'])?></strong><span> / day</span><a href="<?=e(url('index.php?page=car&id='.(int)$car['id']))?>">View car</a></div></article><?php endforeach?></div><?php endif?>
<?php else:?>
<?php if($verificationStatus!=='approved'):?><div class="verification-banner"><div><strong>Verification needed before booking</strong><p>Confirm your phone and submit your driving licence for admin review.</p></div><a class="btn-gold" href="<?=e(url('index.php?page=verification'))?>">Verify now <i class="fa-solid fa-arrow-right"></i></a></div><?php endif?>
<?php if(!$bookings):?><div class="empty-state"><h2>No bookings yet.</h2><p>Your reservations and invoices will appear here.</p><a class="btn-gold" href="<?=e(url('index.php?page=fleet'))?>">Browse cars <i class="fa-solid fa-arrow-right"></i></a></div><?php else:?>
<div class="booking-list">
<?php foreach($bookings as $booking):
    $start=$booking['starts_at']?:$booking['pickup_date'].' 10:00:00';
    $end=$booking['ends_at']?:$booking['return_date'].' 10:00:00';
    $canCancel=in_array($booking['status'],['pending','confirmed'],true)&&strtotime($start)>time();
?>
<article class="booking-row">
<div class="booking-row-head"><div><span class="badge-status"><?=e(ucfirst($booking['status']))?></span><h2><?=e($booking['brand_name'].' '.$booking['model'])?></h2><p>Booking #V<?=e(str_pad((string)$booking['id'],6,'0',STR_PAD_LEFT))?></p></div><strong class="booking-row-total"><?=money($booking['total_amount'],2)?></strong></div>
<div class="booking-row-details"><span>Pick-up</span><strong><?=e(date('d M Y, H:i',strtotime($start)))?></strong><span>Return</span><strong><?=e(date('d M Y, H:i',strtotime($end)))?></strong><span>Duration</span><strong><?=e($booking['days'])?> days</strong></div>
<div class="booking-row-actions"><a class="btn-outline-light" href="<?=e(url('api/invoice.php?id='.(int)$booking['id']))?>"><i class="fa-solid fa-print"></i> Invoice</a>
<?php if($canCancel):?><form action="<?=e(url('api/cancel.php'))?>" method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="booking_id" value="<?=e($booking['id'])?>"><button class="btn-small" type="submit">Cancel booking</button></form><?php endif?>
</div></article>
<?php endforeach?>
</div><?php endif?>
<?php endif?>
</div></section>
