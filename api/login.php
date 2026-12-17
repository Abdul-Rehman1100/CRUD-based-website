<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/helpers.php';
require_once dirname(__DIR__) . '/lib/auth.php';

allowMethods(['POST']);
$config = authConfig();
$body = requestBody();

$username = is_string($body['username'] ?? null) ? $body['username'] : '';
$password = is_string($body['password'] ?? null) ? $body['password'] : '';

// hash_equals needs equal-length inputs for constant time, so compare hashes.
$userOk = hash_equals(hash('sha256', $config['username']), hash('sha256', $username));
$passOk = hash_equals(hash('sha256', $config['password']), hash('sha256', $password));

if (!$userOk || !$passOk) {
    usleep(600000); // slow down password guessing
    respond(401, ['message' => 'Incorrect username or password.']);
}

authLogin($config);
respond(200, ['authenticated' => true]);
