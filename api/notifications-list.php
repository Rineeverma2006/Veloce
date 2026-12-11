<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';
require_once __DIR__.'/../includes/functions.php';
require_user();
$userId=(int)current_user()['id'];
$count=db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND read_at IS NULL');
$count->execute([$userId]);
$query=db()->prepare('SELECT id,type,title,body,action_url,created_at,read_at FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 12');
$query->execute([$userId]);
json_out(['unread'=>(int)$count->fetchColumn(),'items'=>$query->fetchAll()]);
