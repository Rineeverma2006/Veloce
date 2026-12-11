<?php
require_once __DIR__.'/../includes/session.php';
require_once __DIR__.'/../includes/functions.php';
require_admin_permission('verification.review');
$back=function(string $status='all'):never{header('Location: verifications.php?status='.rawurlencode($status));exit;};
if($_SERVER['REQUEST_METHOD']!=='POST')$back();
verify_csrf();
$id=(int)($_POST['id']??0);
$decision=(string)($_POST['decision']??'');
$remarks=trim((string)($_POST['remarks']??''));
if(!$id||!in_array($decision,['approved','rejected'],true)||($decision==='rejected'&&strlen($remarks)<5)){
    $_SESSION['admin_notice']='Choose a decision and include a short reason when rejecting.';
    $back();
}
$query=db()->prepare('SELECT id,user_id,licence_expiry,government_id_type,government_id_hash,licence_front_path,licence_back_path,government_id_path,status FROM driver_verifications WHERE id=?');
$query->execute([$id]);
$record=$query->fetch();
if(!$record||$record['status']!=='pending'){
    $_SESSION['admin_notice']='This application was already reviewed or removed.';
    $back();
}
if($decision==='approved'&&$record['licence_expiry']<=date('Y-m-d')){
    $_SESSION['admin_notice']='This driving licence has expired and cannot be approved.';
    $back();
}
if($decision==='approved'&&(!$record['government_id_type']||!$record['government_id_hash']||!$record['licence_front_path']||!$record['licence_back_path']||!$record['government_id_path'])){
    $_SESSION['admin_notice']='This application is missing required licence or identity documents and cannot be approved.';
    $back();
}
$pdo=db();
$pdo->beginTransaction();
$update=$pdo->prepare("UPDATE driver_verifications SET status=?,reviewer_admin_id=?,reviewer_remarks=?,reviewed_at=UTC_TIMESTAMP() WHERE id=? AND status='pending'");
$update->execute([$decision,(int)$_SESSION['admin']['id'],$remarks?:null,$id]);
$pdo->commit();
audit_event('verification.driver_'.$decision,'driver_verification',$id,['remarks'=>$remarks]);
$_SESSION['admin_notice']='Licence application '.($decision==='approved'?'approved':'rejected').'.';
$back();
