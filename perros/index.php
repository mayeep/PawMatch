
<?php
require_once __DIR__ . "/../includes/verificar_sesion.php";
require_once __DIR__ . "/../includes/idioma.php";

// Obtener y validar los filtros
$buscar = isset($_GET['buscar']) && is_string($_GET['buscar'])
    ? trim($_GET['buscar'])
    : '';

$tamano = isset($_GET['tamano']) && is_string($_GET['tamano'])
    ? $_GET['tamano']
    : '';

$sexo = isset($_GET['sexo']) && is_string($_GET['sexo'])
    ? $_GET['sexo']
    : '';

if (!in_array($tamano, ['', 'pequeno', 'mediano', 'grande'], true)) {
    $tamano = '';
}

if (!in_array($sexo, ['', 'macho', 'hembra'], true)) {
    $sexo = '';
}

// Consultar perros disponibles aplicando los filtros
$busqueda_like = "%" . $buscar . "%";

$sql = "SELECT id_perro, nombre, edad, raza, tamano, sexo,
               descripcion, imagen, estado
        FROM perros
        WHERE estado = 'disponible'
          AND (? = '' OR nombre LIKE ? OR raza LIKE ?)
          AND (? = '' OR tamano = ?)
          AND (? = '' OR sexo = ?)
        ORDER BY fecha_publicacion DESC";

$stmt = $conexion->prepare($sql);
$stmt->bind_param(
    "sssssss",
    $buscar,
    $busqueda_like,
    $busqueda_like,
    $tamano,
    $tamano,
    $sexo,
    $sexo
);

$stmt->execute();
$perros = $stmt->get_result();

$es_ingles = ($idioma === 'en');

// Obtener los favoritos del usuario conectado
$id_usuario = (int) $_SESSION['id_usuario'];

$sql_favoritos = "SELECT id_perro FROM favoritos WHERE id_usuario = ?";
$stmt_favoritos = $conexion->prepare($sql_favoritos);
$stmt_favoritos->bind_param("i", $id_usuario);
$stmt_favoritos->execute();

$resultado_favoritos = $stmt_favoritos->get_result();

$ids_favoritos = [];

while ($favorito = $resultado_favoritos->fetch_assoc()) {
    $ids_favoritos[] = (int) $favorito['id_perro'];
}

$stmt_favoritos->close();
?>

<!DOCTYPE html>
<html lang="<?= $es_ingles ? 'en' : 'es' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $es_ingles ? 'Explore dogs' : 'Explorar perros' ?> - PawMatch</title>
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body>

