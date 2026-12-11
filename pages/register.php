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
    $pass=(string)($_POST['password']??'');$role=($_POST['role']??'renter')==='host'?'host':'renter';
    if(strlen($name)<2||!filter_var($email,FILTER_VALIDATE_EMAIL)||$phone===''||strlen($pass)<10){$err='Enter your name, valid email, Indian mobile number and a password with at least 10 characters.';}
    elseif(!auth_rate_limit($_SERVER['REMOTE_ADDR']??'unknown','signup_ip',5,60)||!auth_rate_limit($email,'signup_email',3,60)){$err='Too many sign-up attempts. Please wait before trying again.';}
    else try{
        $pdo=db();$pdo->beginTransaction();
        $s=$pdo->prepare('INSERT INTO users(name,email,password_hash,phone,role) VALUES(?,?,?,?,?)');
        $s->execute([$name,$email,password_hash($pass,PASSWORD_DEFAULT),$phone,$role]);$userId=(int)$pdo->lastInsertId();
        $pdo->prepare('INSERT INTO user_roles(user_id,role_id) SELECT ?,id FROM roles WHERE name=?')->execute([$userId,$role]);
        if($role==='host')$pdo->prepare("INSERT INTO hosts(user_id,display_name,status) VALUES(?,?,'draft')")->execute([$userId,$name]);
        $challenge=create_otp_challenge($userId,'email',$email,'signup');
        $_SESSION['pending_signup']=['challenge_id'=>$challenge['challenge_id'],'user_id'=>$userId,'email'=>$email,'phone'=>$phone,'role'=>$role,'development_code'=>$challenge['development_code']];
        $pdo->commit();
        audit_event('auth.register','user',$userId,['role'=>$role]);
        go('index.php?page=verify');
    }catch(PDOException $e){if(db()->inTransaction())db()->rollBack();$err=$e->getCode()==='23000'?'That email or phone number already has an account.':'Could not create your account. Import the platform foundation SQL and try again.';}
    catch(Throwable $e){if(db()->inTransaction())db()->rollBack();error_log('Registration failed: '.$e->getMessage());$err=(str_contains($e->getMessage(),'OTP_PEPPER')?'Signup verification is not configured for this deployment yet. Please contact support.':'Could not start email verification. Please try again in a moment.');}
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
<label>Password<input type="password" name="password" minlength="10" required autocomplete="new-password"><small class="detail-copy">Use at least 10 characters.</small></label>
<button class="btn-gold mt-3">Create account &amp; get verification code <i class="fa-solid fa-arrow-right"></i></button>
<p class="mt-3">Already have an account? <a class="muted-link" href="<?=e(url('index.php?page=login'))?>">Sign in</a></p>
</form></div></section>


