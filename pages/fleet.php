<?php
$categories=db()->query('SELECT name FROM categories ORDER BY name')->fetchAll();
$startValue=trim((string)($_GET['start_at']??''));
$endValue=trim((string)($_GET['end_at']??''));
?>
<section class="page-hero"><div class="container"><div class="eyebrow">VELOCE FLEET</div><h1>Choose your <em>next car.</em></h1><p>Filter the fleet, compare daily rates, and check your dates.</p></div></section>
<section class="section pt-0"><div class="container">
<div class="fleet-search-bar core-fleet-dates">
<label>Pick-up area<input id="filter-pickup-area" type="search" value="<?=e($_GET['pickup_area']??'')?>" placeholder="City or neighbourhood"></label>
<label>Pick-up date<input id="filter-start-at" type="datetime-local" value="<?=e($startValue)?>"></label>
<label>Return date<input id="filter-end-at" type="datetime-local" value="<?=e($endValue)?>"></label>
</div>
<p class="search-note">Pickup area is included with your booking request; availability is checked for your selected dates.</p>
<div class="fleet-layout"><aside class="filter-panel core-filter-panel"><h2>Filter cars</h2>
<label>Search<input id="filter-search" type="search" value="<?=e($_GET['q']??'')?>" placeholder="Make or model"></label>
<label>Car type<select id="filter-type"><option value="">All types</option><?php foreach($categories as $category):?><option value="<?=e($category['name'])?>" <?=($_GET['type']??'')===$category['name']?'selected':''?>><?=e($category['name'])?></option><?php endforeach?></select></label>
<label>Gearbox<select id="filter-transmission"><option value="">Any gearbox</option><option value="Automatic">Automatic</option><option value="Manual">Manual</option></select></label>
<label>Fuel<select id="filter-fuel"><option value="">Any fuel</option><option>Petrol</option><option>Diesel</option><option>Electric</option><option>Hybrid</option></select></label>
<label>Maximum daily price <span id="price-value">₹1,00,000</span><input id="filter-price" type="range" min="500" max="100000" step="500" value="100000"></label>
</aside>
<div class="fleet-results"><div class="fleet-toolbar"><span id="result-count" aria-live="polite">Loading cars…</span>
<label class="fleet-sort">Sort<select id="filter-sort"><option value="price_asc">Price: low to high</option><option value="price_desc">Price: high to low</option><option value="name">Name</option><option value="featured">Recommended</option></select></label></div>
<div class="fleet-grid" id="fleet-grid" data-api="<?=e(url('api/cars.php'))?>"><div class="skeleton"></div></div></div></div>
</div></section>
<style>.fleet-search-bar{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:1rem;padding:1rem;margin-bottom:1.25rem;background:#ffffff07;border:1px solid #ffffff18;border-radius:18px}.fleet-search-bar label{margin:0}.filter-panel{padding:1.5rem 1rem;background:#ffffff07;border:1px solid #ffffff18;border-radius:18px}.filter-panel h2{font-size:1.25rem;margin-bottom:1rem}.filter-check{display:flex;align-items:center;gap:.65rem}.filter-check input{width:auto}.car-host-line{display:flex;justify-content:space-between;gap:.5rem;color:#aeb6c0;font-size:.78rem;margin:.7rem 0}.car-rating{color:#ead09b}.car-location{color:#aeb6c0}@media(max-width:850px){.fleet-search-bar{grid-template-columns:1fr 1fr}}@media(max-width:480px){.fleet-search-bar{grid-template-columns:1fr}}</style>
