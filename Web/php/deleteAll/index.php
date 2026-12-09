<?php

$host = 'localhost';
$db   = 'eklipse_db';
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
    echo json_encode(['msg' => 'Error de conexión: ' + $e->getMessage()]);
    exit;
}

$raw = stripslashes($_POST['param']);
$param = json_decode($raw);

$sql = "DELETE FROM egunerokoa WHERE id = ?";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(1, $param->id, PDO::PARAM_INT);
$stmt->execute();

$rowsAffected = $stmt->rowCount();
if ($rowsAffected > 0) {
    $returnValue = ['msg' => "Registro #" . $param->id . " eliminado correctamente."];
    } else {
    $returnValue = ['msg' => "No se encontró ningún registro con el ID " . $param->id . "."];} 

header('Content-Type: application/json; charset=utf-8');
echo json_encode($returnValue);
?>