<?php
declare(strict_types=1);

interface DriverVerificationProvider {
    /** Return a decision hint only; final approval always belongs to a human reviewer. */
    public function screen(array $profile):array;
}

final class MockDriverVerificationProvider implements DriverVerificationProvider {
    public function screen(array $profile):array {
        // Local mode deliberately avoids sending identity documents to an external service.
        return ['provider'=>'mock','decision'=>'manual_review','face_match'=>'not_configured','checks'=>['licence_format'=>'passed','licence_expiry'=>'passed','duplicate_identity'=>'passed'],'message'=>'External DL/face-match provider is not configured; route to the review queue.'];
    }
}

function driver_verification_provider():DriverVerificationProvider {
    $provider=strtolower(getenv('KYC_PROVIDER')?:'mock');
    if($provider==='mock')return new MockDriverVerificationProvider();
    throw new RuntimeException('Only the mock identity screening provider is configured in this build.');
}
