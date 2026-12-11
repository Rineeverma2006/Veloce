<?php
require_once __DIR__.'/../includes/session.php';
require_once __DIR__.'/../includes/functions.php';
require_admin();
$status=in_array($_GET['status']??'',['pending','confirmed','completed','cancelled','rejected'],true)?(string)$_GET['status']:'';
$search=trim((string)($_GET['q']??''));
$where=[];
$params=[];
if($status!==''){$where[]='b.status=?';$params[]=$status;}
if($search!==''){$where[]='(u.name LIKE ? OR u.email LIKE ? OR c.model LIKE ? OR br.name LIKE ?)';array_push($params,'%'.$search.'%','%'.$search.'%','%'.$search.'%','%'.$search.'%');}
$sql='SELECT b.id,b.pickup_date,b.return_date,b.total_amount,b.status,u.name,u.email,c.model,br.name brand FROM bookings b JOIN users u ON u.id=b.user_id JOIN cars c ON c.id=b.car_id JOIN brands br ON br.id=c.brand_id'.($where?' WHERE '.implode(' AND ',$where):'').' ORDER BY b.created_at DESC LIMIT 200';
$query=db()->prepare($sql);
$query->execute($params);
$bookings=$query->fetchAll();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Bookings · VELOCE</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/enhancements.css"></head>
<body class="admin-body"><nav class="admin-nav"><a class="navbar-brand" href="dashboard.php"><span class="brand-mark">V</span><span>VELOCE<small>ADMIN</small></span></a><a href="dashboard.php">Back to dashboard</a></nav>
<main class="admin-wrap"><div class="section-head"><div><div class="eyebrow">RESERVATIONS</div><h1>Manage bookings</h1></div></div>
<form method="get" class="filter-panel admin-filter"><label>Search customer or car<input name="q" value="<?=e($search)?>" placeholder="Name, email, make or model"></label><label>Status<select name="status"><option value="">All statuses</option><?php foreach(['pending','confirmed','completed','cancelled','rejected'] as $option):?><option value="<?=e($option)?>" <?=$status===$option?'selected':''?>><?=e(ucfirst($option))?></option><?php endforeach?></select></label><button class="btn-small">Filter</button></form>
<p class="detail-copy mt-3"><?=count($bookings)?> bookings</p>
<div class="table-scroll"><table class="admin-table"><thead><tr><th>ID</th><th>Customer</th><th>Car</th><th>Dates</th><th>Total</th><th>Status / action</th></tr></thead><tbody>
<?php foreach($bookings as $booking):?><tr><td>V<?=e(str_pad((string)$booking['id'],6,'0',STR_PAD_LEFT))?></td><td><?=e($booking['name'])?><br><small><?=e($booking['email'])?></small></td><td><?=e($booking['brand'].' '.$booking['model'])?></td><td><?=e($booking['pickup_date'])?> – <?=e($booking['return_date'])?></td><td><?=money($booking['total_amount'],2)?></td><td><span class="badge-status"><?=e(ucfirst($booking['status']))?></span>
<?php if($booking['status']==='pending'):?><div class="admin-row-actions"><form action="action.php" method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="booking_status"><input type="hidden" name="id" value="<?=e($booking['id'])?>"><button class="btn-small" name="status" value="confirmed">Approve</button></form><form action="action.php" method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="booking_status"><input type="hidden" name="id" value="<?=e($booking['id'])?>"><button class="btn-small" name="status" value="rejected">Reject</button></form></div><?php elseif($booking['status']==='confirmed'):?><form action="action.php" method="post" class="mt-2"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="booking_status"><input type="hidden" name="id" value="<?=e($booking['id'])?>"><button class="btn-small" name="status" value="completed">Mark completed</button></form><?php endif?></td></tr><?php endforeach?>
</tbody></table></div>
</main></body></html>
