<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/session.php';
require_once __DIR__.'/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['message' => 'Method not allowed.'], 405);
}
verify_csrf();

$name = trim((string)($_POST['name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$message = trim((string)($_POST['message'] ?? ''));
if (strlen($name) < 2 || strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190 || strlen($message) < 10 || strlen($message) > 5000) {
    json_out(['message' => 'Please provide a name, valid email and a message of 10 to 5000 characters.'], 422);
}

try {
    $statement = db()->prepare('INSERT INTO contact_messages(name,email,subject,message) VALUES(?,?,?,?)');
    $statement->execute([$name, $email, 'Website enquiry', $message]);
    json_out(['message' => 'Thanks for reaching out. Our team will be in touch.']);
} catch (Throwable $error) {
    error_log('Contact form save failed: '.$error->getMessage());
    json_out(['message' => 'Your message could not be saved. Please try again.'], 500);
}
