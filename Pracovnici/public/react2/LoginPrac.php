<?php

require __DIR__ . '/../../config/session.php';

$chyba = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrf = $_POST['csrf'] ?? '';

    if (!is_string($csrf) ||
        !hash_equals($_SESSION['csrf'], $csrf)) {

        http_response_code(403);
        exit('Neplatná požiadavka.');
    }

    try {
        $pdo = require __DIR__ . '/../../config/db.php';

        $stmt = $pdo->prepare(
            'SELECT id, username, password_hash, role
             FROM Users
             WHERE username = :username'
        );

        $stmt->execute(['username' => $username]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password_hash'])) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['csrf'] = bin2hex(random_bytes(32));

            header('Location: ReactPrac.html', true, 303);
            exit;
        }

        $chyba = 'Nesprávne meno alebo heslo.';

    } catch (Throwable $error) {

        error_log((string) $error);

        $chyba = 'Chyba servera.';
    }
}

?>

<!doctype html>
<html lang="sk">

<head>
    <meta charset="utf-8">
    <title>Prihlásenie</title>
    <link rel="icon" href="../favicona-enitech.png">
    <link rel="stylesheet" href="../Pracovnici.css">
</head>

<body>

    <h1>Prihlásenie používateľa</h1>

    <form method="POST" action="LoginPrac.php">

        <input type="hidden" name="csrf"
               value="<?= htmlspecialchars($_SESSION['csrf']) ?>">

        <p>
            <label>
                Username:
                <input type="text" name="username"
                       autocomplete="username" required>
            </label>
        </p>

        <p>
            <label>
                Password:
                <input type="password" name="password"
                       autocomplete="current-password" required>
            </label>
        </p>

        <button type="submit">Prihlásiť</button>

    </form>

    <p style="color:red">
        <?= htmlspecialchars($chyba) ?>
    </p>

    <p>
        <a href="ReactPrac.html">Späť na zoznam</a>
    </p>

</body>
</html>