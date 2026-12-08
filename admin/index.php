<?php
require_once __DIR__.'/../includes/session.php';require_once __DIR__.'/../includes/functions.php';
if(!empty($_SESSION['admin'])){header('Location: dashboard.php');exit;}
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();$email=strtolower(trim((string)($_POST['email']??'')));$ip=$_SERVER['REMOTE_ADDR']??'unknown';$admin=false;
    if(auth_rate_limit($ip,'admin_ip',8,15)&&auth_rate_limit($email,'admin_email',5,15)){
        $q=db()->prepare('SELECT id,name,email,password_hash,role,active FROM admins WHERE email=?');$q->execute([$email]);$admin=$q->fetch();
    }
    if($admin&&(int)$admin['active']===1&&password_verify((string)($_POST['password']??''),$admin['password_hash'])){
        db()->prepare('UPDATE admins SET last_login_at=UTC_TIMESTAMP() WHERE id=?')->execute([$admin['id']]);
        session_regenerate_id(true);$_SESSION['admin']=['id'=>(int)$admin['id'],'name'=>$admin['name'],'email'=>$admin['email'],'role'=>$admin['role']];
        audit_event('auth.admin_login','admin',(int)$admin['id']);header('Location: dashboard.php');exit;
    }
    $err='Invalid admin credentials.';
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Admin · VELOCE</title><link rel="stylesheet" href="../assets/css/style.css"></head><body>
<section class="page-hero"><div class="container"><div class="eyebrow">VELOCE CONTROL ROOM</div><h1>Admin <em>sign in.</em></h1></div></section>
<div class="container form-wrap"><form class="form-card" method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><h2>Administrator access</h2><?php if($err):?><div class="alert"><?=e($err)?></div><?php endif?><label>Email<input type="email" name="email" required autocomplete="username"></label><label>Password<input type="password" name="password" required autocomplete="current-password"></label><button class="btn-gold">Sign in</button><a class="text-link mt-4" href="../index.php">Return to site</a></form></div></body></html>
