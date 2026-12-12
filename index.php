<?php
declare(strict_types=1);
ob_start();
register_shutdown_function(static function():void{
    $error=error_get_last();
    if(!$error||!in_array($error['type'],[E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR],true))return;
    error_log('VELOCE fatal request error: '.$error['message'].' in '.$error['file'].':'.$error['line']);
    while(ob_get_level()>0)ob_end_clean();
    if(!headers_sent())http_response_code(503);
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Temporarily unavailable · VELOCE</title><style>body{margin:0;background:#090b0f;color:#f4f5f7;font:16px/1.6 Arial,sans-serif;display:grid;place-items:center;min-height:100vh}.card{max-width:560px;margin:24px;padding:36px;border:1px solid #ffffff22;background:#14171c}h1{font:40px Georgia}p{color:#bbc2cb}a{display:inline-block;padding:12px 18px;background:#c8cdd3;color:#101216;text-decoration:none}</style><main class="card"><small>VELOCE · A QUICK PAUSE</small><h1>We are getting things back on the road.</h1><p>Your request could not be completed just now. Your account and booking details have not been changed. Please try again in a moment.</p><a href="/index.php">Return to Veloce</a></main></html>';
});
set_exception_handler(static function(Throwable $error):void{
    error_log('VELOCE request exception: '.get_class($error).': '.$error->getMessage().' in '.$error->getFile().':'.$error->getLine());
    while(ob_get_level()>0)ob_end_clean();
    if(!headers_sent())http_response_code(503);
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Temporarily unavailable · VELOCE</title><style>body{margin:0;background:#090b0f;color:#f4f5f7;font:16px/1.6 Arial,sans-serif;display:grid;place-items:center;min-height:100vh}.card{max-width:560px;margin:24px;padding:36px;border:1px solid #ffffff22;background:#14171c}h1{font:40px Georgia}p{color:#bbc2cb}a{display:inline-block;padding:12px 18px;background:#c8cdd3;color:#101216;text-decoration:none}</style><main class="card"><small>VELOCE · A QUICK PAUSE</small><h1>We are getting things back on the road.</h1><p>Your request could not be completed just now. Your account and booking details have not been changed. Please try again in a moment.</p><a href="/index.php">Return to Veloce</a></main></html>';
});
require_once __DIR__.'/includes/session.php';require_once __DIR__.'/includes/functions.php';
$page=(string)($_GET['page']??'home');
$removed=['services','gallery','notifications','cities','locations','trip','city','airport'];
$allowed=['home','fleet','car','booking','success','payment-failed','about','contact','help','ticket','login','register','verify','verify-email','verification','host-verification','forgot','dashboard','host','terms','privacy','blogs','logout','404'];
if(in_array($page,$removed,true))$page='404';
if($page==='logout'){
    if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);header('Allow: POST');exit('Use the sign-out button to end your session.');}
    verify_csrf();$_SESSION=[];if(ini_get('session.use_cookies')){$params=session_get_cookie_params();setcookie(session_name(),'',time()-42000,$params['path'],$params['domain'],$params['secure'],$params['httponly']);}session_destroy();header('Location: '.url('index.php'));exit;
}
if(!in_array($page,$allowed,true))$page='404';
if($page==='car'&&empty($_GET['id']))$page='404';
$protected=['success','payment-failed','dashboard','host','ticket','booking'];
if(in_array($page,$protected,true)&&!current_user()){
    $query=['page'=>$page];foreach(['id','booking_id','car_id','city_id','tab','status','start_at','end_at','pickup_area','location','pickup','dropoff'] as $key)if(isset($_GET[$key])&&is_scalar($_GET[$key]))$query[$key]=(string)$_GET[$key];
    set_auth_destination('index.php?'.http_build_query($query,'','&',PHP_QUERY_RFC3986));
    $_SESSION['auth_notice']=$page==='booking'?'Please log in to book. Your car and trip details are saved.':'Please sign in to continue. You will return to the page you requested.';
    go('index.php?page=login&required=1');
}
$title=ucfirst($page==='home'?'Drive the extraordinary':$page);require __DIR__.'/includes/header.php';require __DIR__.'/pages/'.$page.'.php';require __DIR__.'/includes/footer.php';
if(ob_get_level()>0)ob_end_flush();
