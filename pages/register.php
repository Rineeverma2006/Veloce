<?php
$error='';
$postSignupTarget=(($_GET['next']??'')==='host')?'index.php?page=host':'index.php?page=verification';
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $name=trim((string)($_POST['name']??''));
    $email=strtolower(trim((string)($_POST['email']??'')));
    $phoneDigits=preg_replace('/\\D/','',(string)($_POST['phone']??''));
    $password=(string)($_POST['password']??'');
    $confirmPassword=(string)($_POST['confirm_password']??'');
    if(strlen($name)<2||!filter_var($email,FILTER_VALIDATE_EMAIL)||!preg_match('/^[6-9][0-9]{9}$/',$phoneDigits)){
        $error='Enter your full name, a valid email, and a 10-digit Indian mobile number.';
    }elseif(strlen($password)<8){
        $error='Use a password with at least 8 characters.';
    }elseif(!hash_equals($password,$confirmPassword)){
        $error='The passwords do not match.';
    }elseif(!auth_rate_limit($_SERVER['REMOTE_ADDR']??'unknown','signup_ip',5,60)||!auth_rate_limit($email,'signup_email',3,60)){
        $error='Too many sign-up attempts. Please wait before trying again.';
    }else{
        $pdo=null;
        try{
            $pdo=db();
            $pdo->beginTransaction();
            $insert=$pdo->prepare('INSERT INTO users(name,email,password_hash,phone) VALUES(?,?,?,?)');
            $insert->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),'+91'.$phoneDigits]);
            $userId=(int)$pdo->lastInsertId();
            $pdo->commit();
            $_SESSION['after_login']=$postSignupTarget;
            session_regenerate_id(true);
            $_SESSION['user']=['id'=>$userId,'name'=>$name,'email'=>$email,'role'=>'renter'];
            $_SESSION['login_transition']=true;
            audit_event('auth.register','user',$userId);
            go($postSignupTarget);
        }catch(PDOException $exception){
            if($pdo instanceof PDO&&$pdo->inTransaction())$pdo->rollBack();
            $error=$exception->getCode()==='23000'?'That email or phone number already has an account.':'The database could not create your account. Check the XAMPP database setup and try again.';
        }catch(Throwable $exception){
            if($pdo instanceof PDO&&$pdo->inTransaction())$pdo->rollBack();
            error_log('Registration failed: '.$exception->getMessage());
            $error='Could not create your account. Please check the database setup and try again.';
        }
    }
}
?>
<section class="page-hero"><div class="container"><div class="eyebrow">CREATE YOUR ACCOUNT</div><h1>Start your <em>journey.</em></h1><p>Create your account, then submit the documents required for renting or hosting.</p></div></section>
<section class="section pt-0"><div class="container form-wrap"><form class="form-card" method="post" autocomplete="on">
<input type="hidden" name="csrf" value="<?=e(csrf())?>"><h2>Sign up</h2>
<?php if($error):?><div class="alert" role="alert"><?=e($error)?></div><?php endif?>
<label>Full name<input name="name" required minlength="2" autocomplete="name" value="<?=e($_POST['name']??'')?>"></label>
<label>Email address<input type="email" name="email" required autocomplete="email" value="<?=e($_POST['email']??'')?>"></label>
<label>Mobile number<input name="phone" type="tel" required inputmode="numeric" autocomplete="tel-national" pattern="[6-9][0-9]{9}" maxlength="10" placeholder="9876543210" value="<?=e($_POST['phone']??'')?>"><span class="field-hint">10-digit Indian mobile number</span></label>
<label>Password<input type="password" name="password" minlength="8" required autocomplete="new-password"></label>
<label>Confirm password<input type="password" name="confirm_password" minlength="8" required autocomplete="new-password"></label>
<button class="btn-gold mt-3">Create account <i class="fa-solid fa-arrow-right"></i></button>
<p class="mt-3">Already registered? <a class="muted-link" href="<?=e(url('index.php?page=login'))?>">Login</a></p>
</form></div></section>
