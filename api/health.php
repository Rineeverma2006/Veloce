<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/functions.php';

try {
    db()->query('SELECT 1');
    $host=strtolower(getenv('DB_HOST')?:getenv('TIDB_HOST')?:'127.0.0.1');
    $local=in_array($host,['localhost','127.0.0.1','::1'],true)||(getenv('DB_SOCKET')?:'')!=='';
    json_out([
        'ok'=>true,
        'database'=>'connected',
        'storage_mode'=>$local?'bundled_demo_database':'external_mysql',
        'durable_storage'=>!$local,
    ]);
} catch(Throwable $error) {
    error_log('VELOCE health check database error: '.$error->getMessage());
    $host=strtolower(getenv('DB_HOST')?:getenv('TIDB_HOST')?:'127.0.0.1');
    $local=in_array($host,['localhost','127.0.0.1','::1'],true)||(getenv('DB_SOCKET')?:'')!=='';
    json_out(['ok'=>false,'database'=>'unavailable','storage_mode'=>$local?'bundled_demo_database':'external_mysql','durable_storage'=>!$local,'message'=>'The database is not reachable.'],503);
}
