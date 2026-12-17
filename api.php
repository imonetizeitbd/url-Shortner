<?php
declare(strict_types=1);

/*
 * ShortLink by Monir Hasan
 * Sales Manager & Affiliate Specialist at iMonetizeit
 * Updates: https://monirimonetizeit.com/index.php
 * Copyright (c) 2026 Monir Hasan. All rights reserved.
 */

// Leave empty to auto-detect the current domain and installation directory.
// Set an explicit value such as https://sho.rt when using a proxy or short domain.
define('APP_BASE_URL', '');
define('URLS_FILE', __DIR__ . '/urls.json');
define('RATELIMIT_FILE', __DIR__ . '/ratelimit.json');
define('RATE_LIMIT_MAX', 10);
define('RATE_LIMIT_WINDOW', 600);
define('MAX_RECENT_CODES', 50);

ini_set('display_errors', '0');
error_reporting(E_ALL);

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), geolocation=(), microphone=()');
header('Cache-Control: no-store');

function jsonResponse(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(
        $payload,
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE |
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT |
        JSON_THROW_ON_ERROR
    );
    exit;
}

function errorResponse(int $status, string $code, string $message, ?string $field = null): void
{
    $error = [
        'code' => $code,
        'message' => $message,
    ];

    if ($field !== null) {
        $error['field'] = $field;
    }

    jsonResponse(['success' => false, 'error' => $error], $status);
}

function defaultUrlData(): array
{
    return [
        'urls' => new stdClass(),
        'created_at' => gmdate('c'),
    ];
}

// Every operation locks the actual data file. Updates are decoded, modified, and
// written while holding the same lock, preventing lost writes between requests.
function withLockedJson(string $path, array $default, callable $callback, bool $write)
{
    $handle = @fopen($path, 'c+');
    if ($handle === false) {
        throw new RuntimeException('Unable to open JSON storage. Check directory permissions.');
    }

    try {
        if (!flock($handle, LOCK_EX)) {
            throw new RuntimeException('Unable to lock JSON storage.');
        }

        try {
            if (!rewind($handle)) {
                throw new RuntimeException('Unable to rewind JSON storage.');
            }

            $contents = stream_get_contents($handle);
            if ($contents === false) {
                throw new RuntimeException('Unable to read JSON storage.');
            }

            $mustInitialize = trim($contents) === '';
            if ($mustInitialize) {
                $data = $default;
            } else {
                try {
                    $data = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
                } catch (JsonException $exception) {
                    throw new RuntimeException('JSON storage is invalid; automatic overwrite was prevented.');
                }
            }

            if (!is_array($data)) {
                throw new RuntimeException('JSON storage must contain an object at its root.');
            }

            $result = $callback($data);

            if ($write || $mustInitialize) {
                writeLockedJson($handle, $path, $data);
            }

            return $result;
        } finally {
            flock($handle, LOCK_UN);
        }
    } finally {
        fclose($handle);
    }
}

function writeLockedJson($handle, string $path, array $data): void
{
    // Keep mapping containers as JSON objects, including when they are empty.
    if (isset($data['urls']) && $data['urls'] === []) {
        $data['urls'] = new stdClass();
    }
    $jsonData = $data === [] ? new stdClass() : $data;

    $json = json_encode(
        $jsonData,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE |
        JSON_THROW_ON_ERROR
    ) . PHP_EOL;

    if (!rewind($handle) || !ftruncate($handle, 0)) {
        throw new RuntimeException('Unable to prepare JSON storage for writing.');
    }

    $length = strlen($json);
    $offset = 0;
    while ($offset < $length) {
        $written = fwrite($handle, substr($json, $offset));
        if ($written === false || $written === 0) {
            throw new RuntimeException('Unable to write JSON storage completely.');
        }
        $offset += $written;
    }

    if (!fflush($handle)) {
        throw new RuntimeException('Unable to flush JSON storage.');
    }

    // The web server must own this file; .htaccess provides the primary access block.
    @chmod($path, 0640);
}

function readLockedJson(string $path, array $default): array
{
    return withLockedJson($path, $default, function (&$data): array {
        // Reading through the same helper also initializes a missing empty file safely.
        return $data;
    }, false);
}

