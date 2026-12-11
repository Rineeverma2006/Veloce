<?php
require_once __DIR__.'/../includes/session.php';
require_once __DIR__.'/../includes/functions.php';
require_admin();
$pdo=db();
$id=(int)($_GET['id']??$_POST['id']??0);
$error='';
$notice='';
$uploadImage=static function(array $file):?string{
    if(($file['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE)return null;
    if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||(int)($file['size']??0)<1||(int)$file['size']>UPLOAD_MAX_BYTES)throw new RuntimeException('Choose an image smaller than 5 MB.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file((string)$file['tmp_name']);
    $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    if(!isset($extensions[$mime])||!is_uploaded_file((string)$file['tmp_name']))throw new RuntimeException('Use a JPG, PNG, or WEBP image.');
    $folder=__DIR__.'/../uploads/cars';
    if(!is_dir($folder)&&!mkdir($folder,0755,true)&&!is_dir($folder))throw new RuntimeException('Car image storage could not be created.');
    $filename='car-'.bin2hex(random_bytes(12)).'.'.$extensions[$mime];
    if(!move_uploaded_file((string)$file['tmp_name'],$folder.DIRECTORY_SEPARATOR.$filename))throw new RuntimeException('The car image could not be saved.');
    return 'uploads/cars/'.$filename;
};
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $action=(string)($_POST['action']??'save');
    if($action==='delete'&&$id>0){
        $hasBookings=$pdo->prepare('SELECT COUNT(1) FROM bookings WHERE car_id=?');
        $hasBookings->execute([$id]);
        if((int)$hasBookings->fetchColumn()>0){$error='This car has booking history and cannot be deleted. Set it to Retired instead.';}
        else{$pdo->prepare('DELETE FROM cars WHERE id=?')->execute([$id]);audit_event('car.deleted','car',$id);$_SESSION['admin_notice']='Car deleted.';header('Location: dashboard.php?tab=cars');exit;}
    }elseif($action==='save'){
        $brandId=(int)($_POST['brand_id']??0);
        $categoryId=(int)($_POST['category_id']??0);
        $model=trim((string)($_POST['model']??''));
        $year=(int)($_POST['year']??date('Y'));
        $rate=(float)($_POST['daily_rate']??0);
        $deposit=(float)($_POST['security_deposit']??0);
        $transmission=(string)($_POST['transmission']??'Automatic');
        $fuel=(string)($_POST['fuel_type']??'Petrol');
        $seats=(int)($_POST['seats']??5);
        $status=(string)($_POST['status']??'available');
        if(!$brandId||!$categoryId||strlen($model)<2||$year<2000||$year>(int)date('Y')+1||$rate<=0||$deposit<0||!in_array($transmission,['Automatic','Manual'],true)||!in_array($fuel,['Petrol','Diesel','Electric','Hybrid'],true)||$seats<1||$seats>12||!in_array($status,['available','maintenance','retired'],true)){
            $error='Check the car details and try again.';
        }else{
            try{
                $imagePath=$uploadImage($_FILES['image']??[]);
                $imageUrl=trim((string)($_POST['image_url']??''));
                if(!$imagePath&&$imageUrl!==''&&!filter_var($imageUrl,FILTER_VALIDATE_URL))throw new RuntimeException('Enter a valid image URL or upload an image.');
                $currentImage=$imagePath?:($imageUrl!==''?$imageUrl:null);
                if($id){
                    $update=$pdo->prepare('UPDATE cars SET brand_id=?,category_id=?,model=?,year=?,daily_rate=?,security_deposit=?,transmission=?,fuel_type=?,seats=?,tagline=?,description=?,image_url=COALESCE(?,image_url),status=? WHERE id=?');
                    $update->execute([$brandId,$categoryId,$model,$year,$rate,$deposit,$transmission,$fuel,$seats,trim((string)($_POST['tagline']??'')),trim((string)($_POST['description']??'')),$currentImage,$status,$id]);
                }else{
                    $insert=$pdo->prepare('INSERT INTO cars(brand_id,category_id,model,year,daily_rate,security_deposit,transmission,fuel_type,seats,tagline,description,image_url,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)');
                    $insert->execute([$brandId,$categoryId,$model,$year,$rate,$deposit,$transmission,$fuel,$seats,trim((string)($_POST['tagline']??'')),trim((string)($_POST['description']??'')),$currentImage,$status]);
                    $id=(int)$pdo->lastInsertId();
                }
                if($imagePath)$pdo->prepare('INSERT INTO car_images(car_id,image_path,alt_text,sort_order) VALUES(?,?,?,0)')->execute([$id,$imagePath,$model]);
                audit_event($id?'car.saved':'car.created','car',$id);
                $notice='Car details saved.';
            }catch(Throwable $exception){error_log('Admin car save failed: '.$exception->getMessage());$error=$exception instanceof RuntimeException?$exception->getMessage():'Could not save this car. Check that the brand/model combination is unique.';}
        }
    }
}
$brands=$pdo->query('SELECT id,name FROM brands ORDER BY name')->fetchAll();
$categories=$pdo->query('SELECT id,name FROM categories ORDER BY name')->fetchAll();
$car=null;
if($id){$query=$pdo->prepare('SELECT * FROM cars WHERE id=?');$query->execute([$id]);$car=$query->fetch();}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title><?= $id?'Edit':'Add' ?> car · VELOCE</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/enhancements.css"></head>
<body class="admin-body"><nav class="admin-nav"><a class="navbar-brand" href="dashboard.php"><span class="brand-mark">V</span><span>VELOCE<small>FLEET</small></span></a><a href="dashboard.php?tab=cars">Back to cars</a></nav>
<main class="admin-wrap"><div class="eyebrow">FLEET MANAGEMENT</div><h1><?= $id?'Edit car':'Add a car' ?></h1>
<?php if($notice):?><p class="success-note"><?=e($notice)?></p><?php endif?><?php if($error):?><p class="alert" role="alert"><?=e($error)?></p><?php endif?>
<?php if(!$id||$car):?><form class="form-card" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=e($id)?>">
<div class="row"><div class="col-md-6"><label>Brand<select name="brand_id" required><?php foreach($brands as $brand):?><option value="<?=e($brand['id'])?>" <?=($car['brand_id']??'')==$brand['id']?'selected':''?>><?=e($brand['name'])?></option><?php endforeach?></select></label></div><div class="col-md-6"><label>Car type<select name="category_id" required><?php foreach($categories as $category):?><option value="<?=e($category['id'])?>" <?=($car['category_id']??'')==$category['id']?'selected':''?>><?=e($category['name'])?></option><?php endforeach?></select></label></div>
<div class="col-md-6"><label>Model<input name="model" required minlength="2" value="<?=e($car['model']??'')?>"></label></div><div class="col-md-6"><label>Year<input type="number" name="year" min="2000" max="<?=e((int)date('Y')+1)?>" required value="<?=e($car['year']??date('Y'))?>"></label></div>
<div class="col-md-6"><label>Rent per day (₹)<input type="number" name="daily_rate" min="1" step="0.01" required value="<?=e($car['daily_rate']??'')?>"></label></div><div class="col-md-6"><label>Refundable deposit (₹)<input type="number" name="security_deposit" min="0" step="0.01" required value="<?=e($car['security_deposit']??0)?>"></label></div>
<div class="col-md-4"><label>Gearbox<select name="transmission"><option <?=($car['transmission']??'Automatic')==='Automatic'?'selected':''?>>Automatic</option><option <?=($car['transmission']??'')==='Manual'?'selected':''?>>Manual</option></select></label></div><div class="col-md-4"><label>Fuel<select name="fuel_type"><?php foreach(['Petrol','Diesel','Electric','Hybrid'] as $fuel):?><option <?=($car['fuel_type']??'Petrol')===$fuel?'selected':''?>><?=e($fuel)?></option><?php endforeach?></select></label></div><div class="col-md-4"><label>Seats<input type="number" name="seats" min="1" max="12" value="<?=e($car['seats']??5)?>" required></label></div>
<div class="col-md-6"><label>Status<select name="status"><?php foreach(['available','maintenance','retired'] as $status):?><option value="<?=e($status)?>" <?=($car['status']??'available')===$status?'selected':''?>><?=e(ucfirst($status))?></option><?php endforeach?></select></label></div><div class="col-md-6"><label>Car image<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label></div>
<div class="col-12"><label>Image URL <span class="optional-label">optional</span><input type="url" name="image_url" value="<?=e($car['image_url']??'')?>"></label><label>Short tagline<input name="tagline" maxlength="255" value="<?=e($car['tagline']??'')?>"></label><label>Description<textarea name="description" rows="3"><?=e($car['description']??'')?></textarea></label></div></div>
<button class="btn-gold mt-3">Save car</button></form>
<?php else:?><div class="form-card">That car was not found. <a class="text-link" href="dashboard.php?tab=cars">Return to cars</a></div><?php endif?>
<?php if($id&&$car):?><form method="post" class="mt-3" onsubmit="return confirm('Delete this car? This cannot be undone.');"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="id" value="<?=e($id)?>"><input type="hidden" name="action" value="delete"><button class="btn-small" type="submit">Delete car</button></form><?php endif?>
</main></body></html>
