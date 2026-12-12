<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';
require_once __DIR__.'/../includes/functions.php';
if(admin_master_session_valid())go('admin/dashboard.php');
if(current_user()){require_admin();go('admin/dashboard.php');}
go('admin/login.php');
