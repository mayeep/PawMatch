
<?php
require_once __DIR__ . "/../includes/verificar_sesion.php";
require_once __DIR__ . "/../includes/idioma.php";

$es_ingles = ($idioma === 'en');
$id_usuario = (int) $_SESSION['id_usuario'];

// Consultar los favoritos del usuario conectado
$sql = "SELECT p.id_perro, p.nombre, p.raza, p.edad,
               p.tamano, p.sexo, p.descripcion, p.imagen,
               f.fecha_agregado
        FROM favoritos f
        INNER JOIN perros p ON f.id_perro = p.id_perro
        WHERE f.id_usuario = ?
          AND p.estado = 'disponible'
        ORDER BY f.fecha_agregado DESC";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_usuario);
$stmt->execute();

$favoritos = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="<?= $es_ingles ? 'en' : 'es' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= $es_ingles ? 'My favorites' : 'Mis favoritos' ?> - PawMatch</title>

    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body>

<main class="favoritos-container">

    <a href="../index.php" class="favoritos-volver">
        &larr; <?= $es_ingles ? 'Back to home' : 'Volver al inicio' ?>
    </a>

    <header class="favoritos-header">
        <h1><?= $es_ingles ? 'My favorite dogs' : 'Mis perritos favoritos' ?></h1>

        <p>
            <?= $es_ingles
                ? 'Here you can find the dogs you have saved.'
                : 'Aquí puedes encontrar los perritos que has guardado.' ?>
        </p>
    </header>

    <section class="favoritos-grid">

        <?php if ($favoritos->num_rows > 0): ?>

            <?php while ($perro = $favoritos->fetch_assoc()): ?>

                <?php
                $ruta_imagen = "../" . ltrim($perro['imagen'], "/");
                $archivo_imagen = __DIR__ . "/../" . ltrim($perro['imagen'], "/");
                ?>

                <article class="favorito-card">

                    <div class="favorito-imagen">

                        <?php if (is_file($archivo_imagen)): ?>
                            <img
                                src="<?= htmlspecialchars($ruta_imagen, ENT_QUOTES, 'UTF-8') ?>"
                                alt="<?= htmlspecialchars($perro['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                            >
                        <?php else: ?>
                            <span>🐶</span>
                        <?php endif; ?>

                    </div>

                    <div class="favorito-contenido">

                        <h2><?= htmlspecialchars($perro['nombre'], ENT_QUOTES, 'UTF-8') ?></h2>

                        <p><?= htmlspecialchars($perro['raza'], ENT_QUOTES, 'UTF-8') ?></p>

                        <a
                            href="../perros/detalle.php?id=<?= (int) $perro['id_perro'] ?>"
                            class="favorito-detalles"
                        >
                            <?= $es_ingles ? 'View details' : 'Ver detalles' ?>
                        </a>

                        <form method="POST" action="guardar.php">
                            <input type="hidden" name="id_perro" value="<?= (int) $perro['id_perro'] ?>">
                            <input type="hidden" name="accion" value="quitar">
                            <input type="hidden" name="origen" value="favoritos">

                            <button type="submit" class="favorito-quitar">
                                <?= $es_ingles ? 'Remove from favorites' : 'Quitar de favoritos' ?>
                            </button>
                        </form>

                    </div>

                </article>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="favoritos-vacio">
                <span>💜</span>

                <h2>
                    <?= $es_ingles ? 'No favorites yet' : 'Todavía no tienes favoritos' ?>
                </h2>

                <p>
                    <?= $es_ingles
                        ? 'Explore the catalog and save the dogs you like.'
                        : 'Explora el catálogo y guarda los perritos que te gusten.' ?>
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
