<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.cookie_secure', is_https_request() ? '1' : '0');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => is_https_request(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
    if (empty($_SESSION['__session_init'])) {
        session_regenerate_id(true);
        $_SESSION['__session_init'] = time();
    }
}

const ADMIN_LOGIN_WINDOW_SECONDS = 900;
const ADMIN_LOGIN_MAX_ATTEMPTS = 8;
const ADMIN_LOGIN_LOCK_SECONDS = 900;
const ADMIN_ALLOWED_CIDRS = ['192.168.1.0/24', '127.0.0.1/32', '::1/128'];
const ADMIN_TRUST_PROXY_CIDRS = ['127.0.0.1/32', '::1/128'];

function admin_client_ip(): string
{
    $remote = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
    if ($remote === '') {
        return '0.0.0.0';
    }

    // If request comes from trusted/local proxy or private network hop,
    // prefer forwarded headers to recover real client IP.
    if (admin_is_trusted_proxy($remote) || admin_is_private_or_loopback_ip($remote)) {
        $cf = trim((string)($_SERVER['HTTP_CF_CONNECTING_IP'] ?? ''));
        if (filter_var($cf, FILTER_VALIDATE_IP)) {
            return $cf;
        }

        $xri = trim((string)($_SERVER['HTTP_X_REAL_IP'] ?? ''));
        if (filter_var($xri, FILTER_VALIDATE_IP)) {
            return $xri;
        }

        $xff = trim((string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''));
        if ($xff !== '') {
            $parts = array_map('trim', explode(',', $xff));
            // Walk from right to left to prefer proxy-appended entries.
            for ($i = count($parts) - 1; $i >= 0; $i--) {
                $candidate = $parts[$i] ?? '';
                if (filter_var($candidate, FILTER_VALIDATE_IP)) {
                    return $candidate;
                }
            }
        }
    }

    return $remote;
}

function ip_in_cidr(string $ip, string $cidr): bool
{
    $ip = trim($ip);
    $cidr = trim($cidr);
    if ($ip === '' || $cidr === '' || !str_contains($cidr, '/')) {
        return false;
    }

    [$subnet, $maskBitsText] = explode('/', $cidr, 2);
    $subnet = trim($subnet);
    $maskBits = (int)trim($maskBitsText);

    // IPv6 quick path.
    if (str_contains($ip, ':') || str_contains($subnet, ':')) {
        if (!function_exists('inet_pton')) return false;
        $ipBin = @inet_pton($ip);
        $subnetBin = @inet_pton($subnet);
        if ($ipBin === false || $subnetBin === false || strlen($ipBin) !== strlen($subnetBin)) {
            return false;
        }
        $maxBits = strlen($ipBin) * 8;
        if ($maskBits < 0 || $maskBits > $maxBits) return false;
        $bytes = intdiv($maskBits, 8);
        $bits = $maskBits % 8;
        if ($bytes > 0 && substr($ipBin, 0, $bytes) !== substr($subnetBin, 0, $bytes)) {
            return false;
        }
        if ($bits === 0) return true;
        $mask = (0xFF00 >> $bits) & 0xFF;
        return ((ord($ipBin[$bytes]) & $mask) === (ord($subnetBin[$bytes]) & $mask));
    }

    // IPv4.
    $ipLong = ip2long($ip);
    $subnetLong = ip2long($subnet);
    if ($ipLong === false || $subnetLong === false || $maskBits < 0 || $maskBits > 32) {
        return false;
    }
    $mask = $maskBits === 0 ? 0 : (~((1 << (32 - $maskBits)) - 1)) & 0xFFFFFFFF;
    return (($ipLong & $mask) === ($subnetLong & $mask));
}

function admin_is_trusted_proxy(string $ip): bool
{
    foreach (ADMIN_TRUST_PROXY_CIDRS as $cidr) {
        if (ip_in_cidr($ip, $cidr)) {
            return true;
        }
    }
    return false;
}

function admin_is_private_or_loopback_ip(string $ip): bool
{
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        return false;
    }

    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        return ip_in_cidr($ip, '10.0.0.0/8')
            || ip_in_cidr($ip, '172.16.0.0/12')
            || ip_in_cidr($ip, '192.168.0.0/16')
            || ip_in_cidr($ip, '127.0.0.0/8');
    }

    return ip_in_cidr($ip, '::1/128')
        || ip_in_cidr($ip, 'fc00::/7')
        || ip_in_cidr($ip, 'fe80::/10');
}

function admin_security_log(string $message): void
{
    $dir = dirname(__DIR__) . '/runtime/security';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    @file_put_contents($dir . '/admin-ip.log', $line, FILE_APPEND | LOCK_EX);
}

