<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    authRespond(405, ['message' => 'This request method is not supported.']);
}

$config = authConfiguration();
$session = authCurrentSession($config);
if ($session === null) {
    authRespond(200, ['authenticated' => false]);
}

authRespond(200, [
    'authenticated' => true,
    'csrf_token' => $session['csrf'],
]);
