<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';require_once __DIR__.'/../includes/functions.php';require_user();if($_SERVER['REQUEST_METHOD']!=='POST')go('index.php?page=dashboard');verify_csrf();
$id=(int)($_POST['booking_id']??0);$pdo=db();$pdo->beginTransaction();$q=$pdo->prepare("SELECT id,car_id,starts_at,pickup_date,total_amount,deposit_amount,status FROM bookings WHERE id=? AND user_id=? FOR UPDATE");$q->execute([$id,current_user()['id']]);$booking=$q->fetch();
if(!$booking||!in_array($booking['status'],['pending','confirmed'],true)){$pdo->rollBack();$_SESSION['dashboard_notice']='This booking can no longer be cancelled.';go('index.php?page=dashboard');}
$start=$booking['starts_at']?:$booking['pickup_date'].' 00:00:00';$hours=(strtotime($start)-time())/3600;
$rentalValue=max(0,(float)$booking['total_amount']-(float)$booking['deposit_amount']);$refundRate=$hours>=72?1.0:($hours>=24?.5:0.0);$refund=round((float)$booking['deposit_amount']+$rentalValue*$refundRate,2);
$pdo->prepare("UPDATE bookings SET status='cancelled',cancellation_refund=? WHERE id=? AND user_id=? AND status IN('pending','confirmed')")->execute([$refund,$id,current_user()['id']]);
$payment=$pdo->prepare('SELECT id FROM payments WHERE booking_id=? ORDER BY id DESC LIMIT 1');$payment->execute([$id]);$paymentId=$payment->fetchColumn();
if($refund>0){$pdo->prepare('INSERT INTO refunds(booking_id,payment_id,amount,reason,status,processed_at) VALUES(?,?,?,? ,\'processed\',UTC_TIMESTAMP())')->execute([$id,$paymentId?:null,$refund,'Demo cancellation policy: '.round($refundRate*100).'% rental refund plus deposit']);if($refund>=(float)$booking['total_amount']&&$paymentId)$pdo->prepare("UPDATE payments SET status='refunded' WHERE id=?")->execute([$paymentId]);}
$pdo->commit();audit_event('booking.cancelled','booking',$id,['refund'=>$refund,'rate'=>$refundRate]);$_SESSION['dashboard_notice']='Booking cancelled. Estimated refund: '.money($refund).'.';go('index.php?page=dashboard');
