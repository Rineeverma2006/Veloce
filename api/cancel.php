<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';
require_once __DIR__.'/../includes/functions.php';
require_user();
if($_SERVER['REQUEST_METHOD']!=='POST')go('index.php?page=dashboard');
verify_csrf();
$bookingId=(int)($_POST['booking_id']??0);
$pdo=db();
$pdo->beginTransaction();
$query=$pdo->prepare('SELECT id,starts_at,status FROM bookings WHERE id=? AND user_id=? FOR UPDATE');
$query->execute([$bookingId,current_user()['id']]);
$booking=$query->fetch();
if(!$booking||!in_array($booking['status'],['pending','confirmed'],true)||strtotime($booking['starts_at'])<=time()){
    $pdo->rollBack();
    $_SESSION['dashboard_notice']='Only future pending or confirmed bookings can be cancelled.';
    go('index.php?page=dashboard');
}
$update=$pdo->prepare("UPDATE bookings SET status='cancelled' WHERE id=? AND user_id=? AND status IN('pending','confirmed')");
$update->execute([$bookingId,current_user()['id']]);
$pdo->commit();
audit_event('booking.cancelled','booking',$bookingId);
$_SESSION['dashboard_notice']='Booking cancelled.';
go('index.php?page=dashboard');
