<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

/*
 * Admin authentication and access control.
 *
 * Migration design notes:
 * 1. Admin accounts are stored in /data/admin_users.php, not hard-coded in PHP.
 * 2. Passwords are stored with password_hash()/password_verify(); never store plain passwords.
 * 3. Remote cloud deployment should protect the admin host with Cloudflare Zero Trust,
 *    then use this application login as the second protection layer.
 * 4. The public frontend must not expose the remote admin URL.
 */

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

function admin_config(): array
{
    try {
        return app_config();
    } catch (Throwable $e) {
        return [];
    }
}

function admin_allowed_cidrs(): array
{
    $cfg = admin_config();
    $list = $cfg['admin_allowed_cidrs'] ?? ['192.168.0.0/16', '10.0.0.0/8', '172.16.0.0/12', '127.0.0.1/32', '::1/128'];
    return is_array($list) ? array_values(array_filter(array_map('strval', $list))) : [];
}

function admin_trust_proxy_cidrs(): array
{
    $cfg = admin_config();
    $list = $cfg['admin_trust_proxy_cidrs'] ?? ['127.0.0.1/32', '::1/128'];
    return is_array($list) ? array_values(array_filter(array_map('strval', $list))) : [];
}

function admin_allowed_hosts(): array
{
    $cfg = admin_config();
    $hosts = $cfg['admin_allowed_hosts'] ?? [];
    if (!is_array($hosts)) {
        $hosts = [$hosts];
    }

    $out = [];
    foreach ($hosts as $host) {
        $host = strtolower(trim((string)$host));
        $host = preg_replace('#^https?://#i', '', $host);
        $host = preg_replace('#/.*$#', '', $host);
        $host = preg_replace('/:\d+$/', '', $host);
        if ($host !== '') {
            $out[$host] = true;
        }
    }
    return array_keys($out);
}

function admin_request_host(): string
{
    $host = strtolower(trim((string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '')));
    return preg_replace('/:\d+$/', '', $host) ?: '';
}

function admin_client_ip(): string
{
    $remote = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
    if ($remote === '') {
        return '0.0.0.0';
    }

    // Only trust forwarded headers when the immediate peer is trusted or private.
    // This avoids accepting fake X-Forwarded-For headers from the public Internet.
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
    foreach (admin_trust_proxy_cidrs() as $cidr) {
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

function admin_is_lan_allowed(): bool
{
    $ip = admin_client_ip();
    foreach (admin_allowed_cidrs() as $cidr) {
        if (ip_in_cidr($ip, $cidr)) {
            return true;
        }
    }
    return false;
}

function admin_is_allowed_host(): bool
{
    $host = admin_request_host();
    if ($host === '') {
        return false;
    }
    return in_array($host, admin_allowed_hosts(), true);
}

function admin_security_log(string $message): void
{
    $dir = dirname(__DIR__) . '/runtime/security';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    @file_put_contents($dir . '/admin-access.log', $line, FILE_APPEND | LOCK_EX);
}

function require_admin_network_access(): void
{
    if (PHP_SAPI === 'cli') return;

    $cfg = admin_config();
    $mode = strtolower(trim((string)($cfg['admin_access_mode'] ?? 'lan_only')));
    $host = admin_request_host();
    $ip = admin_client_ip();

    // Migration-friendly access modes:
    // local_only/lan_only : Synology/local deployment only.
    // domain_only         : cloud deployment; only admin_allowed_hosts may reach /admin/.
    // lan_or_domain       : transition mode.
    // public_login        : temporary testing only; still requires username/password.
    $allowed = match ($mode) {
        'public_login' => true,
        'domain_only', 'zero_trust' => admin_is_allowed_host(),
        'lan_or_domain' => admin_is_lan_allowed() || admin_is_allowed_host(),
        'local_only', 'lan_only' => admin_is_lan_allowed(),
        default => admin_is_lan_allowed(),
    };

    if ($allowed) {
        return;
    }

    admin_security_log('blocked mode=' . $mode . ' host=' . $host . ' ip=' . $ip . ' uri=' . (string)($_SERVER['REQUEST_URI'] ?? ''));
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Access denied: admin access is not allowed from this host or network.');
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

function admin_normalize_user(?array $user): ?array
{
    if (!$user) return null;
    $username = (string)($user['username'] ?? '');
    $user['id'] = (int)($user['id'] ?? 0);
    $user['username'] = $username;
    $user['display_name'] = (string)(($user['display_name'] ?? '') ?: $username);
    $role = strtolower(trim((string)($user['role'] ?? '')));
    $user['role'] = in_array($role, ['admin', 'staff'], true) ? $role : 'admin';
    $user['is_enabled'] = (int)($user['is_enabled'] ?? 1) === 1 ? 1 : 0;
    $user['last_login_at'] = (string)($user['last_login_at'] ?? '');
    $user['created_at'] = (string)($user['created_at'] ?? '');
    $user['updated_at'] = (string)($user['updated_at'] ?? '');
    return $user;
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
    $user = admin_normalize_user(db_fetch_one('SELECT * FROM admin_users WHERE id = ?', [(int)$_SESSION['admin_id']]));
    if (!$user || (int)$user['is_enabled'] !== 1) {
        admin_logout();
        return null;
    }
    return $user;
}

function require_login(): void
{
    if (!current_admin()) {
        redirect('/admin/login.php');
    }
}

function admin_is_role(string $role): bool
{
    $user = current_admin();
    return $user && (string)$user['role'] === $role;
}

function require_admin_role(string $role = 'admin'): void
{
    require_login();
    if (!admin_is_role($role)) {
        http_response_code(403);
        exit('Access denied: administrator role required.');
    }
}

function admin_login(string $username, string $password): bool
{
    $username = trim($username);
    $ip = admin_client_ip();

    $retryAfter = null;
    if (admin_login_is_locked($username, $ip, $retryAfter)) {
        admin_login_set_error('登录失败次数过多，请稍后再试。');
        return false;
    }

    $user = admin_normalize_user(db_fetch_one('SELECT * FROM admin_users WHERE username = ?', [$username]));
    if (!$user || !password_verify($password, (string)$user['password_hash'])) {
        admin_login_record_fail($username, $ip);
        admin_login_set_error('账号或密码错误。');
        return false;
    }

    if ((int)$user['is_enabled'] !== 1) {
        admin_login_record_fail($username, $ip);
        admin_login_set_error('该账号已停用，请联系管理员。');
        return false;
    }

    admin_login_clear_fail($username, $ip);
    db_exec('UPDATE admin_users SET last_login_at=? WHERE id=?', [date('Y-m-d H:i:s'), (int)$user['id']]);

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
