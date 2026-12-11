<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';require_once __DIR__.'/../includes/functions.php';require_once __DIR__.'/../includes/private_uploads.php';require_once __DIR__.'/../includes/verification_provider.php';
require_role('renter','host');
if($_SERVER['REQUEST_METHOD']!=='POST')go('index.php?page=verification');verify_csrf();
$uid=(int)current_user()['id'];$dob=trim((string)($_POST['date_of_birth']??''));$expiry=trim((string)($_POST['licence_expiry']??''));
$licence=strtoupper(preg_replace('/[^A-Z0-9]/','',(string)($_POST['licence_number']??'')));
$idNumber=strtoupper(preg_replace('/[^A-Z0-9]/','',(string)($_POST['government_id_number']??'')));
$idType=(string)($_POST['government_id_type']??'');$rto=trim((string)($_POST['issuing_rto']??''));$licenceType=(string)($_POST['licence_type']??'LMV');
$fail=function(string $message):never{$_SESSION['verification_flash']=$message;go('index.php?page=verification');};
if(!preg_match('/^[A-Z]{2}[0-9]{2}[0-9]{4}[0-9]{7,8}$/',$licence))$fail('Enter a valid Indian driving licence number, for example MH1420110012345.');
if(!in_array($idType,['aadhaar','passport','voter_id'],true)||strlen($idNumber)<6||strlen($idNumber)>24)$fail('Choose a supported government ID and enter its number.');
if(!in_array($licenceType,['LMV','LMV-NT','LMV-TR'],true))$fail('Choose a supported licence type.');
try{$birth=new DateTimeImmutable($dob);$expires=new DateTimeImmutable($expiry);$today=new DateTimeImmutable('today');$age=$birth->diff($today)->y;}catch(Throwable $e){$fail('Enter valid date of birth and licence expiry dates.');}
if($age<MIN_DRIVER_AGE||$birth>$today)$fail('Drivers must be at least '.MIN_DRIVER_AGE.' years old.');
if($expires<=$today)$fail('Your driving licence must be valid on the day you submit verification.');
$pepper=getenv('KYC_PEPPER')?:throw new RuntimeException('KYC_PEPPER must be configured.');$licenceHash=hash_hmac('sha256',$licence,$pepper);$idHash=hash_hmac('sha256',$idType.':'.$idNumber,$pepper);
$duplicate=db()->prepare('SELECT user_id FROM driver_verifications WHERE (licence_number_hash=? OR government_id_hash=?) AND user_id<>? LIMIT 1');$duplicate->execute([$licenceHash,$idHash,$uid]);if($duplicate->fetch())$fail('Those identity details are already linked to another account. Contact support if this is an error.');
try{
    $previous=db()->prepare('SELECT id,status FROM driver_verifications WHERE user_id=? ORDER BY id DESC LIMIT 1');$previous->execute([$uid]);$existing=$previous->fetch();
    if($existing&&$existing['status']==='approved'&&!empty($existing['id']))$fail('Your driver verification is already approved.');
    $paths=[];foreach(['licence_front','licence_back','government_id','selfie'] as $field)$paths[$field]=store_private_image($_FILES[$field]??[],'driver-verification',$uid);
    $pdo=db();
    if($existing){$stmt=$pdo->prepare("UPDATE driver_verifications SET licence_number=?,licence_number_hash=?,licence_type=?,issuing_rto=?,date_of_birth=?,licence_expiry=?,government_id_type=?,government_id_hash=?,licence_front_path=?,licence_back_path=?,government_id_path=?,selfie_path=?,status='pending',reviewer_admin_id=NULL,reviewer_remarks=NULL,reviewed_at=NULL,submitted_at=UTC_TIMESTAMP() WHERE id=? AND user_id=?");$stmt->execute([$licence,$licenceHash,$licenceType,$rto?:null,$dob,$expiry,$idType,$idHash,$paths['licence_front'],$paths['licence_back'],$paths['government_id'],$paths['selfie'],$existing['id'],$uid]);$verificationId=(int)$existing['id'];}
    else{$stmt=$pdo->prepare("INSERT INTO driver_verifications(user_id,licence_number,licence_number_hash,licence_type,issuing_rto,date_of_birth,licence_expiry,government_id_type,government_id_hash,licence_front_path,licence_back_path,government_id_path,selfie_path,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,'pending')");$stmt->execute([$uid,$licence,$licenceHash,$licenceType,$rto?:null,$dob,$expiry,$idType,$idHash,$paths['licence_front'],$paths['licence_back'],$paths['government_id'],$paths['selfie']]);$verificationId=(int)$pdo->lastInsertId();}
    $screening=driver_verification_provider()->screen(['licence_number'=>$licence,'licence_expiry'=>$expiry,'date_of_birth'=>$dob]);
    $pdo->prepare('INSERT INTO verification_provider_checks(driver_verification_id,provider,decision,face_match,response_json) VALUES(?,?,?,?,?)')->execute([$verificationId,$screening['provider'],$screening['decision'],$screening['face_match'],json_encode($screening,JSON_UNESCAPED_SLASHES)]);
    audit_event('verification.driver_submitted','driver_verification',$verificationId,['provider'=>$screening['provider']]);$_SESSION['verification_flash']='Documents submitted securely. The local provider completed format checks; a reviewer will confirm your identity.';go('index.php?page=verification');
}catch(Throwable $e){error_log('Driver verification error: '.$e->getMessage());$fail($e instanceof RuntimeException?$e->getMessage():'Could not save these documents. Please confirm the Phase 1 migration is installed and retry.');}
