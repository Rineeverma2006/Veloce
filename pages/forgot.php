<?php
require_once __DIR__.'/../includes/otp.php';
require_once __DIR__.'/../includes/mailer.php';
$message='';$error='';$email='';$challengeId=(int)($_SESSION['password_reset_challenge']??0);
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();$action=(string)($_POST['action']??'request');
    try{
        if($action==='request'){
            $email=strtolower(trim((string)($_POST['email']??'')));
            if(!filter_var($email,FILTER_VALIDATE_EMAIL))$error='Enter a valid email address.';
            elseif(!auth_rate_limit($_SERVER['REMOTE_ADDR']??'unknown','reset_ip',8,15)||!auth_rate_limit($email,'reset_email',4,15))$error='Too many reset requests. Please wait and try again.';
            else{$q=db()->prepare("SELECT id FROM users WHERE email=? AND status='active'");$q->execute([$email]);$user=$q->fetch();
                if($user){$challenge=create_otp_challenge((int)$user['id'],'email',$email,'password_reset');$_SESSION['password_reset_challenge']=$challenge['challenge_id'];$_SESSION['password_reset_email']=$email;$_SESSION['password_reset_demo_code']=$challenge['development_code'];$challengeId=$challenge['challenge_id'];}
                $message='If an active account uses that email, a one-time reset code has been sent.';
            }
        }elseif($action==='reset'){
            $challengeId=(int)($_SESSION['password_reset_challenge']??0);$code=trim((string)($_POST['code']??''));$password=(string)($_POST['new_password']??'');
            if(!$challengeId||!preg_match('/^[0-9]{6}$/',$code)||strlen($password)<10)$error='Enter the six-digit code and a password with at least 10 characters.';
            else{$pdo=db();$pdo->beginTransaction();$q=$pdo->prepare('SELECT * FROM auth_challenges WHERE id=? AND purpose=\'password_reset\' FOR UPDATE');$q->execute([$challengeId]);$challenge=$q->fetch();
                if(!$challenge||$challenge['consumed_at']||strtotime($challenge['expires_at'].' UTC')<time()||(int)$challenge['attempts']>=5){$pdo->rollBack();$error='That reset code expired or is locked. Request another code.';}
                else{$pepper=getenv('OTP_PEPPER')?:throw new RuntimeException('OTP_PEPPER must be configured.');$valid=hash_equals($challenge['code_hash'],hash_hmac('sha256',$code,$pepper));
                    if(!$valid){$pdo->prepare('UPDATE auth_challenges SET attempts=attempts+1 WHERE id=?')->execute([$challengeId]);$pdo->commit();$error='That code did not match. Check it and try again.';}
                    else{$pdo->prepare('UPDATE auth_challenges SET consumed_at=UTC_TIMESTAMP() WHERE id=?')->execute([$challengeId]);$pdo->prepare('UPDATE users SET password_hash=?,reset_token=NULL,reset_expires=NULL WHERE id=? AND status=\'active\'')->execute([password_hash($password,PASSWORD_DEFAULT),$challenge['user_id']]);$pdo->commit();queue_email((string)($_SESSION['password_reset_email']??$challenge['destination']),'Password changed · VELOCE','notice',['heading'=>'Your password was changed','message'=>'The password for your VELOCE account has been updated.']);unset($_SESSION['password_reset_challenge'],$_SESSION['password_reset_email'],$_SESSION['password_reset_demo_code']);$challengeId=0;$message='Password updated. You can sign in with your new password.';}
                }
            }
        }
    }catch(Throwable $exception){if(isset($pdo)&&$pdo instanceof PDO&&$pdo->inTransaction())$pdo->rollBack();error_log('Password reset failed: '.$exception->getMessage());$error='Password reset is temporarily unavailable. Please try again.';}
}
?>
<section class="page-hero"><div class="container"><div class="eyebrow">ACCOUNT HELP</div><h1>Back on the <em>road.</em></h1><p>Use a one-time email code to reset your password.</p></div></section>
<section class="section pt-0"><div class="container form-wrap"><form class="form-card" method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><h2>Reset your password</h2><?php if($error):?><div class="alert" role="alert"><?=e($error)?></div><?php endif?><?php if($message):?><div class="success-note" role="status"><?=e($message)?></div><?php endif?>
<?php if($challengeId):?><input type="hidden" name="action" value="reset"><p class="detail-copy">Enter the code sent to <?=e($_SESSION['password_reset_email']??'your email')?>.</p><?php if(!empty($_SESSION['password_reset_demo_code'])):?><p class="success-note">Local demo code: <strong><?=e($_SESSION['password_reset_demo_code'])?></strong></p><?php endif?><label>Six-digit code<input name="code" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code"></label><label>New password<input type="password" name="new_password" minlength="10" autocomplete="new-password" required></label><button class="btn-gold">Save new password</button><?php else:?><input type="hidden" name="action" value="request"><label>Email address<input type="email" name="email" value="<?=e($email)?>" autocomplete="email" required></label><button class="btn-gold">Send reset code</button><?php endif?><p class="mt-3"><a class="muted-link" href="<?=e(url('index.php?page=login'))?>">Back to sign in</a></p></form></div></section>
