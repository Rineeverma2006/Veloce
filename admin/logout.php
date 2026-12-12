<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';
require_once __DIR__.'/../includes/functions.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);header('Allow: POST');exit('Use the sign-out button to end your admin session.');}
verify_csrf();
unset($_SESSION['admin_master_email'],$_SESSION['admin_master_proof'],$_SESSION['admin']);
session_regenerate_id(true);
go('admin/login.php?logged_out=1');
