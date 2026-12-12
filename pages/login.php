<?php
require_once __DIR__.'/../includes/otp.php';
$bookingNotice=(string)($_SESSION['booking_login_notice']??'');unset($_SESSION['booking_login_notice']);$authNotice=(string)($_SESSION['auth_notice']??'');unset($_SESSION['auth_notice']);$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();$identifier=trim((string)($_POST['identifier']??''));$email='';$phone='';$ip=$_SERVER['REMOTE_ADDR']??'unknown';
    if(filter_var($identifier,FILTER_VALIDATE_EMAIL))$email=strtolower($identifier);
    else{$digits=preg_replace('/\D/','',$identifier);if(strlen($digits)===12&&str_starts_with($digits,'91'))$digits=substr($digits,2);if(preg_match('/^[6-9][0-9]{9}$/',$digits))$phone=$digits;}
    if(($email===''&&$phone==='')||strlen((string)($_POST['password']??''))<1)$err='Enter the email address or mobile number you used to sign up, and your password.';
    else try{
    if(!auth_rate_limit($ip,'password_ip',12,15)||!auth_rate_limit($identifier,'password_identifier',6,15))$err='Too many sign-in attempts. Please wait and try again.';
    else{$s=$email!==''?db()->prepare('SELECT id,name,email,password_hash,status,role,email_verified_at FROM users WHERE LOWER(email)=? LIMIT 1'):db()->prepare("SELECT id,name,email,password_hash,status,role,email_verified_at FROM users WHERE phone=? OR RIGHT(REPLACE(REPLACE(REPLACE(phone,' ',''),'-',''),'+',''),10)=? LIMIT 1");$s->execute($email!==''?[$email]:['+91'.$phone,$phone]);$u=$s->fetch();
        if($u&&$u['status']==='active'&&password_verify((string)($_POST['password']??''),$u['password_hash'])){
            $adminEmail=configured_admin_email();
            if($adminEmail!==''&&strtolower((string)$u['email'])===$adminEmail&&empty($u['email_verified_at'])){
                $provider=strtolower(getenv('OTP_PROVIDER')?:((getenv('SMTP_HOST')&&getenv('SMTP_USER')&&getenv('SMTP_PASS'))?'smtp':'mock'));
                $demoAllowed=APP_ENV==='local'||(APP_ENV==='preview'&&filter_var(getenv('OTP_DEMO_MODE')?:'false',FILTER_VALIDATE_BOOLEAN));
                if($provider!=='smtp'&&!$demoAllowed){$err='Administrator sign-in requires email verification. Configure SMTP and OTP_PROVIDER=smtp first.';}
                else{$pdo=db();$pdo->beginTransaction();$pdo->prepare("UPDATE auth_challenges SET consumed_at=UTC_TIMESTAMP() WHERE user_id=? AND purpose='signup' AND consumed_at IS NULL")->execute([$u['id']]);$challenge=create_otp_challenge((int)$u['id'],'email',(string)$u['email'],'signup');$pdo->commit();$_SESSION['pending_signup']=['user_id'=>(int)$u['id'],'email'=>$u['email'],'challenge_id'=>$challenge['challenge_id'],'development_code'=>$challenge['development_code']];go('index.php?page=verify-email');}
            }
            if($err!==''){
                // Keep the form visible with a clear verification setup message.
            }else{
            if($adminEmail!==''&&strtolower((string)$u['email'])===$adminEmail){promote_configured_admin((int)$u['id']);$u['role']='admin';}
            db()->prepare('UPDATE users SET last_login_at=UTC_TIMESTAMP() WHERE id=?')->execute([$u['id']]);session_regenerate_id(true);
            $_SESSION['user']=['id'=>(int)$u['id'],'name'=>$u['name'],'email'=>$u['email'],'role'=>$u['role']];$_SESSION['login_transition']=true;
            audit_event('auth.password_login','user',(int)$u['id']);$adminRedirect=!empty($_SESSION['admin_after_login'])&&$u['role']==='admin';unset($_SESSION['admin_after_login']);if($adminRedirect)go('admin/dashboard.php');go(take_auth_destination());
            }
        }elseif($err==='')$err='Those details did not match an active account.';
    }
    }catch(Throwable $e){error_log('Login request failed: '.$e->getMessage());$err='Sign-in is temporarily unavailable. Please try again in a moment.';}
}
try{$loginCar=db()->query("SELECT c.*,b.name brand_name FROM cars c JOIN brands b ON b.id=c.brand_id WHERE c.status='available' ORDER BY CASE WHEN b.name='Porsche' AND c.model='911 Carrera' THEN 0 ELSE 1 END,c.featured DESC,c.id DESC LIMIT 1")->fetch();}catch(Throwable $e){error_log('Login featured vehicle unavailable: '.$e->getMessage());$loginCar=null;}
?>
<section class="section login-section"><div class="container login-layout">
<div class="login-visual" style="--login-car:url('<?=e(url('assets/img/porsche-signin.jpg'))?>')"><div class="eyebrow">THE ROAD IS YOURS</div><h1>Good to have<br>you <em>back.</em></h1><p>Your next great drive is only a few details away.</p><div class="login-car-caption"><span>FEATURED DRIVE</span><b><?=e(($loginCar['brand_name']??'VELOCE').' '.($loginCar['model']??''))?></b><i>DISCOVER CARS · INDIA</i></div></div>
<div class="form-card login-form"><div class="login-emblem"><i class="fa-solid fa-key"></i></div><div class="eyebrow">YOUR VELOCE GARAGE</div><h2>Sign in to continue</h2><p class="detail-copy">Pick up where your next journey begins.</p>
<?php if($bookingNotice!==''):?><div class="alert"><?=e($bookingNotice)?></div><?php endif?><?php if($authNotice!==''||isset($_GET['required'])):?><div class="alert"><?=e($authNotice?:'Please sign in to continue.')?></div><?php endif?><?php if(isset($_GET['blocked'])):?><div class="alert">This account is unavailable. Please contact support.</div><?php endif?>
<form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><?php if($err):?><div class="alert"><?=e($err)?></div><?php endif?><label>Email or mobile number<input type="text" name="identifier" required autocomplete="username" placeholder="name@example.com or 98765 43210"></label><label>Password<input type="password" name="password" required autocomplete="current-password"></label><button class="btn-gold mt-3">Sign in <i class="fa-solid fa-arrow-right"></i></button></form><p class="mt-3"><a class="muted-link" href="<?=e(url('index.php?page=forgot'))?>">Forgot password?</a></p>
<p class="mt-3">New here? <a class="muted-link" href="<?=e(url('index.php?page=register'))?>">Create an account</a></p>
</div></div></section>

