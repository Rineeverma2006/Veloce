<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';
require_once __DIR__.'/../includes/functions.php';
require_once __DIR__.'/../includes/otp.php';

if($_SERVER['REQUEST_METHOD']!=='POST')json_out(['message'=>'Method not allowed.'],405);
verify_csrf();
$action=(string)($_POST['action']??'');
$ip=$_SERVER['REMOTE_ADDR']??'unknown';

try {
    if($action==='request_login'){
        $digits=preg_replace('/\D/','',(string)($_POST['phone']??''));
        if(strlen($digits)===12&&str_starts_with($digits,'91'))$digits=substr($digits,2);
        if(!preg_match('/^[6-9][0-9]{9}$/',$digits))json_out(['message'=>'Enter a valid Indian mobile number.'],422);
        $phone='+91'.$digits;
        if(!auth_rate_limit($ip,'otp_ip',12,15)||!auth_rate_limit($phone,'otp_phone',4,15))json_out(['message'=>'Too many code requests. Try again in a little while.'],429);
        // Accept both canonical +91 numbers and older local 10-digit values.
        $q=db()->prepare("SELECT id,name,email,phone,role,status,phone_verified_at FROM users WHERE phone=? OR RIGHT(REPLACE(REPLACE(phone,' ',''),'-',''),10)=? LIMIT 1");$q->execute([$phone,$digits]);$user=$q->fetch();
        if(!$user||$user['status']!=='active')json_out(['message'=>'No active account uses this number. Create an account first, then verify your phone.','register_url'=>url('index.php?page=register')]);
        $challenge=create_otp_challenge((int)$user['id'],'phone',$phone,'login');
        json_out(['message'=>'Sign-in code created. It expires in '.AUTH_OTP_TTL_MINUTES.' minutes.','challenge_id'=>$challenge['challenge_id'],'development_code'=>$challenge['development_code']]);
    }
    if($action==='verify'){
        $challengeId=(int)($_POST['challenge_id']??0);$code=trim((string)($_POST['code']??''));
        if(!$challengeId||!preg_match('/^[0-9]{6}$/',$code))json_out(['message'=>'Enter the six-digit code.'],422);
        $pdo=db();$pdo->beginTransaction();
        $q=$pdo->prepare('SELECT * FROM auth_challenges WHERE id=? FOR UPDATE');$q->execute([$challengeId]);$challenge=$q->fetch();
        if(!$challenge||$challenge['consumed_at']||strtotime($challenge['expires_at'].' UTC')<time()||(int)$challenge['attempts']>=5){$pdo->rollBack();json_out(['message'=>'That code has expired or is locked. Request a new one.'],422);}
        $pepper=getenv('OTP_PEPPER')?:'local-demo-otp-change-before-hosting';$valid=hash_equals($challenge['code_hash'],hash_hmac('sha256',$code,$pepper));
        if(!$valid){$pdo->prepare('UPDATE auth_challenges SET attempts=attempts+1 WHERE id=?')->execute([$challengeId]);$pdo->commit();json_out(['message'=>'That code did not match. Check it and try again.'],422);}
        $pdo->prepare('UPDATE auth_challenges SET consumed_at=UTC_TIMESTAMP() WHERE id=?')->execute([$challengeId]);
        if(in_array($challenge['purpose'],['signup','login'],true))$pdo->prepare('UPDATE users SET phone_verified_at=UTC_TIMESTAMP() WHERE id=?')->execute([$challenge['user_id']]);
        $q=$pdo->prepare("SELECT id,name,email,phone,role,status FROM users WHERE id=?");$q->execute([$challenge['user_id']]);$user=$q->fetch();
        if(!$user||$user['status']!=='active'){$pdo->rollBack();json_out(['message'=>'This account is unavailable. Contact support.'],403);}
        $pdo->prepare('UPDATE users SET last_login_at=UTC_TIMESTAMP() WHERE id=?')->execute([$user['id']]);$pdo->commit();
        session_regenerate_id(true);$_SESSION['user']=['id'=>(int)$user['id'],'name'=>$user['name'],'email'=>$user['email'],'role'=>$user['role']];
        audit_event('auth.otp_login','user',(int)$user['id'],['channel'=>$challenge['channel']]);
        json_out(['message'=>'Verified. Your garage is ready.','redirect'=>url('index.php?page=dashboard')]);
    }
    json_out(['message'=>'Unknown authentication action.'],400);
}catch(Throwable $e){error_log('OTP flow error: '.$e->getMessage());json_out(['message'=>'The verification service could not complete that request. Confirm the Phase 1 database migration is imported.'],500);}
