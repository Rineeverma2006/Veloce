<?php
// Car details stay public; sign-in is only needed when the visitor continues to booking.
$id=(int)($_GET['id']??$_GET['car_id']??0);
$q=db()->prepare("SELECT c.*,b.name AS brand_name,ca.name AS category_name FROM cars c JOIN brands b ON b.id=c.brand_id JOIN categories ca ON ca.id=c.category_id WHERE c.id=? AND c.status='available'");
$q->execute([$id]);
$car=$q->fetch();
if(!$car){http_response_code(404);?><section class="page-hero"><div class="container"><div class="eyebrow">VELOCE CARS</div><h1>This car is <em>unavailable.</em></h1><a class="btn-gold" href="<?=e(url('index.php?page=fleet'))?>">Browse cars</a></div></section><?php return;}
$start=date('Y-m-d\\TH:i',strtotime('+1 day 10:00'));
$end=date('Y-m-d\\TH:i',strtotime('+4 day 10:00'));
$pickupArea=trim((string)($_GET['pickup_area']??''));
if(!empty($_GET['start_at']))$start=(string)$_GET['start_at'];
if(!empty($_GET['end_at']))$end=(string)$_GET['end_at'];
$bookUrl=url('index.php?page=booking&car_id='.$id.'&start_at='.urlencode($start).'&end_at='.urlencode($end).($pickupArea!==''?'&pickup_area='.urlencode($pickupArea):''));
$image=car_image($car);
?>
<section class="page-hero car-detail-hero"><div class="container"><div class="eyebrow"><a href="<?=e(url('index.php?page=fleet'))?>">CARS</a> / <?=e(strtoupper($car['category_name']))?></div><h1><?=e($car['brand_name'])?> <em><?=e($car['model'])?></em></h1><p><?=e($car['tagline']?:'A comfortable car for the journeys ahead.')?></p></div></section>
<section class="section car-detail-section"><div class="container car-detail-layout">
<div class="car-detail-main"><div class="car-gallery"><img class="detail-main-image" src="<?=e($image)?>" alt="<?=e($car['brand_name'].' '.$car['model'])?>"><span class="car-gallery-tag"><?=e($car['category_name'])?> · <?=e($car['year'])?></span></div>
<div class="car-spec-grid"><div><i class="fa-solid fa-gears"></i><span>GEARBOX</span><strong><?=e($car['transmission'])?></strong></div><div><i class="fa-solid fa-gas-pump"></i><span>FUEL</span><strong><?=e($car['fuel_type'])?></strong></div><div><i class="fa-solid fa-user-group"></i><span>SEATS</span><strong><?=e($car['seats'])?></strong></div><div><i class="fa-solid fa-suitcase"></i><span>LUGGAGE</span><strong><?=e($car['luggage'])?> bags</strong></div><div><i class="fa-solid fa-calendar"></i><span>YEAR</span><strong><?=e($car['year'])?></strong></div><div><i class="fa-solid fa-shield-halved"></i><span>DEPOSIT</span><strong><?=money($car['security_deposit'])?></strong></div></div>
<article class="detail-description"><div class="eyebrow">ABOUT THIS CAR</div><h2>Ready for <em>your route.</em></h2><p><?=e($car['description']?:'Choose your dates to check availability and see the full price before you confirm.')?></p></article></div>
<aside class="car-book-panel"><div class="eyebrow">RESERVE THIS CAR</div><h2><?=e($car['brand_name'].' '.$car['model'])?></h2><div class="car-book-price"><strong><?=money($car['daily_rate'])?></strong><span>per day</span></div>
<label>Pick-up date<input id="car-pickup" type="datetime-local" min="<?=e(date('Y-m-d\\TH:i'))?>" value="<?=e($start)?>"></label>
<label>Return date<input id="car-return" type="datetime-local" min="<?=e(date('Y-m-d\\TH:i',strtotime('+1 hour')) )?>" value="<?=e($end)?>"></label>
<label>Pick-up area<input id="car-pickup-area" type="text" value="<?=e($pickupArea)?>" placeholder="City or neighbourhood"></label>
<button class="btn-outline-light w-100 car-check-btn" type="button" id="check-car-availability">Check availability</button>
<p class="availability-message" id="car-availability-message" aria-live="polite">Select your dates, then check availability.</p>
<a id="car-book-link" class="btn-gold w-100 car-book-link" href="<?=e($bookUrl)?>">Continue to booking <i class="fa-solid fa-arrow-right"></i></a>
<p class="detail-copy car-book-note">No payment is collected until you confirm. This demo uses simulated payments.</p>
</aside>
</div></section>
<script>
(()=>{const pickup=document.getElementById('car-pickup'),returned=document.getElementById('car-return'),area=document.getElementById('car-pickup-area'),link=document.getElementById('car-book-link'),message=document.getElementById('car-availability-message'),button=document.getElementById('check-car-availability');if(!pickup||!returned||!link||!button)return;const base=<?=json_encode(url('index.php?page=booking&car_id='.$id))?>;function sync(){const query=new URLSearchParams({start_at:pickup.value,end_at:returned.value});if(area.value.trim())query.set('pickup_area',area.value.trim());link.href=base+'&'+query.toString();message.textContent='Select your dates, then check availability.';message.className='availability-message';link.classList.remove('disabled');link.removeAttribute('aria-disabled')}[pickup,returned,area].forEach(input=>input.addEventListener('input',sync));sync();button.addEventListener('click',async()=>{const params=new URLSearchParams({car_id:<?=json_encode((string)$id)?>,start_at:pickup.value,end_at:returned.value});message.textContent='Checking dates…';button.disabled=true;try{const response=await fetch(<?=json_encode(url('api/availability.php'))?>+'?'+params),data=await response.json();message.textContent=data.message;message.className='availability-message '+(data.available?'available':'unavailable');link.classList.toggle('disabled',!data.available);link.setAttribute('aria-disabled',String(!data.available))}catch(error){message.textContent='Availability could not be checked. Try again.';message.className='availability-message unavailable'}finally{button.disabled=false}})})();
</script>
