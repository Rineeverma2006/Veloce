<?php
declare(strict_types=1);

/** Replaceable delivery boundary: mock mode is intentionally usable offline for college demos. */
function deliver_otp(string $channel,string $destination,string $code):bool {
    $provider=strtolower(getenv('OTP_PROVIDER')?:'mock');
    if($provider!=='mock')throw new RuntimeException('Only the mock OTP provider is configured in this local build.');
    // No SMS/email provider is contacted. The code is returned only in APP_ENV=local.
    return true;
}

function create_otp_challenge(?int $userId,string $channel,string $destination,string $purpose):array {
    $code=(string)random_int(100000,999999);
    $pepper=getenv('OTP_PEPPER')?:'local-demo-otp-change-before-hosting';
    $hash=hash_hmac('sha256',$code,$pepper);
    $q=db()->prepare('INSERT INTO auth_challenges(user_id,channel,destination,purpose,code_hash,expires_at,request_ip) VALUES(?,?,?,?,?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL '.AUTH_OTP_TTL_MINUTES.' MINUTE),?)');
    $q->execute([$userId,$channel,$destination,$purpose,$hash,request_ip_binary()]);
    deliver_otp($channel,$destination,$code);
    return ['challenge_id'=>(int)db()->lastInsertId(),'development_code'=>APP_ENV==='local'?$code:null];
}
