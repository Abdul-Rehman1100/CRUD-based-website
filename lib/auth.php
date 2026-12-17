<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

/*
 * Stateless admin authentication: a signed, expiring, HttpOnly cookie
 * (serverless functions cannot rely on PHP file sessions) + a CSRF token
 * that must be sent in the X-CSRF-Token header for every write request.
 */

const AUTH_COOKIE = 'student_admin';
const AUTH_LIFETIME = 28800; // 8 hours

function authConfig(): array
{
    $config = [
        'username' => env('ADMIN_USER'),
        'password' => env('ADMIN_PASS'),
        'secret' => env('APP_AUTH_SECRET'),
    ];
    if ($config['username'] === '' || $config['password'] === '' || strlen($config['secret']) < 32) {
        respond(500, ['message' => 'Admin login is not configured. Set ADMIN_USER, ADMIN_PASS and a 32+ character APP_AUTH_SECRET.']);
    }
    return $config;
}

function base64UrlEncode(string $value): string
{
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
}

function base64UrlDecode(string $value)
{
    return base64_decode(strtr($value, '-_', '+/'), true);
}

function authSign(string $value, string $secret): string
{
    return base64UrlEncode(hash_hmac('sha256', $value, $secret, true));
}

function authSetCookie(string $value, int $expires): void
{
    $secure = env('VERCEL') === '1' || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    setcookie(AUTH_COOKIE, $value, [
        'expires' => $expires,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
}

function authLogin(array $config): void
{
    $payload = [
        'username' => $config['username'],
        'csrf' => bin2hex(random_bytes(32)),
        'expires' => time() + AUTH_LIFETIME,
    ];
    $encoded = base64UrlEncode(json_encode($payload));
    authSetCookie($encoded . '.' . authSign($encoded, $config['secret']), $payload['expires']);
}

function authLogout(): void
{
    authSetCookie('', time() - 3600);
}

function authSession(array $config): ?array
{
    $parts = explode('.', (string) ($_COOKIE[AUTH_COOKIE] ?? ''));
    if (count($parts) !== 2 || !hash_equals(authSign($parts[0], $config['secret']), $parts[1])) {
        return null;
    }

    $json = base64UrlDecode($parts[0]);
    $payload = $json === false ? null : json_decode($json, true);
    if (
        !is_array($payload)
        || !is_string($payload['username'] ?? null)
        || !is_string($payload['csrf'] ?? null)
        || !is_int($payload['expires'] ?? null)
        || $payload['expires'] < time()
        || !hash_equals($config['username'], $payload['username'])
    ) {
        return null;
    }
    return $payload;
}

/* Stops the request unless it comes from a signed-in admin with a valid CSRF token. */
function requireAdmin(): array
{
    $session = authSession(authConfig());
    if ($session === null) {
        respond(401, ['message' => 'Please sign in as admin to change student records.']);
    }
    $csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($csrf) || !hash_equals($session['csrf'], $csrf)) {
        respond(403, ['message' => 'Your session token expired. Refresh the page and try again.']);
    }
    return $session;
}
