<?php
require_once __DIR__.'/../includes/session.php';
require_once __DIR__.'/../includes/functions.php';
require_admin();
if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location: dashboard.php');exit;}
verify_csrf();
$id=(int)($_POST['id']??0);
$action=(string)($_POST['action']??'');
$pdo=db();
$redirect='dashboard.php';
if($id>0&&$action==='booking_status'){
    $status=(string)($_POST['status']??'');
    if(in_array($status,['confirmed','rejected','completed'],true)){
        $allowedPrevious=$status==='completed'?'confirmed':'pending';
        $update=$pdo->prepare('UPDATE bookings SET status=? WHERE id=? AND status=?');
        $update->execute([$status,$id,$allowedPrevious]);
        if($update->rowCount())audit_event('booking.'.$status,'booking',$id);
    }
    $redirect='bookings.php';
}elseif($id>0&&$action==='car_status'){
    $update=$pdo->prepare("UPDATE cars SET status=IF(status='available','maintenance','available') WHERE id=?");
    $update->execute([$id]);
    audit_event('car.status_changed','car',$id);
    $redirect='dashboard.php?tab=cars';
}elseif($id>0&&$action==='user_toggle'){
    $update=$pdo->prepare("UPDATE users SET status=IF(status='active','blocked','active') WHERE id=?");
    $update->execute([$id]);
    audit_event('user.status_changed','user',$id);
    $redirect='dashboard.php?tab=users';
}
header('Location: '.$redirect);
exit;
