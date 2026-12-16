<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

function ems_e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ems_csrf_token(): string
{
    if (empty($_SESSION['ems_csrf_token'])) {
        $_SESSION['ems_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['ems_csrf_token'];
}

function ems_valid_csrf($token): bool
{
    return is_string($token)
        && isset($_SESSION['ems_csrf_token'])
        && hash_equals($_SESSION['ems_csrf_token'], $token);
}

function ems_role(): ?string
{
    if (!empty($_SESSION['login_email'])) {
        return 'employee';
    }
    if (!empty($_SESSION['admin-username'])) {
        return 'admin';
    }
    return null;
}

function ems_base_url(): string
{
    $scriptPath = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/'));
    foreach (['/Employee/', '/Admin/', '/Assistant/', '/Account/'] as $marker) {
        $position = strpos($scriptPath, $marker);
        if ($position !== false) {
            return substr($scriptPath, 0, $position + 1);
        }
    }
    return rtrim(str_replace('\\', '/', dirname($scriptPath)), '/') . '/';
}

function ems_verify_password(string $password, string $storedPassword): bool
{
    return password_verify($password, $storedPassword) || hash_equals($storedPassword, $password);
}

function ems_is_legacy_password(string $storedPassword): bool
{
    return password_get_info($storedPassword)['algo'] === null
        || password_get_info($storedPassword)['algo'] === 0;
}

function ems_set_flash(string $type, string $message): void
{
    $_SESSION['ems_flash'] = ['type' => $type, 'message' => $message];
}

function ems_take_flash(): ?array
{
    if (empty($_SESSION['ems_flash'])) {
        return null;
    }
    $flash = $_SESSION['ems_flash'];
    unset($_SESSION['ems_flash']);
    return $flash;
}
