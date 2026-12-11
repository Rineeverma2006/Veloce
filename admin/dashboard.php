<?php
require_once __DIR__.'/../includes/session.php';
require_once __DIR__.'/../includes/functions.php';
require_admin();
$pdo=db();
$tab=in_array($_GET['tab']??'overview',['overview','cars','users'],true)?(string)$_GET['tab']:'overview';
$totals=[
    'cars'=>(int)$pdo->query('SELECT COUNT(1) FROM cars')->fetchColumn(),
    'bookings'=>(int)$pdo->query('SELECT COUNT(1) FROM bookings')->fetchColumn(),
    'pending'=>(int)$pdo->query("SELECT COUNT(1) FROM bookings WHERE status='pending'")->fetchColumn(),
    'users'=>(int)$pdo->query('SELECT COUNT(1) FROM users')->fetchColumn(),
    'revenue'=>(float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM bookings WHERE status IN('confirmed','completed')")->fetchColumn(),
];
$monthly=$pdo->query("SELECT DATE_FORMAT(created_at,'%Y-%m') month_key,DATE_FORMAT(created_at,'%b') month_label,SUM(total_amount) revenue FROM bookings WHERE status IN('confirmed','completed') AND created_at>=DATE_SUB(CURDATE(),INTERVAL 6 MONTH) GROUP BY DATE_FORMAT(created_at,'%Y-%m') ORDER BY month_key")->fetchAll();
$maxRevenue=max(1.0,...array_map(static fn(array $row):float=>(float)$row['revenue'],$monthly?:[['revenue'=>1]]));
$cars=$pdo->query('SELECT c.id,c.model,c.daily_rate,c.status,c.image_url,b.name brand_name,ca.name category_name FROM cars c JOIN brands b ON b.id=c.brand_id JOIN categories ca ON ca.id=c.category_id ORDER BY b.name,c.model')->fetchAll();
$users=$pdo->query('SELECT id,name,email,phone,status,created_at FROM users ORDER BY created_at DESC LIMIT 200')->fetchAll();
$notice=(string)($_SESSION['admin_notice']??'');
unset($_SESSION['admin_notice']);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>VELOCE Admin</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/enhancements.css"><style>
.admin-wrap{max-width:1280px}.admin-core-nav{display:flex;flex-wrap:wrap;gap:12px;margin:20px 0 30px}.admin-core-nav a{padding:10px 14px;border:1px solid var(--line);color:var(--text)}.admin-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}.admin-summary article{padding:18px;border:1px solid var(--line);background:#ffffff08}.admin-summary strong{display:block;font:32px var(--serif)}.admin-summary span{font-size:16px}.admin-chart{display:grid;gap:12px;margin:18px 0 32px}.admin-chart-row{display:grid;grid-template-columns:70px minmax(100px,1fr) 120px;gap:12px;align-items:center}.admin-chart-track{height:18px;background:#ffffff12}.admin-chart-bar{height:100%;background:linear-gradient(90deg,#89929d,#e0e4e9)}.admin-table img{width:72px;height:48px;object-fit:cover}.admin-row-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.admin-user-status{display:flex;gap:12px;align-items:center}.admin-user-status form{margin:0}@media(max-width:700px){.admin-summary{grid-template-columns:repeat(2,minmax(0,1fr))}.admin-chart-row{grid-template-columns:55px minmax(60px,1fr) 95px}}
</style></head>
<body class="admin-body"><nav class="admin-nav"><a class="navbar-brand" href="dashboard.php"><span class="brand-mark">V</span><span>VELOCE<small>ADMIN</small></span></a><span><?=e($_SESSION['admin']['name'])?> · <a href="logout.php">Logout</a></span></nav>
<main class="admin-wrap">
<?php if($notice):?><p class="success-note" role="status"><?=e($notice)?></p><?php endif?>
<nav class="admin-core-nav" aria-label="Admin sections"><a href="dashboard.php">Overview</a><a href="dashboard.php?tab=cars">Cars</a><a href="bookings.php">Bookings</a><a href="host-submissions.php">Host car applications</a><a href="verifications.php">Verification review</a><a href="dashboard.php?tab=users">Users</a></nav>
<?php if($tab==='overview'):?>
<div class="eyebrow">CONTROL ROOM</div><h1>Overview</h1>
<div class="admin-summary"><?php foreach(['cars'=>'Cars','bookings'=>'Bookings','pending'=>'Pending bookings','users'=>'Users'] as $key=>$label):?><article><span><?=e($label)?></span><strong><?=e($totals[$key])?></strong></article><?php endforeach?></div>
<section class="admin-chart-section"><div class="section-head"><div><div class="eyebrow">CONFIRMED AND COMPLETED RENTALS</div><h2>Revenue by month</h2></div><strong><?=money($totals['revenue'])?></strong></div>
<div class="admin-chart" role="img" aria-label="Monthly revenue chart"><?php if(!$monthly):?><p>No confirmed revenue yet.</p><?php else:foreach($monthly as $month):$width=max(2,(int)round((float)$month['revenue']/$maxRevenue*100));?><div class="admin-chart-row"><span><?=e($month['month_label'])?></span><div class="admin-chart-track"><div class="admin-chart-bar" style="width:<?=$width?>%"></div></div><strong><?=money($month['revenue'])?></strong></div><?php endforeach;endif?></div></section>
<?php elseif($tab==='cars'):?>
<div class="section-head"><div><div class="eyebrow">FLEET</div><h1>Cars</h1></div><a class="btn-gold" href="car-edit.php">Add car <i class="fa-solid fa-plus"></i></a></div>
<div class="table-scroll"><table class="admin-table"><thead><tr><th>Photo</th><th>Car</th><th>Type</th><th>Daily rent</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($cars as $car):?><tr><td><img src="<?=e(car_image($car))?>" alt="<?=e($car['brand_name'].' '.$car['model'])?>"></td><td><?=e($car['brand_name'].' '.$car['model'])?></td><td><?=e($car['category_name'])?></td><td><?=money($car['daily_rate'])?></td><td><?=e(ucfirst($car['status']))?></td><td><div class="admin-row-actions"><a class="btn-small" href="car-edit.php?id=<?=e($car['id'])?>">Edit</a><form action="action.php" method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="car_status"><input type="hidden" name="id" value="<?=e($car['id'])?>"><button class="btn-small" type="submit"><?= $car['status']==='available'?'Pause':'Enable' ?></button></form></div></td></tr><?php endforeach?></tbody></table></div>
<?php else:?>
<div class="section-head"><div><div class="eyebrow">ACCOUNTS</div><h1>Users</h1></div></div>
<div class="table-scroll"><table class="admin-table"><thead><tr><th>Name</th><th>Email</th><th>Mobile</th><th>Joined</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach($users as $user):?><tr><td><?=e($user['name'])?></td><td><?=e($user['email'])?></td><td><?=e($user['phone']??'—')?></td><td><?=e($user['created_at'])?></td><td><?=e(ucfirst($user['status']))?></td><td><form action="action.php" method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="user_toggle"><input type="hidden" name="id" value="<?=e($user['id'])?>"><button class="btn-small" type="submit"><?= $user['status']==='active'?'Block':'Unblock' ?></button></form></td></tr><?php endforeach?></tbody></table></div>
<?php endif?>
</main></body></html>
