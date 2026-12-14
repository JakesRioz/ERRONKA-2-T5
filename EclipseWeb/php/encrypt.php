PHP
<?php
$host = 'localhost';
$db   = 'eklipse_intranet';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    $stmt = $pdo->query("SELECT id, pasahitza FROM erabiltzaileak");
    $usuarios = $stmt->fetchAll();

    $upd = $pdo->prepare("UPDATE erabiltzaileak SET pasahitza = ? WHERE id = ?");

    foreach ($usuarios as $u) {
        // Si algo === null, significa que NO está hasheada todavía
        if (password_get_info($u['pasahitza'])['algo'] === null) {
            $hash = password_hash($u['pasahitza'], PASSWORD_DEFAULT);
            $upd->execute([$hash, $u['id']]);
        }
    }
} catch (PDOException $e) {
    // Silencioso para no romper la vista
}
?>