
<?php
require_once __DIR__ . "/../includes/verificar_sesion.php";
require_once __DIR__ . "/../includes/idioma.php";

// Obtener y validar el ID del perro
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$perro = null;

if ($id !== false && $id !== null && $id > 0) {

    $sql = "SELECT id_perro, nombre, edad, raza, tamano, sexo,
                   descripcion, imagen, estado
            FROM perros
            WHERE id_perro = ? AND estado = 'disponible'
            LIMIT 1";

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $perro = $resultado->fetch_assoc();

    $stmt->close();
}

$es_ingles = ($idioma === 'en');

// Preparar los textos de tamaño y sexo
if ($perro !== null) {

    $tamano_texto = [
        'pequeno' => $es_ingles ? 'Small' : 'Pequeño',
        'mediano' => $es_ingles ? 'Medium' : 'Mediano',
        'grande' => $es_ingles ? 'Large' : 'Grande'
    ];

    $sexo_texto = [
        'macho' => $es_ingles ? 'Male' : 'Macho',
        'hembra' => $es_ingles ? 'Female' : 'Hembra'
    ];

    // Convertir la edad de meses a años y meses
    $edad = (int) $perro['edad'];
    $anios = intdiv($edad, 12);
    $meses = $edad % 12;

    if ($anios > 0 && $meses > 0) {
        $edad_texto = $anios . ($es_ingles ? ' years and ' : ' años y ')
                    . $meses . ($es_ingles ? ' months' : ' meses');
    } elseif ($anios > 0) {
        $edad_texto = $anios . ($es_ingles ? ' years' : ' años');
    } else {
        $edad_texto = $meses . ($es_ingles ? ' months' : ' meses');
    }

    $ruta_imagen = "../" . ltrim($perro['imagen'], "/");
    $archivo_imagen = __DIR__ . "/../" . ltrim($perro['imagen'], "/");
}
?>

<!DOCTYPE html>
<html lang="<?= $es_ingles ? 'en' : 'es' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= $perro
            ? htmlspecialchars($perro['nombre'], ENT_QUOTES, 'UTF-8') . ' - PawMatch'
            : ($es_ingles ? 'Dog not found - PawMatch' : 'Perrito no encontrado - PawMatch') ?>
    </title>

    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body>

<main class="detalle-container">

    <a href="index.php" class="detalle-volver">
        &larr; <?= $es_ingles ? 'Back to dogs' : 'Volver al catálogo' ?>
    </a>

    <?php if ($perro !== null): ?>

        <section class="detalle-card">

            <div class="detalle-imagen">
                <?php if (is_file($archivo_imagen)): ?>
                    <img
                        src="<?= htmlspecialchars($ruta_imagen, ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars($perro['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                    >
                <?php else: ?>
                    <div class="detalle-sin-imagen">
                        <span>🐶</span>
                        <p><?= $es_ingles ? 'Photo coming soon' : 'Fotografía próximamente' ?></p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="detalle-contenido">

                <span class="detalle-estado">
                    <?= $es_ingles ? 'Available for adoption' : 'Disponible para adopción' ?>
                </span>

                <h1>
                    <?= htmlspecialchars($perro['nombre'], ENT_QUOTES, 'UTF-8') ?>
                </h1>

                <p class="detalle-raza">
                    <?= htmlspecialchars($perro['raza'], ENT_QUOTES, 'UTF-8') ?>
                </p>

                <div class="detalle-datos">
                    <div>
                        <span><?= $es_ingles ? 'Age' : 'Edad' ?></span>
                        <strong><?= htmlspecialchars($edad_texto, ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>

                    <div>
                        <span><?= $es_ingles ? 'Size' : 'Tamaño' ?></span>
                        <strong><?= $tamano_texto[$perro['tamano']] ?></strong>
                    </div>

                    <div>
                        <span><?= $es_ingles ? 'Sex' : 'Sexo' ?></span>
                        <strong><?= $sexo_texto[$perro['sexo']] ?></strong>
                    </div>
                </div>

                <h2><?= $es_ingles ? 'About me' : 'Sobre mí' ?></h2>

                <p class="detalle-descripcion">
                    <?= nl2br(htmlspecialchars($perro['descripcion'], ENT_QUOTES, 'UTF-8')) ?>
                </p>

                <a
                    href="../solicitudes/crear.php?id_perro=<?= (int) $perro['id_perro'] ?>"
                    class="detalle-boton-adoptar">
                     <?= $es_ingles ? 'Apply for adoption' : 'Solicitar adopción' ?>
                </a>

            </div>

        </section>

    <?php else: ?>

        <section class="detalle-no-encontrado">
            <span>🐾</span>

            <h1>
                <?= $es_ingles ? 'Dog not found' : 'Perrito no encontrado' ?>
            </h1>

            <p>
                <?= $es_ingles
                    ? 'This dog may no longer be available for adoption.'
                    : 'Este perrito no existe o ya no está disponible para adopción.' ?>
            </p>

            <a href="index.php" class="btn-principal">
                <?= $es_ingles ? 'Return to catalog' : 'Volver al catálogo' ?>
            </a>
        </section>

    <?php endif; ?>

</main>

</body>
</html>
