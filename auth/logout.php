
<?php

session_start();

// Evitar almacenar la pagina en cache
header("Cache-Control: no-store, no-cache, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Validar la solicitud de cierre de sesion
if ($_SERVER['REQUEST_METHOD'] !== 'POST' ||
    !isset($_SESSION['csrf_token']) ||
    !hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ""
    )) {

    http_response_code(403);
    exit("Solicitud no valida.");
}

// Conservar el idioma seleccionado
$idioma = $_SESSION['idioma'] ?? 'es';

// Eliminar todas las variables de sesion
$_SESSION = array();

// Eliminar la cookie de sesion
if (ini_get("session.use_cookies")) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destruir la sesion
session_destroy();

// Regresar al login conservando el idioma
header(
    "Location: ../cambiar_idioma.php?idioma=" .
    urlencode($idioma) . "&pagina=auth/login.php",
    true,
    303
);

exit();
