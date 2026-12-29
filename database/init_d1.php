<?php
/**
 * CLI helper to initialize/seed the Cloudflare D1 database from database/d1_schema.sql
 * Usage: php database/init_d1.php
 */

require_once dirname(__DIR__) . '/admin/d1_client.php';

$conn = d1_connect();
if (!$conn->isConfigured()) {
    fwrite(STDERR, "Error: CF_ACCOUNT_ID, CF_D1_DATABASE_ID, and CF_API_TOKEN must be set.\n");
    exit(1);
}

$schemaFile = __DIR__ . '/d1_schema.sql';
$sql = file_get_contents($schemaFile);
if ($sql === false) {
    fwrite(STDERR, "Error: Unable to read {$schemaFile}\n");
    exit(1);
}

$result = $conn->query($sql);
if ($result === false) {
    fwrite(STDERR, "D1 initialization failed: {$conn->error}\n");
    exit(1);
}

echo "Cloudflare D1 schema and seed data applied successfully.\n";
