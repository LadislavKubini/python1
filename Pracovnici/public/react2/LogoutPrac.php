<?php

require __DIR__ . '/../../config/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

$csrf = $_POST['csrf'] ?? ''; // je to premenna javascriptu v browseri uzivatela a pride z formulara ako hidden premenna 
                              // tuto premennu povodne vytvoril 
if (!is_string($csrf) ||
    !hash_equals($_SESSION['csrf'], $csrf)) {

    http_response_code(403);
    exit('Neplatná požiadavka.');
}

$_SESSION = []; // vymazanie session v RAM servera

setcookie(session_name(), '', [ // toto cookie sa odosle browseru uzivatela
    'expires' => time() - 3600, // je oznacene ako expirovane uz pre 1 hodinou
    'path' => '/',
    'httponly' => true,
    'secure' => false,
    'samesite' => 'Lax'
]);

session_destroy(); // vymazanie session na disku servera

header('Location: ReactPrac.html', true, 303);
exit;