<?php
/**
 * Cloudflare D1 HTTP REST API Client (mysqli-compatible subset)
 *
 * Reads configuration from environment variables (or optional root .env file):
 *   CF_ACCOUNT_ID
 *   CF_D1_DATABASE_ID
 *   CF_API_TOKEN
 */

if (!function_exists('d1_load_env')) {
    function d1_load_env(): void
    {
        static $loaded = false;
        if ($loaded) {
            return;
        }
        $loaded = true;

        $envPath = dirname(__DIR__) . '/.env';
        if (!is_file($envPath) || !is_readable($envPath)) {
            return;
        }

        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $pos = strpos($trimmed, '=');
            if ($pos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $pos));
            $val = trim(substr($trimmed, $pos + 1));
            if (
                (str_starts_with($val, '"') && str_ends_with($val, '"')) ||
                (str_starts_with($val, "'") && str_ends_with($val, "'"))
            ) {
                $val = substr($val, 1, -1);
            }
            if ($key !== '' && getenv($key) === false) {
                putenv("{$key}={$val}");
                $_ENV[$key] = $val;
            }
        }
    }
}

if (!function_exists('d1_env')) {
    function d1_env(string $key, string $default = ''): string
    {
        d1_load_env();
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return (string)$val;
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return (string)$_ENV[$key];
        }
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return (string)$_SERVER[$key];
        }
        return $default;
    }
}

if (!class_exists('D1Result')) {
    class D1Result
    {
        public int $num_rows = 0;
        /** @var array<int, array<string, mixed>> */
        private array $rows = [];
        private int $cursor = 0;

        /**
         * @param array<int, array<string, mixed>> $rows
         */
        public function __construct(array $rows)
        {
            $this->rows = array_values($rows);
            $this->num_rows = count($this->rows);
        }

        /**
         * @return array<string, mixed>|null
         */
        public function fetch_assoc(): ?array
        {
            if ($this->cursor >= $this->num_rows) {
                return null;
            }
            return $this->rows[$this->cursor++];
        }

        /**
         * @return array<int, mixed>|null
         */
        public function fetch_row(): ?array
        {
            $assoc = $this->fetch_assoc();
            if ($assoc === null) {
                return null;
            }
            return array_values($assoc);
        }

        /**
         * Mimics mysqli_result::fetch_array() (MYSQLI_BOTH by default).
         *
         * @return array<int|string, mixed>|null
         */
        public function fetch_array(int $mode = 3): ?array
        {
            $assoc = $this->fetch_assoc();
            if ($assoc === null) {
                return null;
            }
            if ($mode === 1) { // MYSQLI_ASSOC
                return $assoc;
            }
            if ($mode === 2) { // MYSQLI_NUM
                return array_values($assoc);
            }
            // MYSQLI_BOTH (3)
            $both = [];
            $idx = 0;
            foreach ($assoc as $k => $v) {
                $both[$idx++] = $v;
                $both[$k] = $v;
            }
            return $both;
        }

        public function data_seek(int $offset = 0): bool
        {
            if ($offset < 0 || ($this->num_rows > 0 && $offset >= $this->num_rows)) {
                return false;
            }
            $this->cursor = $offset;
            return true;
        }

        public function free(): void
        {
            $this->rows = [];
            $this->num_rows = 0;
            $this->cursor = 0;
        }
    }
}