function updateLockedJson(string $path, array $default, callable $callback)
{
    return withLockedJson($path, $default, $callback, true);
}

function normalizeUrlData(array &$data): void
{
    if (!isset($data['urls']) || !is_array($data['urls'])) {
        $data['urls'] = [];
    }

    if (!array_key_exists('created_at', $data)) {
        $data['created_at'] = gmdate('c');
    }
}

function isValidDestination(string $url): bool
{
    if ($url === '' || strlen($url) > 2048 || preg_match('/[\x00-\x1F\x7F]/', $url)) {
        return false;
    }

    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        return false;
    }

    $scheme = parse_url($url, PHP_URL_SCHEME);
    return is_string($scheme) && in_array(strtolower($scheme), ['http', 'https'], true);
}

function isValidAlias(string $alias): bool
{
    return preg_match('/\A[a-z0-9_-]{3,32}\z/', $alias) === 1;
}

function isValidCode(string $code): bool
{
    return preg_match('/\A[a-z0-9_-]{1,32}\z/', $code) === 1;
}

function isReservedCode(string $code): bool
{
    // The filesystem check also protects aliases that collide with added asset folders.
    return in_array($code, ['api', 'index'], true) || file_exists(__DIR__ . '/' . $code);
}

function randomCode(): string
{
    $characters = '0123456789abcdefghijklmnopqrstuvwxyz';
    $code = '';
    for ($index = 0; $index < 5; $index++) {
        $code .= $characters[random_int(0, strlen($characters) - 1)];
    }
    return $code;
}

function baseUrl(): string
{
    if (APP_BASE_URL !== '') {
        return rtrim(APP_BASE_URL, '/');
    }

    $https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443);
    $host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
    $hostPattern = '/\A(?:\[[0-9A-Fa-f:.]+\]|[A-Za-z0-9](?:[A-Za-z0-9.-]*[A-Za-z0-9])?)(?::[0-9]{1,5})?\z/';

    if (!is_string($host) || preg_match($hostPattern, $host) !== 1) {
        $host = 'localhost';
    }

    $directory = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/api.php')));
    $directory = ($directory === '.' || $directory === '/') ? '' : rtrim($directory, '/');

    return ($https ? 'https' : 'http') . '://' . $host . $directory;
}

function clientIp(): string
{
    // Do not trust forwarding headers unless the host is explicitly configured as a proxy.
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    return filter_var($ip, FILTER_VALIDATE_IP) !== false ? $ip : 'unknown';
}

function enforceRateLimit(): void
{
    $now = time();
    $key = 'ip_' . hash('sha256', clientIp());

    $result = updateLockedJson(RATELIMIT_FILE, [], function (&$data) use ($key, $now) {
        foreach ($data as $storedKey => $entry) {
            if (!is_array($entry)
                || !isset($entry['window_start'])
                || (int) $entry['window_start'] < $now - (RATE_LIMIT_WINDOW * 2)
            ) {
                unset($data[$storedKey]);
            }
        }

        $entry = $data[$key] ?? null;
        $inCurrentWindow = is_array($entry)
            && isset($entry['window_start'])
            && (int) $entry['window_start'] + RATE_LIMIT_WINDOW > $now;

        if ($inCurrentWindow && (int) ($entry['count'] ?? 0) >= RATE_LIMIT_MAX) {
            return [
                'allowed' => false,
                'retry_after' => max(1, (int) $entry['window_start'] + RATE_LIMIT_WINDOW - $now),
            ];
        }

        if (!$inCurrentWindow) {
            $entry = ['window_start' => $now, 'count' => 0];
        }

        $entry['count'] = (int) ($entry['count'] ?? 0) + 1;
        $data[$key] = $entry;

        return ['allowed' => true, 'retry_after' => 0];
    });

    if (!$result['allowed']) {
        $retryAfter = (int) $result['retry_after'];
        header('Retry-After: ' . $retryAfter);
        errorResponse(
            429,
            'RATE_LIMITED',
            'Too many links were created from this connection. Please try again in ' . $retryAfter . ' seconds.'
        );
    }
}

