
<?php
require_once __DIR__ . "/../includes/verificar_sesion.php";
require_once __DIR__ . "/../includes/idioma.php";

$es_ingles = ($idioma === 'en');

$id_perro = filter_input(INPUT_GET, 'id_perro', FILTER_VALIDATE_INT);

if (!$id_perro || $id_perro <= 0) {
    header("Location: ../perros/");
    exit;
}

// Consultar el perro y comprobar que siga disponible
$sql = "SELECT id_perro, nombre, raza, imagen
        FROM perros
        WHERE id_perro = ? AND estado = 'disponible'
        LIMIT 1";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_perro);
$stmt->execute();

$resultado = $stmt->get_result();
$perro = $resultado->fetch_assoc();

$stmt->close();

if (!$perro) {
    header("Location: ../perros/");
    exit;
}

$mensaje_error = '';
$motivo = '';

// Procesar el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $motivo = isset($_POST['motivo']) && is_string($_POST['motivo'])
        ? trim($_POST['motivo'])
        : '';

    if (strlen($motivo) < 20) {

        $mensaje_error = $es_ingles
            ? 'Please write at least 20 characters explaining why you want to adopt this dog.'
            : 'Escribe al menos 20 caracteres explicando por qué deseas adoptar a este perrito.';

    } elseif (strlen($motivo) > 5000) {

        $mensaje_error = $es_ingles
            ? 'Your explanation is too long.'
            : 'Tu explicación es demasiado larga.';

    } else {

        // Comprobar si ya existe una solicitud del usuario para este perro
        $id_usuario = (int) $_SESSION['id_usuario'];

        $sql = "SELECT id_solicitud
                FROM solicitudes
                WHERE id_usuario = ? AND id_perro = ?
                LIMIT 1";

        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("ii", $id_usuario, $id_perro);
        $stmt->execute();

        $ya_existe = $stmt->get_result()->num_rows > 0;

        $stmt->close();

        if ($ya_existe) {

            $mensaje_error = $es_ingles
                ? 'You have already submitted an application for this dog.'
                : 'Ya has enviado una solicitud para este perrito.';

        } else {

            // Guardar la solicitud
            $sql = "INSERT INTO solicitudes (id_usuario, id_perro, motivo)
                    VALUES (?, ?, ?)";

            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("iis", $id_usuario, $id_perro, $motivo);

            try {
                $stmt->execute();

                $stmt->close();

                header("Location: crear.php?id_perro=" . $id_perro . "&enviada=1");
                exit;

            } catch (mysqli_sql_exception $e) {

                $stmt->close();

                if ($e->getCode() === 1062) {
                    $mensaje_error = $es_ingles
                        ? 'You have already submitted an application for this dog.'
                        : 'Ya has enviado una solicitud para este perrito.';
                } else {
                    throw $e;
                }
            }
        }
    }
}

$enviada = isset($_GET['enviada']) && $_GET['enviada'] === '1';
?>

<!DOCTYPE html>
<html lang="<?= $es_ingles ? 'en' : 'es' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= $es_ingles ? 'Adoption application' : 'Solicitud de adopción' ?> - PawMatch
    </title>

    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body>

<main class="solicitud-container">

    <a href="../perros/detalle.php?id=<?= (int) $id_perro ?>" class="solicitud-volver">
        &larr; <?= $es_ingles ? 'Back to dog details' : 'Volver a los detalles' ?>
    </a>

    <?php if ($enviada): ?>

        <section class="solicitud-mensaje-exito">
            <span>💜</span>

            <h1>
                <?= $es_ingles ? 'Application submitted!' : '¡Solicitud enviada!' ?>
            </h1>

            <p>
                <?= $es_ingles
                    ? 'Your application has been received and is pending review.'
                    : 'Hemos recibido tu solicitud. Ahora está pendiente de revisión.' ?>
            </p>

            <a href="../perros/" class="btn-principal">
                <?= $es_ingles ? 'Explore more dogs' : 'Explorar más perritos' ?>
            </a>
        </section>

    <?php else: ?>

        <section class="solicitud-card">

            <header class="solicitud-header">
                <h1>
                    <?= $es_ingles ? 'Adoption application' : 'Solicitud de adopción' ?>
                </h1>

                <p>
                    <?= $es_ingles
                        ? 'Tell us why you would like to give this dog a home.'
                        : 'Cuéntanos por qué te gustaría darle un hogar a este perrito.' ?>
                </p>
            </header>

            <div class="solicitud-perro">
                <?php
                $ruta_imagen = "../" . ltrim($perro['imagen'], "/");
                $archivo_imagen = __DIR__ . "/../" . ltrim($perro['imagen'], "/");
                ?>

                <?php if (is_file($archivo_imagen)): ?>
                    <img
                        src="<?= htmlspecialchars($ruta_imagen, ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars($perro['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                    >
                <?php else: ?>
                    <span>🐶</span>
                <?php endif; ?>

                <div>
                    <h2><?= htmlspecialchars($perro['nombre'], ENT_QUOTES, 'UTF-8') ?></h2>
                    <p><?= htmlspecialchars($perro['raza'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>

            <?php if ($mensaje_error !== ''): ?>
                <p class="solicitud-error">
                    <?= htmlspecialchars($mensaje_error, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <form method="POST" action="crear.php?id_perro=<?= (int) $id_perro ?>">

                <label for="motivo">
                    <?= $es_ingles
                        ? 'Why would you like to adopt this dog?'
                        : '¿Por qué te gustaría adoptar a este perrito?' ?>
                </label>

                <textarea
                    id="motivo"
                    name="motivo"
                    rows="7"
                    maxlength="5000"
                    required
                    placeholder="<?= $es_ingles
                        ? 'Tell us about your motivation and the home you can offer...'
                        : 'Cuéntanos sobre tu motivación y el hogar que puedes ofrecerle...' ?>"
                ><?= htmlspecialchars($motivo, ENT_QUOTES, 'UTF-8') ?></textarea>

                <p class="solicitud-ayuda">
                    <?= $es_ingles
                        ? 'Write at least 20 characters.'
                        : 'Escribe al menos 20 caracteres.' ?>
                </p>

                <button type="submit" class="solicitud-boton">
                    <?= $es_ingles ? 'Submit application' : 'Enviar solicitud' ?>
                </button>

            </form>

        </section>

    <?php endif; ?>

</main>

</body>
</html>
