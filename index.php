<?php
require_once __DIR__.'/includes/session.php';require_once __DIR__.'/includes/functions.php';
$page=$_GET['page']??'home';$allowed=['home','fleet','car','booking','success','payment-failed','about','services','gallery','contact','help','ticket','notifications','login','register','verification','host-verification','cities','locations','forgot','dashboard','host','trip','city','airport','terms','privacy','blogs','logout','404'];
if($page==='logout'){$_SESSION=[];session_destroy();go('index.php');}if(!in_array($page,$allowed,true))$page='404';if($page==='car'&&empty($_GET['id']))$page='404';
if($page==='host-verification')go('index.php?page=host');
if(in_array($page,['login','register'],true)&&current_user())go('index.php?page=fleet');
if($page==='success'&&!current_user()){
	$_SESSION['after_login']='index.php?page=success&id='.(int)($_GET['id']??0);
	go('index.php?page=login');
}
$title=ucfirst($page==='home'?'Drive the extraordinary':$page);require __DIR__.'/includes/header.php';require __DIR__.'/pages/'.$page.'.php';require __DIR__.'/includes/footer.php';
