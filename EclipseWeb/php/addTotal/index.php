<?php
session_start();

$host = 'localhost';
$db   = 'eklipse_intranet';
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
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['msg' => 'Konexio arazoak: ' . $e->getMessage()]);
    exit;
}

$raw = stripslashes($_POST['param']);
$param = json_decode($raw);

$erabiltzaile_id = $_SESSION['id'];

$sql = "INSERT INTO iruzkinak (erabiltzaile_id, izenburua, edukia) VALUES (:erabiltzaile_id, :izenburua, :edukia)";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':erabiltzaile_id', $erabiltzaile_id, PDO::PARAM_INT);
$stmt->bindParam(':izenburua', $param->izenburua, PDO::PARAM_STR);
$stmt->bindParam(':edukia', $param->edukia, PDO::PARAM_STR);
$stmt->execute();

$rowsAffected = $stmt->rowCount();
if ($rowsAffected > 0) {
    $returnValue = ['msg' => "Erregistroa ondo gehituta."];
} else {
    $returnValue = ['msg' => "Ez da erregistroa gehitu izan."];
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode($returnValue);

?>