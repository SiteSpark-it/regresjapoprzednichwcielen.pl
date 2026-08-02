<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    analytics_respond(['error' => 'method_not_allowed'], 405);
}

$contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
if (strpos($contentType, 'application/json') !== 0) {
    analytics_respond(['error' => 'unsupported_media_type'], 415);
}

$config = analytics_config();
$site = analytics_site((string)($config['site'] ?? 'regresjapoprzednichwcielen.pl'));
$origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
$allowedOrigins = ['https://' . $site, 'https://www.' . $site];
if ($origin !== '' && !in_array($origin, $allowedOrigins, true)) {
    analytics_respond(['error' => 'origin_not_allowed'], 403);
}
if (strtolower((string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '')) === 'cross-site') {
    analytics_respond(['error' => 'cross_site_not_allowed'], 403);
}

$ip = analytics_client_ip();
if ($ip !== '' && in_array($ip, (array)($config['excluded_ips'] ?? []), true)) {
    analytics_respond(['ok' => true, 'ignored' => 'excluded_ip'], 202);
}

$rawBody = file_get_contents('php://input') ?: '';
if (strlen($rawBody) > 20000) {
    analytics_respond(['error' => 'payload_too_large'], 413);
}

$input = json_decode($rawBody, true);
if (!is_array($input)) {
    analytics_respond(['error' => 'invalid_json'], 400);
}

$allowedTypes = ['pageview', 'click', 'hover', 'heartbeat', 'session_end', 'engagement'];
$type = (string)($input['type'] ?? '');
if (!in_array($type, $allowedTypes, true)) {
    analytics_respond(['error' => 'invalid_type'], 422);
}
if (isset($input['form_payload']) || isset($input['lead']) || isset($input['fields'])) {
    analytics_respond(['error' => 'form_payload_not_allowed'], 422);
}

$ingestKey = trim((string)($config['ingest_key'] ?? ''));
if ($ingestKey === '' || strpos($ingestKey, 'CHANGE_ME') !== false) {
    analytics_respond(['error' => 'missing_ingest_key'], 503);
}

$page = analytics_path($input['page'] ?? '/');
$forward = [
    'type' => $type,
    'site' => $site,
    'sid' => analytics_id($input['sid'] ?? '', 64),
    'vid' => analytics_id($input['vid'] ?? '', 80),
    'page' => $page,
    'url' => analytics_own_url($input['url'] ?? '', $site, $page),
    'title' => analytics_text($input['title'] ?? '', 180),
    'ref' => analytics_url($input['ref'] ?? ''),
    'tz' => analytics_text($input['tz'] ?? '', 80),
    'lang' => analytics_text($input['lang'] ?? '', 24),
    'viewport' => analytics_token($input['viewport'] ?? '', 32),
    'screen' => analytics_token($input['screen'] ?? '', 32),
    'element' => analytics_text($input['element'] ?? '', 120),
    'href' => analytics_url($input['href'] ?? ''),
    'durationMs' => analytics_int($input['durationMs'] ?? 0, 0, 86400000),
    'event_id' => analytics_id($input['event_id'] ?? '', 96),
    'sequence_no' => analytics_int($input['sequence_no'] ?? 0, 0, 1000000),
    'landing_page' => analytics_path($input['landing_page'] ?? $page),
    'scroll_depth' => analytics_int($input['scroll_depth'] ?? 0, 0, 100),
    'device' => analytics_device($input['device'] ?? ''),
    'utm_source' => analytics_text($input['utm_source'] ?? '', 80),
    'utm_medium' => analytics_text($input['utm_medium'] ?? '', 80),
    'utm_campaign' => analytics_text($input['utm_campaign'] ?? '', 120),
    'entry_source' => analytics_text($input['entry_source'] ?? '', 180),
    'is_session_entry' => analytics_int($input['is_session_entry'] ?? 0, 0, 1),
    'session_pages' => analytics_paths($input['session_pages'] ?? []),
];

if ($type === 'pageview') {
    $forward = array_merge($forward, analytics_geolocate($ip));
}

$body = json_encode($forward, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($body === false) {
    analytics_respond(['error' => 'encode_failed'], 500);
}

$signature = 'sha256=' . hash_hmac('sha256', $body, $ingestKey);
$result = analytics_forward(
    (string)($config['hub_endpoint'] ?? 'https://instytutregresji.pl/backend/analytics.php'),
    $body,
    (string)($config['ingest_key_id'] ?? $site),
    $signature,
    (int)($config['timeout'] ?? 4)
);

if (!$result['ok']) {
    analytics_respond(['error' => 'hub_unavailable', 'status' => $result['status']], 502);
}

analytics_respond(['ok' => true], 202);

function analytics_config(): array {
    $private = dirname(__DIR__, 2) . '/.private-analytics/regresjapoprzednichwcielen.php';
    $local = __DIR__ . '/lead-config.php';
    $example = __DIR__ . '/lead-config.example.php';
    $path = is_file($private) ? $private : (is_file($local) ? $local : $example);
    $config = is_file($path) ? require $path : [];
    return is_array($config) ? $config : [];
}

function analytics_respond(array $payload, int $status): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function analytics_client_ip(): string {
    foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $key) {
        $parts = explode(',', (string)($_SERVER[$key] ?? ''));
        foreach ($parts as $part) {
            $ip = trim($part);
            if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
        }
    }
    return '';
}

