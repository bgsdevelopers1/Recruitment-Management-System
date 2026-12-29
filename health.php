<?php
header('Content-Type: application/json');

require_once __DIR__ . '/admin/d1_client.php';

$conn = d1_connect();
$configured = $conn->isConfigured();

$response = [
    'status' => 'ok',
    'service' => 'recruitment-management-system',
    'db_configured' => $configured,
    'db_name' => d1_env('CF_D1_DATABASE_NAME', 'recruitmentmanagementsystem'),
];

if (isset($_GET['check']) && $_GET['check'] === 'db') {
    if (!$configured) {
        http_response_code(500);
        $response['status'] = 'error';
        $response['db_connected'] = false;
        $response['error'] = 'Missing CF_ACCOUNT_ID, CF_D1_DATABASE_ID, or CF_API_TOKEN.';
        echo json_encode($response);
        exit;
    }

    $res = $conn->query('SELECT COUNT(*) AS vacancy_count FROM vacancy');
    if ($res instanceof D1Result) {
        $row = $res->fetch_assoc();
        $response['db_connected'] = true;
        $response['vacancy_count'] = (int)($row['vacancy_count'] ?? 0);
    } else {
        http_response_code(500);
        $response['status'] = 'error';
        $response['db_connected'] = false;
        $response['error'] = $conn->error;
    }
}

echo json_encode($response);