function handleShorten(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        header('Allow: POST');
        errorResponse(405, 'METHOD_NOT_ALLOWED', 'Use POST to create a short link.');
    }

    if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 8192) {
        errorResponse(413, 'PAYLOAD_TOO_LARGE', 'The request is too large.');
    }

    $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
    if (stripos($contentType, 'application/json') !== 0) {
        errorResponse(415, 'UNSUPPORTED_MEDIA_TYPE', 'Send the request as application/json.');
    }

    $rawInput = file_get_contents('php://input');
    if ($rawInput === false || trim($rawInput) === '') {
        errorResponse(400, 'EMPTY_BODY', 'Please provide a URL to shorten.');
    }

    try {
        $input = json_decode($rawInput, true, 32, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        errorResponse(400, 'INVALID_JSON', 'The request contains invalid JSON.');
    }

    if (!is_array($input)) {
        errorResponse(400, 'INVALID_INPUT', 'The request must be a JSON object.');
    }

    $url = isset($input['url']) && is_string($input['url']) ? trim($input['url']) : '';
    if ($url === '') {
        errorResponse(422, 'URL_REQUIRED', 'Please enter a URL to shorten.', 'url');
    }
    if (!isValidDestination($url)) {
        errorResponse(
            422,
            'INVALID_URL',
            'Enter a valid URL beginning with http:// or https:// (maximum 2,048 characters).',
            'url'
        );
    }

    $alias = $input['alias'] ?? '';
    if ($alias === null) {
        $alias = '';
    }
    if (!is_string($alias)) {
        errorResponse(422, 'INVALID_ALIAS', 'The custom alias must be text.', 'alias');
    }
    $alias = trim($alias);

    if ($alias !== '' && !isValidAlias($alias)) {
        errorResponse(
            422,
            'INVALID_ALIAS',
            'Custom aliases must be 3–32 characters using only a–z, 0–9, hyphens, and underscores.',
            'alias'
        );
    }

    enforceRateLimit();

    $result = updateLockedJson(URLS_FILE, defaultUrlData(), function (&$data) use ($url, $alias) {
        normalizeUrlData($data);

        if ($alias !== '') {
            if (isReservedCode($alias)) {
                return ['error' => 'ALIAS_RESERVED'];
            }
            if (isset($data['urls'][$alias])) {
                return ['error' => 'ALIAS_TAKEN'];
            }
            $code = $alias;
        } else {
            $code = null;
            for ($attempt = 0; $attempt < 30; $attempt++) {
                $candidate = randomCode();
                if (!isset($data['urls'][$candidate]) && !isReservedCode($candidate)) {
                    $code = $candidate;
                    break;
                }
            }

            if ($code === null) {
                return ['error' => 'CODE_GENERATION_FAILED'];
            }
        }

        $record = [
            'url' => $url,
            'created_at' => gmdate('c'),
            'clicks' => 0,
        ];
        $data['urls'][$code] = $record;

        return ['code' => $code, 'record' => $record];
    });

    if (isset($result['error'])) {
        if ($result['error'] === 'ALIAS_TAKEN') {
            errorResponse(409, 'ALIAS_TAKEN', 'That custom alias is already taken. Try another one.', 'alias');
        }
        if ($result['error'] === 'ALIAS_RESERVED') {
            errorResponse(422, 'ALIAS_RESERVED', 'That alias is reserved by the application. Try another one.', 'alias');
        }
        errorResponse(503, 'CODE_GENERATION_FAILED', 'A unique code could not be generated. Please try again.');
    }

    $code = $result['code'];
    $record = $result['record'];
    jsonResponse([
        'success' => true,
        'data' => [
            'code' => $code,
            'short_url' => baseUrl() . '/' . rawurlencode($code),
            'original_url' => $record['url'],
            'created_at' => $record['created_at'],
            'clicks' => $record['clicks'],
        ],
    ], 201);
}

