<?php
$bookingNotice=!empty($_SESSION['booking_login_notice']);unset($_SESSION['booking_login_notice']);$err='';
if(current_user())go('index.php?page=fleet');
if($_SERVER['REQUEST_METHOD']==='POST'){
    try{
        verify_csrf();$email=strtolower(trim((string)($_POST['email']??'')));$ip=$_SERVER['REMOTE_ADDR']??'unknown';
        if(!auth_rate_limit($ip,'password_ip',12,15)||!auth_rate_limit($email,'password_email',6,15))$err='Too many sign-in attempts. Please wait and try again.';
        else{$s=db()->prepare('SELECT id,name,email,password_hash,status,role FROM users WHERE email=?');$s->execute([$email]);$u=$s->fetch();
            if($u&&$u['status']==='blocked')$err='This account is blocked. Contact the administrator for help.';
            elseif($u&&$u['status']==='active'&&password_verify((string)($_POST['password']??''),$u['password_hash'])){
            db()->prepare('UPDATE users SET last_login_at=UTC_TIMESTAMP() WHERE id=?')->execute([$u['id']]);session_regenerate_id(true);
            $_SESSION['user']=['id'=>(int)$u['id'],'name'=>$u['name'],'email'=>$u['email'],'role'=>$u['role']];$_SESSION['login_transition']=true;
            audit_event('auth.password_login','user',(int)$u['id']);$destination=safe_return_path($_SESSION['after_login']??null)??'index.php?page=fleet';unset($_SESSION['after_login']);go($destination);
            }else $err='Email or password is incorrect.';
        }
    }catch(PDOException $e){error_log('Login database error: '.$e->getMessage());$err='The database is unavailable or not initialized. Import database/car_rental.sql, then try again.';}
    catch(Throwable $e){error_log('Login failed: '.$e->getMessage());$err='Sign-in could not be completed. Refresh the page and try again.';}
}
$loginCar=db()->query("SELECT c.*,b.name brand_name FROM cars c JOIN brands b ON b.id=c.brand_id WHERE c.status='available' ORDER BY CASE WHEN b.name='Porsche' AND c.model='911 Carrera' THEN 0 ELSE 1 END,c.featured DESC,c.id DESC LIMIT 1")->fetch();
?>
<section class="section login-section"><div class="container login-layout">
<div class="login-visual" style="--login-car:url('<?=e(url('assets/img/porsche-signin.jpg'))?>')"><div class="eyebrow">THE ROAD IS YOURS</div><h1>Good to have<br>you <em>back.</em></h1><p>Your next great drive is only a few details away.</p><div class="login-car-caption"><span>FEATURED DRIVE</span><b><?=e(($loginCar['brand_name']??'VELOCE').' '.($loginCar['model']??''))?></b><i>DISCOVER THE FLEET · INDIA</i></div></div>
<div class="form-card login-form"><div class="login-emblem"><i class="fa-solid fa-key"></i></div><div class="eyebrow">YOUR VELOCE GARAGE</div><h2>Sign in to continue</h2><p class="detail-copy">Pick up where your next journey begins.</p>
<?php if($bookingNotice):?><div class="alert">Sign in to confirm—your booking dates and selections are saved.</div><?php endif?><?php if(isset($_GET['blocked'])):?><div class="alert">This account is unavailable. Please contact support.</div><?php endif?>
<form method="post" data-login-form><input type="hidden" name="csrf" value="<?=e(csrf())?>"><?php if($err):?><div class="alert"><?=e($err)?></div><?php endif?><label>Email address<input type="email" name="email" required autocomplete="email"></label><label>Password<input type="password" name="password" required autocomplete="current-password"></label><button class="btn-gold mt-3">Sign in <i class="fa-solid fa-arrow-right"></i></button></form>
<p class="mt-3">New here? <a class="muted-link" href="<?=e(url('index.php?page=register'))?>">Create an account</a></p>
</div></div></section>
