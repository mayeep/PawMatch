
<?php
require_once __DIR__ . "/../includes/verificar_admin.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/idioma.php";

$es_ingles = ($idioma === 'en');

$texto = [
    'es' => [
        'titulo' => 'Editar perro',
        'nombre' => 'Nombre',
        'edad' => 'Edad (meses)',
        'raza' => 'Raza',
        'tamano' => 'Tamaño',
        'sexo' => 'Sexo',
        'descripcion' => 'Descripción',
        'imagen' => 'Fotografía actual',
        'nueva_imagen' => 'Cambiar fotografía (opcional)',
        'guardar' => 'Guardar cambios',
        'volver' => 'Volver a administrar perros',
        'seleccionar' => 'Selecciona una opción',
        'exito' => 'Los datos del perro se actualizaron correctamente.',
        'no_existe' => 'El perro no existe.',
        'error' => 'No se pudieron guardar los cambios.',
        'datos' => 'Revisa los datos ingresados.',
        'foto' => 'La fotografía debe ser JPG, PNG o WEBP y no superar los 5 MB.',
        'pequeno' => 'Pequeño',
        'mediano' => 'Mediano',
        'grande' => 'Grande',
        'macho' => 'Macho',
        'hembra' => 'Hembra'
    ],
    'en' => [
        'titulo' => 'Edit dog',
        'nombre' => 'Name',
        'edad' => 'Age (months)',
        'raza' => 'Breed',
        'tamano' => 'Size',
        'sexo' => 'Sex',
        'descripcion' => 'Description',
        'imagen' => 'Current photo',
        'nueva_imagen' => 'Change photo (optional)',
        'guardar' => 'Save changes',
        'volver' => 'Back to dog management',
        'seleccionar' => 'Select an option',
        'exito' => 'The dog information was updated successfully.',
        'no_existe' => 'The dog does not exist.',
        'error' => 'The changes could not be saved.',
        'datos' => 'Check the information you entered.',
        'foto' => 'The photo must be JPG, PNG or WEBP and no larger than 5 MB.',
        'pequeno' => 'Small',
        'mediano' => 'Medium',
        'grande' => 'Large',
        'macho' => 'Male',
        'hembra' => 'Female'
    ]
];

$t = $texto[$idioma];

$id_perro = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id_perro || $id_perro <= 0) {
    header("Location: perros.php");
    exit;
}

// Buscar el perro
$sql = "SELECT * FROM perros WHERE id_perro = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_perro);
$stmt->execute();

$resultado = $stmt->get_result();
$perro = $resultado->fetch_assoc();

$stmt->close();

if (!$perro) {
    die($t['no_existe']);
}

$mensaje_error = '';

if (empty($_SESSION['csrf_admin_editar'])) {
    $_SESSION['csrf_admin_editar'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_admin_editar'], $token)
    ) {
        $mensaje_error = 'La solicitud no es válida. Recarga la página.';

    } else {

        $nombre = trim($_POST['nombre'] ?? '');
        $edad = filter_var(
            $_POST['edad'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 0]]
        );
        $raza = trim($_POST['raza'] ?? '');
        $tamano = $_POST['tamano'] ?? '';
        $sexo = $_POST['sexo'] ?? '';
        $descripcion = trim($_POST['descripcion'] ?? '');

        $tamanos_validos = ['pequeno', 'mediano', 'grande'];
        $sexos_validos = ['macho', 'hembra'];

        if (
            $nombre === '' ||
            $edad === false ||
            $edad === null ||
            $raza === '' ||
            !in_array($tamano, $tamanos_validos, true) ||
            !in_array($sexo, $sexos_validos, true) ||
            $descripcion === ''
        ) {
            $mensaje_error = $t['datos'];

        } else {

            // Mantener la fotografía actual si no se sube otra
            $ruta_imagen = $perro['imagen'];
            $archivo_nuevo = null;

            if (
                isset($_FILES['imagen']) &&
                $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE
            ) {

                $archivo = $_FILES['imagen'];

                if (
                    $archivo['error'] !== UPLOAD_ERR_OK ||
                    $archivo['size'] > 5 * 1024 * 1024
                ) {
                    $mensaje_error = $t['foto'];

                } else {

                    $directorio = __DIR__ . '/../imagenes/perros/';

                    if (!is_dir($directorio) || !is_writable($directorio)) {
                        $mensaje_error = 'La carpeta de imágenes no está disponible.';

                    } else {

                        $finfo = finfo_open(FILEINFO_MIME_TYPE);
                        $tipo = finfo_file($finfo, $archivo['tmp_name']);
                        finfo_close($finfo);

                        $formatos = [
                            'image/jpeg' => 'jpg',
                            'image/png' => 'png',
                            'image/webp' => 'webp'
                        ];

                        $datos_imagen = getimagesize($archivo['tmp_name']);

                        if (
                            !isset($formatos[$tipo]) ||
                            $datos_imagen === false
                        ) {
                            $mensaje_error = $t['foto'];

                        } else {

                            $nombre_archivo = bin2hex(random_bytes(16))
                                . '.' . $formatos[$tipo];

                            $destino = $directorio . $nombre_archivo;

                            $ruta_imagen = 'imagenes/perros/' . $nombre_archivo;

                            if (move_uploaded_file($archivo['tmp_name'], $destino)) {
                                $archivo_nuevo = $destino;
                            } else {
                                $mensaje_error = $t['foto'];
                            }
                        }
                    }
                }
            }

            if ($mensaje_error === '') {

                try {

                    $sql = "UPDATE perros
                            SET nombre = ?, edad = ?, raza = ?,
                                tamano = ?, sexo = ?, descripcion = ?,
                                imagen = ?
                            WHERE id_perro = ?";

                    $stmt = $conexion->prepare($sql);

                    $stmt->bind_param(
                        "sisssssi",
                        $nombre,
                        $edad,
                        $raza,
                        $tamano,
                        $sexo,
                        $descripcion,
                        $ruta_imagen,
                        $id_perro
                    );

                    $stmt->execute();
                    $stmt->close();

                    header("Location: editar_perro.php?id=" . $id_perro . "&actualizado=1");
                    exit;

                } catch (Throwable $e) {

                    if ($archivo_nuevo !== null && file_exists($archivo_nuevo)) {
                        unlink($archivo_nuevo);
                    }

                    $mensaje_error = $t['error'];
                }
            }
        }
    }

    // Mantener los datos ingresados si hubo un error
    $perro['nombre'] = $nombre;
    $perro['edad'] = $_POST['edad'] ?? $perro['edad'];
    $perro['raza'] = $raza;
    $perro['tamano'] = $tamano;
    $perro['sexo'] = $sexo;
    $perro['descripcion'] = $descripcion;
    $perro['imagen'] = $ruta_imagen;
}

