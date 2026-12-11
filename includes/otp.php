<?php
declare(strict_types=1);

/** Replaceable delivery boundary: mock mode is intentionally usable offline for college demos. */
function deliver_otp(string $channel,string $destination,string $code):bool {
    $provider=strtolower(getenv('OTP_PROVIDER')?:((getenv('SMTP_HOST')&&getenv('SMTP_USER')&&getenv('SMTP_PASS'))?'smtp':'mock'));
    if($channel==='email'&&$provider==='smtp'){
        require_once __DIR__.'/mailer.php';
        return queue_email($destination,'Your VELOCE verification code','otp',['code'=>$code,'expires_minutes'=>AUTH_OTP_TTL_MINUTES]);
    }
    if($provider!=='mock'&&$provider!=='smtp')throw new RuntimeException('OTP_PROVIDER must be mock or smtp.');
    // The queue remains optional for classroom installs without SMTP credentials.
    return true;
}

function create_otp_challenge(?int $userId,string $channel,string $destination,string $purpose):array {
    $provider=strtolower(getenv('OTP_PROVIDER')?:((getenv('SMTP_HOST')&&getenv('SMTP_USER')&&getenv('SMTP_PASS'))?'smtp':'mock'));
    $code=(string)random_int(100000,999999);
    $pepper=getenv('OTP_PEPPER')?:throw new RuntimeException('OTP_PEPPER must be configured.');
    $hash=hash_hmac('sha256',$code,$pepper);
    $q=db()->prepare('INSERT INTO auth_challenges(user_id,channel,destination,purpose,code_hash,expires_at,request_ip) VALUES(?,?,?,?,?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL '.AUTH_OTP_TTL_MINUTES.' MINUTE),?)');
    $q->execute([$userId,$channel,$destination,$purpose,$hash,request_ip_binary()]);
    if(!deliver_otp($channel,$destination,$code)&&$provider==='smtp')throw new RuntimeException('The verification email could not be queued. Check the mail outbox migration and SMTP configuration.');
    $showMockCode=$provider==='mock'&&(APP_ENV==='local'||filter_var(getenv('OTP_DEMO_MODE')?:'false',FILTER_VALIDATE_BOOLEAN));
    return ['challenge_id'=>(int)db()->lastInsertId(),'development_code'=>$showMockCode?$code:null];
}
