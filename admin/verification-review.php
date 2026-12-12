<?php
require_once __DIR__.'/../includes/session.php';require_once __DIR__.'/../includes/functions.php';require_once __DIR__.'/../includes/mailer.php';require_admin_permission('verification.review');
if($_SERVER['REQUEST_METHOD']!=='POST')go('admin/verifications.php');verify_csrf();
$kind=($_POST['kind']??'driver')==='host'?'host':'driver';$id=(int)($_POST['id']??0);$decision=(string)($_POST['decision']??'');$remarks=trim((string)($_POST['remarks']??''));
$return='admin/verifications.php?kind='.$kind;
if(!$id||!in_array($decision,['approved','rejected'],true)||($decision==='rejected'&&strlen($remarks)<5)){$_SESSION['admin_notice']='Choose a decision and include a short reason when rejecting.';go($return);}
if($kind==='driver'){$q=db()->prepare('SELECT id,user_id,date_of_birth,licence_expiry,status FROM driver_verifications WHERE id=?');$q->execute([$id]);$record=$q->fetch();}
else{$q=db()->prepare('SELECT k.id,h.user_id,k.status FROM host_kyc k JOIN hosts h ON h.id=k.host_id WHERE k.id=?');$q->execute([$id]);$record=$q->fetch();}
if(!$record||!in_array((string)$record['status'],['pending','submitted','under_review'],true)){$_SESSION['admin_notice']='This application was already reviewed or removed.';go($return);}
if($kind==='driver'&&$decision==='approved'){$age=(new DateTimeImmutable($record['date_of_birth']))->diff(new DateTimeImmutable('today'))->y;if($age<MIN_DRIVER_AGE||$record['licence_expiry']<=date('Y-m-d')){$_SESSION['admin_notice']='This driver does not meet the minimum age or current licence-validity checks.';go($return);}}
$pdo=db();$pdo->beginTransaction();
if($kind==='driver')$update=$pdo->prepare("UPDATE driver_verifications SET status=?,reviewer_admin_id=?,reviewer_remarks=?,reviewed_at=UTC_TIMESTAMP() WHERE id=? AND status IN ('pending','submitted','under_review')");
else $update=$pdo->prepare("UPDATE host_kyc SET status=?,reviewer_admin_id=?,remarks=?,reviewed_at=UTC_TIMESTAMP() WHERE id=? AND status IN ('pending','submitted','under_review')");
$update->execute([$decision,(int)$_SESSION['admin']['id'],$remarks?:null,$id]);
if($update->rowCount()!==1){$pdo->rollBack();$_SESSION['admin_notice']='The application changed before this decision saved. Refresh the queue and try again.';go($return);}
if($kind==='host')$pdo->prepare('UPDATE hosts SET status=?,approved_by=?,approved_at=IF(?=\'approved\',UTC_TIMESTAMP(),NULL) WHERE id=(SELECT host_id FROM host_kyc WHERE id=?)')->execute([$decision,(int)$_SESSION['admin']['id'],$decision,$id]);
$label=$kind==='driver'?'Driver':'Host';$pdo->prepare('INSERT INTO notifications(user_id,type,title,body,action_url) VALUES(?,?,?,?,?)')->execute([$record['user_id'],$kind.'_verification',$label.' verification '.ucfirst($decision),$decision==='approved'?'Your '.$kind.' documents have been approved.':'Your '.$kind.' documents need an update: '.$remarks,'index.php?page=verification']);
$pdo->commit();audit_event('verification.'.$kind.'_'.$decision,$kind.'_verification',$id,['remarks'=>$remarks]);queue_user_email((int)$record['user_id'],$label.' verification '.ucfirst($decision).' · VELOCE','notice',['heading'=>$label.' verification '.ucfirst($decision),'message'=>$decision==='approved'?'Your '.$kind.' documents have been approved.':'Your '.$kind.' documents need an update: '.$remarks]);$_SESSION['admin_notice']=$label.' application '.$decision.'.';go($return.'&status='.$decision);
