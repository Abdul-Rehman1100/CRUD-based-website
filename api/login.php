<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    authRespond(405, ['message' => 'This request method is not supported.']);
}

$config = authConfiguration();
try {
    $input = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
} catch (JsonException $exception) {
    authRespond(400, ['message' => 'The request body must be valid JSON.']);
}

if (!is_array($input) || !is_string($input['username'] ?? null) || !is_string($input['password'] ?? null)) {
    authRespond(400, ['message' => 'Enter a username and password.']);
}

$usernameMatches = hash_equals($config['username'], $input['username']);
$passwordMatches = hash_equals($config['password'], $input['password']);
if (!$usernameMatches || !$passwordMatches) {
    authRespond(401, ['message' => 'Incorrect username or password.']);
}

[$token, $session] = authCreateToken($config);
authSetCookie($token, $session['expires']);
authRespond(200, ['authenticated' => true]);
