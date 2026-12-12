<?php

// Iniciar la sesion si todavia no esta activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Evitar almacenar paginas privadas en cache
header("Cache-Control: no-store, no-cache, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Comprobar si el usuario ha iniciado sesion
if (!isset($_SESSION['id_usuario'])) {
    header("Location: /PawMatch/auth/login.php");
    exit();
}