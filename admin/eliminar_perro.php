
<?php

require_once __DIR__ . "/../includes/verificar_admin.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: perros.php");
    exit;
}

// Validar token CSRF.
$token = $_POST['csrf_token'] ?? '';

if (
    !is_string($token) ||
    empty($_SESSION['csrf_admin_perros']) ||
    !hash_equals($_SESSION['csrf_admin_perros'], $token)
) {
    $_SESSION['mensaje_eliminacion'] = [
        'tipo' => 'error',
        'texto' => 'La solicitud no es válida. Intenta nuevamente.'
    ];

    header("Location: perros.php");
    exit;
}

// Validar ID del perro.
$id_perro = filter_input(INPUT_POST, 'id_perro', FILTER_VALIDATE_INT);

if (!$id_perro || $id_perro <= 0) {
    $_SESSION['mensaje_eliminacion'] = [
        'tipo' => 'error',
        'texto' => 'El perro seleccionado no es válido.'
    ];

    header("Location: perros.php");
    exit;
}

$imagen = null;
$imagen_compartida = false;

try {
    $conexion->begin_transaction();

    // Buscar el perro y bloquear su registro durante la operación.
    $sql = "SELECT imagen
            FROM perros
            WHERE id_perro = ?
            FOR UPDATE";

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id_perro);
    $stmt->execute();

    $perro = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$perro) {
        throw new Exception("El perro ya no existe.");
    }

    $imagen = $perro['imagen'];

    // Comprobar si otro perro utiliza la misma fotografía.
    if (!empty($imagen)) {
        $sql = "SELECT COUNT(*) AS total
                FROM perros
                WHERE imagen = ?
                AND id_perro <> ?";

        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("si", $imagen, $id_perro);
        $stmt->execute();

        $resultado = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $imagen_compartida = ((int) $resultado['total'] > 0);
    }

    // Eliminar el perro. Las relaciones CASCADE
    // eliminarán sus favoritos y solicitudes asociadas.
    $sql = "DELETE FROM perros WHERE id_perro = ?";

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id_perro);
    $stmt->execute();

    if ($stmt->affected_rows !== 1) {
        throw new Exception("No se pudo eliminar el perro.");
    }

    $stmt->close();

    $conexion->commit();

    // Eliminar la fotografía únicamente después del COMMIT.
    if (
        !$imagen_compartida &&
        !empty($imagen) &&
        preg_match(
            '/\Aimagenes\/perros\/[a-f0-9]{32}\.(jpg|png|webp)\z/i',
            $imagen
        )
    ) {
        $directorio = realpath(__DIR__ . '/../imagenes/perros');
        $archivo = realpath(__DIR__ . '/../' . $imagen);

        // Comprobar que la imagen esté dentro de la carpeta permitida.
        if (
            $directorio !== false &&
            $archivo !== false &&
            dirname($archivo) === $directorio &&
            is_file($archivo)
        ) {
            if (!unlink($archivo)) {
                error_log("PawMatch: No se pudo eliminar la imagen del perro ID " . $id_perro);
            }
        }
    }

    $_SESSION['mensaje_eliminacion'] = [
        'tipo' => 'exito',
        'texto' => 'El perro se eliminó correctamente.'
    ];

} catch (Throwable $e) {

    $conexion->rollback();

    error_log("PawMatch - Error al eliminar perro: " . $e->getMessage());

    $_SESSION['mensaje_eliminacion'] = [
        'tipo' => 'error',
        'texto' => 'No se pudo eliminar el perro. Intenta nuevamente.'
    ];
}

header("Location: perros.php");
exit;
