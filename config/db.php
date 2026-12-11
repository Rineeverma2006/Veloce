<?php
declare(strict_types=1);
// Small .env reader keeps this XAMPP-friendly without requiring Composer.
if(!defined('VELOCE_ENV_LOADED')){
    $envFile=dirname(__DIR__).'/.env';
    if(is_file($envFile)){
        foreach(file($envFile,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $line){
            $line=trim($line);if($line===''||str_starts_with($line,'#')||!str_contains($line,'='))continue;
            [$key,$value]=array_map('trim',explode('=',$line,2));
            $value=trim($value," \t\n\r\0\x0B\"'");
            if($key!==''&&getenv($key)===false){putenv($key.'='.$value);$_ENV[$key]=$value;}
        }
    }
    define('VELOCE_ENV_LOADED',true);
}
require_once __DIR__.'/config.php';
function db(): PDO {
    static $pdo;
    if (!$pdo) {
        // TiDB's Vercel integration uses TIDB_*; XAMPP uses DB_*.
        // Marketplace integrations inject TIDB_* while the image has local DB_* defaults.
        $host=getenv('TIDB_HOST')?:getenv('DB_HOST')?:'127.0.0.1';
        $port=getenv('TIDB_PORT')?:getenv('DB_PORT')?:'3306';
        $name=getenv('TIDB_DATABASE')?:getenv('DB_NAME')?:'car_rental';
        $user=getenv('TIDB_USER')?:getenv('DB_USER')?:'root';
        $pass=getenv('TIDB_PASSWORD')?:getenv('DB_PASS')?:'';
        $socket=getenv('DB_SOCKET')?:'';
        $options=[
            PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES=>false,
        ];
        $localHosts=['localhost','127.0.0.1','::1'];
        $isLocal=in_array(strtolower($host),$localHosts,true)||$socket!=='';
        $sslMode=strtolower(getenv('DB_SSL_MODE')?:($isLocal?'disabled':'verify'));
        if(!$isLocal&&APP_ENV==='production'&&$sslMode!=='verify'){
            throw new RuntimeException('Remote production MySQL must use DB_SSL_MODE=verify.');
        }
        if($sslMode==='verify'){
            if(!defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT'))throw new RuntimeException('PDO MySQL TLS verification is unavailable; enable pdo_mysql.');
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT]=true;
            $ca=getenv('DB_SSL_CA')?:'';
            if($ca!==''){
                if(!is_file($ca))throw new RuntimeException('DB_SSL_CA does not point to a readable certificate file.');
                if(!defined('PDO::MYSQL_ATTR_SSL_CA'))throw new RuntimeException('PDO MySQL CA configuration is unavailable.');
                $options[PDO::MYSQL_ATTR_SSL_CA]=$ca;
            }
        }elseif($sslMode!=='disabled'){
            throw new RuntimeException('DB_SSL_MODE must be verify or disabled.');
        }
        $dsn=$socket!==''?"mysql:unix_socket=$socket;dbname=$name;charset=utf8mb4":"mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4";
        $pdo=new PDO($dsn,$user,$pass,$options);
    }
    return $pdo;
}
