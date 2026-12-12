<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';
require_once __DIR__.'/../includes/functions.php';
require_user();
if($_SERVER['REQUEST_METHOD']!=='POST')go('index.php?page=host-verification');
verify_csrf();
$user=current_user();$uid=(int)$user['id'];
if(!in_array((string)($user['role']??''),['renter','host'],true)){$_SESSION['verification_flash']='This account cannot apply as a host.';go('index.php?page=host-verification');}
$pdo=db();$pdo->beginTransaction();
try{
    $pdo->prepare("UPDATE users SET role='host' WHERE id=? AND role='renter'")->execute([$uid]);
    $pdo->prepare("DELETE ur FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=? AND r.name IN('renter','host')")->execute([$uid]);
    $pdo->prepare("INSERT IGNORE INTO user_roles(user_id,role_id) SELECT ?,id FROM roles WHERE name='host'")->execute([$uid]);
    $pdo->prepare("INSERT INTO hosts(user_id,display_name,status) VALUES(?,?,'draft') ON DUPLICATE KEY UPDATE display_name=VALUES(display_name)")->execute([$uid,(string)$user['name']]);
    $pdo->commit();$_SESSION['user']['role']='host';$_SESSION['verification_flash']='Host application started. Submit your documents for manual verification.';
    go('index.php?page=host-verification');
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('Host application setup failed: '.$e->getMessage());$_SESSION['verification_flash']='Could not start the host application. Please try again.';go('index.php?page=host-verification');}
