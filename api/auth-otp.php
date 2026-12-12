<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';
require_once __DIR__.'/../includes/functions.php';
require_once __DIR__.'/../includes/otp.php';
require_once __DIR__.'/../includes/mailer.php';

if($_SERVER['REQUEST_METHOD']!=='POST')json_out(['message'=>'Method not allowed.'],405);
verify_csrf();
$action=(string)($_POST['action']??'');
$ip=$_SERVER['REMOTE_ADDR']??'unknown';

try {
    if($action==='resend_signup'){
        $pending=$_SESSION['pending_signup']??null;
        if(!$pending||empty($pending['user_id'])||empty($pending['email']))json_out(['message'=>'Your sign-up session expired. Start registration again.'],401);
        if(!auth_rate_limit($ip,'signup_resend_ip',5,15)||!auth_rate_limit((string)$pending['email'],'signup_resend_email',3,60))json_out(['message'=>'Too many code requests. Please wait before requesting another.'],429);
        $pdo=db();$pdo->beginTransaction();
        $pdo->prepare("UPDATE auth_challenges SET consumed_at=UTC_TIMESTAMP() WHERE user_id=? AND purpose='signup' AND consumed_at IS NULL")->execute([(int)$pending['user_id']]);
        $challenge=create_otp_challenge((int)$pending['user_id'],'email',(string)$pending['email'],'signup');
        $pdo->commit();$_SESSION['pending_signup']['challenge_id']=$challenge['challenge_id'];$_SESSION['pending_signup']['development_code']=$challenge['development_code'];
        json_out(['message'=>'A new verification code has been sent.','challenge_id'=>$challenge['challenge_id'],'development_code'=>$challenge['development_code']]);
    }
    if($action==='request_login'){
        $digits=preg_replace('/\D/','',(string)($_POST['phone']??''));
        if(strlen($digits)===12&&str_starts_with($digits,'91'))$digits=substr($digits,2);
        if(!preg_match('/^[6-9][0-9]{9}$/',$digits))json_out(['message'=>'Enter a valid Indian mobile number.'],422);
        $phone='+91'.$digits;
        if(!auth_rate_limit($ip,'otp_ip',12,15)||!auth_rate_limit($phone,'otp_phone',4,15))json_out(['message'=>'Too many code requests. Try again in a little while.'],429);
        // Accept both canonical +91 numbers and older local 10-digit values.
        $q=db()->prepare("SELECT id,name,email,phone,role,status,phone_verified_at FROM users WHERE phone=? OR RIGHT(REPLACE(REPLACE(phone,' ',''),'-',''),10)=? LIMIT 1");$q->execute([$phone,$digits]);$user=$q->fetch();
        if(!$user||$user['status']!=='active')json_out(['message'=>'No active account uses this number. Create an account first, then verify your phone.','register_url'=>url('index.php?page=register')]);
        $challenge=create_otp_challenge((int)$user['id'],'email',(string)$user['email'],'login');
        json_out(['message'=>'A sign-in code was sent to the email on this account. It expires in '.AUTH_OTP_TTL_MINUTES.' minutes.','challenge_id'=>$challenge['challenge_id'],'development_code'=>$challenge['development_code']]);
    }
    if($action==='verify'){
        $challengeId=(int)($_POST['challenge_id']??0);$code=trim((string)($_POST['code']??''));
        if(!$challengeId||!preg_match('/^[0-9]{6}$/',$code))json_out(['message'=>'Enter the six-digit code.'],422);
        $pdo=db();$pdo->beginTransaction();
        $q=$pdo->prepare('SELECT * FROM auth_challenges WHERE id=? FOR UPDATE');$q->execute([$challengeId]);$challenge=$q->fetch();
        if(!$challenge||$challenge['consumed_at']||strtotime($challenge['expires_at'].' UTC')<time()||(int)$challenge['attempts']>=5){$pdo->rollBack();json_out(['message'=>'That code has expired or is locked. Request a new one.'],422);}
        $pepper=getenv('OTP_PEPPER')?:throw new RuntimeException('OTP_PEPPER must be configured.');$valid=hash_equals($challenge['code_hash'],hash_hmac('sha256',$code,$pepper));
        if(!$valid){$pdo->prepare('UPDATE auth_challenges SET attempts=attempts+1 WHERE id=?')->execute([$challengeId]);$pdo->commit();json_out(['message'=>'That code did not match. Check it and try again.'],422);}
        $pdo->prepare('UPDATE auth_challenges SET consumed_at=UTC_TIMESTAMP() WHERE id=?')->execute([$challengeId]);
        if($challenge['purpose']==='signup'&&$challenge['channel']==='email'){
            $pdo->prepare('UPDATE users SET email_verified_at=UTC_TIMESTAMP() WHERE id=?')->execute([$challenge['user_id']]);
            $adminEmail=configured_admin_email();
            if($adminEmail!==''&&hash_equals($adminEmail,strtolower((string)$challenge['destination']))){
                $pdo->prepare("UPDATE users SET role='admin' WHERE id=? AND LOWER(email)=?")->execute([$challenge['user_id'],$adminEmail]);
                $pdo->prepare("DELETE ur FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=? AND r.name<>'admin'")->execute([$challenge['user_id']]);
                $pdo->prepare("INSERT IGNORE INTO user_roles(user_id,role_id) SELECT ?,id FROM roles WHERE name='admin'")->execute([$challenge['user_id']]);
            }
        }
        if($challenge['purpose']==='login'&&$challenge['channel']==='phone')$pdo->prepare('UPDATE users SET phone_verified_at=UTC_TIMESTAMP() WHERE id=?')->execute([$challenge['user_id']]);
        $q=$pdo->prepare("SELECT id,name,email,phone,role,status FROM users WHERE id=?");$q->execute([$challenge['user_id']]);$user=$q->fetch();
        if(!$user||$user['status']!=='active'){$pdo->rollBack();json_out(['message'=>'This account is unavailable. Contact support.'],403);}
        $pdo->prepare('UPDATE users SET last_login_at=UTC_TIMESTAMP() WHERE id=?')->execute([$user['id']]);$pdo->commit();
        session_regenerate_id(true);$_SESSION['user']=['id'=>(int)$user['id'],'name'=>$user['name'],'email'=>$user['email'],'role'=>$user['role']];$_SESSION['login_transition']=true;unset($_SESSION['pending_signup']);
        if($challenge['purpose']==='signup')queue_user_email((int)$user['id'],'Email verified · VELOCE','notice',['heading'=>'Your email is verified','message'=>'Your VELOCE account is ready. You can now explore and book a car.']);
        audit_event('auth.otp_login','user',(int)$user['id'],['channel'=>$challenge['channel']]);
        $destination=$user['role']==='admin'?'admin/dashboard.php':(string)($_SESSION['after_login']??'index.php?page=dashboard');
        if(!preg_match('#^index\.php(?:\?|$)#',$destination))$destination='index.php?page=dashboard';
        unset($_SESSION['after_login'],$_SESSION['booking_login_notice']);
        json_out(['message'=>'Verified. Your garage is ready.','redirect'=>url($destination)]);
    }
    json_out(['message'=>'Unknown authentication action.'],400);
}catch(Throwable $e){error_log('OTP flow error: '.$e->getMessage());json_out(['message'=>'The verification service could not complete that request. Confirm the Phase 1 database migration is imported.'],500);}
