<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';
require_once __DIR__.'/../includes/functions.php';
require_once __DIR__.'/../includes/private_uploads.php';
require_once __DIR__.'/../includes/verification_provider.php';

require_user();
if($_SERVER['REQUEST_METHOD']!=='POST')go('index.php?page=verification');verify_csrf();
$userId=(int)current_user()['id'];
$licence=strtoupper(preg_replace('/[^A-Z0-9]/','',(string)($_POST['licence_number']??'')));
$expiry=trim((string)($_POST['licence_expiry']??''));
$idType=(string)($_POST['government_id_type']??'');
$idNumber=strtoupper(preg_replace('/[^A-Z0-9]/','',(string)($_POST['government_id_number']??'')));
$fail=function(string $message):never{$_SESSION['verification_flash']=$message;go('index.php?page=verification');};
if(!preg_match('/^[A-Z]{2}[0-9]{2}[0-9]{4}[0-9]{7,8}$/',$licence))$fail('Enter a valid Indian driving licence number, for example MH1420110012345.');
try{$expiryDate=new DateTimeImmutable($expiry);}catch(Throwable){$fail('Enter a valid driving licence expiry date.');}
if($expiryDate<=new DateTimeImmutable('today'))$fail('Your driving licence must be valid on the day you submit verification.');
if(!in_array($idType,['aadhaar','passport','voter_id'],true))$fail('Choose Aadhaar, passport, or voter ID as your identity document.');
if(($idType==='aadhaar'&&!preg_match('/^[0-9]{12}$/',$idNumber))||($idType==='passport'&&!preg_match('/^[A-Z0-9]{6,12}$/',$idNumber))||($idType==='voter_id'&&!preg_match('/^[A-Z]{3}[0-9]{7}$/',$idNumber)))$fail('Enter an identity number in the selected document format.');
$pepper=getenv('KYC_PEPPER')?:'local-demo-kyc-hash-change-before-hosting';
$licenceHash=hash_hmac('sha256',$licence,$pepper);
$idHash=hash_hmac('sha256',$idType.':'.$idNumber,$pepper);
$duplicate=db()->prepare('SELECT user_id FROM driver_verifications WHERE (licence_number_hash=? OR government_id_hash=?) AND user_id<>? LIMIT 1');
$duplicate->execute([$licenceHash,$idHash,$userId]);
if($duplicate->fetch())$fail('That licence or identity document is already linked to another account. Contact the administrator if this is an error.');
try{
    $previousQuery=db()->prepare('SELECT id,status,government_id_hash,licence_back_path,government_id_path FROM driver_verifications WHERE user_id=? ORDER BY id DESC LIMIT 1');
    $previousQuery->execute([$userId]);
    $previous=$previousQuery->fetch();
    if($previous&&$previous['status']==='approved')$fail('Your driver verification is already approved.');
    if($previous&&$previous['status']==='pending'&&$previous['government_id_hash']&&$previous['licence_back_path']&&$previous['government_id_path'])$fail('Your application is already in the admin review queue.');
    $licenceFront=store_private_image($_FILES['licence_front']??[],'driver-verification',$userId);
    $licenceBack=store_private_image($_FILES['licence_back']??[],'driver-verification',$userId);
    $identityImage=store_private_image($_FILES['government_id']??[],'driver-verification',$userId);
    $pdo=db();
    if($previous){
        $save=$pdo->prepare("UPDATE driver_verifications SET licence_number=?,licence_number_hash=?,licence_expiry=?,government_id_type=?,government_id_hash=?,government_id_last4=?,licence_front_path=?,licence_back_path=?,government_id_path=?,status='pending',reviewer_admin_id=NULL,reviewer_remarks=NULL,reviewed_at=NULL,submitted_at=UTC_TIMESTAMP() WHERE id=? AND user_id=?");
        $save->execute([$licence,$licenceHash,$expiryDate->format('Y-m-d'),$idType,$idHash,substr($idNumber,-4),$licenceFront,$licenceBack,$identityImage,$previous['id'],$userId]);
        $verificationId=(int)$previous['id'];
    }else{
        $save=$pdo->prepare("INSERT INTO driver_verifications(user_id,licence_number,licence_number_hash,licence_expiry,government_id_type,government_id_hash,government_id_last4,licence_front_path,licence_back_path,government_id_path,status) VALUES(?,?,?,?,?,?,?,?,?,?,'pending')");
        $save->execute([$userId,$licence,$licenceHash,$expiryDate->format('Y-m-d'),$idType,$idHash,substr($idNumber,-4),$licenceFront,$licenceBack,$identityImage]);
        $verificationId=(int)$pdo->lastInsertId();
    }
    $screening=driver_verification_provider()->screen(['licence_number'=>$licence,'licence_expiry'=>$expiryDate->format('Y-m-d')]);
    $pdo->prepare('INSERT INTO verification_provider_checks(driver_verification_id,provider,decision,face_match,response_json) VALUES(?,?,?,?,?)')->execute([$verificationId,$screening['provider'],$screening['decision'],$screening['face_match'],json_encode($screening,JSON_UNESCAPED_SLASHES)]);
    audit_event('verification.driver_submitted','driver_verification',$verificationId,['provider'=>$screening['provider']]);
    $_SESSION['verification_flash']='Driving licence and identity documents submitted privately. Your application is waiting for admin approval.';
    go('index.php?page=verification');
}catch(Throwable $exception){
    error_log('Driver verification error: '.$exception->getMessage());
    $fail($exception instanceof RuntimeException?$exception->getMessage():'Could not save your documents. Check the database setup and try again.');
}