?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($idioma, ENT_QUOTES, 'UTF-8') ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $t['titulo'] ?> - PawMatch</title>
    <link rel="stylesheet" href="../css/estilos.css">
</head>

<body>

<main class="container">

    <h1><?= $t['titulo'] ?></h1>

    <p>
        <a href="perros.php"><?= $t['volver'] ?></a>
    </p>

    <?php if (isset($_GET['actualizado'])): ?>
        <p><?= $t['exito'] ?></p>
    <?php endif; ?>

    <?php if ($mensaje_error !== ''): ?>
        <p><?= htmlspecialchars($mensaje_error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_admin_editar'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <label for="nombre"><?= $t['nombre'] ?></label>
        <input
            type="text"
            id="nombre"
            name="nombre"
            maxlength="100"
            value="<?= htmlspecialchars($perro['nombre'], ENT_QUOTES, 'UTF-8') ?>"
            required
        >

        <label for="edad"><?= $t['edad'] ?></label>
        <input
            type="number"
            id="edad"
            name="edad"
            min="0"
            value="<?= htmlspecialchars((string) $perro['edad'], ENT_QUOTES, 'UTF-8') ?>"
            required
        >

        <label for="raza"><?= $t['raza'] ?></label>
        <input
            type="text"
            id="raza"
            name="raza"
            maxlength="100"
            value="<?= htmlspecialchars($perro['raza'], ENT_QUOTES, 'UTF-8') ?>"
            required
        >

        <label for="tamano"><?= $t['tamano'] ?></label>
        <select id="tamano" name="tamano" required>
            <option value=""><?= $t['seleccionar'] ?></option>
            <option value="pequeno" <?= $perro['tamano'] === 'pequeno' ? 'selected' : '' ?>>
                <?= $t['pequeno'] ?>
            </option>
            <option value="mediano" <?= $perro['tamano'] === 'mediano' ? 'selected' : '' ?>>
                <?= $t['mediano'] ?>
            </option>
            <option value="grande" <?= $perro['tamano'] === 'grande' ? 'selected' : '' ?>>
                <?= $t['grande'] ?>
            </option>
        </select>

        <label for="sexo"><?= $t['sexo'] ?></label>
        <select id="sexo" name="sexo" required>
            <option value=""><?= $t['seleccionar'] ?></option>
            <option value="macho" <?= $perro['sexo'] === 'macho' ? 'selected' : '' ?>>
                <?= $t['macho'] ?>
            </option>
            <option value="hembra" <?= $perro['sexo'] === 'hembra' ? 'selected' : '' ?>>
                <?= $t['hembra'] ?>
            </option>
        </select>

        <label for="descripcion"><?= $t['descripcion'] ?></label>
        <textarea id="descripcion" name="descripcion" required><?= htmlspecialchars($perro['descripcion'], ENT_QUOTES, 'UTF-8') ?></textarea>

        <p><?= $t['imagen'] ?></p>

        <?php if (!empty($perro['imagen'])): ?>
            <img
                src="../<?= htmlspecialchars($perro['imagen'], ENT_QUOTES, 'UTF-8') ?>"
                alt="<?= htmlspecialchars($perro['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                style="max-width: 200px; height: auto;"
            >
        <?php endif; ?>

        <label for="imagen"><?= $t['nueva_imagen'] ?></label>
        <input
            type="file"
            id="imagen"
            name="imagen"
            accept=".jpg,.jpeg,.png,.webp"
        >

        <p>JPG, PNG o WEBP. Máximo 5 MB.</p>

        <button type="submit">
            <?= $t['guardar'] ?>
        </button>

    </form>

</main>

</body>
</html>
