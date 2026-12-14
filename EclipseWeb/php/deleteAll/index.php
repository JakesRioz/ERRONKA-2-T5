<?php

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

$sql = "DELETE FROM iruzkinak WHERE id = ?";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(1, $param->id, PDO::PARAM_INT);
$stmt->execute();

$rowsAffected = $stmt->rowCount();
if ($rowsAffected > 0) {
    $returnValue = ['msg' => "Erregistro #" . $param->id . " arrakastaz ezabatuta."];
    } else {
    $returnValue = ['msg' => "Ez da ID " . $param->id . " duen erregistroa aurkitu."];} 

header('Content-Type: application/json; charset=utf-8');
echo json_encode($returnValue);
?>