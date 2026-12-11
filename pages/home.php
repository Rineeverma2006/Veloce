<?php
$cars=db()->query("SELECT c.*,b.name brand_name,ca.name category_name FROM cars c JOIN brands b ON b.id=c.brand_id JOIN categories ca ON ca.id=c.category_id WHERE c.status='available' AND b.name NOT IN('Mercedes-Benz','BMW') ORDER BY CASE WHEN c.model LIKE '%Innova%' THEN 0 WHEN c.model LIKE '%Ertiga%' THEN 1 ELSE 2 END,c.featured DESC,c.daily_rate,c.id LIMIT 6")->fetchAll();
$categories=db()->query('SELECT name FROM categories ORDER BY name')->fetchAll();
$startDefault=date('Y-m-d\\TH:i',strtotime('+1 day 10:00'));
$endDefault=date('Y-m-d\\TH:i',strtotime('+4 day 10:00'));
?>
<section class="hero home-hero">
<div class="hero-photo"></div><div class="hero-beam"></div>
<div class="container hero-content">
<div class="eyebrow"><span></span> SIMPLE RENTALS. GOOD JOURNEYS.</div>
<h1>Take the road<br><em>that feels right.</em></h1>
<p>Choose a car, set your dates, and get moving with clear pricing.</p>
<div class="hero-actions">
<a class="btn-gold" href="<?=e(url('index.php?page=login'))?>">Login <i class="fa-solid fa-arrow-right"></i></a>
<a class="btn-outline-light" href="<?=e(url('index.php?page=register'))?>">Sign Up</a>
</div>
</div>
</section>
<section class="search-dock container home-search" aria-label="Search cars">
<form action="<?=e(url('index.php'))?>" method="get">
<input type="hidden" name="page" value="fleet">
<div class="search-field"><label for="home-pickup-area">Pick-up area</label><input id="home-pickup-area" name="pickup_area" placeholder="City or neighbourhood" autocomplete="address-level2"></div>
<div class="search-field"><label for="home-start">Pick-up date</label><input id="home-start" type="datetime-local" name="start_at" min="<?=e(date('Y-m-d\\TH:i'))?>" value="<?=e($startDefault)?>" required></div>
<div class="search-field"><label for="home-end">Return date</label><input id="home-end" type="datetime-local" name="end_at" min="<?=e(date('Y-m-d\\TH:i',strtotime('+1 hour')) )?>" value="<?=e($endDefault)?>" required></div>
<div class="search-field"><label for="home-type">Car type</label><select id="home-type" name="type"><option value="">All types</option><?php foreach($categories as $category):?><option value="<?=e($category['name'])?>"><?=e($category['name'])?></option><?php endforeach?></select></div>
<button class="btn-gold search-submit" type="submit">Search Cars <i class="fa-solid fa-arrow-right"></i></button>
</form>
<p class="search-note">Your pickup area carries through to checkout. Car availability is checked against your dates.</p>
</section>
<nav class="container home-category-shortcuts" aria-label="Browse by car type">
<span>Browse by type</span>
<?php foreach($categories as $category):?><a href="<?=e(url('index.php?page=fleet&type='.urlencode($category['name'])))?>"><?=e($category['name'])?></a><?php endforeach?>
</nav>
<section class="section home-cars">
<div class="container">
<div class="section-head"><div><div class="eyebrow">THE AVAILABLE FLEET</div><h2>Find your <em>next drive.</em></h2></div><a class="text-link" href="<?=e(url('index.php?page=fleet'))?>">All cars <i class="fa-solid fa-arrow-right"></i></a></div>
<div class="fleet-grid home-car-grid">
<?php foreach($cars as $car):$bookUrl='index.php?page=booking&car_id='.(int)$car['id'].'&start_at='.urlencode($startDefault).'&end_at='.urlencode($endDefault);?>
<article class="car-card">
<a class="car-image" href="<?=e(url('index.php?page=car&id='.(int)$car['id']))?>"><img loading="lazy" src="<?=e(car_image($car))?>" alt="<?=e($car['brand_name'].' '.$car['model'])?>"><span class="car-category"><?=e($car['category_name'])?></span></a>
<div class="car-info"><div><small><?=e($car['brand_name'])?></small><h3><?=e($car['model'])?></h3></div></div>
<div class="car-meta"><span><?=e($car['transmission'])?></span><span><?=e($car['fuel_type'])?></span><span><?=e($car['seats'])?> seats</span></div>
<div class="car-price"><strong><?=money($car['daily_rate'])?></strong><span> / day</span><a href="<?=e(url($bookUrl))?>">Book <i class="fa-solid fa-arrow-right"></i></a></div>
</article>
<?php endforeach?>
</div>
</div>
</section>
<section class="section how-section" id="how-it-works">
<div class="container"><div class="center-head"><div class="eyebrow">THREE SIMPLE STEPS</div><h2>From sign-up to <em>set off.</em></h2></div>
<div class="steps-grid home-steps">
<article class="step-card"><span>01</span><i class="fa-solid fa-id-card"></i><h3>Sign up and verify</h3><p>Confirm your phone and submit your driving licence for admin review.</p></article>
<article class="step-card"><span>02</span><i class="fa-solid fa-car-side"></i><h3>Choose a car and dates</h3><p>Compare the fleet, select your dates, and review the full price.</p></article>
<article class="step-card"><span>03</span><i class="fa-solid fa-key"></i><h3>Book and drive</h3><p>Choose a simulated payment method, then find your booking and invoice.</p></article>
</div></div>
</section>
<section class="section verification-home">
<div class="container verification-home-inner"><div><div class="eyebrow">BEFORE YOUR FIRST BOOKING</div><h2>One quick <em>verification.</em></h2><p>Verify your email when you sign up, then submit your driving licence for admin review before confirming a booking.</p></div><a class="btn-gold" href="<?=e(url('index.php?page=verification'))?>">Start verification <i class="fa-solid fa-arrow-right"></i></a></div>
</section>
<section class="section contact-teaser home-contact">
<div class="container contact-grid"><div><div class="eyebrow">QUESTIONS ABOUT YOUR RENTAL?</div><h2>Talk to <em>VELOCE.</em></h2><p>Send the team a short message and we’ll help with the next step.</p></div><a class="btn-gold" href="<?=e(url('index.php?page=contact'))?>">Contact us <i class="fa-solid fa-arrow-right"></i></a></div>
</section>
