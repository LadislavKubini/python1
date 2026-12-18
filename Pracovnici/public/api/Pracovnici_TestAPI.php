<?php
header('Content-Type: application/json; charset=utf-8');

function odpoved($udaje, $stav = 200)
{
    http_response_code($stav);
    echo json_encode( $udaje, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
    exit;
}

try {
	session_start();

	if (!isset($_SESSION["user_id"])) {
    	odpoved(["chyba" => "Nie ste prihlásený."], 401);
		exit;
	}

	$pdo = require __DIR__ . '/../../config/db.php';
	$metoda = $_SERVER['REQUEST_METHOD'] ?? ''; // DELETEALL, AUTOINCREMENT, RESET

	$role = $_SESSION["role"] ?? "";  // "View", "Edit", "Admin"
	$povolene = [
		"DELETEALL" => ["Admin"],
		"AUTOINCREMENT" => ["Admin"],
		"RESET" => ["Admin"]
	];

	if ($metoda === 'POST') {

		$udaje = json_decode(file_get_contents('php://input'), true);
		error_log("DEBUG -> Udaje: " . json_encode($udaje));

		$operacia = $udaje['operacia'] ?? '';
        if (!in_array($role, ($povolene[$operacia] ?? []), true)) {
			odpoved(["chyba" => "Nemáte oprávnenie."], 403);
			exit;
		}
		// if (!$_SESSION["csrf"] === $udaje["csrf"]) {
		// 	odpoved(["chyba" => "Csrf sa nezhoduje."], 404);
		// 	exit;
		// }

		switch ($operacia) {

			case 'DELETEALL':
				$pdo->exec('DELETE FROM Pracovnici');
				odpoved(['sprava' => 'Všetci pracovníci boli vymazaní.']);
				break;

			case 'AUTOINCREMENT':
				$pdo->exec('ALTER TABLE Pracovnici AUTO_INCREMENT = 1');
				odpoved(['sprava' => 'AUTO_INCREMENT bol nastavený.']);
				break;
				// GRANT ALTER ON PracovniciDB.Pracovnici TO 'prac_api'@'localhost';
				
			case 'RESET':

				// Nacitanie povodnych testovacich udajov.
				$json = file_get_contents(
					__DIR__ . '/../povodniPracovnici-test-data.json'
				);

				if ($json === false) {
					throw new RuntimeException("Nepodarilo sa načítať JSON súbor.");
				}

				$pracovnici = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

				if (!is_array($pracovnici) || count($pracovnici) !== 5) {
					throw new RuntimeException("Neplatné testovacie údaje.");
				}

				// Priprava SQL prikazu INSERT.
				$insert = $pdo->prepare(
					'INSERT INTO Pracovnici (id, meno, oddelenie, aktivny)
					VALUES (:id, :meno, :oddelenie, :aktivny)'
				);

				// Zaciatok transakcie.
				$pdo->beginTransaction();

				// Vlozenie povodnych pracovnikov.
				foreach ($pracovnici as $pracovnik) {
					$insert->execute([
						'id'        => $pracovnik['id'],
						'meno'      => $pracovnik['meno'],
						'oddelenie' => $pracovnik['oddelenie'],
						'aktivny'   => (int)$pracovnik['aktivny']
					]);
				}

				$pdo->commit();

				odpoved([
					'sprava' => 'Testovacie údaje boli obnovené.',
					'pocet'  => count($pracovnici)
				]);
				break;

			default:
				odpoved(['chyba' => 'Neznáma operácia.'], 400);
		}
	}

	header('Allow: POST');
	odpoved(['chyba' => 'Nepodporovaná HTTP metóda.'], 405);
} catch (Throwable $chyba) {

    error_log($chyba->getMessage());

    odpoved([
        'chyba' => 'Chyba servera alebo pripojenia k databáze.'
    ], 500);
}
