<?php
require_once __DIR__.'/../includes/session.php';
require_once __DIR__.'/../includes/functions.php';
require_admin();

if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $submissionId=(int)($_POST['submission_id']??0);
    $decision=(string)($_POST['decision']??'');
    $note=trim((string)($_POST['admin_note']??''));
    $pdo=db();
    $pdo->beginTransaction();
    try{
        $query=$pdo->prepare("SELECT * FROM host_car_submissions WHERE id=? AND status='pending' FOR UPDATE");
        $query->execute([$submissionId]);
        $submission=$query->fetch();
        if(!$submission||!in_array($decision,['approved','rejected'],true)||($decision==='rejected'&&strlen($note)<5)){
            throw new RuntimeException('Choose approve or reject. Add a short note when rejecting.');
        }
        $carId=null;
        if($decision==='approved'){
            foreach(['owner_id_path','rc_path','puc_path','insurance_path','owner_id_hash','registration_hash'] as $requiredField){
                if(empty($submission[$requiredField]))throw new RuntimeException('Cannot approve: one or more required host or vehicle documents are missing.');
            }
            if(empty($submission['puc_expiry'])||$submission['puc_expiry']<=date('Y-m-d')||empty($submission['insurance_expiry'])||$submission['insurance_expiry']<=date('Y-m-d'))throw new RuntimeException('Cannot approve: PUC and insurance must be valid beyond today.');
            $car=$pdo->prepare("INSERT INTO cars(brand_id,category_id,model,year,daily_rate,security_deposit,transmission,fuel_type,seats,tagline,description,image_url,status,featured) VALUES(?,?,?,?,?,?,?,?,?,?,?,?, 'available',0)");
            $car->execute([$submission['brand_id'],$submission['category_id'],$submission['model'],$submission['model_year'],$submission['daily_rate'],$submission['security_deposit'],$submission['transmission'],$submission['fuel_type'],$submission['seats'],'Host vehicle · '. $submission['pickup_area'],$submission['description'],$submission['image_url']]);
            $carId=(int)$pdo->lastInsertId();
            $pdo->prepare("UPDATE users SET role='host' WHERE id=?")->execute([$submission['user_id']]);
        }
        $update=$pdo->prepare('UPDATE host_car_submissions SET status=?,admin_note=?,approved_car_id=?,reviewed_at=UTC_TIMESTAMP() WHERE id=? AND status=\'pending\'');
        $update->execute([$decision,$note?:null,$carId,$submissionId]);
        $pdo->commit();
        audit_event('host.car_'.$decision,'host_car_submission',$submissionId,['car_id'=>$carId]);
        $_SESSION['admin_notice']=$decision==='approved'?'Host car approved and added to the fleet.':'Host car application rejected.';
    }catch(Throwable $exception){
        if($pdo->inTransaction())$pdo->rollBack();
        $_SESSION['admin_notice']=$exception instanceof RuntimeException?$exception->getMessage():'Could not review this host-car application. Check for duplicate make/model entries.';
    }
    header('Location: host-submissions.php');
    exit;
}
$status=in_array($_GET['status']??'pending',['pending','approved','rejected','all'],true)?(string)($_GET['status']??'pending'):'pending';
$sql='SELECT s.*,u.name owner_name,u.email owner_email,b.name brand_name,c.name category_name FROM host_car_submissions s JOIN users u ON u.id=s.user_id JOIN brands b ON b.id=s.brand_id JOIN categories c ON c.id=s.category_id';
$params=[];
if($status!=='all'){$sql.=' WHERE s.status=?';$params[]=$status;}
$sql.=' ORDER BY s.submitted_at DESC LIMIT 200';
$query=db()->prepare($sql);
$query->execute($params);
$submissions=$query->fetchAll();
$notice=(string)($_SESSION['admin_notice']??'');
unset($_SESSION['admin_notice']);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Host car review · VELOCE</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/enhancements.css"></head>
<body class="admin-body"><nav class="admin-nav"><a class="navbar-brand" href="dashboard.php"><span class="brand-mark">V</span><span>VELOCE<small>ADMIN</small></span></a><a href="dashboard.php">Back to dashboard</a></nav>
<main class="admin-wrap"><div class="eyebrow">PARTNER CARS</div><h1>Host car applications</h1>
<?php if($notice):?><p class="success-note" role="status"><?=e($notice)?></p><?php endif?>
<form method="get" class="filter-panel admin-filter"><label>Status<select name="status"><?php foreach(['pending','approved','rejected','all'] as $option):?><option value="<?=e($option)?>" <?=$status===$option?'selected':''?>><?=e(ucfirst($option))?></option><?php endforeach?></select></label><button class="btn-small">Filter</button></form>
<?php if(!$submissions):?><div class="form-card mt-4">No host-car applications in this queue.</div><?php endif?>
<?php foreach($submissions as $submission):?><article class="verification-card"><div class="section-head"><div><div class="eyebrow">APPLICATION #<?=e($submission['id'])?> · <?=e(strtoupper($submission['status']))?></div><h2><?=e($submission['brand_name'].' '.$submission['model'])?></h2><p><?=e($submission['owner_name'])?> · <?=e($submission['owner_email'])?></p></div><div><strong><?=money($submission['daily_rate'])?> / day</strong><br><span><?=e($submission['pickup_area'])?></span></div></div>
<div class="detail-specs"><span>Type / year</span><strong><?=e($submission['category_name'].' · '.$submission['model_year'])?></strong><span>Gearbox / fuel / seats</span><strong><?=e($submission['transmission'].' · '.$submission['fuel_type'].' · '.$submission['seats'])?></strong><span>Deposit</span><strong><?=money($submission['security_deposit'])?></strong><span>Host identity</span><strong><?=e(ucwords(str_replace('_',' ',$submission['owner_id_type'])))?> ending <?=e($submission['owner_id_last4'])?></strong><span>Registration</span><strong>Ending <?=e($submission['registration_last4'])?></strong><span>PUC expiry</span><strong><?=e($submission['puc_expiry'])?></strong><span>Insurance expiry</span><strong><?=e($submission['insurance_expiry'])?></strong></div>
<div class="host-documents-column"><strong>Documents</strong><details class="admin-document-details"><summary class="btn-small">View documents</summary><div class="admin-document-links">
<a target="_blank" rel="noopener" href="../api/private-document.php?kind=host_submission&amp;id=<?=e($submission['id'])?>&amp;field=owner_id_path">Host identity card</a>
<a target="_blank" rel="noopener" href="../api/private-document.php?kind=host_submission&amp;id=<?=e($submission['id'])?>&amp;field=rc_path">Registration certificate (RC)</a>
<a target="_blank" rel="noopener" href="../api/private-document.php?kind=host_submission&amp;id=<?=e($submission['id'])?>&amp;field=puc_path">PUC certificate</a>
<a target="_blank" rel="noopener" href="../api/private-document.php?kind=host_submission&amp;id=<?=e($submission['id'])?>&amp;field=insurance_path">Insurance document</a>
</div></details></div>
<?php if($submission['image_url']):?><img class="host-review-image" src="<?=e($submission['image_url'])?>" alt="<?=e($submission['brand_name'].' '.$submission['model'])?> host submission"><?php endif?>
<?php if($submission['description']):?><p><?=e($submission['description'])?></p><?php endif?>
<?php if($submission['admin_note']):?><p class="detail-copy">Review note: <?=e($submission['admin_note'])?></p><?php endif?>
<?php if($submission['status']==='pending'):?><form method="post" class="form-inline mt-3"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="submission_id" value="<?=e($submission['id'])?>"><label>Admin note<input name="admin_note" maxlength="1000" placeholder="Required when rejecting"></label><button class="btn-small" name="decision" value="approved">Approve and publish</button><button class="btn-small" name="decision" value="rejected">Reject</button></form><?php elseif($submission['approved_car_id']):?><a class="text-link" href="../index.php?page=car&amp;id=<?=e($submission['approved_car_id'])?>">View published car</a><?php endif?></article><?php endforeach?>
</main></body></html>
