<?php
declare(strict_types=1);
require_once __DIR__.'/../config/db.php';

/** Keep logins shared across serverless instances when MySQL is used. */
final class VeloceSessionHandler implements SessionHandlerInterface {
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }
    public function read(string $id): string|false {
        $query=db()->prepare('SELECT payload FROM app_sessions WHERE id=? AND expires_at>UTC_TIMESTAMP()');
        $query->execute([$id]);
        return $query->fetchColumn() ?: '';
    }
    public function write(string $id, string $data): bool {
        $expires=gmdate('Y-m-d H:i:s',time()+(int)ini_get('session.gc_maxlifetime'));
        $query=db()->prepare('INSERT INTO app_sessions(id,payload,expires_at) VALUES(?,?,?) ON DUPLICATE KEY UPDATE payload=VALUES(payload),expires_at=VALUES(expires_at)');
        return $query->execute([$id,$data,$expires]);
    }
    public function destroy(string $id): bool {
        $query=db()->prepare('DELETE FROM app_sessions WHERE id=?');
        return $query->execute([$id]);
    }
    public function gc(int $max_lifetime): int|false {
        $query=db()->prepare('DELETE FROM app_sessions WHERE expires_at<=UTC_TIMESTAMP()');
        return $query->execute() ? $query->rowCount() : false;
    }
}

if(session_status()!==PHP_SESSION_ACTIVE){
    ini_set('session.use_strict_mode','1');
    ini_set('session.use_only_cookies','1');
    session_name('VELOCESESSID');
    session_set_cookie_params([
        'lifetime'=>0,
        'path'=>BASE_URL!==''?BASE_URL.'/':'/',
        'secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off',
        'httponly'=>true,
        'samesite'=>'Lax',
    ]);
    $dbHost=strtolower(getenv('DB_HOST')?:getenv('TIDB_HOST')?:'127.0.0.1');
    $dbSocket=getenv('DB_SOCKET')?:'';
    $localDb=in_array($dbHost,['localhost','127.0.0.1','::1'],true)||$dbSocket!=='';
    if(!$localDb)session_set_save_handler(new VeloceSessionHandler(),true);
    session_start();
}
