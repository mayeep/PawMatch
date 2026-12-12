<?php

// Iniciar la sesion si no esta activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Establecer el idioma predeterminado
if (!isset($_SESSION['idioma'])) {
    $_SESSION['idioma'] = 'es';
}

// Idiomas permitidos
$idiomas_permitidos = ['es', 'en'];

// Validar el idioma seleccionado
if (!in_array($_SESSION['idioma'], $idiomas_permitidos, true)) {
    $_SESSION['idioma'] = 'es';
}

$idioma = $_SESSION['idioma'];

// Cargar los diccionarios
$traducciones = require __DIR__ . "/../idiomas/" . $idioma . ".php";

$traducciones_es = require __DIR__ . "/../idiomas/es.php";

// Funcion para traducir textos
function traducir($clave) {

    global $traducciones, $traducciones_es;

    return htmlspecialchars(
        $traducciones[$clave] ??
        $traducciones_es[$clave] ??
        $clave,
        ENT_QUOTES,
        'UTF-8'
    );
}