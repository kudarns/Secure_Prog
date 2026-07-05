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

$envelope = $_POST['envelope'] ?? '';

if ($envelope === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing envelope field.']);
    exit;
}

$key = Env::get('CRYPTO_VAULT_KEY');
if ($key === null) {
    http_response_code(500);
    error_log('[vault_decrypt] CRYPTO_VAULT_KEY is not configured.');
    echo json_encode(['status' => 'error', 'message' => 'Server misconfiguration.']);
    exit;
}

try {
    $vault = new CryptoVault($key);
    $plaintext = $vault->decrypt($envelope);

    echo json_encode(['status' => 'unvaulted', 'data' => $plaintext]);
} catch (AeadAuthenticationException $e) {
    http_response_code(400);
    error_log('[vault_decrypt] AEAD authentication failed: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Payload failed authentication.']);
} catch (Throwable $e) {
    http_response_code(500);
    error_log('[vault_decrypt] unexpected failure: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Decryption engine failure.']);
}
