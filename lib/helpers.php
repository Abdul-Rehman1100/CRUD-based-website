<?php
declare(strict_types=1);

/*
 * Shared helpers: environment variables, JSON responses and request parsing.
 * On Vercel, variables come from Project Settings -> Environment Variables.
 * Locally (XAMPP / php -S), they can be put in a ".env" file in the project root.
 */

function loadLocalEnv(): void
{
    static $loaded = false;
    if ($loaded) {
        return;
    }
    $loaded = true;

    $file = dirname(__DIR__) . '/.env';
    if (!is_file($file)) {
        return;
    }

    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        [$name, $value] = array_map('trim', explode('=', $line, 2));
        $value = trim($value, "\"'");
        if ($name !== '' && env($name) === '') {
            putenv($name . '=' . $value);
            $_ENV[$name] = $value;
        }
    }
}

function env(string $name): string
{
    $value = getenv($name);
    if ($value === false || $value === '') {
        $value = $_ENV[$name] ?? $_SERVER[$name] ?? '';
    }
    return is_string($value) ? $value : '';
}

function respond(int $status, array $body): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function allowMethods(array $methods): string
{
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($method, $methods, true)) {
        header('Allow: ' . implode(', ', $methods));
        respond(405, ['message' => 'This request method is not supported.']);
    }
    return $method;
}

function requestBody(): array
{
    $raw = file_get_contents('php://input');
    try {
        $body = json_decode($raw === false || $raw === '' ? '{}' : $raw, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        respond(400, ['message' => 'The request body must be valid JSON.']);
    }
    if (!is_array($body)) {
        respond(400, ['message' => 'The request body must be a JSON object.']);
    }
    return $body;
}

loadLocalEnv();
