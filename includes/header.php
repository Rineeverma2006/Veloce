<?php $title=$title??'Drive the extraordinary';$user=current_user();?>
<!doctype html>
<html lang="en" data-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#080a0e">
<meta name="csrf-token" content="<?=e(csrf())?>">
<title><?=e($title)?> · VELOCE</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="<?=e(url('assets/css/style.css'))?>">
<link rel="stylesheet" href="<?=e(url('assets/css/enhancements.css'))?>">
</head>
<body class="page-<?=e((string)($_GET['page']??'home'))?>">
<nav class="navbar navbar-expand-lg navbar-dark fixed-top site-nav" aria-label="Main navigation">
<div class="container">
<a class="navbar-brand" href="<?=e(url('index.php'))?>"><span class="brand-mark">V</span><span>VELOCE<small>DRIVE YOUR WAY</small></span></a>
<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
<div class="collapse navbar-collapse" id="nav">
<ul class="navbar-nav ms-auto align-items-lg-center gap-lg-3">
<li class="nav-item"><a class="nav-link" href="<?=e(url('index.php'))?>">Home</a></li>
<li class="nav-item"><a class="nav-link" href="<?=e(url('index.php?page=fleet'))?>">Cars</a></li>
<li class="nav-item"><a class="nav-link" href="<?=e(url('index.php?page=dashboard'))?>">My Bookings</a></li>
<li class="nav-item"><a class="nav-link" href="<?=e(url('index.php?page=verification'))?>">Verification</a></li>
<li class="nav-item dropdown"><a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">More</a>
<ul class="dropdown-menu dropdown-menu-dark">
<li><a class="dropdown-item" href="<?=e(url('index.php?page=host'))?>"><i class="fa-solid fa-car-side me-2"></i>Host a car</a></li>
<?php if($user):?><li><a class="dropdown-item" href="<?=e(url('index.php?page=dashboard&tab=favorites'))?>"><i class="fa-regular fa-heart me-2"></i>Saved cars</a></li><?php endif?>
<li><a class="dropdown-item" href="<?=e(url('index.php?page=help'))?>"><i class="fa-regular fa-circle-question me-2"></i>Help centre</a></li>
<li><a class="dropdown-item" href="<?=e(url('index.php?page=contact'))?>">Contact</a></li>
<li><hr class="dropdown-divider"></li>
<li><a class="dropdown-item" href="<?=e(url('index.php?page=cities'))?>">Cities</a></li>
<li><a class="dropdown-item" href="<?=e(url('index.php?page=locations'))?>">Trip location demo</a></li>
<li><a class="dropdown-item" href="<?=e(url('index.php?page=services'))?>">Services</a></li>
<li><a class="dropdown-item" href="<?=e(url('index.php?page=gallery'))?>">Gallery</a></li>
<li><a class="dropdown-item" href="<?=e(url('index.php?page=blogs'))?>">Stories</a></li>
<li><a class="dropdown-item" href="<?=e(url('index.php?page=notifications'))?>">Notifications</a></li>
</ul>
</li>
<?php if($user):?>
<li class="nav-item d-flex align-items-center gap-3"><span class="nav-link mb-0"><?=e($user['name'])?></span><a class="nav-link" href="<?=e(url('index.php?page=logout'))?>">Logout</a></li>
<?php else:?>
<li class="nav-item"><a class="nav-book" href="<?=e(url('index.php?page=login'))?>">Login / Sign up <i class="fa-solid fa-arrow-right"></i></a></li>
<?php endif?>
</ul>
</div>
</div>
</nav>
<main>
