
<?php
require_once __DIR__ . "/../includes/verificar_admin.php";
require_once __DIR__ . "/../config/conexion.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: perros.php");
    exit;
}

$token = $_POST['csrf_token'] ?? '';

if (
    !is_string($token) ||
    empty($_SESSION['csrf_admin_perros']) ||
    !hash_equals($_SESSION['csrf_admin_perros'], $token)
) {
    die("Solicitud no válida. Regresa e intenta nuevamente.");
}

$id_perro = filter_input(INPUT_POST, 'id_perro', FILTER_VALIDATE_INT);
$nuevo_estado = $_POST['estado'] ?? '';

$estados_validos = ['disponible', 'adoptado'];

if (
    !$id_perro ||
    $id_perro <= 0 ||
    !in_array($nuevo_estado, $estados_validos, true)
) {
    header("Location: perros.php");
    exit;
}

$sql = "UPDATE perros SET estado = ? WHERE id_perro = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("si", $nuevo_estado, $id_perro);
$stmt->execute();

$stmt->close();

header("Location: perros.php");
exit;
