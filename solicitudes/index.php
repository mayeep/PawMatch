
<?php
require_once __DIR__ . "/../includes/verificar_sesion.php";
require_once __DIR__ . "/../includes/idioma.php";

$es_ingles = ($idioma === 'en');
$id_usuario = (int) $_SESSION['id_usuario'];

// Consultar únicamente las solicitudes del usuario conectado
$sql = "SELECT s.id_solicitud, s.motivo, s.fecha_solicitud,
               s.estado, p.nombre, p.raza, p.imagen
        FROM solicitudes s
        INNER JOIN perros p ON s.id_perro = p.id_perro
        WHERE s.id_usuario = ?
        ORDER BY s.fecha_solicitud DESC";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_usuario);
$stmt->execute();

$solicitudes = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="<?= $es_ingles ? 'en' : 'es' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= $es_ingles ? 'My applications' : 'Mis solicitudes' ?> - PawMatch
    </title>

    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body>

<main class="mis-solicitudes-container">

    <a href="../index.php" class="solicitudes-volver">
        &larr; <?= $es_ingles ? 'Back to home' : 'Volver al inicio' ?>
    </a>

    <header class="mis-solicitudes-header">
        <h1><?= $es_ingles ? 'My adoption applications' : 'Mis solicitudes de adopción' ?></h1>

        <p>
            <?= $es_ingles
                ? 'Check the status of the applications you have submitted.'
                : 'Consulta el estado de las solicitudes de adopción que has enviado.' ?>
        </p>
    </header>

    <section class="mis-solicitudes-lista">

        <?php if ($solicitudes->num_rows > 0): ?>

            <?php while ($solicitud = $solicitudes->fetch_assoc()): ?>

                <?php
                $estados = [
                    'pendiente' => $es_ingles ? 'Pending' : 'Pendiente',
                    'aprobada' => $es_ingles ? 'Approved' : 'Aprobada',
                    'rechazada' => $es_ingles ? 'Rejected' : 'Rechazada'
                ];

                $estado = $solicitud['estado'];
                $estado_texto = $estados[$estado] ?? $estado;

                $ruta_imagen = "../" . ltrim($solicitud['imagen'], "/");
                $archivo_imagen = __DIR__ . "/../" . ltrim($solicitud['imagen'], "/");

                $fecha = date(
                    'd/m/Y',
                    strtotime($solicitud['fecha_solicitud'])
                );
                ?>

                <article class="solicitud-item">

                    <div class="solicitud-item-perro">

                        <?php if (is_file($archivo_imagen)): ?>
                            <img
                                src="<?= htmlspecialchars($ruta_imagen, ENT_QUOTES, 'UTF-8') ?>"
                                alt="<?= htmlspecialchars($solicitud['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                            >
                        <?php else: ?>
                            <div class="solicitud-item-sin-imagen">🐶</div>
                        <?php endif; ?>

                        <div>
                            <h2>
                                <?= htmlspecialchars($solicitud['nombre'], ENT_QUOTES, 'UTF-8') ?>
                            </h2>

                            <p>
                                <?= htmlspecialchars($solicitud['raza'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>

                    </div>

                    <div class="solicitud-item-informacion">

                        <span class="solicitud-estado estado-<?= htmlspecialchars($estado, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($estado_texto, ENT_QUOTES, 'UTF-8') ?>
                        </span>

                        <p>
                            <strong><?= $es_ingles ? 'Application date:' : 'Fecha de solicitud:' ?></strong>
                            <?= htmlspecialchars($fecha, ENT_QUOTES, 'UTF-8') ?>
                        </p>

                        <p class="solicitud-item-motivo">
                            <strong><?= $es_ingles ? 'Your reason:' : 'Tu motivo:' ?></strong>
                            <?= nl2br(htmlspecialchars($solicitud['motivo'], ENT_QUOTES, 'UTF-8')) ?>
                        </p>

                    </div>

                </article>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="mis-solicitudes-vacio">
                <span>🐾</span>

                <h2>
                    <?= $es_ingles
                        ? 'You have no applications yet'
                        : 'Todavía no tienes solicitudes' ?>
                </h2>

                <p>
                    <?= $es_ingles
                        ? 'When you apply to adopt a dog, your applications will appear here.'
                        : 'Cuando solicites adoptar un perrito, tus solicitudes aparecerán aquí.' ?>
                </p>

                <a href="../perros/" class="btn-principal">
                    <?= $es_ingles ? 'Explore dogs' : 'Explorar perros' ?>
                </a>
            </div>

        <?php endif; ?>

    </section>

</main>

</body>
</html>

<?php
$stmt->close();
?>
