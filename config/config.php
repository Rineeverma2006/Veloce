<?php
declare(strict_types=1);
const APP_NAME='VELOCE';
if(!defined('BASE_URL')) define('BASE_URL',rtrim(getenv('BASE_URL')?:'','/')); // Use /car-rental for the standard XAMPP folder.
if(!defined('APP_URL')) {
    $appUrl=rtrim(trim(getenv('APP_URL')?:''),'/');
    define('APP_URL',filter_var($appUrl,FILTER_VALIDATE_URL)&&in_array(strtolower((string)parse_url($appUrl,PHP_URL_SCHEME)),['http','https'],true)?$appUrl:'');
}
const CURRENCY='₹';
const TAX_RATE=0.18;
const UPLOAD_MAX_BYTES=5000000;
if(!defined('APP_ENV')) define('APP_ENV',getenv('APP_ENV')?:'production'); // Local development sets APP_ENV=local in .env.
ini_set('display_errors',APP_ENV==='local'?'1':'0');
ini_set('log_errors','1');
const MIN_DRIVER_AGE=21;
const MAX_CAR_AGE_YEARS=15;
const AUTH_OTP_TTL_MINUTES=10;
if(!defined('PRIVATE_UPLOAD_DIR')) define('PRIVATE_UPLOAD_DIR',getenv('PRIVATE_UPLOAD_DIR')?:dirname(__DIR__,2).DIRECTORY_SEPARATOR.'car-rental-private');