if (!class_exists('D1Connection')) {
    class D1Connection
    {
        public string $error = '';
        public int $errno = 0;
        public int $insert_id = 0;
        public int $affected_rows = 0;

        private string $accountId;
        private string $databaseId;
        private string $apiToken;
        private string $endpoint;
        /** @var \CurlHandle|resource|null */
        private $ch = null;

        public function __construct(string $accountId, string $databaseId, string $apiToken)
        {
            $this->accountId = trim($accountId);
            $this->databaseId = trim($databaseId);
            $this->apiToken = trim($apiToken);
            $this->endpoint = sprintf(
                'https://api.cloudflare.com/client/v4/accounts/%s/d1/database/%s/query',
                rawurlencode($this->accountId),
                rawurlencode($this->databaseId)
            );
        }

        public function isConfigured(): bool
        {
            return $this->accountId !== '' && $this->databaseId !== '' && $this->apiToken !== '';
        }

        /**
         * Executes raw SQL (compatible with $conn->query($sql)).
         *
         * @return D1Result|bool
         */
        public function query(string $sql)
        {
            $normalized = $this->translateMysqlSyntax($sql);
            return $this->execute($normalized, []);
        }

        /**
         * Executes parameterized SQL against Cloudflare D1 REST API.
         *
         * @param array<int, mixed> $params
         * @return D1Result|bool
         */
        public function execute(string $sql, array $params = [])
        {
            $this->error = '';
            $this->errno = 0;

            if (!$this->isConfigured()) {
                $this->error = 'Cloudflare D1 credentials are not configured (CF_ACCOUNT_ID, CF_D1_DATABASE_ID, CF_API_TOKEN).';
                $this->errno = 500;
                error_log('[D1] ' . $this->error);
                return false;
            }

            if (!function_exists('curl_init')) {
                $this->error = 'PHP cURL extension is required for Cloudflare D1.';
                $this->errno = 500;
                error_log('[D1] ' . $this->error);
                return false;
            }

            $payload = ['sql' => $sql];
            if (!empty($params)) {
                $payload['params'] = array_values($params);
            }

            $jsonBody = json_encode($payload, JSON_UNESCAPED_UNICODE);
            if ($jsonBody === false) {
                $this->error = 'Failed to encode D1 query JSON: ' . json_last_error_msg();
                $this->errno = 500;
                return false;
            }

            if ($this->ch === null) {
                $this->ch = curl_init($this->endpoint);
            } else {
                curl_setopt($this->ch, CURLOPT_URL, $this->endpoint);
            }

            curl_setopt_array($this->ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_HTTPHEADER => [
                    'Authorization: Bearer ' . $this->apiToken,
                    'Content-Type: application/json',
                ],
                CURLOPT_POSTFIELDS => $jsonBody,
            ]);

            $raw = curl_exec($this->ch);
            if ($raw === false) {
                $this->error = 'D1 cURL error: ' . curl_error($this->ch);
                $this->errno = curl_errno($this->ch);
                error_log('[D1] ' . $this->error);
                return false;
            }

            $httpCode = (int)curl_getinfo($this->ch, CURLINFO_HTTP_CODE);
            $decoded = json_decode((string)$raw, true);

            if (!is_array($decoded) || empty($decoded['success'])) {
                $errMsg = 'HTTP ' . $httpCode;
                if (is_array($decoded) && !empty($decoded['errors'][0]['message'])) {
                    $errMsg .= ' - ' . $decoded['errors'][0]['message'];
                    $this->errno = (int)($decoded['errors'][0]['code'] ?? $httpCode);
                } else {
                    $this->errno = $httpCode ?: 500;
                }
                $this->error = 'D1 query failed: ' . $errMsg;
                error_log('[D1] ' . $this->error . ' | SQL: ' . $sql);
                return false;
            }

            $first = $decoded['result'][0] ?? [];
            $meta = $first['meta'] ?? [];
            $this->insert_id = (int)($meta['last_row_id'] ?? 0);
            $this->affected_rows = (int)($meta['changes'] ?? 0);

            if ($this->isResultSetQuery($sql)) {
                $rows = $first['results'] ?? [];
                return new D1Result(is_array($rows) ? $rows : []);
            }

            return true;
        }

        public function real_escape_string(string $value): string
        {
            return str_replace(["\0", "'"], ['', "''"], $value);
        }

        public function close(): bool
        {
            if ($this->ch !== null) {
                curl_close($this->ch);
                $this->ch = null;
            }
            return true;
        }

        private function isResultSetQuery(string $sql): bool
        {
            $trimmed = ltrim($sql);
            return (bool)preg_match('/^(SELECT|PRAGMA|WITH|EXPLAIN)\b/i', $trimmed)
                || (bool)preg_match('/\bRETURNING\b/i', $trimmed);
        }

        /**
         * Translates legacy MySQL `INSERT INTO tbl SET col1 = val1, ...` to SQLite `INSERT INTO tbl (...) VALUES (...)`.
         */
        private function translateMysqlSyntax(string $sql): string
        {
            if (preg_match('/^\s*INSERT\s+INTO\s+`?([a-zA-Z0-9_]+)`?\s+SET\s+(.+)$/is', $sql, $m)) {
                $table = $m[1];
                $assignments = $this->splitSqlAssignments($m[2]);
                if (!empty($assignments)) {
                    $cols = [];
                    $vals = [];
                    foreach ($assignments as [$col, $val]) {
                        $cols[] = $col;
                        $vals[] = $val;
                    }
                    return sprintf(
                        'INSERT INTO %s (%s) VALUES (%s)',
                        $table,
                        implode(', ', $cols),
                        implode(', ', $vals)
                    );
                }
            }
            return $sql;
        }

        /**
         * @return array<int, array{0: string, 1: string}>
         */
        private function splitSqlAssignments(string $expr): array
        {
            $pairs = [];
            $len = strlen($expr);
            $buf = '';
            $inSingle = false;
            $inDouble = false;

            for ($i = 0; $i < $len; $i++) {
                $ch = $expr[$i];
                $prev = $i > 0 ? $expr[$i - 1] : '';
                if ($ch === "'" && !$inDouble && $prev !== '\\') {
                    $inSingle = !$inSingle;
                } elseif ($ch === '"' && !$inSingle && $prev !== '\\') {
                    $inDouble = !$inDouble;
                } elseif ($ch === ',' && !$inSingle && !$inDouble) {
                    $pairs[] = $buf;
                    $buf = '';
                    continue;
                }
                $buf .= $ch;
            }
            if (trim($buf) !== '') {
                $pairs[] = $buf;
            }

            $out = [];
            foreach ($pairs as $pair) {
                $eqPos = strpos($pair, '=');
                if ($eqPos === false) {
                    return [];
                }
                $col = trim(substr($pair, 0, $eqPos));
                $val = trim(substr($pair, $eqPos + 1));
                $out[] = [$col, $val];
            }
            return $out;
        }
    }
}

if (!function_exists('d1_connect')) {
    function d1_connect(): D1Connection
    {
        static $instance = null;
        if ($instance instanceof D1Connection) {
            return $instance;
        }

        $instance = new D1Connection(
            d1_env('CF_ACCOUNT_ID'),
            d1_env('CF_D1_DATABASE_ID'),
            d1_env('CF_API_TOKEN')
        );
        return $instance;
    }
}
