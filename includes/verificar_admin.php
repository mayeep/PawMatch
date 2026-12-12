<?php

require_once __DIR__ . "/verificar_sesion.php";

// Comprobar si el usuario tiene permisos de administrador
if ($_SESSION['rol'] !== "admin") {
    header("Location: /PawMatch/index.php");
    exit();
}