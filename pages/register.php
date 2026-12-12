<?php
require_once __DIR__.'/../includes/otp.php';
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $name=trim((string)($_POST['name']??''));
    $email=strtolower(trim((string)($_POST['email']??'')));
    $phoneDigits=preg_replace('/\D/','',(string)($_POST['phone']??''));
    if(strlen($phoneDigits)===12&&str_starts_with($phoneDigits,'91'))$phoneDigits=substr($phoneDigits,2);
    $phone=preg_match('/^[6-9][0-9]{9}$/',$phoneDigits)?'+91'.$phoneDigits:'';
    $pass=(string)($_POST['password']??'');$requestedRole=($_POST['role']??'renter')==='host'?'host':'renter';$adminEmail=configured_admin_email();$adminCandidate=$adminEmail!==''&&hash_equals($adminEmail,$email);$role=$adminCandidate?'renter':$requestedRole;
    if(strlen($name)<2||strlen($name)>120||strlen($email)>190||!filter_var($email,FILTER_VALIDATE_EMAIL)||$phone===''||!preg_match('/^(?=.*[A-Za-z])(?=.*[0-9]).{10,}$/s',$pass)){$err='Enter your name, valid email, Indian mobile number and a password with at least 10 characters, including a letter and a number.';}
    else try{
        $provider=strtolower(getenv('OTP_PROVIDER')?:((getenv('SMTP_HOST')&&getenv('SMTP_USER')&&getenv('SMTP_PASS'))?'smtp':'mock'));
        $demoAllowed=APP_ENV==='local'||(APP_ENV==='preview'&&filter_var(getenv('OTP_DEMO_MODE')?:'false',FILTER_VALIDATE_BOOLEAN));
        if($adminCandidate&&$provider!=='smtp'&&!$demoAllowed)throw new RuntimeException('Administrator access requires email OTP delivery. Configure SMTP and OTP_PROVIDER=smtp first.');
        if(!auth_rate_limit($_SERVER['REMOTE_ADDR']??'unknown','signup_ip',5,60)||!auth_rate_limit($email,'signup_email',3,60)){$err='Too many sign-up attempts. Please wait before trying again.';}
        else {
        $pdo=db();$pdo->beginTransaction();
        $s=$pdo->prepare('INSERT INTO users(name,email,password_hash,phone,role) VALUES(?,?,?,?,?)');
        $s->execute([$name,$email,password_hash($pass,PASSWORD_DEFAULT),$phone,$role]);$userId=(int)$pdo->lastInsertId();
        $pdo->prepare('INSERT INTO user_roles(user_id,role_id) SELECT ?,id FROM roles WHERE name=?')->execute([$userId,$role]);
        if($role==='host')$pdo->prepare("INSERT INTO hosts(user_id,display_name,status) VALUES(?,?,'draft')")->execute([$userId,$name]);
        if($adminCandidate){$challenge=create_otp_challenge($userId,'email',$email,'signup');$_SESSION['pending_signup']=['user_id'=>$userId,'email'=>$email,'challenge_id'=>$challenge['challenge_id'],'development_code'=>$challenge['development_code']];}
        $pdo->commit();
        if($adminCandidate){audit_event('auth.admin_email_verification_started','user',$userId);go('index.php?page=verify-email');}
        // Create the account immediately. Email/phone codes are intentionally
        // not part of the renter signup flow, as this demo has no mail/SMS provider.
        session_regenerate_id(true);
        $_SESSION['user']=['id'=>$userId,'name'=>$name,'email'=>$email,'role'=>$role];
        $_SESSION['login_transition']=true;
        audit_event('auth.register','user',$userId,['role'=>$role]);
        go(take_auth_destination());
        }
    }catch(PDOException $e){if(isset($pdo)&&$pdo instanceof PDO&&$pdo->inTransaction())$pdo->rollBack();unset($_SESSION['pending_signup']);error_log('Registration database error: '.$e->getMessage());$err=$e->getCode()==='23000'?'That email or phone number already has an account.':'Could not create your account. Please try again in a moment.';}
    catch(Throwable $e){if(isset($pdo)&&$pdo instanceof PDO&&$pdo->inTransaction())$pdo->rollBack();unset($_SESSION['pending_signup']);error_log('Registration failed: '.$e->getMessage());$err=$e instanceof RuntimeException?$e->getMessage():'Could not create your account right now. Please try again.';}
}
?>
<section class="page-hero"><div class="container"><div class="eyebrow">START SOMEWHERE</div><h1>Join the <em>journey.</em></h1></div></section>
<section class="section pt-0"><div class="container form-wrap"><form class="form-card" method="post" autocomplete="on">
<input type="hidden" name="csrf" value="<?=e(csrf())?>"><h2>Create an account</h2>
<?php if($err):?><div class="alert"><?=e($err)?></div><?php endif?>
<label>Your name<input name="name" required minlength="2" autocomplete="name" value="<?=e($_POST['name']??'')?>"></label>
<label>Email address<input type="email" name="email" required autocomplete="email" value="<?=e($_POST['email']??'')?>"></label>
<label>Indian mobile number<input name="phone" type="tel" required inputmode="tel" autocomplete="tel" placeholder="98765 43210" value="<?=e($_POST['phone']??'')?>"></label>
<label>I want to<select name="role"><option value="renter">Rent a car</option><option value="host" <?=($_POST['role']??'')==='host'?'selected':''?>>Host my car</option></select></label>
<label>Password<input type="password" name="password" minlength="10" required autocomplete="new-password"><small class="detail-copy">Use at least 10 characters, including one letter and one number.</small></label>
<button class="btn-gold mt-3">Create account <i class="fa-solid fa-arrow-right"></i></button>
<p class="mt-3">Already have an account? <a class="muted-link" href="<?=e(url('index.php?page=login'))?>">Sign in</a></p>
</form></div></section>


