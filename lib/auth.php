<?php
declare(strict_types=1);

function authRespond(int $status, array $body): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function authConfiguration(): array
{
    $local = [];
    $localConfigPath = dirname(__DIR__) . '/auth-config.local.php';
    if (is_file($localConfigPath)) {
        $loaded = require $localConfigPath;
        if (is_array($loaded)) {
            $local = $loaded;
        }
    }

    $config = [
        'username' => getenv('ADMIN_USER') ?: ($local['ADMIN_USER'] ?? ''),
        'password' => getenv('ADMIN_PASS') ?: ($local['ADMIN_PASS'] ?? ''),
        'secret' => getenv('APP_AUTH_SECRET') ?: ($local['APP_AUTH_SECRET'] ?? ''),
    ];

    if ($config['username'] === '' || $config['password'] === '' || strlen($config['secret']) < 32) {
        authRespond(500, ['message' => 'Admin login is not configured. Set ADMIN_USER, ADMIN_PASS, and a 32-character APP_AUTH_SECRET.']);
    }

    return $config;
}

function authBase64UrlEncode(string $value): string
{
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
}

function authCreateToken(array $config): array
{
    $payload = [
        'username' => $config['username'],
        'csrf' => bin2hex(random_bytes(32)),
        'expires' => time() + 28800,
    ];
    $encodedPayload = authBase64UrlEncode(json_encode($payload, JSON_THROW_ON_ERROR));
    $signature = authBase64UrlEncode(hash_hmac('sha256', $encodedPayload, $config['secret'], true));

    return [$encodedPayload . '.' . $signature, $payload];
}

function authCookieOptions(int $expires): array
{
    return [
        'expires' => $expires,
        'path' => '/',
        'secure' => getenv('VERCEL') === '1' || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Strict',
    ];
}

function authSetCookie(string $value, int $expires): void
{
    setcookie('student_admin', $value, authCookieOptions($expires));
}

function authCurrentSession(array $config): ?array
{
    $token = $_COOKIE['student_admin'] ?? '';
    $parts = explode('.', $token);
    if (count($parts) !== 2) {
        return null;
    }

    $expectedSignature = authBase64UrlEncode(hash_hmac('sha256', $parts[0], $config['secret'], true));
    if (!hash_equals($expectedSignature, $parts[1])) {
        return null;
    }

    $encodedPayload = strtr($parts[0], '-_', '+/');
    $payloadJson = base64_decode($encodedPayload, true);
    if ($payloadJson === false) {
        return null;
    }

    try {
        $payload = json_decode($payloadJson, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        return null;
    }

    if (
        !is_array($payload)
        || !isset($payload['username'], $payload['csrf'], $payload['expires'])
        || !is_string($payload['username'])
        || !is_string($payload['csrf'])
        || !is_int($payload['expires'])
        || $payload['expires'] < time()
        || !hash_equals($config['username'], $payload['username'])
    ) {
        return null;
    }

    return $payload;
}

function authRequireCsrf(array $session): void
{
    $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($provided) || !hash_equals($session['csrf'], $provided)) {
        authRespond(403, ['message' => 'Your session token expired. Refresh the page and try again.']);
    }
}
