<?php

require __DIR__ . '/../../config/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

$csrf = $_POST['csrf'] ?? '';

if (!is_string($csrf) ||
    !hash_equals($_SESSION['csrf'], $csrf)) {

    http_response_code(403);
    exit('Neplatná požiadavka.');
}

$_SESSION = [];

setcookie(session_name(), '', [
    'expires' => time() - 3600,
    'path' => '/',
    'httponly' => true,
    'secure' => false,
    'samesite' => 'Lax'
]);

session_destroy();

header('Location: ReactPrac.html', true, 303);
exit;