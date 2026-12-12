<?php

$servidor = "localhost";
$usuario = "root";
$contrasena = "";
$base_datos = "pawmatch_db";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conexion = new mysqli(
        $servidor,
        $usuario,
        $contrasena,
        $base_datos
    );

    $conexion->set_charset("utf8mb4");

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    die("Error al conectar con la base de datos.");
}