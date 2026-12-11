<?php
declare(strict_types=1);

/** Queue mail in MySQL; request handlers never wait for an SMTP connection. */
function queue_email(string $to,string $subject,string $template,array $payload=[]):bool{
    if(!filter_var($to,FILTER_VALIDATE_EMAIL))return false;
    try{
        $q=db()->prepare("INSERT INTO mail_outbox(recipient_email,subject,template,payload_json,status,available_at) VALUES(?,?,?,?,'pending',UTC_TIMESTAMP())");
        return $q->execute([$to,substr($subject,0,190),$template,json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)]);
    }catch(Throwable $error){error_log('Could not queue VELOCE email: '.$error->getMessage());return false;}
}

function queue_user_email(int $userId,string $subject,string $template,array $payload=[]):bool{
    try{$q=db()->prepare('SELECT email FROM users WHERE id=?');$q->execute([$userId]);$email=(string)$q->fetchColumn();return queue_email($email,$subject,$template,$payload);}
    catch(Throwable $error){error_log('Could not look up email recipient: '.$error->getMessage());return false;}
}
