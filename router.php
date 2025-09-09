<?php
error_reporting(0);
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

// ----- NEPOZNATA PROCEDURA -----
echo json_encode(["status" => "error", "message" => "Nepoznata procedura"]);
exit;
?>
