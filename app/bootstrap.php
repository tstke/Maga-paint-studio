<?php
declare(strict_types=1);
$config = require __DIR__ . '/config.php';
require __DIR__ . '/db.php';
require __DIR__ . '/calculator.php';

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
if (!$https && PHP_SAPI !== 'cli' && !preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $host)) {
    header("Location: https://$host" . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301); exit;
}
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

$token = $_COOKIE['owner'] ?? '';
if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
    $token = bin2hex(random_bytes(32));
    setcookie('owner', $token, ['expires' => time() + 31536000, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
}
define('OWNER', hash('sha256', $token));
define('CSRF', hash_hmac('sha256', 'csrf', $token));
define('BASE', $config['base_url']);

set_exception_handler(function (Throwable $ex): void {
    error_log((string) $ex);
    http_response_code(500);
    echo 'Something went wrong. Please try again shortly.';
});

function e($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function post(string $k): string { $v = $_POST[$k] ?? ''; return is_string($v) ? trim($v) : ''; }
function get(string $k): string { $v = $_GET[$k] ?? ''; return is_string($v) ? trim($v) : ''; }
function length(string $v): int { return (int) preg_match_all('/./su', $v); }
function go(string $path): void { header('Location: ' . BASE . $path, true, 303); exit; }
function query(string $sql, array $args = []): PDOStatement { $s = db()->prepare($sql); $s->execute($args); return $s; }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . CSRF . '">'; }
function check_csrf(): void { if (!hash_equals(CSRF, post('csrf'))) { http_response_code(400); exit('Session expired. Go back and reload.'); } }
function swatch(string $hex, string $id = ''): string {
    return '<svg class="swatch" viewBox="0 0 10 4" preserveAspectRatio="none" role="img" aria-label="Colour ' . e($hex) . '"><rect ' . ($id ? "id=\"$id\" " : '') . 'width="10" height="4" fill="' . e($hex) . '"/></svg>';
}
// Honeypot plus at most 20 saves per 10 minutes per IP address.
function guard_save(): void {
    check_csrf();
    if (post('website') !== '') { http_response_code(400); exit('Rejected.'); }
    $ip = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '');
    $n = query('SELECT COUNT(*) FROM rate_limits WHERE client_hash = ? AND created_at > NOW() - INTERVAL 10 MINUTE', [$ip])->fetchColumn();
    if ($n >= 20) { http_response_code(429); exit('Too many saves. Try again in a few minutes.'); }
    query('INSERT INTO rate_limits (client_hash) VALUES (?)', [$ip]);
}
