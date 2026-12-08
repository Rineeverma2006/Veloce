<?php $pending=$_SESSION['pending_signup']??null;if(!$pending)go('index.php?page=register'); ?>
<section class="page-hero"><div class="container"><div class="eyebrow">ONE QUICK CHECK</div><h1>Verify your <em>number.</em></h1><p>Enter the six-digit code for <?=e($pending['phone'])?>.</p></div></section>
<section class="section pt-0"><div class="container form-wrap"><form class="form-card" id="verify-form"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="challenge_id" value="<?=e($pending['challenge_id'])?>"><h2>Phone verification</h2><p class="detail-copy">The local demo uses a mock OTP delivery provider.</p><div class="alert d-none" id="verify-message" role="status"></div>
<label>Six-digit code<input name="code" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" autofocus></label>
<?php if(!empty($pending['development_code'])):?><p class="success-note">Demo verification code: <strong><?=e($pending['development_code'])?></strong> <span class="detail-copy">(This demo does not send real SMS.)</span></p><?php endif?>
<button class="btn-gold mt-3">Verify &amp; continue <i class="fa-solid fa-arrow-right"></i></button><p class="mt-3"><a class="muted-link" href="<?=e(url('index.php?page=register'))?>">Start over</a></p></form></div></section>
<script>
document.getElementById('verify-form').addEventListener('submit',async e=>{e.preventDefault();const form=e.currentTarget,msg=document.getElementById('verify-message');msg.classList.add('d-none');const body=new URLSearchParams(new FormData(form));body.set('action','verify');try{const r=await fetch('<?=e(url('api/auth-otp.php'))?>',{method:'POST',headers:{'X-Requested-With':'XMLHttpRequest'},body});const d=await r.json();if(!r.ok)throw new Error(d.message||'Could not verify code.');location.href=d.redirect;}catch(err){msg.textContent=err.message;msg.classList.remove('d-none');}});
</script>
<?php unset($_SESSION['pending_signup']); ?>
