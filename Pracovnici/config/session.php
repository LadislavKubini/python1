<?php

ini_set('session.use_strict_mode', '1');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'secure' => false,
    'samesite' => 'Lax'
]);

session_start();

if (!isset($_SESSION['csrf'])) {  // CSRF: Cross-Site Request Forgery = Falšovanie požiadaviek medzi webovými stránkami
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}