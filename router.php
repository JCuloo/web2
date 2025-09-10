<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');
session_start();

function sendResponse($response) {
    echo json_encode($response);
    exit;
}

// ----- SPOJ NA BAZU -----
$connection = pg_connect("host=localhost dbname=webBaza user=postgres password=kali");
if (!$connection) {
    sendResponse(["status" => "error", "message" => "Greška pri spajanju na bazu"]);
}

// ----- UČITAVANJE POST PODATAKA -----
$data = $_POST;

if (!isset($data['procedura'])) {
    sendResponse(["status" => "error", "message" => "Nepoznata procedura"]);
}

// Funkcija za debug: log u konzolu browsera preko JS
function consoleLog($msg) {
    echo "<script>console.log(" . json_encode($msg) . ");</script>";
}

// ----- LOGIN PROCEDURA -----
if ($data['procedura'] === 'login') {
    $email = $data['email'] ?? '';
    $lozinka = $data['lozinka'] ?? '';

    $query = 'SELECT * FROM "Korisnici" WHERE "email"=$1';
    $result = @pg_query_params($connection, $query, [$email]);
    if (!$result) {
        sendResponse(["status" => "error", "message" => pg_last_error($connection)]);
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
        sendResponse($response);
    } else {
        sendResponse(["status" => "error", "message" => "Nema korisnika s tim emailom", "found_in_db" => null]);
    }
}

// ----- DOBAVI SVA VOZILA -----
if ($data['procedura'] === 'p_zupanije') {
    $result = @pg_query($connection, 'SELECT * FROM "Vozila"');
    if (!$result) {
        sendResponse(["status" => "error", "message" => pg_last_error($connection)]);
    }

    $vozila = [];
    while ($row = pg_fetch_assoc($result)) $vozila[] = $row;

    sendResponse(["status" => "success", "data" => $vozila]);
}

// ----- DOBAVI VOZILA PO TIPU MOTORA -----
if ($data['procedura'] === 'p_filterCars') {
    $tipMotora = $data['tipMotora'] ?? '';
    $result = @pg_query_params($connection, 'SELECT * FROM "Vozila" WHERE "tipMotora"=$1', [$tipMotora]);
    if (!$result) {
        sendResponse(["status" => "error", "message" => pg_last_error($connection)]);
    }

    $vozila = [];
    while ($row = pg_fetch_assoc($result)) $vozila[] = $row;

    sendResponse(["status" => "success", "data" => $vozila]);
}

// ----- REZERVACIJA VOZILA -----
if ($data['procedura'] === 'reserveCar') {
    if (!isset($_SESSION['korisnik_id'])) {
        sendResponse(["status" => "error", "message" => "Korisnik nije prijavljen"]);
    }

    $korisnikId = $_SESSION['korisnik_id'];
    $voziloId = $data['vehicleId'] ?? '';

    if (empty($voziloId)) {
        sendResponse(["status" => "error", "message" => "Nije proslijeđen ID vozila"]);
    }

    $datRez = date('Y-m-d');
    $datZavrsetka = date('Y-m-d', strtotime('+7 days'));
    $stanje = 'rezervirano';

    $query = 'INSERT INTO "Rezervacije"("korisnikID","voziloID","datRez","datZavrsetka","stanje") VALUES($1,$2,$3,$4,$5)';
    $result = @pg_query_params($connection, $query, [$korisnikId, $voziloId, $datRez, $datZavrsetka, $stanje]);

    if ($result) {
        sendResponse(["status" => "success", "message" => "Rezervacija je dodana"]);
    } else {
        sendResponse(["status" => "error", "message" => pg_last_error($connection)]);
    }
}

// ----- NEPOZNATA PROCEDURA -----
sendResponse(["status" => "error", "message" => "Nepoznata procedura"]);


/*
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
        echo json_encode(["status" => "error", "message" => "Nema korisnika s tim emailom", "found_in_db" => null]);
    }
    exit;
}

// ----- DOBAVI SVA VOZILA -----
if ($data['procedura'] === 'p_zupanije') {
    $query = 'SELECT * FROM "Vozila"';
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
    $query = 'SELECT * FROM "Vozila" WHERE "tipMotora"=$1';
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

    $korisnikId = $_SESSION['korisnik_id'];
    $voziloId = $data['vehicleId'] ?? '';

    if (empty($voziloId)) {
        echo json_encode(["status" => "error", "message" => "Nije proslijeđen ID vozila"]);
        exit;
    }

    $datRez = date('Y-m-d');
    $datZavrsetka = date('Y-m-d', strtotime('+7 days'));
    $stanje = 'rezervirano';

    $query = 'INSERT INTO "Rezervacije"("korisnikID","voziloID","datRez","datZavrsetka","stanje") VALUES($1,$2,$3,$4,$5)';
    $result = pg_query_params($connection, $query, [$korisnikId, $voziloId, $datRez, $datZavrsetka, $stanje]);

    if ($result) {
        echo json_encode(["status" => "success", "message" => "Rezervacija je dodana"]);
    } else {
        echo json_encode(["status" => "error", "message" => pg_last_error($connection)]);
    }
    exit;
}

// ----- NEPOZNATA PROCEDURA -----
echo json_encode(["status" => "error", "message" => "Nepoznata procedura"]);
exit;
*/
?>
