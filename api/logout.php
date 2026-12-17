<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    authRespond(405, ['message' => 'This request method is not supported.']);
}

$config = authConfiguration();
$session = authCurrentSession($config);
if ($session === null) {
    authRespond(401, ['message' => 'You are not signed in.']);
}

authRequireCsrf($session);
authSetCookie('', time() - 3600);
authRespond(200, ['authenticated' => false]);
