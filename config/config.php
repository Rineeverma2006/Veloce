<?php
declare(strict_types=1);
const APP_NAME='VELOCE';
if(!defined('BASE_URL')){
	$baseUrl=getenv('BASE_URL');
	if($baseUrl===false||trim($baseUrl)===''){
		$projectRoot=realpath(dirname(__DIR__));
		$documentRoot=realpath((string)($_SERVER['DOCUMENT_ROOT']??''));
		$baseUrl='';
		if($projectRoot!==false&&$documentRoot!==false&&strncasecmp($projectRoot,$documentRoot,strlen($documentRoot))===0){
			$relative=trim(str_replace(DIRECTORY_SEPARATOR,'/',substr($projectRoot,strlen($documentRoot))),'/');
			$baseUrl=$relative===''?'':'/'.$relative;
		}
	}
	define('BASE_URL',rtrim((string)$baseUrl,'/'));
}
const CURRENCY='₹';
const TAX_RATE=0.18;
const UPLOAD_MAX_BYTES=5000000;
if(!defined('APP_ENV')) define('APP_ENV',getenv('APP_ENV')?:'production'); // Local development sets APP_ENV=local in .env.
ini_set('display_errors',APP_ENV==='local'?'1':'0');
ini_set('log_errors','1');
const MIN_DRIVER_AGE=21;
const MAX_CAR_AGE_YEARS=15;
if(!defined('PRIVATE_UPLOAD_DIR')) define('PRIVATE_UPLOAD_DIR',getenv('PRIVATE_UPLOAD_DIR')?:dirname(__DIR__,2).DIRECTORY_SEPARATOR.'car-rental-private');
