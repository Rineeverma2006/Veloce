<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';
require_once __DIR__.'/../includes/functions.php';
require_once __DIR__.'/../includes/invoices.php';

$id=(int)($_GET['id']??0);
if($id<1){http_response_code(404);exit('Invoice not found.');}
$query=db()->prepare("SELECT b.*,u.id user_id,u.name,u.email,c.model,c.daily_rate,c.image_url,br.name brand_name,ca.name category_name,p.status payment_status FROM bookings b JOIN users u ON u.id=b.user_id JOIN cars c ON c.id=b.car_id JOIN brands br ON br.id=c.brand_id JOIN categories ca ON ca.id=c.category_id LEFT JOIN payments p ON p.booking_id=b.id WHERE b.id=? ORDER BY p.id DESC LIMIT 1");
$query->execute([$id]);$booking=$query->fetch();
if(!$booking){http_response_code(404);exit('Invoice not found.');}

$isOwner=(int)(current_user()['id']??0)===(int)$booking['user_id'];
$expires=(int)($_GET['exp']??0);$tokenUser=(int)($_GET['u']??0);$signature=(string)($_GET['sig']??'');
$emailLink=($tokenUser===(int)$booking['user_id'])&&verify_invoice_email_token($id,$tokenUser,$expires,$signature);
$isAdmin=false;
if(!empty($_SESSION['admin']['id'])){
    $adminQuery=db()->prepare('SELECT active FROM admins WHERE id=?');$adminQuery->execute([(int)$_SESSION['admin']['id']]);$isAdmin=(bool)$adminQuery->fetchColumn();
}
if(!$isOwner&&!$emailLink&&!$isAdmin){
    if(!current_user()){
        http_response_code(401);
        header('Location: '.url('index.php?page=login&required=1'));
        exit;
    }
    http_response_code(403);exit('You cannot download this invoice.');
}

$pdf=invoice_pdf_bytes($booking);$invoiceNumber='V'.str_pad((string)$id,6,'0',STR_PAD_LEFT);
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="VELOCE-invoice-'.$invoiceNumber.'.pdf"');
header('Content-Length: '.strlen($pdf));
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
echo $pdf;