function handleStats(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        header('Allow: GET');
        errorResponse(405, 'METHOD_NOT_ALLOWED', 'Use GET to retrieve click counts.');
    }

    $rawCodes = $_GET['codes'] ?? '';
    if (!is_string($rawCodes)) {
        errorResponse(422, 'INVALID_CODES', 'The codes parameter must be a comma-separated string.');
    }

    if (trim($rawCodes) === '') {
        jsonResponse(['success' => true, 'data' => ['links' => new stdClass()]]);
    }

    $codes = array_values(array_unique(array_filter(
        array_map('trim', explode(',', $rawCodes)),
        function (string $code): bool {
            return $code !== '';
        }
    )));

    if (count($codes) > MAX_RECENT_CODES) {
        errorResponse(422, 'TOO_MANY_CODES', 'Request no more than ' . MAX_RECENT_CODES . ' links at once.');
    }

    foreach ($codes as $code) {
        if (!isValidCode($code)) {
            errorResponse(422, 'INVALID_CODE', 'One or more requested short codes are invalid.');
        }
    }

    $links = readLockedJson(URLS_FILE, defaultUrlData());
    normalizeUrlData($links);
    $response = [];

    foreach ($codes as $code) {
        if (!isset($links['urls'][$code]) || !is_array($links['urls'][$code])) {
            continue;
        }

        $record = $links['urls'][$code];
        $response[$code] = [
            'original_url' => (string) ($record['url'] ?? ''),
            'created_at' => (string) ($record['created_at'] ?? ''),
            'clicks' => max(0, (int) ($record['clicks'] ?? 0)),
        ];
    }

    jsonResponse([
        'success' => true,
        'data' => ['links' => (object) $response],
    ]);
}

function redirectNotFound(string $code): void
{
    http_response_code(404);
    header('Content-Type: text/html; charset=UTF-8');

    $safeCode = htmlspecialchars($code, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $homeUrl = htmlspecialchars(baseUrl() . '/', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    echo '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Link not found</title>
    <style>
        body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f8fafc;color:#0f172a;font-family:system-ui,sans-serif}
        main{max-width:32rem;margin:1rem;padding:2.5rem;text-align:center;background:#fff;border:1px solid #e2e8f0;border-radius:1.5rem;box-shadow:0 20px 50px #0f172a12}
        strong{display:block;margin:1rem 0;overflow-wrap:anywhere;color:#4f46e5}p{color:#64748b;line-height:1.6}
        a{display:inline-block;margin-top:1rem;padding:.75rem 1.25rem;border-radius:.75rem;background:#4f46e5;color:#fff;text-decoration:none;font-weight:600}
    </style>
</head>
<body><main><h1>Short link not found</h1><strong>' . $safeCode . '</strong><p>This link may have been removed, or the address may be incorrect.</p><a href="' . $homeUrl . '">Create a short link</a></main></body>
</html>';
    exit;
}

function handleRedirect(string $code): void
{
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($method, ['GET', 'HEAD'], true)) {
        header('Allow: GET, HEAD');
        errorResponse(405, 'METHOD_NOT_ALLOWED', 'Short links support GET and HEAD requests.');
    }

    if (!isValidCode($code)) {
        redirectNotFound($code);
    }

    $record = withLockedJson(URLS_FILE, defaultUrlData(), function (&$data) use ($code, $method) {
        normalizeUrlData($data);
        if (!isset($data['urls'][$code]) || !is_array($data['urls'][$code])) {
            return null;
        }

        if ($method === 'GET') {
            $data['urls'][$code]['clicks'] = max(0, (int) ($data['urls'][$code]['clicks'] ?? 0)) + 1;
        }

        return $data['urls'][$code];
    }, $method === 'GET');

    if (!is_array($record)) {
        redirectNotFound($code);
    }

    $destination = (string) ($record['url'] ?? '');
    if (!isValidDestination($destination)) {
        throw new RuntimeException('A stored destination failed validation and was not followed.');
    }

    // A temporary redirect prevents browsers from caching away future click counts.
    header('Location: ' . $destination, true, 302);
    exit;
}

try {
    if (isset($_GET['code']) && is_string($_GET['code'])) {
        handleRedirect($_GET['code']);
    }

    $action = isset($_GET['action']) && is_string($_GET['action']) ? $_GET['action'] : '';
    if ($action === 'shorten') {
        handleShorten();
    }
    if ($action === 'stats') {
        handleStats();
    }

    errorResponse(404, 'ENDPOINT_NOT_FOUND', 'The requested API endpoint does not exist.');
} catch (Throwable $exception) {
    error_log('URL shortener: ' . $exception->getMessage());
    errorResponse(500, 'SERVER_ERROR', 'The server could not complete the request. Check storage permissions or try again later.');
}
