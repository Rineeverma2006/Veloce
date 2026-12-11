<?php $error='';$sent=false;if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$name=trim((string)($_POST['name']??''));$email=trim((string)($_POST['email']??''));$message=trim((string)($_POST['message']??''));if(strlen($name)<2||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($message)<10)$error='Enter your name, a valid email address, and a message of at least 10 characters.';else{try{$save=db()->prepare("INSERT INTO contact_messages(name,email,subject,message,status) VALUES(?,?,? ,?,'new')");$save->execute([$name,$email,'Rental enquiry',$message]);$sent=true;}catch(Throwable $exception){error_log('Contact form error: '.$exception->getMessage());$error='Your message could not be saved. Please try again later.';}}}?>
<section class="page-hero"><div class="container"><div class="eyebrow">VELOCE CONTACT</div><h1>How can we <em>help?</em></h1><p>Send a short message about your rental or booking.</p></div></section>
<section class="section pt-0"><div class="container form-wrap"><form class="form-card" method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><h2>Contact the team</h2>
<?php if($sent):?><div class="success-note" role="status">Your message has been received.</div><?php elseif($error):?><div class="alert" role="alert"><?=e($error)?></div><?php endif?>
<label>Full name<input name="name" minlength="2" required value="<?=e($_POST['name']??'')?>"></label>
<label>Email address<input name="email" type="email" required value="<?=e($_POST['email']??'')?>"></label>
<label>Message<textarea name="message" rows="4" minlength="10" required><?=e($_POST['message']??'')?></textarea></label>
<button class="btn-gold mt-3">Send message <i class="fa-solid fa-arrow-right"></i></button>
<?php if($sent):?><a class="text-link ms-3" href="<?=e(url('index.php?page=fleet'))?>">Browse cars</a><?php endif?>
</form></div></section>
