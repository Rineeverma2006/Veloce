<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';
require_once __DIR__.'/../includes/functions.php';
if(admin_master_session_valid())go('admin/dashboard.php');
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $email=strtolower(trim((string)($_POST['email']??'')));
    $password=(string)($_POST['password']??'');
    $secret=(string)(getenv('ADMIN_ACCESS_PASSWORD')?:'');
    $ip=(string)($_SERVER['REMOTE_ADDR']??'unknown');
    if(!filter_var($email,FILTER_VALIDATE_EMAIL)||$password==='')$error='Enter a valid email and admin password.';
    elseif($secret==='')$error='Admin sign-in is not configured yet. Set ADMIN_ACCESS_PASSWORD in Vercel project settings.';
    else try{
        if(!auth_rate_limit($ip,'admin_master_ip',8,15)||!auth_rate_limit($email,'admin_master_email',6,15))$error='Too many sign-in attempts. Wait a little and try again.';
        elseif(!hash_equals($secret,$password))$error='Those admin details did not match.';
        else{
            session_regenerate_id(true);unset($_SESSION['user']);
            $_SESSION['admin_master_email']=$email;
            $_SESSION['admin_master_proof']=hash_hmac('sha256',$email,$secret);
            $_SESSION['admin_after_login']=false;
            go('admin/dashboard.php');
        }
    }catch(Throwable $e){error_log('Admin sign-in failed: '.$e->getMessage());$error='Admin sign-in is temporarily unavailable. Please try again.';}
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin sign in · VELOCE</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/theme.css"><link rel="stylesheet" href="../assets/css/admin.css"><link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet"></head><body class="admin-body"><main class="admin-wrap"><section class="form-card" style="max-width:520px;margin:9vh auto"><a class="navbar-brand" href="../index.php"><span class="brand-mark">V</span><span>VELOCE<small>ADMIN SPACE</small></span></a><div class="eyebrow mt-4">CONTROL ROOM ACCESS</div><h1 class="serif-h">Admin sign in</h1><p class="detail-copy">Enter an email label and the admin access password to review renter, host and car applications.</p><?php if($error):?><div class="alert" role="alert"><?=e($error)?></div><?php endif?><?php if(isset($_GET['logged_out'])):?><p class="success-note">You have signed out of the admin space.</p><?php endif?><form method="post" autocomplete="on"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><label>Email<input type="email" name="email" required autocomplete="username" placeholder="admin@example.com" value="<?=e($_POST['email']??'')?>"></label><label>Admin password<input type="password" name="password" required autocomplete="current-password" placeholder="Admin access password"></label><button class="btn-gold mt-3">Enter admin space <i class="fa-solid fa-arrow-right"></i></button></form><p class="detail-copy mt-3">The admin password is configured in Vercel Environment Variables and is never stored in the source code.</p><a class="text-link" href="../index.php">Return to VELOCE</a></section></main></body></html>
