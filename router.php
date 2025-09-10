<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');
session_start();

// ----- SPOJ NA BAZU -----
$connection = pg_connect("host=localhost dbname=webBaza user=postgres password=kali");
if (!$connection) {
    echo json_encode(["status" => "error", "message" => "Greška pri spajanju na bazu"]);
    exit;
}

// ----- UČITAVANJE POST PODATAKA -----
$data = $_POST;

if (!isset($data['procedura'])) {
    echo json_encode(["status" => "error", "message" => "Nepoznata procedura"]);
    exit;
}

// ----- LOGIN PROCEDURA -----
if ($data['procedura'] === 'login') {
    $email = $data['email'] ?? '';
    $lozinka = $data['lozinka'] ?? '';

    $query = 'SELECT * FROM "Korisnici" WHERE "email"=$1';
    $result = pg_query_params($connection, $query, [$email]);

    if (!$result) {
        echo json_encode(["status" => "error", "message" => pg_last_error($connection)]);
        exit;
    }

    $foundUser = pg_fetch_assoc($result);

    if ($foundUser) {
        $response = ["status" => "success", "found_in_db" => $foundUser];

        if ($foundUser['lozinka'] === $lozinka) {
            $_SESSION['korisnik_id'] = $foundUser['ID'];
            $_SESSION['tipKorisnika'] = $foundUser['tipKorisnika'];
            $response['login'] = "Lozinka ispravna";
        } else {
            $response['login'] = "Lozinka NE odgovara";
        }

        echo json_encode($response);
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "Nema korisnika s tim emailom",
            "found_in_db" => null
        ]);
    }
    exit;
}

// ----- DOBAVI SVA VOZILA (sa statusom rezervacije) -----
if ($data['procedura'] === 'p_zupanije') {
    $query = '
        SELECT 
            v.*,
            COALESCE(r.stanje, \'slobodno\') AS stanje_rezervacije,
            r."korisnikID" AS rezervirao_korisnik_id
        FROM "Vozila" v
        LEFT JOIN "Rezervacije" r ON v."ID" = r."voziloID" 
            AND (r.stanje = \'rezervirano\' OR r.stanje IS NULL)
    ';
    $result = pg_query($connection, $query);

    if (!$result) {
        echo json_encode(["status" => "error", "message" => pg_last_error($connection)]);
        exit;
    }

    $vozila = [];
    while ($row = pg_fetch_assoc($result)) {
        $vozila[] = $row;
    }

    echo json_encode(["status" => "success", "data" => $vozila]);
    exit;
}

// ----- DOBAVI VOZILA PO TIPU MOTORA -----
if ($data['procedura'] === 'p_filterCars') {
    $tipMotora = $data['tipMotora'] ?? '';
    $query = '
        SELECT 
            v.*,
            COALESCE(r.stanje, \'slobodno\') AS stanje_rezervacije,
            r."korisnikID" AS rezervirao_korisnik_id
        FROM "Vozila" v
        LEFT JOIN "Rezervacije" r ON v."ID" = r."voziloID" 
            AND (r.stanje = \'rezervirano\' OR r.stanje IS NULL)
        WHERE v."tipMotora" = $1
    ';
    $result = pg_query_params($connection, $query, [$tipMotora]);

    if (!$result) {
        echo json_encode(["status" => "error", "message" => pg_last_error($connection)]);
        exit;
    }

    $vozila = [];
    while ($row = pg_fetch_assoc($result)) {
        $vozila[] = $row;
    }

    echo json_encode(["status" => "success", "data" => $vozila]);
    exit;
}

// ----- REZERVACIJA VOZILA -----
if ($data['procedura'] === 'reserveCar') {
    if (!isset($_SESSION['korisnik_id'])) {
        echo json_encode(["status" => "error", "message" => "Korisnik nije prijavljen"]);
        exit;
    }

    $korisnikId = intval($_SESSION['korisnik_id']);
    $voziloId = isset($data['vehicleId']) ? intval($data['vehicleId']) : 0;

    if ($voziloId <= 0) {
        echo json_encode(["status" => "error", "message" => "Neispravan ID vozila"]);
        exit;
    }

    // Provjeri je li vozilo već rezervirano
    $checkQuery = 'SELECT * FROM "Rezervacije" WHERE "voziloID" = $1 AND "stanje" = $2';
    $checkResult = pg_query_params($connection, $checkQuery, [$voziloId, 'rezervirano']);
    
    if ($checkResult && pg_num_rows($checkResult) > 0) {
        echo json_encode(["status" => "error", "message" => "Vozilo je već rezervirano"]);
        exit;
    }

    $datRez = date('Y-m-d');
    $datumZavrsetka = date('Y-m-d', strtotime('+7 days'));
    $stanje = 'rezervirano';

    $query = 'INSERT INTO "Rezervacije"("korisnikID","voziloID","datRez","datZavrsetka","stanje") 
              VALUES($1,$2,$3,$4,$5)';
    $result = pg_query_params($connection, $query, [$korisnikId, $voziloId, $datRez, $datumZavrsetka, $stanje]);

    if ($result) {
        echo json_encode(["status" => "success", "message" => "Rezervacija je dodana"]);
    } else {
        echo json_encode(["status" => "error", "message" => pg_last_error($connection)]);
    }
    exit;
}

// ----- OTKAZIVANJE REZERVACIJE -----
if ($data['procedura'] === 'cancelReservation') {
    if (!isset($_SESSION['korisnik_id'])) {
        echo json_encode(["status" => "error", "message" => "Korisnik nije prijavljen"]);
        exit;
    }

    $korisnikId = intval($_SESSION['korisnik_id']);
    $voziloId = isset($data['vehicleId']) ? intval($data['vehicleId']) : 0;

    if ($voziloId <= 0) {
        echo json_encode(["status" => "error", "message" => "Neispravan ID vozila"]);
        exit;
    }

    // Provjeri je li korisnik vlasnik rezervacije
    $checkQuery = 'SELECT * FROM "Rezervacije" WHERE "voziloID" = $1 AND "korisnikID" = $2 AND "stanje" = $3';
    $checkResult = pg_query_params($connection, $checkQuery, [$voziloId, $korisnikId, 'rezervirano']);
    
    if (!$checkResult || pg_num_rows($checkResult) === 0) {
        echo json_encode(["status" => "error", "message" => "Nema aktivne rezervacije za ovo vozilo ili niste vlasnik rezervacije"]);
        exit;
    }

    // Ažuriraj stanje rezervacije na 'otkazano'
    $updateQuery = 'UPDATE "Rezervacije" SET "stanje" = $1 WHERE "voziloID" = $2 AND "korisnikID" = $3 AND "stanje" = $4';
    $result = pg_query_params($connection, $updateQuery, ['otkazano', $voziloId, $korisnikId, 'rezervirano']);

    if ($result) {
        echo json_encode(["status" => "success", "message" => "Rezervacija je otkazana"]);
    } else {
        echo json_encode(["status" => "error", "message" => pg_last_error($connection)]);
    }
    exit;
}

// ----- NEPOZNATA PROCEDURA -----
echo json_encode(["status" => "error", "message" => "Nepoznata procedura"]);
exit;
?>