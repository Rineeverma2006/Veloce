<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';require_once __DIR__.'/../includes/functions.php';require_once __DIR__.'/../includes/private_uploads.php';
$kind=(string)($_GET['kind']??'');$id=(int)($_GET['id']??0);$field=(string)($_GET['field']??'');if(!$id) {http_response_code(404);exit;}
$columns=['driver'=>['licence_front_path','licence_back_path','government_id_path','selfie_path'],'host'=>['government_id_path','pan_path','address_proof_path','selfie_path'],'host_submission'=>['owner_id_path','rc_path','puc_path','insurance_path'],'car'=>['file_path'],'car_photo'=>['file_path'],'trip_photo'=>['file_path']];
if(!isset($columns[$kind])||!in_array($field,$columns[$kind],true)){http_response_code(404);exit;}
$source=match($kind){'driver'=>'driver_verifications','host'=>'host_kyc','host_submission'=>'host_car_submissions','car'=>'car_documents','car_photo'=>'car_photos','trip_photo'=>'trip_photos'};
$authorizedKey=null;
if(!empty($_SESSION['admin']['id'])){
    require_admin_permission('verification.read');$q=db()->prepare("SELECT $field FROM $source WHERE id=?");$q->execute([$id]);$authorizedKey=$q->fetchColumn();
}else{
    require_user();$uid=(int)current_user()['id'];
    $sql=match($kind){'driver'=>"SELECT $field FROM driver_verifications WHERE id=? AND user_id=?",'host'=>"SELECT k.$field FROM host_kyc k JOIN hosts h ON h.id=k.host_id WHERE k.id=? AND h.user_id=?",'host_submission'=>"SELECT $field FROM host_car_submissions WHERE id=? AND user_id=?",'car'=>"SELECT d.$field FROM car_documents d JOIN host_car_listings l ON l.car_id=d.car_id JOIN hosts h ON h.id=l.host_id WHERE d.id=? AND h.user_id=?",'car_photo'=>"SELECT p.$field FROM car_photos p JOIN host_car_listings l ON l.car_id=p.car_id JOIN hosts h ON h.id=l.host_id WHERE p.id=? AND h.user_id=?",'trip_photo'=>"SELECT p.$field FROM trip_photos p JOIN trip_checklists t ON t.id=p.checklist_id JOIN bookings b ON b.id=t.booking_id LEFT JOIN host_car_listings l ON l.car_id=b.car_id LEFT JOIN hosts h ON h.id=l.host_id WHERE p.id=? AND (b.user_id=? OR h.user_id=?)"};
    if($kind==='trip_photo'){$q=db()->prepare($sql);$q->execute([$id,$uid,$uid]);}elseif($sql){$q=db()->prepare($sql);$q->execute([$id,$uid]);}if(isset($q))$authorizedKey=$q->fetchColumn();
}
$blob=private_upload_blob((string)$authorizedKey);
if($blob){$mime=$blob['mime_type'];$contents=$blob['contents'];}
else{$file=private_upload_file((string)$authorizedKey);if(!$file){http_response_code(404);exit('Document not found.');}$mime=(new finfo(FILEINFO_MIME_TYPE))->file($file);$contents=null;}
if(!in_array($mime,['image/jpeg','image/png','image/webp','application/pdf'],true)){http_response_code(415);exit('Unsupported document type.');}
header('Content-Type: '.$mime);header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store, max-age=0');header('Content-Disposition: inline; filename="verification-document"');if($contents!==null)echo $contents;else readfile($file);
