<?php
require_user();
$bookingId=(int)($_GET['id']??0);
$query=db()->prepare('SELECT b.*,c.model,br.name brand_name,p.method payment_method FROM bookings b JOIN cars c ON c.id=b.car_id JOIN brands br ON br.id=c.brand_id LEFT JOIN payments p ON p.booking_id=b.id WHERE b.id=? AND b.user_id=? ORDER BY p.id DESC LIMIT 1');
$query->execute([$bookingId,current_user()['id']]);
$booking=$query->fetch();
if(!$booking){http_response_code(404);?>
<section class="page-hero"><div class="container"><h1>Booking not found.</h1><a class="btn-gold" href="<?=e(url('index.php?page=dashboard'))?>">My Bookings</a></div></section>
<?php return;}
?>
<section class="page-hero"><div class="container"><div class="eyebrow">BOOKING REQUEST RECEIVED</div><h1>Your drive is <em>in review.</em></h1><p>Booking #V<?=e(str_pad((string)$bookingId,6,'0',STR_PAD_LEFT))?> is saved. Payment is simulated; the administrator must approve your booking.</p><div class="hero-actions"><a class="btn-gold" href="<?=e(url('api/invoice.php?id='.$bookingId))?>" target="_blank" rel="noopener"><i class="fa-solid fa-print"></i> Print invoice</a><a class="btn-outline-light" href="<?=e(url('index.php?page=dashboard'))?>">My Bookings</a></div></div></section>
<section class="section pt-0"><div class="container"><article class="form-card success-booking"><h2><?=e($booking['brand_name'].' '.$booking['model'])?></h2><div class="detail-specs"><span>Pick-up</span><strong><?=e($booking['pickup_date'])?></strong><span>Return</span><strong><?=e($booking['return_date'])?></strong><span>Duration</span><strong><?=e($booking['days'])?> days</strong><span>Total</span><strong><?=money($booking['total_amount'],2)?></strong><span>Status</span><strong class="badge-status"><?=e(ucfirst($booking['status']))?></strong><span>Payment</span><strong><?=e(strtoupper($booking['payment_method']??'simulated'))?> · simulated</strong></div></article></div></section>