<main class="catalogo-container">

    <header class="catalogo-header">
        <a href="../index.php" class="catalogo-volver">
            &larr; <?= $es_ingles ? 'Back to home' : 'Volver al inicio' ?>
        </a>

        <h1><?= $es_ingles ? 'Find your new best friend' : 'Encuentra a tu próximo mejor amigo' ?></h1>

        <p>
            <?= $es_ingles
                ? 'Meet the dogs waiting for a loving home.'
                : 'Conoce a los perritos que esperan encontrar un hogar lleno de amor.' ?>
        </p>
    </header>

    <section class="catalogo-filtros">
        <form method="GET" action="index.php">

            <div class="filtro-busqueda">
                <label for="buscar">
                    <?= $es_ingles ? 'Search' : 'Buscar' ?>
                </label>

                <input
                    type="search"
                    id="buscar"
                    name="buscar"
                    placeholder="<?= $es_ingles ? 'Name or breed' : 'Nombre o raza' ?>"
                    value="<?= htmlspecialchars($buscar, ENT_QUOTES, 'UTF-8') ?>"
                >
            </div>

            <div>
                <label for="tamano">
                    <?= $es_ingles ? 'Size' : 'Tamaño' ?>
                </label>

                <select id="tamano" name="tamano">
                    <option value="">
                        <?= $es_ingles ? 'All sizes' : 'Todos los tamaños' ?>
                    </option>
                    <option value="pequeno" <?= $tamano === 'pequeno' ? 'selected' : '' ?>>
                        <?= $es_ingles ? 'Small' : 'Pequeño' ?>
                    </option>
                    <option value="mediano" <?= $tamano === 'mediano' ? 'selected' : '' ?>>
                        <?= $es_ingles ? 'Medium' : 'Mediano' ?>
                    </option>
                    <option value="grande" <?= $tamano === 'grande' ? 'selected' : '' ?>>
                        <?= $es_ingles ? 'Large' : 'Grande' ?>
                    </option>
                </select>
            </div>

            <div>
                <label for="sexo">
                    <?= $es_ingles ? 'Sex' : 'Sexo' ?>
                </label>

                <select id="sexo" name="sexo">
                    <option value="">
                        <?= $es_ingles ? 'All' : 'Todos' ?>
                    </option>
                    <option value="macho" <?= $sexo === 'macho' ? 'selected' : '' ?>>
                        <?= $es_ingles ? 'Male' : 'Macho' ?>
                    </option>
                    <option value="hembra" <?= $sexo === 'hembra' ? 'selected' : '' ?>>
                        <?= $es_ingles ? 'Female' : 'Hembra' ?>
                    </option>
                </select>
            </div>

            <button type="submit">
                <?= $es_ingles ? 'Apply filters' : 'Buscar perros' ?>
            </button>

            <a href="index.php" class="btn-limpiar">
                <?= $es_ingles ? 'Clear' : 'Limpiar' ?>
            </a>

        </form>
    </section>

    <section class="catalogo-resultados">

        <h2>
            <?= $es_ingles ? 'Dogs available for adoption' : 'Perritos disponibles para adopción' ?>
        </h2>

        <div class="catalogo-grid">

            <?php if ($perros->num_rows > 0): ?>

                <?php while ($perro = $perros->fetch_assoc()): ?>

                    <?php
                    $ruta_imagen = "../" . ltrim($perro['imagen'], "/");
                    $archivo_imagen = __DIR__ . "/../" . ltrim($perro['imagen'], "/");

                    $tamano_texto = [
                        'pequeno' => $es_ingles ? 'Small' : 'Pequeño',
                        'mediano' => $es_ingles ? 'Medium' : 'Mediano',
                        'grande' => $es_ingles ? 'Large' : 'Grande'
                    ];

                    $sexo_texto = [
                        'macho' => $es_ingles ? 'Male' : 'Macho',
                        'hembra' => $es_ingles ? 'Female' : 'Hembra'
                    ];

                    $edad = (int) $perro['edad'];
                    $edad_texto = $edad >= 12
                        ? floor($edad / 12) . ($es_ingles ? ' years' : ' años')
                        : $edad . ($es_ingles ? ' months' : ' meses');

                    if ($edad >= 12 && $edad % 12 !== 0) {
                        $edad_texto .= ' ' . ($edad % 12) . ($es_ingles ? ' months' : ' meses');
                    }
                    ?>

                    <article class="perro-card">

                        <div class="perro-imagen">
                            <?php if (is_file($archivo_imagen)): ?>
                                <img
                                    src="<?= htmlspecialchars($ruta_imagen, ENT_QUOTES, 'UTF-8') ?>"
                                    alt="<?= htmlspecialchars($perro['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                                >
                            <?php else: ?>
                                <div class="perro-sin-imagen">
                                    <span>🐶</span>
                                    <p><?= $es_ingles ? 'Photo coming soon' : 'Fotografía próximamente' ?></p>
                                </div>
                            <?php endif; ?>

                            <span class="perro-estado">
                                <?= $es_ingles ? 'Available' : 'Disponible' ?>
                            </span>
                        </div>

                        <div class="perro-contenido">

                            <h3>
                                <?= htmlspecialchars($perro['nombre'], ENT_QUOTES, 'UTF-8') ?>
                            </h3>

                            <p class="perro-raza">
                                <?= htmlspecialchars($perro['raza'], ENT_QUOTES, 'UTF-8') ?>
                            </p>

                            <div class="perro-datos">
                                <span><?= htmlspecialchars($edad_texto, ENT_QUOTES, 'UTF-8') ?></span>
                                <span><?= $tamano_texto[$perro['tamano']] ?></span>
                                <span><?= $sexo_texto[$perro['sexo']] ?></span>
                            </div>

                            <p class="perro-descripcion">
                                <?= htmlspecialchars($perro['descripcion'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            
                            <?php $es_favorito = in_array((int) $perro['id_perro'], $ids_favoritos, true); ?>

                            <form method="POST" action="../favoritos/guardar.php" class="favorito-formulario">

                                <input
                                    type="hidden"
                                    name="id_perro"
                                    value="<?= (int) $perro['id_perro'] ?>"
                                >

                                <input
                                    type="hidden"
                                    name="accion"
                                    value="<?= $es_favorito ? 'quitar' : 'agregar' ?>"
                                >

                                <input type="hidden" name="origen" value="catalogo">

                                <button type="submit" class="favorito-boton">
                                    <?= $es_favorito
                                        ? ($es_ingles ? '♥ Remove favorite' : '♥ Quitar favorito')
                                        : ($es_ingles ? '♡ Add to favorites' : '♡ Agregar a favoritos') ?>
                                </button>

                            </form>

                            <a
                                href="detalle.php?id=<?= (int) $perro['id_perro'] ?>"
                                class="perro-ver-detalles">
                                <?= $es_ingles ? 'View details' : 'Ver detalles' ?>
                            </a>
                        </div>
                    </article>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="catalogo-vacio">
                    <span>🐾</span>
                    <h3><?= $es_ingles ? 'No dogs found' : 'No encontramos perritos' ?></h3>
                    <p>
                        <?= $es_ingles
                            ? 'Try changing your search filters.'
                            : 'Prueba cambiando los filtros de búsqueda.' ?>
                    </p>
                </div>

            <?php endif; ?>

        </div>
    </section>

</main>

</body>
</html>

<?php
$stmt->close();
?>
