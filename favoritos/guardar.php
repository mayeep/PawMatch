
<?php
require_once __DIR__ . "/../includes/verificar_sesion.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../perros/");
    exit;
}

$id_usuario = (int) $_SESSION['id_usuario'];

$id_perro = filter_input(INPUT_POST, 'id_perro', FILTER_VALIDATE_INT);
$accion = isset($_POST['accion']) && is_string($_POST['accion'])
    ? $_POST['accion']
    : '';

// Validar los datos recibidos
if (!$id_perro || $id_perro <= 0 || !in_array($accion, ['agregar', 'quitar'], true)) {
    header("Location: ../perros/");
    exit;
}

// Comprobar que el perro existe y está disponible
$sql = "SELECT id_perro
        FROM perros
        WHERE id_perro = ? AND estado = 'disponible'
        LIMIT 1";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_perro);
$stmt->execute();

$perro_existe = $stmt->get_result()->num_rows > 0;

$stmt->close();

if (!$perro_existe) {
    header("Location: ../perros/");
    exit;
}

if ($accion === 'agregar') {

    // Agregar el favorito sin duplicarlo
    $sql = "INSERT INTO favoritos (id_usuario, id_perro)
            SELECT ?, ?
            WHERE NOT EXISTS (
                SELECT 1
                FROM favoritos
                WHERE id_usuario = ? AND id_perro = ?
            )";

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("iiii", $id_usuario, $id_perro, $id_usuario, $id_perro);
    $stmt->execute();
    $stmt->close();

} else {

    // Quitar el favorito del usuario conectado
    $sql = "DELETE FROM favoritos
            WHERE id_usuario = ? AND id_perro = ?";

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("ii", $id_usuario, $id_perro);
    $stmt->execute();
    $stmt->close();
}

// Volver a la página desde donde se realizó la acción
$origen = isset($_POST['origen']) && $_POST['origen'] === 'favoritos'
    ? '../favoritos/'
    : '../perros/';

header("Location: " . $origen);
exit;
