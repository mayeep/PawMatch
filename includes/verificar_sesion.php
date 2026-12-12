
<?php

// Iniciar la sesion
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Evitar almacenar paginas privadas en cache
header("Cache-Control: no-store, no-cache, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Comprobar si existe una sesion activa
if (!isset($_SESSION['id_usuario'])) {
    header("Location: /PawMatch/auth/login.php");
    exit();
}

// Conectar con la base de datos
require_once __DIR__ . "/../config/conexion.php";

$id_usuario = $_SESSION['id_usuario'];

// Comprobar que el usuario sigue existiendo
$stmt = $conexion->prepare(
    "SELECT nombre, usuario, rol
     FROM usuarios
     WHERE id_usuario = ?"
);

$stmt->bind_param("i", $id_usuario);
$stmt->execute();

$cuenta = $stmt->get_result()->fetch_assoc();

$stmt->close();

// Si la cuenta fue eliminada, destruir la sesion
if (!$cuenta) {

    $_SESSION = [];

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

    session_destroy();

    header("Location: /PawMatch/auth/login.php");
    exit();
}

// Mantener actualizados los datos de la sesion
$_SESSION['nombre'] = $cuenta['nombre'];
$_SESSION['usuario'] = $cuenta['usuario'];
$_SESSION['rol'] = $cuenta['rol'];
