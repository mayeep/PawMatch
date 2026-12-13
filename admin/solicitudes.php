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

    <style>
        /* Encabezado */
        .solicitudes-header {
            margin-bottom: 30px;
        }

        .solicitudes-header h2 {
            margin-bottom: 8px;
        }

        .btn-volver {
            display: inline-block;
            margin: 12px 0;
            padding: 10px 18px;
            border-radius: 10px;
            background: #eee8fa;
            color: #6844a5;
            text-decoration: none;
            font-weight: bold;
            transition: 0.2s;
        }

        .btn-volver:hover {
            background: #dfd1f5;
            transform: translateY(-2px);
        }

        /* Mensajes */
        .mensaje-solicitud {
            padding: 14px 18px;
            margin: 20px 0;
            border-radius: 10px;
            background: #eee8fa;
            color: #563b83;
        }

        /* Distribución de tarjetas */
        .solicitudes-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 22px;
            margin-top: 25px;
        }

        /* Tarjeta */
        .solicitud-card {
            background: #fff;
            border: 1px solid #e7def2;
            border-radius: 18px;
            padding: 22px;
            box-shadow: 0 4px 14px rgba(70, 45, 100, 0.07);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .solicitud-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(70, 45, 100, 0.12);
        }

        .solicitud-superior {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }

        .solicitud-numero {
            color: #7956a8;
            font-weight: bold;
            font-size: 14px;
        }

        /* Estados */
        .estado-solicitud {
            display: inline-block;
            padding: 7px 13px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
        }

        .estado-pendiente {
            background: #fff1c9;
            color: #946300;
        }

        .estado-aprobada {
            background: #d9f3df;
            color: #24733b;
        }

        .estado-rechazada {
            background: #f9dddd;
            color: #a33333;
        }

        /* Secciones de información */
        .solicitud-seccion {
            margin-bottom: 18px;
        }

        .solicitud-seccion h3 {
            color: #6844a5;
            font-size: 17px;
            margin: 0 0 10px;
        }

        .solicitud-seccion p {
            margin: 6px 0;
            color: #494454;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .solicitud-etiqueta {
            font-weight: bold;
            color: #37313f;
        }

        .solicitud-motivo {
            padding: 14px;
            background: #f7f3fb;
            border-radius: 12px;
            color: #494454;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .solicitud-fecha {
            font-size: 13px;
            color: #625b6b;
        }

        .solicitud-divider {
            border: 0;
            border-top: 1px solid #eee7f5;
            margin: 17px 0;
        }

        /* Botones */
        .solicitud-acciones {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .solicitud-acciones form {
            flex: 1;
            margin: 0;
        }

        .solicitud-acciones button {
            width: 100%;
            padding: 11px 12px;
            border: none;
            border-radius: 10px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-aprobar {
            background: #d9f3df;
            color: #24733b;
        }

        .btn-aprobar:hover {
            background: #bce8c7;
        }

        .btn-rechazar {
            background: #f9dddd;
            color: #a33333;
        }

        .btn-rechazar:hover {
            background: #f1c4c4;
        }

        .solicitud-procesada {
            margin-top: 20px;
            padding: 12px;
            text-align: center;
            border-radius: 10px;
            background: #f5f2f8;
            color: #625b6b;
            font-size: 14px;
        }

        .solicitudes-vacias {
            padding: 35px 20px;
            text-align: center;
            background: #f7f3fb;
            border-radius: 15px;
            color: #494454;
        }
    </style>
</head>

<body>

<main class="container">

    <header class="solicitudes-header">
        <h1>PawMatch</h1>

        <h2>
            <?= htmlspecialchars($texto['titulo'], ENT_QUOTES, 'UTF-8') ?>
        </h2>

        <p>
            <?= htmlspecialchars($texto['descripcion'], ENT_QUOTES, 'UTF-8') ?>
        </p>

        <a href="../index.php" class="btn-volver">
            ← <?= htmlspecialchars($texto['regresar'], ENT_QUOTES, 'UTF-8') ?>
        </a>
    </header>

    <?php if (in_array($mensaje_flash, $mensajes, true)): ?>
        <div class="mensaje-solicitud">
            <?= htmlspecialchars($texto[$mensaje_flash], ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if (empty($solicitudes)): ?>

        <div class="solicitudes-vacias">
            <h3>🐾</h3>
            <p>
                <?= htmlspecialchars($texto['sin_solicitudes'], ENT_QUOTES, 'UTF-8') ?>
            </p>
        </div>

    <?php else: ?>

        <section class="solicitudes-grid">

            <?php foreach ($solicitudes as $solicitud): ?>

                <article class="solicitud-card">

                    <div class="solicitud-superior">

                        <span class="solicitud-numero">
                            <?= htmlspecialchars($texto['id'], ENT_QUOTES, 'UTF-8') ?>
                            <?= (int) $solicitud['id_solicitud'] ?>
                        </span>

                        <span class="estado-solicitud estado-<?= htmlspecialchars($solicitud['estado'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars(
                                $texto[$solicitud['estado']] ?? $solicitud['estado'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </span>

                    </div>

                    <div class="solicitud-seccion">

                        <h3>👤 <?= htmlspecialchars($texto['usuario'], ENT_QUOTES, 'UTF-8') ?></h3>

                        <p>
                            <span class="solicitud-etiqueta">
                                <?= htmlspecialchars($solicitud['nombre_usuario'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            (@<?= htmlspecialchars($solicitud['usuario'], ENT_QUOTES, 'UTF-8') ?>)
                        </p>

                        <p>
                            <span class="solicitud-etiqueta">
                                <?= htmlspecialchars($texto['correo'], ENT_QUOTES, 'UTF-8') ?>:
                            </span>
                            <?= htmlspecialchars($solicitud['correo'], ENT_QUOTES, 'UTF-8') ?>
                        </p>

                        <p>
                            <span class="solicitud-etiqueta">
                                <?= htmlspecialchars($texto['telefono'], ENT_QUOTES, 'UTF-8') ?>:
                            </span>
                            <?= htmlspecialchars(
                                $solicitud['telefono'] ?: $texto['sin_dato'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </p>

                    </div>

                    <hr class="solicitud-divider">

                    <div class="solicitud-seccion">

                        <h3>🐶 <?= htmlspecialchars($texto['perro'], ENT_QUOTES, 'UTF-8') ?></h3>

                        <p>
                            <span class="solicitud-etiqueta">
                                <?= htmlspecialchars($solicitud['nombre_perro'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </p>

                        <p>
                            <?= htmlspecialchars($solicitud['raza'], ENT_QUOTES, 'UTF-8') ?>
                        </p>

                    </div>

                    <hr class="solicitud-divider">

                    <div class="solicitud-seccion">

                        <h3>💬 <?= htmlspecialchars($texto['motivo'], ENT_QUOTES, 'UTF-8') ?></h3>

                        <div class="solicitud-motivo">
                            <?= nl2br(htmlspecialchars($solicitud['motivo'], ENT_QUOTES, 'UTF-8')) ?>
                        </div>

                    </div>

                    <p class="solicitud-fecha">
                        📅
                        <strong><?= htmlspecialchars($texto['fecha'], ENT_QUOTES, 'UTF-8') ?>:</strong>
                        <?= htmlspecialchars($solicitud['fecha_solicitud'], ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <?php if ($solicitud['estado'] === 'pendiente'): ?>

                        <div class="solicitud-acciones">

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
                                    class="btn-aprobar"
                                    onclick="return confirm(<?= htmlspecialchars(json_encode($texto['confirmar_aprobar']), ENT_QUOTES, 'UTF-8') ?>)"
                                >
                                    ✓ <?= htmlspecialchars($texto['aprobar'], ENT_QUOTES, 'UTF-8') ?>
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
                                    class="btn-rechazar"
                                    onclick="return confirm(<?= htmlspecialchars(json_encode($texto['confirmar_rechazar']), ENT_QUOTES, 'UTF-8') ?>)"
                                >
                                    ✕ <?= htmlspecialchars($texto['rechazar'], ENT_QUOTES, 'UTF-8') ?>
                                </button>

                            </form>

                        </div>

                    <?php else: ?>

                        <div class="solicitud-procesada">
                            <?= htmlspecialchars($texto[$solicitud['estado']], ENT_QUOTES, 'UTF-8') ?>
                        </div>

                    <?php endif; ?>

                </article>

            <?php endforeach; ?>

        </section>

    <?php endif; ?>

</main>

</body>
</html>