function require_admin_network_access(): void
{
    if (PHP_SAPI === 'cli') return;
    $ip = admin_client_ip();
    $remote = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
    $cf = trim((string)($_SERVER['HTTP_CF_CONNECTING_IP'] ?? ''));
    $xff = trim((string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''));
    $xri = trim((string)($_SERVER['HTTP_X_REAL_IP'] ?? ''));

    admin_security_log('admin_access_check ip=' . $ip . ' remote=' . $remote . ' cf=' . $cf . ' xri=' . $xri . ' xff=' . $xff);

    foreach (ADMIN_ALLOWED_CIDRS as $cidr) {
        if (ip_in_cidr($ip, $cidr)) {
            return;
        }
    }
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Access denied: admin is only available from LAN.');
}

require_admin_network_access();

function admin_throttle_dir(): string
{
    $dir = dirname(__DIR__) . '/runtime/security';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    return $dir;
}

function admin_throttle_file(string $username, string $ip): string
{
    $key = strtolower(trim($username)) . '|' . trim($ip);
    return admin_throttle_dir() . '/login_' . hash('sha256', $key) . '.json';
}

function admin_throttle_read(string $username, string $ip): array
{
    $file = admin_throttle_file($username, $ip);
    if (!is_file($file)) {
        return ['fails' => [], 'lock_until' => 0];
    }
    $raw = @file_get_contents($file);
    $data = json_decode((string)$raw, true);
    if (!is_array($data)) {
        return ['fails' => [], 'lock_until' => 0];
    }
    $fails = array_values(array_filter(array_map('intval', (array)($data['fails'] ?? []))));
    $lockUntil = (int)($data['lock_until'] ?? 0);
    return ['fails' => $fails, 'lock_until' => $lockUntil];
}

function admin_throttle_write(string $username, string $ip, array $data): void
{
    $file = admin_throttle_file($username, $ip);
    @file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE), LOCK_EX);
}

function admin_login_set_error(string $message): void
{
    $_SESSION['_admin_login_error'] = $message;
}

function admin_login_last_error(): string
{
    $msg = (string)($_SESSION['_admin_login_error'] ?? '');
    unset($_SESSION['_admin_login_error']);
    return $msg;
}

function admin_login_is_locked(string $username, string $ip, ?int &$retryAfter = null): bool
{
    $retryAfter = null;
    $state = admin_throttle_read($username, $ip);
    $now = time();
    $state['fails'] = array_values(array_filter($state['fails'], static fn (int $ts): bool => $ts > ($now - ADMIN_LOGIN_WINDOW_SECONDS)));

    if ((int)$state['lock_until'] > $now) {
        $retryAfter = (int)$state['lock_until'] - $now;
        admin_throttle_write($username, $ip, $state);
        return true;
    }

    if ((int)$state['lock_until'] !== 0 && (int)$state['lock_until'] <= $now) {
        $state['lock_until'] = 0;
        admin_throttle_write($username, $ip, $state);
    }
    return false;
}

function admin_login_record_fail(string $username, string $ip): void
{
    $state = admin_throttle_read($username, $ip);
    $now = time();
    $fails = array_values(array_filter($state['fails'], static fn (int $ts): bool => $ts > ($now - ADMIN_LOGIN_WINDOW_SECONDS)));
    $fails[] = $now;

    $lockUntil = 0;
    if (count($fails) >= ADMIN_LOGIN_MAX_ATTEMPTS) {
        $lockUntil = $now + ADMIN_LOGIN_LOCK_SECONDS;
    }

    admin_throttle_write($username, $ip, ['fails' => $fails, 'lock_until' => $lockUntil]);
}

function admin_login_clear_fail(string $username, string $ip): void
{
    $file = admin_throttle_file($username, $ip);
    if (is_file($file)) {
        @unlink($file);
    }
}

function current_admin(): ?array
{
    if (empty($_SESSION['admin_id'])) return null;
    $expected = (string)($_SESSION['admin_ua_hash'] ?? '');
    $currentUa = hash('sha256', (string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
    if ($expected !== '' && !hash_equals($expected, $currentUa)) {
        admin_logout();
        return null;
    }
    return db_fetch_one('SELECT id, username FROM admin_users WHERE id = ?', [(int)$_SESSION['admin_id']]);
}

function require_login(): void
{
    if (!current_admin()) {
        redirect('/admin/login.php');
    }
}

function admin_login(string $username, string $password): bool
{
    $username = trim($username);
    $ip = admin_client_ip();

    $retryAfter = null;
    if (admin_login_is_locked($username, $ip, $retryAfter)) {
        $wait = max(1, (int)ceil(((int)$retryAfter) / 60));
        admin_login_set_error('Too many failed attempts. Please try again later.');
        return false;
    }

    $user = db_fetch_one('SELECT * FROM admin_users WHERE username = ?', [$username]);
    if (!$user || !password_verify($password, $user['password_hash'])) {
        admin_login_record_fail($username, $ip);
        admin_login_set_error('Invalid username or password.');
        return false;
    }

    admin_login_clear_fail($username, $ip);
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int)$user['id'];
    $_SESSION['admin_name'] = $user['username'];
    $_SESSION['admin_ua_hash'] = hash('sha256', (string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
    unset($_SESSION['_admin_login_error']);
    return true;
}

function admin_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

