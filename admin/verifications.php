<?php
require_once __DIR__.'/../includes/session.php';
require_once __DIR__.'/../includes/functions.php';
require_admin_permission('verification.read');
$status=in_array($_GET['status']??'pending',['pending','approved','rejected','expired','all'],true)?(string)($_GET['status']??'pending'):'pending';
$sql='SELECT v.*,u.name,u.email,u.phone FROM driver_verifications v JOIN users u ON u.id=v.user_id';
$params=[];
if($status!=='all'){$sql.=' WHERE v.status=?';$params[]=$status;}
$sql.=' ORDER BY v.submitted_at DESC LIMIT 100';
$query=db()->prepare($sql);
$query->execute($params);
$records=$query->fetchAll();
$notice=(string)($_SESSION['admin_notice']??'');
unset($_SESSION['admin_notice']);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Driver verification · VELOCE</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/enhancements.css"></head>
<body class="admin-body"><nav class="admin-nav"><a class="navbar-brand" href="dashboard.php"><span class="brand-mark">V</span><span>VELOCE<small>ADMIN</small></span></a><a href="dashboard.php">Back to dashboard</a></nav>
<main class="admin-wrap"><div class="eyebrow">RENTER ACCOUNTS</div><h1>Renter document review</h1>
<?php if($notice):?><p class="success-note" role="status"><?=e($notice)?></p><?php endif?>
<form method="get" class="filter-panel admin-filter"><label>Status<select name="status"><?php foreach(['pending','approved','rejected','expired','all'] as $option):?><option value="<?=e($option)?>" <?=$status===$option?'selected':''?>><?=e(ucfirst($option))?></option><?php endforeach?></select></label><button class="btn-small">Filter queue</button></form>
<?php if(!$records):?><div class="form-card mt-4">No renter applications match the selected status. Choose “All” to see approved and rejected applications too.</div><?php endif?>
<div class="table-scroll"><table class="admin-table"><thead><tr><th>Applicant</th><th>Licence</th><th>Identity</th><th>Documents</th><th>Review</th></tr></thead><tbody>
<?php foreach($records as $record):?><tr><td><strong><?=e($record['name'])?></strong><br><?=e($record['email'])?><br><?=e($record['phone']??'')?></td><td><?=e($record['licence_number'])?><br><small>Expires <?=e($record['licence_expiry'])?></small></td><td><?=e(ucwords(str_replace('_',' ',$record['government_id_type']??'ID')))?><br><small>Ending <?=e($record['government_id_last4']??'----')?></small></td><td><details class="admin-document-details"><summary class="btn-small">View documents</summary><div class="admin-document-links">
<a target="_blank" rel="noopener" href="../api/private-document.php?kind=driver&amp;id=<?=e($record['id'])?>&amp;field=licence_front_path">Licence front</a>
<a target="_blank" rel="noopener" href="../api/private-document.php?kind=driver&amp;id=<?=e($record['id'])?>&amp;field=licence_back_path">Licence back</a>
<a target="_blank" rel="noopener" href="../api/private-document.php?kind=driver&amp;id=<?=e($record['id'])?>&amp;field=government_id_path"><?=e(ucwords(str_replace('_',' ',$record['government_id_type']??'Identity')))?></a>
</div></details></td><td><span class="badge-status"><?=e(ucfirst($record['status']))?></span>
<?php if($record['status']==='pending'):?><form action="verification-review.php" method="post" class="admin-review-form"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="id" value="<?=e($record['id'])?>"><label>Reviewer note<input name="remarks" maxlength="1000" value="<?=e($record['reviewer_remarks']??'')?>"></label><button class="btn-small" name="decision" value="approved">Approve</button><button class="btn-small" name="decision" value="rejected">Reject</button></form><?php elseif($record['reviewer_remarks']):?><small><?=e($record['reviewer_remarks'])?></small><?php endif?></td></tr><?php endforeach?>
</tbody></table></div>
</main></body></html>
