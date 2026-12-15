<?php

require __DIR__ . '/../../config/session.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

echo json_encode([
    'username' => $_SESSION['username'] ?? null,
    'role' => $_SESSION['role'] ?? null,
    'csrf' => $_SESSION['csrf']
], JSON_UNESCAPED_UNICODE);