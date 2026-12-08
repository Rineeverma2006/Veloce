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
        $host=getenv('DB_HOST')?:'127.0.0.1';
        $port=getenv('DB_PORT')?:'3306';
        $name=getenv('DB_NAME')?:'car_rental';
        $user=getenv('DB_USER')?:'root';
        $pass=getenv('DB_PASS')?:'';
        $socket=getenv('DB_SOCKET')?:'';
        $options=[
            PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES=>false,
        ];
        $ca=getenv('DB_SSL_CA');
        if ($ca && defined('PDO::MYSQL_ATTR_SSL_CA')) {
            $options[PDO::MYSQL_ATTR_SSL_CA]=$ca;
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT]=true;
        }
        $dsn=$socket!==''?"mysql:unix_socket=$socket;dbname=$name;charset=utf8mb4":"mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4";
        $pdo=new PDO($dsn,$user,$pass,$options);
    }
    return $pdo;
}

