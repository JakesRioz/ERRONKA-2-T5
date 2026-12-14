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

$pdo = new PDO($dsn, $user, $pass, $options);

$izenburua = $param->izenburua ?? '';
$edukia = $param->edukia ?? '';
$id    = $param->id ?? '';

if ($izenburua !== '' && $edukia !== '') {
    $sql = "UPDATE iruzkinak SET izenburua = :izenburua, edukia = :edukia WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':izenburua', $izenburua, PDO::PARAM_STR);
    $stmt->bindParam(':edukia', $edukia, PDO::PARAM_STR);
} elseif ($izenburua !== '') {
    $sql = "UPDATE iruzkinak SET izenburua = :izenburua WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':izenburua', $izenburua, PDO::PARAM_STR);
} elseif ($edukia !== '') {
    $sql = "UPDATE iruzkinak SET edukia = :edukia WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':edukia', $edukia, PDO::PARAM_STR);
}
$stmt->bindParam(':id', $id, PDO::PARAM_STR);
$stmt->execute();

$rowsAffected = $stmt->rowCount();
if ($rowsAffected > 0) {
    $returnValue = ['msg' => "Erregistroa eguneratuta."];
} else {
    $returnValue = ['msg' => "Ez da erregistroa eguneratu izan."];
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode($returnValue);

?>