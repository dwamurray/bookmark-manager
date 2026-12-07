<?php
/**
 * Simple session authentication + basic brute-force protection.
 * Optional IP allowlist (set $allowed_ips in config.local.php).
 */

declare(strict_types=1);

session_start();

$localConfig = __DIR__ . '/config.local.php';
if (!is_file($localConfig)) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Missing config.local.php']);
    exit;
}
require $localConfig;

// Optional: $auth_password_hash (bcrypt), $allowed_ips (array of IPs or CIDRs)
// If $auth_password_hash is empty, auth is disabled (open access).

function clientIp(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function isIpAllowed(): bool
{
    global $allowed_ips;
    if (empty($allowed_ips) || !is_array($allowed_ips)) {
        return true; // no restriction configured
    }
    $ip = clientIp();
    foreach ($allowed_ips as $allowed) {
        if ($ip === $allowed || str_starts_with($ip, rtrim($allowed, '*'))) {
            return true;
        }
    }
    return false;
}

function isLoggedIn(): bool
{
    return !empty($_SESSION['auth_ok']);
}

function requireAuth(): void
{
    if (!isIpAllowed()) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Access denied from this IP.']);
        exit;
    }

    global $auth_password_hash;
    if (empty($auth_password_hash)) {
        return; // auth disabled
    }

    if (!isLoggedIn()) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Authentication required.']);
        exit;
    }
}

function checkRateLimit(): void
{
    $file = sys_get_temp_dir() . '/bm_login_' . md5(clientIp());
    $now  = time();
    $data = ['attempts' => 0, 'until' => 0];

    if (is_file($file)) {
        $data = json_decode(file_get_contents($file), true) ?: $data;
    }

    if ($data['until'] > $now) {
        $wait = $data['until'] - $now;
        http_response_code(429);
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => "Too many attempts. Try again in {$wait}s."]);
        exit;
    }

    // reset window after 15 minutes of quiet
    if ($now - ($data['last'] ?? 0) > 900) {
        $data = ['attempts' => 0, 'until' => 0];
    }

    $data['last'] = $now;
    $data['attempts']++;

    if ($data['attempts'] >= 5) {
        $data['until'] = $now + 300; // 5-minute lockout
        $data['attempts'] = 0;
    }

    file_put_contents($file, json_encode($data));
}

function clearRateLimit(): void
{
    $file = sys_get_temp_dir() . '/bm_login_' . md5(clientIp());
    @unlink($file);
}
