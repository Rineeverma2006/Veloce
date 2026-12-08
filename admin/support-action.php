<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';require_once __DIR__.'/../includes/functions.php';require_admin_permission('support.manage');
if($_SERVER['REQUEST_METHOD']!=='POST')go('admin/support.php');verify_csrf();
$id=(int)($_POST['ticket_id']??0);$message=trim((string)($_POST['message']??''));$status=(string)($_POST['status']??'in_progress');
if(!in_array($status,['in_progress','waiting_user','resolved','closed'],true)||strlen($message)>5000){$_SESSION['flash_error']='Invalid ticket update.';go('admin/support.php');}
$pdo=db();$q=$pdo->prepare('SELECT user_id FROM support_tickets WHERE id=?');$q->execute([$id]);$owner=(int)$q->fetchColumn();if(!$owner){http_response_code(404);exit('Ticket not found.');}
$pdo->beginTransaction();if($message!=='')$pdo->prepare('INSERT INTO support_replies(ticket_id,admin_id,message) VALUES(?,?,?)')->execute([$id,$_SESSION['admin']['id'],$message]);$pdo->prepare('UPDATE support_tickets SET status=?,assigned_admin_id=?,updated_at=UTC_TIMESTAMP() WHERE id=?')->execute([$status,$_SESSION['admin']['id'],$id]);if($message!=='')$pdo->prepare('INSERT INTO notifications(user_id,type,title,body,action_url) VALUES(?,?,?,?,?)')->execute([$owner,'support','Support team replied','Your ticket #'.$id.' has a new reply.','index.php?page=ticket&id='.$id]);$pdo->commit();audit_event('support.ticket_updated','support_ticket',$id,['status'=>$status]);go('admin/support.php?status='.$status);
