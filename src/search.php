<?php

declare(strict_types=1);

require_once __DIR__ . '/db_config.php';
function escapeLikeWildcards(string $value): string
{
    return str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $value);
}

header('Content-Type: text/html; charset=UTF-8');

$keyword = $_GET['keyword'] ?? '';

if (mb_strlen($keyword, 'UTF-8') > 100) {
    http_response_code(400);
    echo 'Invalid search term.';
    exit;
}


$pattern = '%' . escapeLikeWildcards($keyword) . '%';
$stmt = $conn->prepare(
    "SELECT id, name, illness_history FROM patient_records WHERE name LIKE :pattern ESCAPE '\\\\'"
);
$stmt->execute(['pattern' => $pattern]);
$rows = $stmt->fetchAll();

$safeKeyword = htmlspecialchars($keyword, ENT_QUOTES | ENT_HTML5, 'UTF-8');

if (count($rows) > 0) {
    foreach ($rows as $row) {
        $safeName = htmlspecialchars($row['name'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $safeHistory = htmlspecialchars($row['illness_history'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        echo "<div>Result found for keyword: {$safeKeyword}<br>";
        echo "Patient: {$safeName} | History: {$safeHistory}</div><hr>";
    }
} else {
    echo "No records found for: {$safeKeyword}";
}
