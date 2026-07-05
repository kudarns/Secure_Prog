<?php

declare(strict_types=1);

require_once __DIR__ . '/Env.php';
require_once __DIR__ . '/CryptoVault.php';

Env::load(__DIR__ . '/../.env');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method Not Allowed']);
    exit;
}

$medicalPayload = $_POST['payload'] ?? '';

if ($medicalPayload === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing payload field.']);
    exit;
}

$key = Env::get('CRYPTO_VAULT_KEY');
if ($key === null) {
    http_response_code(500);
    error_log('[crypto_vault] CRYPTO_VAULT_KEY is not configured.');
    echo json_encode(['status' => 'error', 'message' => 'Server misconfiguration.']);
    exit;
}

try {
    $vault = new CryptoVault($key);
    $encryptedEnvelope = $vault->encrypt($medicalPayload);

    echo json_encode([
        'status' => 'vaulted',
        'data' => $encryptedEnvelope,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    error_log('[crypto_vault] encryption failure: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Encryption engine failure.']);
}