function analytics_site(string $value): string {
    $site = strtolower(trim($value));
    $site = preg_replace('/^https?:\/\//', '', $site) ?: '';
    $site = preg_replace('/\/.*$/', '', $site) ?: '';
    $site = preg_replace('/^www\./', '', $site) ?: '';
    $site = preg_replace('/[^a-z0-9.-]/', '', $site) ?: '';
    return substr($site ?: 'regresjapoprzednichwcielen.pl', 0, 120);
}

function analytics_text($value, int $max): string {
    $text = trim(strip_tags((string)$value));
    $text = preg_replace('/\s+/u', ' ', $text) ?: '';
    if (function_exists('mb_substr')) return mb_substr($text, 0, $max, 'UTF-8');
    return substr($text, 0, $max);
}

function analytics_id($value, int $max): string {
    $id = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$value) ?: '';
    return substr($id, 0, $max);
}

function analytics_token($value, int $max): string {
    $token = preg_replace('/[^a-zA-Z0-9_.:x-]/', '', (string)$value) ?: '';
    return substr($token, 0, $max);
}

function analytics_int($value, int $min, int $max): int {
    return max($min, min($max, (int)$value));
}

function analytics_path($value): string {
    $path = parse_url((string)$value, PHP_URL_PATH);
    $path = is_string($path) && $path !== '' ? $path : '/';
    $path = '/' . ltrim($path, '/');
    return substr($path, 0, 255);
}

function analytics_paths($value): array {
    if (!is_array($value)) return [];
    $paths = [];
    foreach (array_slice($value, -24) as $path) {
        $paths[] = analytics_path($path);
    }
    return array_values(array_unique($paths));
}

function analytics_url($value): string {
    $url = trim((string)$value);
    if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) return '';
    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    if (!in_array($scheme, ['http', 'https'], true)) return '';
    return substr($url, 0, 500);
}

function analytics_own_url($value, string $site, string $page): string {
    $url = analytics_url($value);
    $host = strtolower((string)parse_url($url, PHP_URL_HOST));
    $host = preg_replace('/^www\./', '', $host) ?: '';
    if ($url !== '' && $host === $site) return $url;
    return 'https://' . $site . $page;
}

function analytics_device($value): string {
    $device = strtolower((string)$value);
    return in_array($device, ['mobile', 'tablet', 'desktop'], true) ? $device : '';
}

function analytics_geolocate(string $ip): array {
    $empty = ['country' => '', 'country_code' => '', 'region' => '', 'city' => '', 'lat' => null, 'lon' => null];
    if ($ip === '' || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
        return $empty;
    }
    $url = 'http://ip-api.com/json/' . urlencode($ip) . '?fields=status,country,countryCode,regionName,city,lat,lon';
    $context = stream_context_create(['http' => ['timeout' => 2, 'ignore_errors' => true]]);
    $raw = @file_get_contents($url, false, $context);
    $geo = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($geo) || ($geo['status'] ?? '') !== 'success') return $empty;
    return [
        'country' => analytics_text($geo['country'] ?? '', 80),
        'country_code' => analytics_token($geo['countryCode'] ?? '', 4),
        'region' => analytics_text($geo['regionName'] ?? '', 120),
        'city' => analytics_text($geo['city'] ?? '', 120),
        'lat' => isset($geo['lat']) && is_numeric($geo['lat']) ? (float)$geo['lat'] : null,
        'lon' => isset($geo['lon']) && is_numeric($geo['lon']) ? (float)$geo['lon'] : null,
    ];
}

function analytics_forward(string $endpoint, string $body, string $keyId, string $signature, int $timeout): array {
    $headers = [
        'Content-Type: application/json',
        'X-IR-Hub-Key: ' . str_replace(["\r", "\n"], '', $keyId),
        'X-IR-Hub-Signature: ' . $signature,
    ];
    if (function_exists('curl_init')) {
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => max(2, $timeout),
        ]);
        curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        return ['ok' => $status >= 200 && $status < 300, 'status' => $status ?: $error];
    }
    $context = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => implode("\r\n", $headers),
        'content' => $body,
        'timeout' => max(2, $timeout),
        'ignore_errors' => true,
    ]]);
    @file_get_contents($endpoint, false, $context);
    $status = 0;
    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $match)) {
        $status = (int)$match[1];
    }
    return ['ok' => $status >= 200 && $status < 300, 'status' => $status];
}
