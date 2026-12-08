<?php
require_once __DIR__.'/includes/session.php';require_once __DIR__.'/includes/functions.php';
$page=$_GET['page']??'home';$allowed=['home','fleet','car','booking','success','payment-failed','about','services','gallery','contact','help','ticket','notifications','login','register','verify','verification','host-verification','cities','locations','forgot','dashboard','host','trip','city','airport','terms','privacy','blogs','logout','404'];
if($page==='logout'){session_destroy();go('index.php');}if(!in_array($page,$allowed,true))$page='404';if($page==='car'&&empty($_GET['id']))$page='404';if($page==='success'&&!current_user())$page='login';
$title=ucfirst($page==='home'?'Drive the extraordinary':$page);require __DIR__.'/includes/header.php';require __DIR__.'/pages/'.$page.'.php';require __DIR__.'/includes/footer.php';
