<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

// 1. Saiakera okerrengatik blokeatuta dagoen begiratu
if (isset($_SESSION['bloqueo_hasta'])) {
    $restante = $_SESSION['bloqueo_hasta'] - time();
    if ($restante > 0) {
        echo json_encode([
            'status' => 'blocked',
            'seconds' => $restante
        ]);
        exit();
    } else {
        unset($_SESSION['bloqueo_hasta']);
        $_SESSION['intentos_fallidos'] = 0;
    }
}

$host = 'localhost';
$db   = 'eklipse_intranet'; // Datu basearen izenarekin aldatu
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'Error de conexión con la base de datos']);
    exit();
}

// 2. Formularioaren datuak jaso
$usuario = $_POST['erabiltzailea'] ?? '';
$password = $_POST['pasahitza'] ?? '';

// 3. SQL kontsulta prestatzen dugu erabiltzailea eta pasahitza egiaztatzeko
$stmt = $pdo->prepare("SELECT id, erabiltzailea, pasahitza FROM erabiltzaileak WHERE erabiltzailea = ?");
$stmt->execute([$usuario]);
$fila = $stmt->fetch();

// 4. Erabiltzaile eta pasahitza egiaztatu
if ($fila && password_verify($password, $fila['pasahitza'])) {
    $_SESSION['intentos_fallidos'] = 0;
    unset($_SESSION['bloqueo_hasta']);
    $_SESSION['id'] = $fila['id'];
    $_SESSION['erabiltzailea'] = $fila['erabiltzailea'];

    echo json_encode(['status' => 'success']);
    $pdo = null;
    exit();
}

// 5. Erabiltzaile edo pasahitza okerra bada, saiakera okerren kontagailua handitu eta blokeoa kudeatu
$_SESSION['intentos_fallidos'] = ($_SESSION['intentos_fallidos'] ?? 0) + 1;

if ($_SESSION['intentos_fallidos'] >= 3) {
    $_SESSION['bloqueo_hasta'] = time() + 30;
    echo json_encode([
        'status' => 'blocked',
        'seconds' => 30
    ]);
} else {
    $falta = 3 - $_SESSION['intentos_fallidos'];
    echo json_encode([
        'status' => 'error',
        'msg' => "Erabiltzaile edo pasahitza ez da zuzena. $falta saiakera geratzen dira."
    ]);
}

$pdo = null;
?>