<?php
require_once __DIR__ . '/d1_client.php';

$conn = d1_connect();
if (!$conn->isConfigured()) {
    http_response_code(500);
    die('Cloudflare D1 is not configured. Please set CF_ACCOUNT_ID, CF_D1_DATABASE_ID, and CF_API_TOKEN.');
}
