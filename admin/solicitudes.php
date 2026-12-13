<?php

require_once __DIR__ . "/../includes/verificar_admin.php";
require_once __DIR__ . "/../includes/idioma.php";

$es_ingles = ($idioma === 'en');

$textos = [
    'es' => [
        'titulo' => 'Administrar solicitudes',
        'descripcion' => 'Consulta y gestiona las solicitudes de adopción.',
        'id' => 'N.º',
        'usuario' => 'Solicitante',
        'correo' => 'Correo',
        'telefono' => 'Teléfono',
        'perro' => 'Perro',
        'motivo' => 'Motivo de adopción',
        'fecha' => 'Fecha de solicitud',
        'estado' => 'Estado',
        'acciones' => 'Acciones',
        'pendiente' => 'Pendiente',
        'aprobada' => 'Aprobada',
        'rechazada' => 'Rechazada',
        'aprobar' => 'Aprobar',
        'rechazar' => 'Rechazar',
        'sin_solicitudes' => 'Todavía no hay solicitudes registradas.',
        'regresar' => 'Volver al inicio',
        'confirmar_aprobar' => '¿Estás seguro de que deseas aprobar esta solicitud?',
        'confirmar_rechazar' => '¿Estás seguro de que deseas rechazar esta solicitud?',
        'token_invalido' => 'La solicitud no es válida. Recarga la página e intenta nuevamente.',
        'id_invalido' => 'La solicitud seleccionada no es válida.',
        'no_encontrada' => 'No se encontró la solicitud.',
        'ya_procesada' => 'Esta solicitud ya fue procesada.',
        'perro_no_disponible' => 'No se puede aprobar: este perro ya no está disponible.',
        'aprobacion_exitosa' => 'Solicitud aprobada. El perro fue marcado como adoptado y las demás solicitudes pendientes fueron rechazadas.',
        'rechazo_exitoso' => 'La solicitud fue rechazada correctamente.',
        'error' => 'Ocurrió un error al procesar la solicitud. Inténtalo nuevamente.',
        'sin_dato' => 'No indicado'
    ],
    'en' => [
        'titulo' => 'Manage applications',
        'descripcion' => 'View and manage adoption applications.',
        'id' => 'No.',
        'usuario' => 'Applicant',
        'correo' => 'Email',
        'telefono' => 'Phone',
        'perro' => 'Dog',
        'motivo' => 'Adoption reason',
        'fecha' => 'Application date',
        'estado' => 'Status',
        'acciones' => 'Actions',
        'pendiente' => 'Pending',
        'aprobada' => 'Approved',
        'rechazada' => 'Rejected',
        'aprobar' => 'Approve',
        'rechazar' => 'Reject',
        'sin_solicitudes' => 'There are no applications yet.',
        'regresar' => 'Back to home',
        'confirmar_aprobar' => 'Are you sure you want to approve this application?',
        'confirmar_rechazar' => 'Are you sure you want to reject this application?',
        'token_invalido' => 'Invalid request. Reload the page and try again.',
        'id_invalido' => 'The selected application is invalid.',
        'no_encontrada' => 'The application was not found.',
        'ya_procesada' => 'This application has already been processed.',
        'perro_no_disponible' => 'Cannot approve: this dog is no longer available.',
        'aprobacion_exitosa' => 'Application approved. The dog was marked as adopted and the other pending applications were rejected.',
        'rechazo_exitoso' => 'The application was rejected successfully.',
        'error' => 'An error occurred while processing the application. Please try again.',
        'sin_dato' => 'Not provided'
    ]
];

$texto = $textos[$idioma];

$mensajes = [
    'token_invalido',
    'id_invalido',
    'no_encontrada',
    'ya_procesada',
    'perro_no_disponible',
    'aprobacion_exitosa',
    'rechazo_exitoso',
    'error'
];

