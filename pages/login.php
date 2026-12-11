<?php
$bookingNotice=!empty($_SESSION['booking_login_notice']);unset($_SESSION['booking_login_notice']);$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();$email=strtolower(trim((string)($_POST['email']??'')));$ip=$_SERVER['REMOTE_ADDR']??'unknown';
    if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen((string)($_POST['password']??''))<1)$err='Enter a valid email address and password.';
    else try{
    if(!auth_rate_limit($ip,'password_ip',12,15)||!auth_rate_limit($email,'password_email',6,15))$err='Too many sign-in attempts. Please wait and try again.';
    else{$s=db()->prepare('SELECT id,name,email,password_hash,status,role FROM users WHERE email=?');$s->execute([$email]);$u=$s->fetch();
        if($u&&$u['status']==='active'&&password_verify((string)($_POST['password']??''),$u['password_hash'])){
            db()->prepare('UPDATE users SET last_login_at=UTC_TIMESTAMP() WHERE id=?')->execute([$u['id']]);session_regenerate_id(true);
            $_SESSION['user']=['id'=>(int)$u['id'],'name'=>$u['name'],'email'=>$u['email'],'role'=>$u['role']];$_SESSION['login_transition']=true;
            audit_event('auth.password_login','user',(int)$u['id']);$destination=$_SESSION['after_login']??'index.php';unset($_SESSION['after_login']);go($destination);
        }$err='Those details did not match an active account.';
    }
    }catch(Throwable $e){error_log('Login request failed: '.$e->getMessage());$err='Sign-in is temporarily unavailable. Please try again in a moment.';}
}
try{$loginCar=db()->query("SELECT c.*,b.name brand_name FROM cars c JOIN brands b ON b.id=c.brand_id WHERE c.status='available' ORDER BY CASE WHEN b.name='Porsche' AND c.model='911 Carrera' THEN 0 ELSE 1 END,c.featured DESC,c.id DESC LIMIT 1")->fetch();}catch(Throwable $e){error_log('Login featured vehicle unavailable: '.$e->getMessage());$loginCar=null;}
?>
<section class="section login-section"><div class="container login-layout">
<div class="login-visual" style="--login-car:url('<?=e(url('assets/img/porsche-signin.jpg'))?>')"><div class="eyebrow">THE ROAD IS YOURS</div><h1>Good to have<br>you <em>back.</em></h1><p>Your next great drive is only a few details away.</p><div class="login-car-caption"><span>FEATURED DRIVE</span><b><?=e(($loginCar['brand_name']??'VELOCE').' '.($loginCar['model']??''))?></b><i>DISCOVER THE FLEET · INDIA</i></div></div>
<div class="form-card login-form"><div class="login-emblem"><i class="fa-solid fa-key"></i></div><div class="eyebrow">YOUR VELOCE GARAGE</div><h2>Sign in to continue</h2><p class="detail-copy">Pick up where your next journey begins.</p>
<?php if($bookingNotice):?><div class="alert"><?=e($_SESSION['booking_login_notice']??'Please log in to book. Your car and trip details are saved.')?></div><?php unset($_SESSION['booking_login_notice']);endif?><?php if(isset($_GET['blocked'])):?><div class="alert">This account is unavailable. Please contact support.</div><?php endif?>
<div class="auth-tabs" role="tablist"><button class="active" type="button" data-auth-tab="password">Email &amp; password</button><button type="button" data-auth-tab="phone">Phone lookup + email code</button></div>
<div data-auth-panel="password"><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><?php if($err):?><div class="alert"><?=e($err)?></div><?php endif?><label>Email address<input type="email" name="email" required autocomplete="email"></label><label>Password<input type="password" name="password" required autocomplete="current-password"></label><button class="btn-gold mt-3">Enter my garage <i class="fa-solid fa-arrow-right"></i></button></form><p class="mt-3"><a class="muted-link" href="<?=e(url('index.php?page=forgot'))?>">Forgot password?</a></p></div>
<div data-auth-panel="phone" hidden><form id="otp-request-form"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><label>Indian mobile number<input name="phone" type="tel" required inputmode="tel" autocomplete="tel" placeholder="98765 43210"></label><button class="btn-gold mt-3" type="submit">Send sign-in code <i class="fa-solid fa-arrow-right"></i></button></form>
<form id="otp-verify-form" class="mt-3" hidden><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="challenge_id"><label>Six-digit email code<input name="code" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code"></label><button class="btn-gold mt-3">Verify code</button></form><div class="alert mt-3 d-none" id="otp-message" role="status"></div><div class="success-note mt-3 d-none" id="otp-demo-code"></div></div>
<p class="mt-3">New here? <a class="muted-link" href="<?=e(url('index.php?page=register'))?>">Create an account</a></p>
</div></div></section>
<style>
.auth-tabs{display:flex;gap:.5rem;padding:.3rem;margin:1.2rem 0;border:1px solid #ffffff1a;border-radius:999px;background:#090b0f}.auth-tabs button{flex:1;border:0;border-radius:999px;background:transparent;color:#aeb3bd;padding:.65rem .8rem}.auth-tabs button.active{background:linear-gradient(120deg,#eee,#aeb7c3);color:#101216}
</style>
<script>
document.querySelectorAll('[data-auth-tab]').forEach(button=>button.addEventListener('click',()=>{document.querySelectorAll('[data-auth-tab]').forEach(b=>b.classList.toggle('active',b===button));document.querySelectorAll('[data-auth-panel]').forEach(p=>p.hidden=p.dataset.authPanel!==button.dataset.authTab);}));
const requestForm=document.getElementById('otp-request-form'),verifyForm=document.getElementById('otp-verify-form'),otpMessage=document.getElementById('otp-message'),demoCode=document.getElementById('otp-demo-code');
async function otpPost(form,action){const body=new URLSearchParams(new FormData(form));body.set('action',action);const r=await fetch('<?=e(url('api/auth-otp.php'))?>',{method:'POST',headers:{'X-Requested-With':'XMLHttpRequest'},body});const d=await r.json();if(!r.ok)throw new Error(d.message||'Could not verify.');return d;}
requestForm.addEventListener('submit',async ev=>{ev.preventDefault();otpMessage.classList.add('d-none');demoCode.classList.add('d-none');try{const d=await otpPost(requestForm,'request_login');if(!d.challenge_id){otpMessage.replaceChildren(document.createTextNode(d.message+' '));if(d.register_url){const link=document.createElement('a');link.href=d.register_url;link.textContent='Create your account';link.className='muted-link';otpMessage.append(link);}otpMessage.classList.remove('d-none');return;}verifyForm.challenge_id.value=d.challenge_id;verifyForm.hidden=false;otpMessage.textContent=d.message;otpMessage.classList.remove('d-none');if(d.development_code){demoCode.textContent='Local demo code: '+d.development_code+' (email is not configured)';demoCode.classList.remove('d-none');}}catch(e){otpMessage.textContent=e.message;otpMessage.classList.remove('d-none');}});
verifyForm.addEventListener('submit',async ev=>{ev.preventDefault();try{const d=await otpPost(verifyForm,'verify');location.href=d.redirect;}catch(e){otpMessage.textContent=e.message;otpMessage.classList.remove('d-none');}});
</script>
