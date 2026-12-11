<?php
require_once __DIR__.'/../includes/private_uploads.php';
$error='';
$notice=(string)($_SESSION['host_notice']??'');
unset($_SESSION['host_notice']);
if(!current_user())$_SESSION['after_login']='index.php?page=host';
if($_SERVER['REQUEST_METHOD']==='POST'){
    require_user();
    verify_csrf();
    $brandId=(int)($_POST['brand_id']??0);
    $categoryId=(int)($_POST['category_id']??0);
    $model=trim((string)($_POST['model']??''));
    $year=(int)($_POST['model_year']??0);
    $rate=(float)($_POST['daily_rate']??0);
    $deposit=(float)($_POST['security_deposit']??0);
    $transmission=(string)($_POST['transmission']??'');
    $fuel=(string)($_POST['fuel_type']??'');
    $seats=(int)($_POST['seats']??5);
    $pickupArea=trim((string)($_POST['pickup_area']??''));
    $ownerIdType=(string)($_POST['owner_id_type']??'');
    $ownerIdNumber=strtoupper(preg_replace('/[^A-Z0-9]/','',(string)($_POST['owner_id_number']??'')));
    $registration=strtoupper(preg_replace('/[^A-Z0-9]/','',(string)($_POST['registration_number']??'')));
    $pucExpiry=trim((string)($_POST['puc_expiry']??''));
    $insuranceExpiry=trim((string)($_POST['insurance_expiry']??''));
    $imageUrl=trim((string)($_POST['image_url']??''));
    $description=trim((string)($_POST['description']??''));
    $failures=[];
    if(!$brandId||!$categoryId||strlen($model)<2||$year<2005||$year>(int)date('Y')+1||$rate<=0||$deposit<0||!in_array($transmission,['Automatic','Manual'],true)||!in_array($fuel,['Petrol','Diesel','Electric','Hybrid'],true)||$seats<2||$seats>9||strlen($pickupArea)<2||strlen($pickupArea)>190||($imageUrl!==''&&!filter_var($imageUrl,FILTER_VALIDATE_URL))){
        $failures[]='Check the car details, pickup area, rate, and image URL.';
    }
    if(!in_array($ownerIdType,['aadhaar','passport','voter_id'],true))$failures[]='Choose a supported identity document type.';
    elseif(($ownerIdType==='aadhaar'&&!preg_match('/^[0-9]{12}$/',$ownerIdNumber))||($ownerIdType==='passport'&&!preg_match('/^[A-Z0-9]{6,12}$/',$ownerIdNumber))||($ownerIdType==='voter_id'&&!preg_match('/^[A-Z]{3}[0-9]{7}$/',$ownerIdNumber)))$failures[]='Enter an identity number in the selected document format.';
    if(!preg_match('/^[A-Z]{2}[0-9]{1,2}[A-Z]{1,3}[0-9]{4}$/',$registration))$failures[]='Enter a valid vehicle registration number.';
    foreach(['PUC'=>$pucExpiry,'Insurance'=>$insuranceExpiry] as $document=>$expiryText){
        try{$expiry=new DateTimeImmutable($expiryText);if($expiry<=new DateTimeImmutable('today'))$failures[]=$document.' must be valid beyond today.';}catch(Throwable){$failures[]='Enter a valid '.$document.' expiry date.';}
    }
    if($failures){$error=implode(' ',$failures);}
    else{
        try{
            $userId=(int)current_user()['id'];
            $pepper=getenv('KYC_PEPPER')?:'local-demo-kyc-hash-change-before-hosting';
            $ownerIdHash=hash_hmac('sha256',$ownerIdType.':'.$ownerIdNumber,$pepper);
            $registrationHash=hash_hmac('sha256',$registration,$pepper);
            $duplicate=db()->prepare('SELECT id FROM host_car_submissions WHERE registration_hash=? OR owner_id_hash=? LIMIT 1');
            $duplicate->execute([$registrationHash,$ownerIdHash]);
            if($duplicate->fetch())throw new RuntimeException('This registration or identity document is already attached to an application.');
            $files=[
                'owner_id_path'=>store_private_image($_FILES['owner_id_image']??[],'host-car-submission',$userId),
                'rc_path'=>store_private_image($_FILES['rc_image']??[],'host-car-submission',$userId),
                'puc_path'=>store_private_image($_FILES['puc_image']??[],'host-car-submission',$userId),
                'insurance_path'=>store_private_image($_FILES['insurance_image']??[],'host-car-submission',$userId),
            ];
            $save=db()->prepare("INSERT INTO host_car_submissions(user_id,brand_id,category_id,model,model_year,daily_rate,security_deposit,transmission,fuel_type,seats,pickup_area,owner_id_type,owner_id_hash,owner_id_last4,owner_id_path,registration_hash,registration_last4,rc_path,puc_expiry,puc_path,insurance_expiry,insurance_path,image_url,description) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $save->execute([$userId,$brandId,$categoryId,$model,$year,$rate,$deposit,$transmission,$fuel,$seats,$pickupArea,$ownerIdType,$ownerIdHash,substr($ownerIdNumber,-4),$files['owner_id_path'],$registrationHash,substr($registration,-4),$files['rc_path'],$pucExpiry,$files['puc_path'],$insuranceExpiry,$files['insurance_path'],$imageUrl?:null,$description?:null]);
            db()->prepare("UPDATE users SET role='host' WHERE id=?")->execute([$userId]);
            $_SESSION['user']['role']='host';
            audit_event('host.car_submitted','host_car_submission',(int)db()->lastInsertId());
            $notice='Identity and vehicle documents were submitted privately. Admin review is pending.';
            $_SESSION['host_notice']=$notice;
        }catch(Throwable $exception){
            error_log('Host car submission failed: '.$exception->getMessage());
            $error=$exception instanceof RuntimeException?$exception->getMessage():'The car and documents could not be submitted. Please check the database setup and try again.';
        }
    }
}
$brands=db()->query('SELECT id,name FROM brands ORDER BY name')->fetchAll();
$categories=db()->query('SELECT id,name FROM categories ORDER BY name')->fetchAll();
$submissions=[];
if(current_user()){
    $query=db()->prepare('SELECT s.*,b.name brand_name,ca.name category_name FROM host_car_submissions s JOIN brands b ON b.id=s.brand_id JOIN categories ca ON ca.id=s.category_id WHERE s.user_id=? ORDER BY s.submitted_at DESC');
    $query->execute([current_user()['id']]);
    $submissions=$query->fetchAll();
}
?>
<section class="page-hero"><div class="container"><div class="eyebrow">VELOCE HOSTS</div><h1>Host a <em>car.</em></h1><p>Submit your identity and vehicle papers. Admin reviews them before your car appears in the fleet.</p></div></section>
<section class="section pt-0"><div class="container host-page-layout">
<?php if(!current_user()):?><div class="verification-banner"><div><strong>Sign in to list your car</strong><p>Your application will be saved to your VELOCE account.</p></div><div><a class="btn-gold" href="<?=e(url('index.php?page=login'))?>">Login</a> <a class="text-link ms-2" href="<?=e(url('index.php?page=register&next=host'))?>">Create account</a></div></div><?php else:?>
<?php if($notice):?><div class="success-note mb-3" role="status"><?=e($notice)?></div><?php endif?>
<form class="form-card host-submission-form" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><h2>Host identity and car documents</h2><p class="detail-copy">All four document images are required. JPG, PNG, or WEBP up to 5 MB each. Documents are private and visible only to you and authorized administrators. Full ID and registration numbers are not stored.</p>
<div class="row"><div class="col-md-6"><label>Make<select name="brand_id" required><?php foreach($brands as $brand):?><option value="<?=e($brand['id'])?>"><?=e($brand['name'])?></option><?php endforeach?></select></label></div><div class="col-md-6"><label>Car type<select name="category_id" required><?php foreach($categories as $category):?><option value="<?=e($category['id'])?>"><?=e($category['name'])?></option><?php endforeach?></select></label></div>
<div class="col-md-6"><label>Model<input name="model" required minlength="2" placeholder="Innova Hycross"></label></div><div class="col-md-6"><label>Model year<input name="model_year" type="number" min="2005" max="<?=e((int)date('Y')+1)?>" required value="<?=e(date('Y'))?>"></label></div>
<div class="col-md-6"><label>Rent per day (₹)<input name="daily_rate" type="number" min="1" step="0.01" required></label></div><div class="col-md-6"><label>Refundable deposit (₹)<input name="security_deposit" type="number" min="0" step="0.01" value="0" required></label></div>
<div class="col-md-4"><label>Gearbox<select name="transmission"><option>Manual</option><option>Automatic</option></select></label></div><div class="col-md-4"><label>Fuel<select name="fuel_type"><option>Petrol</option><option>Diesel</option><option>Electric</option><option>Hybrid</option></select></label></div><div class="col-md-4"><label>Seats<input name="seats" type="number" min="2" max="9" value="5" required></label></div>
<div class="col-12"><label>Pickup area<input name="pickup_area" maxlength="190" required placeholder="City or neighbourhood"></label></div>
<div class="col-md-6"><label>Your identity type<select name="owner_id_type" required><option value="">Choose ID type</option><option value="aadhaar">Aadhaar</option><option value="passport">Passport</option><option value="voter_id">Voter ID</option></select></label></div><div class="col-md-6"><label>Your identity number<input name="owner_id_number" required autocomplete="off"></label></div>
<div class="col-md-6"><label>Your identity card file<input type="file" name="owner_id_image" accept="image/jpeg,image/png,image/webp,application/pdf" required></label></div><div class="col-md-6"><label>Vehicle registration number<input name="registration_number" required placeholder="MH02AB1234"></label></div>
<div class="col-md-6"><label>Registration Certificate (RC) file<input type="file" name="rc_image" accept="image/jpeg,image/png,image/webp,application/pdf" required></label></div>
<div class="col-md-6"><label>PUC expiry date<input type="date" name="puc_expiry" min="<?=e(date('Y-m-d',strtotime('+1 day')) )?>" required></label></div><div class="col-md-6"><label>PUC certificate file<input type="file" name="puc_image" accept="image/jpeg,image/png,image/webp,application/pdf" required></label></div>
<div class="col-md-6"><label>Insurance expiry date<input type="date" name="insurance_expiry" min="<?=e(date('Y-m-d',strtotime('+1 day')) )?>" required></label></div><div class="col-md-6"><label>Insurance document file<input type="file" name="insurance_image" accept="image/jpeg,image/png,image/webp,application/pdf" required></label></div>
<div class="col-12"><label>Car photo URL <span class="optional-label">optional</span><input name="image_url" type="url" placeholder="https://…"></label><label>Additional details <span class="optional-label">optional</span><textarea name="description" rows="3" maxlength="2000"></textarea></label></div></div>
<?php if($error):?><div class="alert mt-3" role="alert"><?=e($error)?></div><?php endif?><button class="btn-gold mt-3">Submit documents for review <i class="fa-solid fa-arrow-right"></i></button>
</form>
<?php if($submissions):?><section class="host-submissions"><div class="section-head"><div><div class="eyebrow">YOUR APPLICATIONS</div><h2>Submission status</h2></div></div><?php foreach($submissions as $submission):?><article class="booking-row"><div class="booking-row-head"><div><span class="badge-status"><?=e(ucfirst($submission['status']))?></span><h3><?=e($submission['brand_name'].' '.$submission['model'])?></h3><p><?=e($submission['pickup_area'])?> · <?=money($submission['daily_rate'])?> / day</p></div><span><?=e(date('d M Y',strtotime($submission['submitted_at'])))?></span></div><?php if($submission['admin_note']):?><p class="detail-copy">Admin note: <?=e($submission['admin_note'])?></p><?php endif?></article><?php endforeach?></section><?php endif?>
<?php endif?>
</div></section>
