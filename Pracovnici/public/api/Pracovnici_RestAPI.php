
<?php

header('Content-Type: application/json; charset=utf-8');

function debug($udaje, $subor, $riadok)
{
    error_log(
        basename($subor) . ":" . $riadok . " " .
        var_export($udaje, true)
    );
}

function odpoved($udaje, $stav = 200)
{
    http_response_code($stav);
    echo json_encode( $udaje, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
    exit;
}

// Nacitanie a kontrola vstupnych udajov pre PUT a POST.
// Pri PUT (bEdit == true) sa kontroluje aj ID pracovnika.

function read_Validate_Pracovnik_json($bEdit)
{
    $udaje = json_decode(file_get_contents('php://input'), true);
	debug($udaje, __FILE__, __LINE__);

    if (!is_array($udaje)) { odpoved(['chyba' => 'Požiadavka neobsahuje platný JSON.'], 400); }

    // $id = null;
	$id = isset($udaje['id']) ? $udaje['id'] : null;
    $meno = $udaje['meno'] ?? null;
    $oddelenie = $udaje['oddelenie'] ?? null;
    $aktivny = $udaje['aktivny'] ?? null;

    // ID je povinne iba pri editovani existujuceho pracovnika.

    if ($bEdit) {
        $id = filter_var(
            $udaje['id'] ?? null,  // je to skratenym zapisom isset($udaje['id']) ? $udaje['id'] : null
            FILTER_VALIDATE_INT    // tento parameter akceptuje 3, "3", ale nie "abc" ani null (v tomto pripade $id bude false)
        );

        if ($id === false || $id === null || $id < 1) { odpoved(['chyba' => 'Neplatné ID pracovníka.'], 400); }
    }

    if (!is_string($meno)) { odpoved(['chyba' => 'Meno musí byť text.'], 400); }
    $meno = trim($meno);
	if ($meno === '' || strlen($meno) > 100) { odpoved(['chyba' => 'Meno musí mať 1 až 100 znakov.'], 400); }

    $povoleneOddelenia = ['IT', 'Účtovníctvo', 'Výroba'];
    if (!is_string($oddelenie) || !in_array($oddelenie, $povoleneOddelenia, true)) { odpoved(['chyba' => 'Neplatné oddelenie.'], 400);}

    if (!is_bool($aktivny)) { odpoved(['chyba' => 'Príznak aktivny musí byť true alebo false.'], 400); }

    return [
        'id' => $id,
        'meno' => $meno,
        'oddelenie' => $oddelenie,
        'aktivny' => $aktivny,
    ];
}

try {
	session_start();

	if (!isset($_SESSION["user_id"])) {
    	odpoved(["chyba" => "Nie ste prihlásený."], 401);
		exit;
	}

	$pdo = require __DIR__ . '/../../config/db.php';
    $metoda = $_SERVER['REQUEST_METHOD'] ?? '';  // GET, PUT, POST, DELETE

	$role = $_SESSION["role"] ?? "";   // "View", "Edit", "Admin"
	$povolene = [
		"GET"    => ["Admin", "Edit", "View"],
		"POST"   => ["Admin", "Edit"],
		"PUT"    => ["Admin", "Edit"],
		"DELETE" => ["Admin"]
	];
	if (!in_array($role, ($povolene[$metoda] ?? []), true)) {
		odpoved(["chyba" => "Nemáte oprávnenie."], 403);
		exit;
	}

//===============================================================================
    if ($metoda === 'GET') {  // GET - nacitanie vsetkych pracovnikov
        $dotaz = $pdo->query(
            'SELECT id, meno, oddelenie, aktivny
             FROM Pracovnici
             ORDER BY id'
        );

        $pracovnici = $dotaz->fetchAll();

        // Konverzia datovych typov pre JavaScript.

        foreach ($pracovnici as &$pracovnik) {
            $pracovnik['id'] = (int) $pracovnik['id'];
            $pracovnik['aktivny'] = (bool) $pracovnik['aktivny'];
        }

        unset($pracovnik);

        odpoved($pracovnici);
    }
	
//===============================================================================
    if ($metoda === 'PUT') { // PUT - editovanie existujuceho pracovnika

        $udaje = read_Validate_Pracovnik_json(true);

        $id = $udaje['id'];
        $meno = $udaje['meno'];
        $oddelenie = $udaje['oddelenie'];
        $aktivny = $udaje['aktivny'];

    
        $kontrola = $pdo->prepare( // Kontrola existencie pracovnika.
            'SELECT id FROM Pracovnici WHERE id = :id'
        );

        $kontrola->execute(['id' => $id]);

        if ($kontrola->fetchColumn() === false) {
            odpoved(['chyba' => 'Pracovník neexistuje.'], 404);
        }

        $zapis = $pdo->prepare( // Aktualizacia pracovnika.
            'UPDATE Pracovnici
             SET meno = :meno,
                 oddelenie = :oddelenie,
                 aktivny = :aktivny
             WHERE id = :id'
        );

        $zapis->execute([
            'meno' => $meno,
            'oddelenie' => $oddelenie,
            'aktivny' => $aktivny ? 1 : 0,
            'id' => $id,
        ]);

        odpoved([
            'id' => (int) $id,
            'meno' => $meno,
            'oddelenie' => $oddelenie,
            'aktivny' => $aktivny,
        ]);
    }

//===============================================================================
    if ($metoda === 'POST') { // POST - vytvorenie noveho pracovnika

        $udaje = read_Validate_Pracovnik_json(false);
	    // $udaje = json_decode(file_get_contents('php://input'), true);
		debug($udaje, __FILE__, __LINE__);


 		$id = $udaje['id'] ?? null;
		$meno = $udaje['meno'];
        $oddelenie = $udaje['oddelenie'];
        $aktivny = $udaje['aktivny'];

        // ID automaticky vytvori MariaDB (AUTO_INCREMENT).

        $zapis = $pdo->prepare(
            'INSERT INTO Pracovnici
                (id, meno, oddelenie, aktivny)
             VALUES
                (:id, :meno, :oddelenie, :aktivny)'
        );

        $zapis->execute([
			'id' => $id,
            'meno' => $meno,
            'oddelenie' => $oddelenie,
            'aktivny' => $aktivny ? 1 : 0,
        ]);

        // Ziskanie automaticky vytvoreneho ID.

        $id = (int) $pdo->lastInsertId();

        odpoved([
            'id' => $id,
            'meno' => $meno,
            'oddelenie' => $oddelenie,
            'aktivny' => $aktivny,
        ], 201);
    }

//===============================================================================
	if ($metoda === 'DELETE') { // DELETE - vymazanie zvoleneho pracovnika

		$udaje = json_decode(file_get_contents('php://input'), true);

		if (!is_array($udaje)) { odpoved(['chyba' => 'Požiadavka neobsahuje platný JSON.'], 400); }

        $id = filter_var( $udaje['id'] ?? null, FILTER_VALIDATE_INT );
        if ($id === false || $id === null || $id < 1) { odpoved(['chyba' => 'Neplatné ID pracovníka.'], 400); }

		$delete = $pdo->prepare(
			'DELETE FROM Pracovnici WHERE id = :id'
		);

		$delete->execute(['id' => $id]);

		if ($delete->rowCount() === 0) {
			odpoved(['chyba' => 'Pracovník neexistuje.'], 404);
		}

		odpoved([
			'id' => (int) $id,
			'sprava' => 'Pracovník bol vymazaný.',
		]);

		header('Allow: GET, PUT, POST, DELETE');

		odpoved([
			'chyba' => 'Táto HTTP metóda nie je podporovaná.'
		], 405);
	}

} catch (Throwable $chyba) {

    error_log((string) $chyba); // parameter "string" podrobne rozpise chybu, vratane cisla riadku a stack trace

    odpoved([
        'chyba' => 'Chyba servera alebo pripojenia k databáze.'
    ], 500);
}