// Crear token CSRF
if (empty($_SESSION['csrf_admin_solicitudes'])) {
    $_SESSION['csrf_admin_solicitudes'] = bin2hex(random_bytes(32));
}

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $mensaje = 'error';

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_admin_solicitudes'], $token)
    ) {
        $mensaje = 'token_invalido';

    } else {

        $id_solicitud = filter_var(
            $_POST['id_solicitud'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $accion = $_POST['accion'] ?? '';

        if ($id_solicitud === false || $id_solicitud === null) {

            $mensaje = 'id_invalido';

        } elseif (!in_array($accion, ['aprobar', 'rechazar'], true)) {

            $mensaje = 'error';

        } else {

            try {

                $conexion->begin_transaction();

                // Obtener el perro relacionado con la solicitud
                $stmt = $conexion->prepare(
                    "SELECT id_perro
                     FROM solicitudes
                     WHERE id_solicitud = ?"
                );

                $stmt->bind_param("i", $id_solicitud);
                $stmt->execute();

                $solicitud_inicial = $stmt->get_result()->fetch_assoc();

                $stmt->close();

                if (!$solicitud_inicial) {

                    $conexion->rollback();
                    $mensaje = 'no_encontrada';

                } else {

                    $id_perro = (int) $solicitud_inicial['id_perro'];

                    // Bloquear el perro para evitar aprobaciones simultáneas
                    $stmt = $conexion->prepare(
                        "SELECT estado
                         FROM perros
                         WHERE id_perro = ?
                         FOR UPDATE"
                    );

                    $stmt->bind_param("i", $id_perro);
                    $stmt->execute();

                    $perro = $stmt->get_result()->fetch_assoc();

                    $stmt->close();

                    // Bloquear y comprobar la solicitud
                    $stmt = $conexion->prepare(
                        "SELECT estado
                         FROM solicitudes
                         WHERE id_solicitud = ?
                         AND id_perro = ?
                         FOR UPDATE"
                    );

                    $stmt->bind_param("ii", $id_solicitud, $id_perro);
                    $stmt->execute();

                    $solicitud = $stmt->get_result()->fetch_assoc();

                    $stmt->close();

                    if (!$perro || !$solicitud) {

                        $conexion->rollback();
                        $mensaje = 'no_encontrada';

                    } elseif ($solicitud['estado'] !== 'pendiente') {

                        $conexion->rollback();
                        $mensaje = 'ya_procesada';

                    } elseif (
                        $accion === 'aprobar' &&
                        $perro['estado'] !== 'disponible'
                    ) {

                        $conexion->rollback();
                        $mensaje = 'perro_no_disponible';

                    } else {

                        if ($accion === 'aprobar') {

                            // Aprobar la solicitud seleccionada
                            $stmt = $conexion->prepare(
                                "UPDATE solicitudes
                                 SET estado = 'aprobada'
                                 WHERE id_solicitud = ?
                                 AND estado = 'pendiente'"
                            );

                            $stmt->bind_param("i", $id_solicitud);
                            $stmt->execute();

                            $actualizadas = $stmt->affected_rows;

                            $stmt->close();

                            if ($actualizadas !== 1) {
                                throw new Exception("No se pudo aprobar la solicitud.");
                            }

                            // Marcar el perro como adoptado
                            $stmt = $conexion->prepare(
                                "UPDATE perros
                                 SET estado = 'adoptado'
                                 WHERE id_perro = ?
                                 AND estado = 'disponible'"
                            );

                            $stmt->bind_param("i", $id_perro);
                            $stmt->execute();

                            $perros_actualizados = $stmt->affected_rows;

                            $stmt->close();

                            if ($perros_actualizados !== 1) {
                                throw new Exception("No se pudo actualizar el estado del perro.");
                            }

                            // Rechazar las demás solicitudes pendientes
                            $stmt = $conexion->prepare(
                                "UPDATE solicitudes
                                 SET estado = 'rechazada'
                                 WHERE id_perro = ?
                                 AND id_solicitud <> ?
                                 AND estado = 'pendiente'"
                            );

                            $stmt->bind_param("ii", $id_perro, $id_solicitud);
                            $stmt->execute();
                            $stmt->close();

                            $mensaje = 'aprobacion_exitosa';

                        } else {

                            // Rechazar solamente la solicitud seleccionada
                            $stmt = $conexion->prepare(
                                "UPDATE solicitudes
                                 SET estado = 'rechazada'
                                 WHERE id_solicitud = ?
                                 AND estado = 'pendiente'"
                            );

                            $stmt->bind_param("i", $id_solicitud);
                            $stmt->execute();

                            $actualizadas = $stmt->affected_rows;

                            $stmt->close();

                            if ($actualizadas !== 1) {
                                throw new Exception("No se pudo rechazar la solicitud.");
                            }

                            $mensaje = 'rechazo_exitoso';
                        }

                        $conexion->commit();
                    }
                }

            } catch (Throwable $e) {

                try {
                    $conexion->rollback();
                } catch (Throwable $error_rollback) {
                    error_log($error_rollback->getMessage());
                }

                error_log($e->getMessage());
                $mensaje = 'error';
            }
        }
    }

    // Evitar que se repita la acción al actualizar el navegador
    $_SESSION['flash_admin_solicitudes'] = $mensaje;

    header("Location: solicitudes.php");
    exit();
}

// Recuperar mensaje después de redireccionar
$mensaje_flash = $_SESSION['flash_admin_solicitudes'] ?? '';
unset($_SESSION['flash_admin_solicitudes']);

// Consultar todas las solicitudes
$sql = "
    SELECT
        s.id_solicitud,
        s.motivo,
        s.fecha_solicitud,
        s.estado,
        u.nombre AS nombre_usuario,
        u.usuario,
        u.correo,
        u.telefono,
        p.id_perro,
        p.nombre AS nombre_perro,
        p.raza
    FROM solicitudes s
    INNER JOIN usuarios u
        ON s.id_usuario = u.id_usuario
    INNER JOIN perros p
        ON s.id_perro = p.id_perro
    ORDER BY
        CASE
            WHEN s.estado = 'pendiente' THEN 0
            ELSE 1
        END,
        s.fecha_solicitud DESC
";

$resultado = $conexion->query($sql);

$solicitudes = [];

while ($fila = $resultado->fetch_assoc()) {
    $solicitudes[] = $fila;
}

?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($idioma, ENT_QUOTES, 'UTF-8') ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($texto['titulo'], ENT_QUOTES, 'UTF-8') ?> - PawMatch</title>

    <link rel="stylesheet" href="../css/estilos.css">
</head>

<body>

<main class="container">

    <h1>PawMatch</h1>

    <h2><?= htmlspecialchars($texto['titulo'], ENT_QUOTES, 'UTF-8') ?></h2>

    <p><?= htmlspecialchars($texto['descripcion'], ENT_QUOTES, 'UTF-8') ?></p>

    <p>
        <a href="../index.php">
            <?= htmlspecialchars($texto['regresar'], ENT_QUOTES, 'UTF-8') ?>
        </a>
    </p>

    <hr>

    <?php if (in_array($mensaje_flash, $mensajes, true)): ?>
        <p>
            <?= htmlspecialchars($texto[$mensaje_flash], ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <?php if (empty($solicitudes)): ?>

        <p><?= htmlspecialchars($texto['sin_solicitudes'], ENT_QUOTES, 'UTF-8') ?></p>

    <?php else: ?>

        <table border="1" cellpadding="8">

            <thead>
                <tr>
                    <th><?= htmlspecialchars($texto['id'], ENT_QUOTES, 'UTF-8') ?></th>
                    <th><?= htmlspecialchars($texto['usuario'], ENT_QUOTES, 'UTF-8') ?></th>
                    <th><?= htmlspecialchars($texto['correo'], ENT_QUOTES, 'UTF-8') ?></th>
                    <th><?= htmlspecialchars($texto['telefono'], ENT_QUOTES, 'UTF-8') ?></th>
                    <th><?= htmlspecialchars($texto['perro'], ENT_QUOTES, 'UTF-8') ?></th>
                    <th><?= htmlspecialchars($texto['motivo'], ENT_QUOTES, 'UTF-8') ?></th>
                    <th><?= htmlspecialchars($texto['fecha'], ENT_QUOTES, 'UTF-8') ?></th>
                    <th><?= htmlspecialchars($texto['estado'], ENT_QUOTES, 'UTF-8') ?></th>
                    <th><?= htmlspecialchars($texto['acciones'], ENT_QUOTES, 'UTF-8') ?></th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($solicitudes as $solicitud): ?>

                    <tr>

                        <td>
                            <?= (int) $solicitud['id_solicitud'] ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($solicitud['nombre_usuario'], ENT_QUOTES, 'UTF-8') ?>
                            <br>
                            (@<?= htmlspecialchars($solicitud['usuario'], ENT_QUOTES, 'UTF-8') ?>)
                        </td>

                        <td>
                            <?= htmlspecialchars($solicitud['correo'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $solicitud['telefono'] ?? $texto['sin_dato'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($solicitud['nombre_perro'], ENT_QUOTES, 'UTF-8') ?>
                            <br>
                            <?= htmlspecialchars($solicitud['raza'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= nl2br(htmlspecialchars($solicitud['motivo'], ENT_QUOTES, 'UTF-8')) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($solicitud['fecha_solicitud'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $texto[$solicitud['estado']] ?? $solicitud['estado'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>

                        <td>

                            <?php if ($solicitud['estado'] === 'pendiente'): ?>

                                <form method="POST">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= htmlspecialchars($_SESSION['csrf_admin_solicitudes'], ENT_QUOTES, 'UTF-8') ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="id_solicitud"
                                        value="<?= (int) $solicitud['id_solicitud'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="accion"
                                        value="aprobar"
                                        onclick="return confirm('<?= htmlspecialchars($texto['confirmar_aprobar'], ENT_QUOTES, 'UTF-8') ?>')"
                                    >
                                        <?= htmlspecialchars($texto['aprobar'], ENT_QUOTES, 'UTF-8') ?>
                                    </button>

                                </form>

                                <form method="POST">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= htmlspecialchars($_SESSION['csrf_admin_solicitudes'], ENT_QUOTES, 'UTF-8') ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="id_solicitud"
                                        value="<?= (int) $solicitud['id_solicitud'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="accion"
                                        value="rechazar"
                                        onclick="return confirm('<?= htmlspecialchars($texto['confirmar_rechazar'], ENT_QUOTES, 'UTF-8') ?>')"
                                    >
                                        <?= htmlspecialchars($texto['rechazar'], ENT_QUOTES, 'UTF-8') ?>
                                    </button>

                                </form>

                            <?php else: ?>

                                —

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    <?php endif; ?>

</main>

</body>
</html>