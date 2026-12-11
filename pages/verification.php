<?php
$flash=(string)($_SESSION['verification_flash']??'');
unset($_SESSION['verification_flash']);
$driverVerification=null;
if(current_user()){
    $driverQuery=db()->prepare('SELECT * FROM driver_verifications WHERE user_id=? ORDER BY id DESC LIMIT 1');
    $driverQuery->execute([current_user()['id']]);
    $driverVerification=$driverQuery->fetch()?:null;
}else $_SESSION['after_login']='index.php?page=verification';
$licenceSubmitted=(bool)$driverVerification;
$approved=$driverVerification&&$driverVerification['status']==='approved';
?>
<section class="page-hero"><div class="container"><div class="eyebrow">THREE STEPS BEFORE YOU BOOK</div><h1>Driver <em>verification.</em></h1><p>Submit your driving licence and identity document, then wait for admin approval.</p></div></section>
<section class="section pt-0"><div class="container form-wrap">
<?php if($flash):?><div class="<?=str_contains(strtolower($flash),'could not')||str_contains(strtolower($flash),'enter')||str_contains(strtolower($flash),'already')?'alert':'success-note'?> mb-4" role="status"><?=e($flash)?></div><?php endif?>
<?php if(!current_user()):?>
<div class="verification-signin form-card"><div class="eyebrow">YOUR ACCOUNT</div><h2>Sign in to verify.</h2><p>Create or sign in to your account, then upload the documents required for renting.</p><a class="btn-gold" href="<?=e(url('index.php?page=register'))?>">Sign up <i class="fa-solid fa-arrow-right"></i></a><a class="text-link ms-3" href="<?=e(url('index.php?page=login'))?>">Login</a></div>
<?php else:?>
<ol class="verification-progress" aria-label="Verification progress">
<li class="is-complete"><span>1</span><strong>Account</strong><small>Ready</small></li>
<li class="<?=$licenceSubmitted?'is-complete':'is-current'?>"><span>2</span><strong>Documents</strong><small><?=$licenceSubmitted?'Submitted':'Licence and ID'?></small></li>
<li class="<?=$approved?'is-complete':($licenceSubmitted?'is-current':'')?>"><span>3</span><strong>Admin approval</strong><small><?=$approved?'Approved':($licenceSubmitted?'In review':'After submission')?></small></li>
</ol>
<?php if($approved):?>
<div class="form-card"><div class="eyebrow">APPROVED</div><h2>You’re ready to book.</h2><p>Your driving licence is approved and valid until <?=e($driverVerification['licence_expiry'])?>.</p><a class="btn-gold" href="<?=e(url('index.php?page=fleet'))?>">Browse cars <i class="fa-solid fa-arrow-right"></i></a></div>
<?php elseif($licenceSubmitted&&$driverVerification['status']==='pending'):?>
<div class="form-card"><div class="eyebrow">ADMIN REVIEW</div><h2>Your documents are in review.</h2><p>The administrator will review your driving licence and identity card before you can confirm a booking.</p><p class="detail-copy">Submitted <?=e($driverVerification['submitted_at'])?> · Licence expires <?=e($driverVerification['licence_expiry'])?></p><a class="btn-outline-light" href="<?=e(url('index.php?page=fleet'))?>">Browse cars while you wait</a></div>
<?php else:?>
<form class="form-card" method="post" action="<?=e(url('api/driver-verification.php'))?>" enctype="multipart/form-data">
<input type="hidden" name="csrf" value="<?=e(csrf())?>"><h2><?= $licenceSubmitted?'Resubmit':'Submit' ?> renter documents</h2>
<p class="detail-copy">Upload clear images of both sides of your driving licence and one identity document. Images are stored privately for manual admin review. Full identity numbers are not stored.</p>
<label>Driving licence number<input name="licence_number" required autocomplete="off" placeholder="MH1420110012345"></label>
<label>Licence expiry date<input type="date" name="licence_expiry" min="<?=e(date('Y-m-d',strtotime('+1 day')))?>" required></label>
<label>Driving licence front<input type="file" name="licence_front" accept="image/jpeg,image/png,image/webp,application/pdf" required></label>
<label>Driving licence back<input type="file" name="licence_back" accept="image/jpeg,image/png,image/webp,application/pdf" required></label>
<label>Identity document type<select name="government_id_type" required><option value="">Choose ID type</option><option value="aadhaar">Aadhaar</option><option value="passport">Passport</option><option value="voter_id">Voter ID</option></select></label>
<label>Identity document number<input name="government_id_number" required autocomplete="off" placeholder="Enter number for duplicate check"></label>
<label>Identity document file<input type="file" name="government_id" accept="image/jpeg,image/png,image/webp,application/pdf" required></label>
<button class="btn-gold mt-3">Submit documents for approval <i class="fa-solid fa-arrow-right"></i></button>
</form>
<?php endif?>
<?php endif?>
</div></section>
