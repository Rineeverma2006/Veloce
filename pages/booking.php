<?php
$carId=(int)($_GET['car_id']??0);
$carQuery=db()->prepare("SELECT c.*,b.name brand_name,ca.name category_name FROM cars c JOIN brands b ON b.id=c.brand_id JOIN categories ca ON ca.id=c.category_id WHERE c.id=? AND c.status='available'");
$carQuery->execute([$carId]);
$car=$carQuery->fetch();
$start=trim((string)($_GET['start_at']??''));
$end=trim((string)($_GET['end_at']??''));
if($start==='')$start=date('Y-m-d\\TH:i',strtotime('+1 day 10:00'));
if($end==='')$end=date('Y-m-d\\TH:i',strtotime('+4 day 10:00'));
$verified=false;
if(current_user()){
    $verificationQuery=db()->prepare("SELECT status,licence_expiry FROM driver_verifications WHERE user_id=? ORDER BY id DESC LIMIT 1");
    $verificationQuery->execute([current_user()['id']]);
    $verification=$verificationQuery->fetch();
    $verified=$verification&&$verification['status']==='approved'&&$verification['licence_expiry']>=(substr($end,0,10));
}
$notice=(string)($_SESSION['booking_error']??'');
unset($_SESSION['booking_error']);
if(!current_user())$_SESSION['after_login']='index.php?page=booking&car_id='.$carId.'&start_at='.urlencode($start).'&end_at='.urlencode($end);
if(!$car){http_response_code(404);?>
<section class="page-hero"><div class="container"><h1>Choose a car first.</h1><a class="btn-gold" href="<?=e(url('index.php?page=fleet'))?>">Browse cars</a></div></section>
<?php return;}
?>
<section class="page-hero"><div class="container"><div class="eyebrow">BOOK YOUR CAR</div><h1>Review the <em>details.</em></h1><p><?=e($car['brand_name'].' '.$car['model'])?> · <?=money($car['daily_rate'])?> per day</p></div></section>
<section class="section pt-0"><div class="container booking-layout">
<div>
<?php if($notice):?><div class="alert" role="alert"><?=e($notice)?></div><?php endif?>
<?php if(!current_user()):?><div class="verification-banner"><div><strong>Login to continue</strong><p>Your dates and car will be kept for checkout.</p></div><div><a class="btn-gold" href="<?=e(url('index.php?page=login'))?>">Login</a> <a class="text-link ms-2" href="<?=e(url('index.php?page=register'))?>">Sign up</a></div></div>
<?php elseif(!$verified):?><div class="verification-banner"><div><strong>Verification needed before booking</strong><p>Confirm your phone and get admin approval for your driving licence before you reserve.</p></div><a class="btn-gold" href="<?=e(url('index.php?page=verification'))?>">Verify now <i class="fa-solid fa-arrow-right"></i></a></div><?php endif?>
<form class="form-card booking-form" id="booking-form" data-quote-url="<?=e(url('api/quote.php'))?>" data-create-url="<?=e(url('api/booking-create.php'))?>" data-availability-url="<?=e(url('api/availability.php'))?>">
<input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="car_id" value="<?=e($carId)?>">
<h2><?=e($car['brand_name'].' '.$car['model'])?></h2>
<div class="booking-fields"><label>Pick-up date<input id="booking-pickup" name="start_at" type="datetime-local" min="<?=e(date('Y-m-d\\TH:i'))?>" value="<?=e($start)?>" required></label><label>Return date<input id="booking-return" name="end_at" type="datetime-local" min="<?=e(date('Y-m-d\\TH:i',strtotime('+1 hour')) )?>" value="<?=e($end)?>" required></label><label class="booking-location">Pick-up / return location<input name="pickup_location" maxlength="190" value="<?=e($_GET['pickup_area']??'')?>" required placeholder="Area, landmark or address"></label><label>Coupon code <span class="optional-label">optional</span><input id="coupon-code" name="coupon_code" autocomplete="off" placeholder="WELCOME10"></label><label>Simulated payment method<select name="payment_method"><option value="upi">UPI</option><option value="card">Card</option><option value="cash">Cash at pick-up</option></select></label></div>
<p class="availability-message" id="availability-message" aria-live="polite">Availability is checked when you confirm.</p>
<div class="alert d-none" id="booking-message" role="status"></div>
<?php if($verified):?><button class="btn-gold mt-3" type="submit">Confirm &amp; pay (simulated) <i class="fa-solid fa-arrow-right"></i></button><?php endif?>
<p class="detail-copy mt-3">No real payment is collected. Booking availability is rechecked in a database transaction before confirmation.</p>
</form>
</div>
<aside class="detail-panel booking-summary"><div class="eyebrow">PRICE BREAKDOWN</div><h2>Your estimate</h2>
<div class="quote-lines"><div><span id="quote-daily">Daily rent × days</span><span id="quote-base">—</span></div><div><span>Coupon discount</span><span id="quote-discount">—</span></div><div><span>GST (18%)</span><span id="quote-tax">—</span></div><div><span>Refundable deposit</span><span id="quote-deposit">—</span></div><div class="booking-total"><strong>Total</strong><strong id="quote-total">—</strong></div></div>
<p class="detail-copy" id="quote-status" aria-live="polite">Calculating price…</p>
</aside>
</div></section>
<script>
(()=>{
const form=document.getElementById('booking-form');
if(!form)return;
const pickup=document.getElementById('booking-pickup');
const returned=document.getElementById('booking-return');
const coupon=document.getElementById('coupon-code');
const message=document.getElementById('booking-message');
const availability=document.getElementById('availability-message');
const status=document.getElementById('quote-status');
const format=value=>'₹'+Number(value||0).toLocaleString('en-IN',{maximumFractionDigits:2});
let timer;
async function refresh(){
    const params=new URLSearchParams({car_id:form.elements.car_id.value,start_at:pickup.value,end_at:returned.value,coupon:coupon.value});
    try{
        const response=await fetch(form.dataset.quoteUrl+'?'+params);
        const quote=await response.json();
        if(!response.ok)throw new Error(quote.message||'Could not calculate this price.');
        document.getElementById('quote-daily').textContent=format(quote.daily_rate)+' × '+quote.days+' days';
        document.getElementById('quote-base').textContent=format(quote.base);
        document.getElementById('quote-discount').textContent='−'+format(quote.discount);
        document.getElementById('quote-tax').textContent=format(quote.tax);
        document.getElementById('quote-deposit').textContent=format(quote.deposit);
        document.getElementById('quote-total').textContent=format(quote.total);
        status.textContent=quote.coupon_message||'Price confirmed by the server.';
    }catch(error){status.textContent=error.message;document.getElementById('quote-total').textContent='—';}
    if(pickup.value&&returned.value){
        const check=new URLSearchParams({car_id:form.elements.car_id.value,start_at:pickup.value,end_at:returned.value});
        try{const response=await fetch(form.dataset.availabilityUrl+'?'+check);const data=await response.json();availability.textContent=data.message;availability.className='availability-message '+(data.available?'available':'unavailable');}catch(error){availability.textContent='Availability will be checked when you confirm.';}
    }
}
function schedule(){clearTimeout(timer);timer=setTimeout(refresh,200);}
[pickup,returned,coupon].forEach(input=>input.addEventListener('input',schedule));
form.addEventListener('submit',async event=>{
    event.preventDefault();message.classList.add('d-none');
    const button=form.querySelector('button[type="submit"]');button.disabled=true;
    try{
        const response=await fetch(form.dataset.createUrl,{method:'POST',body:new FormData(form),headers:{Accept:'application/json'}});
        const data=await response.json();
        if(!response.ok){if(data.redirect){location.href=data.redirect;return;}throw new Error(data.message||'Could not create this booking.');}
        location.href=data.redirect;
    }catch(error){message.textContent=error.message;message.classList.remove('d-none');}
    finally{button.disabled=false;}
});
refresh();
})();
</script>
