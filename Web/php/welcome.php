<?php
session_start();

// login gabe, buetla login.html - ra
if (!isset($_SESSION['usuario'])) {
    header("Location: login.html");
    exit();
}

// HTML kanpoko ikuspegia kargatzen dugu
require '..\welcome.html';
?>