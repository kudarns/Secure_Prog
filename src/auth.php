<?php

declare(strict_types=1);

require_once __DIR__ . '/db_config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method Not Allowed']);
    exit;
}

$username = $_POST['username'] ?? '';
$inputKey = $_POST['auth_key'] ?? '';


if (!mb_check_encoding($inputKey, 'UTF-8') || mb_strlen($inputKey, 'UTF-8') > 256) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid credential format.']);
    exit;
}

if ($username === '' || !mb_check_encoding($username, 'UTF-8') || mb_strlen($username, 'UTF-8') > 100) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid credential format.']);
    exit;
}

$stmt = $conn->prepare(
    'SELECT auth_key_hash, role FROM staff_credentials WHERE username = :username LIMIT 1'
);
$stmt->execute(['username' => $username]);
$staff = $stmt->fetch();

$dummyHash = '$argon2id$v=19$m=131072,t=4,p=2$MVRITURaY0t0RS9xcVViMA$f1KUSi6tfCn30BSWKKD0n+A+jLTPCPA2SVndA+VucAE';
$hashToVerify = $staff['auth_key_hash'] ?? $dummyHash;

$isValid = password_verify($inputKey, $hashToVerify) && $staff !== false;

if ($isValid) {
    http_response_code(200);
    echo json_encode(['status' => 'granted', 'role' => $staff['role']]);
} else {
    http_response_code(401);
    echo json_encode(['status' => 'denied', 'message' => 'Access Denied.']);
}
