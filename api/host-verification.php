<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';require_once __DIR__.'/../includes/functions.php';require_once __DIR__.'/../includes/private_uploads.php';require_once __DIR__.'/../includes/mailer.php';
require_role('host');if($_SERVER['REQUEST_METHOD']!=='POST')go('index.php?page=host-verification');verify_csrf();
$uid=(int)current_user()['id'];$name=trim((string)($_POST['display_name']??''));$idType=(string)($_POST['government_id_type']??'');
$idNumber=strtoupper(preg_replace('/[^A-Z0-9]/','',(string)($_POST['government_id_number']??'')));$pan=strtoupper(preg_replace('/[^A-Z0-9]/','',(string)($_POST['pan_number']??'')));
$account=preg_replace('/\s+/','',(string)($_POST['bank_account']??''));$ifsc=strtoupper(preg_replace('/\s+/','',(string)($_POST['bank_ifsc']??'')));
$fail=function(string $message):never{$_SESSION['verification_flash']=$message;go('index.php?page=host-verification');};
if(strlen($name)<2||!in_array($idType,['aadhaar','passport','voter_id'],true)||strlen($idNumber)<6||strlen($idNumber)>24)$fail('Enter a display name and valid supported government ID.');
if(!preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/',$pan))$fail('Enter a valid 10-character PAN number.');
if(!preg_match('/^[0-9]{9,18}$/',$account)||!preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/',$ifsc))$fail('Check the bank account number and IFSC code.');
$pepper=getenv('KYC_PEPPER')?:throw new RuntimeException('KYC_PEPPER must be configured.');$idHash=hash_hmac('sha256',$idType.':'.$idNumber,$pepper);$panHash=hash_hmac('sha256',$pan,$pepper);
$hostQ=db()->prepare('SELECT id,status FROM hosts WHERE user_id=?');$hostQ->execute([$uid]);$host=$hostQ->fetch();if(!$host){$fail('Host profile is missing. Create a host account first.');}
$dupe=db()->prepare('SELECT host_id FROM host_kyc WHERE (government_id_hash=? OR pan_hash=?) AND host_id<>? LIMIT 1');$dupe->execute([$idHash,$panHash,$host['id']]);if($dupe->fetch())$fail('Those identity details are already linked to another host. Contact support if needed.');
try{
    $appKey=getenv('APP_KEY')?:throw new RuntimeException('APP_KEY must be configured.');$key=hash('sha256',$appKey,true);$iv=random_bytes(12);$tag='';$cipher=openssl_encrypt($account,'aes-256-gcm',$key,OPENSSL_RAW_DATA,$iv,$tag);if($cipher===false)throw new RuntimeException('Bank details could not be encrypted.');$encrypted=base64_encode($iv.$tag.$cipher);
    $paths=[];foreach(['government_id'=>'government ID','pan'=>'PAN','address_proof'=>'address proof','selfie'=>'selfie'] as $field=>$label)$paths[$field]=store_private_image($_FILES[$field]??[],'host-verification',(int)$host['id']);
    db()->prepare('UPDATE hosts SET display_name=?,status=\'pending\' WHERE id=?')->execute([$name,$host['id']]);
    $existing=db()->prepare('SELECT id FROM host_kyc WHERE host_id=?');$existing->execute([$host['id']]);$kycId=$existing->fetchColumn();
    if($kycId){$q=db()->prepare("UPDATE host_kyc SET government_id_type=?,government_id_hash=?,pan_hash=?,government_id_path=?,pan_path=?,address_proof_path=?,selfie_path=?,bank_account_encrypted=?,bank_ifsc=?,status='pending',remarks=NULL,reviewer_admin_id=NULL,reviewed_at=NULL,submitted_at=UTC_TIMESTAMP() WHERE host_id=?");$q->execute([$idType,$idHash,$panHash,$paths['government_id'],$paths['pan'],$paths['address_proof'],$paths['selfie'],$encrypted,$ifsc,$host['id']]);$kycId=(int)$kycId;}
    else{$q=db()->prepare("INSERT INTO host_kyc(host_id,government_id_type,government_id_hash,pan_hash,government_id_path,pan_path,address_proof_path,selfie_path,bank_account_encrypted,bank_ifsc,status) VALUES(?,?,?,?,?,?,?,?,?,?,'pending')");$q->execute([$host['id'],$idType,$idHash,$panHash,$paths['government_id'],$paths['pan'],$paths['address_proof'],$paths['selfie'],$encrypted,$ifsc]);$kycId=(int)db()->lastInsertId();}
    audit_event('verification.host_submitted','host_kyc',$kycId);queue_user_email($uid,'Host verification submitted · VELOCE','notice',['heading'=>'Host verification submitted','message'=>'Your host identity details are in the manual review queue.']);$_SESSION['verification_flash']='Submitted for verification. Your host documents are waiting for manual review.';go('index.php?page=host-verification');
}catch(Throwable $e){error_log('Host KYC error: '.$e->getMessage());$fail($e instanceof RuntimeException?$e->getMessage():'Could not securely save host documents.');}
