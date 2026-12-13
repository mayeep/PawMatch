
<?php
require_once __DIR__ . "/../includes/verificar_admin.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/idioma.php";

$es_ingles = ($idioma === 'en');

$textos = [
    'es' => [
        'titulo' => 'Administrar perros',
        'descripcion' => 'Consulta y gestiona los perros registrados.',
        'nuevo' => 'Registrar un nuevo perro',
        'nombre' => 'Nombre',
        'edad' => 'Edad (meses)',
        'raza' => 'Raza',
        'tamano' => 'Tamaño',
        'sexo' => 'Sexo',
        'descripcion_perro' => 'Descripción',
        'imagen' => 'Fotografía',
        'registrar' => 'Registrar perro',
        'estado' => 'Estado',
        'fecha' => 'Fecha de publicación',
        'disponible' => 'Disponible',
        'adoptado' => 'Adoptado',
        'macho' => 'Macho',
        'hembra' => 'Hembra',
        'pequeno' => 'Pequeño',
        'mediano' => 'Mediano',
        'grande' => 'Grande',
        'sin_perros' => 'Todavía no hay perros registrados.',
        'tabla' => 'Perros registrados',
        'exito' => '¡El perro se registró correctamente!',
        'error' => 'No se pudo registrar el perro.',
        'seleccionar' => 'Selecciona una opción',
        'regresar' => 'Volver al inicio'
    ],
    'en' => [
        'titulo' => 'Manage dogs',
        'descripcion' => 'View and manage registered dogs.',
        'nuevo' => 'Register a new dog',
        'nombre' => 'Name',
        'edad' => 'Age (months)',
        'raza' => 'Breed',
        'tamano' => 'Size',
        'sexo' => 'Sex',
        'descripcion_perro' => 'Description',
        'imagen' => 'Photo',
        'registrar' => 'Register dog',
        'estado' => 'Status',
        'fecha' => 'Publication date',
        'disponible' => 'Available',
        'adoptado' => 'Adopted',
        'macho' => 'Male',
        'hembra' => 'Female',
        'pequeno' => 'Small',
        'mediano' => 'Medium',
        'grande' => 'Large',
        'sin_perros' => 'There are no registered dogs yet.',
        'tabla' => 'Registered dogs',
        'exito' => 'The dog was registered successfully!',
        'error' => 'The dog could not be registered.',
        'seleccionar' => 'Select an option',
        'regresar' => 'Back to home'
    ]
];

$texto = $textos[$idioma];

$mensaje_error = '';
$mensaje_exito = '';


    // Recuperar mensaje de la eliminación.
    if (isset($_SESSION['mensaje_eliminacion'])) {

        $mensaje = $_SESSION['mensaje_eliminacion'];

        if ($mensaje['tipo'] === 'exito') {
            $mensaje_exito = $mensaje['texto'];
        } else {
            $mensaje_error = $mensaje['texto'];
        }

        unset($_SESSION['mensaje_eliminacion']);
    }


if (empty($_SESSION['csrf_admin_perros'])) {
    $_SESSION['csrf_admin_perros'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_admin_perros'], $token)
    ) {
        $mensaje_error = 'La solicitud no es válida. Recarga la página e intenta nuevamente.';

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
            $mensaje_error = 'Completa correctamente todos los campos.';

        } elseif (
            !isset($_FILES['imagen']) ||
            $_FILES['imagen']['error'] !== UPLOAD_ERR_OK
        ) {
            $mensaje_error = 'Selecciona una fotografía válida.';

        } else {

            $archivo = $_FILES['imagen'];
            $limite = 5 * 1024 * 1024;

            if ($archivo['size'] > $limite) {
                $mensaje_error = 'La imagen no puede superar los 5 MB.';

            } else {

                $directorio = __DIR__ . '/../imagenes/perros/';

                if (!is_dir($directorio) || !is_writable($directorio)) {
                    $mensaje_error = 'La carpeta de imágenes no existe o no tiene permisos de escritura.';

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
                        $mensaje_error = 'Formato de imagen no permitido. Usa JPG, PNG o WEBP.';

                    } else {

                        $nombre_archivo = bin2hex(random_bytes(16))
                            . '.' . $formatos[$tipo];

                        $destino = $directorio . $nombre_archivo;
                        $ruta_bd = 'imagenes/perros/' . $nombre_archivo;

                        if (!move_uploaded_file($archivo['tmp_name'], $destino)) {
                            $mensaje_error = 'No se pudo guardar la fotografía.';

                        } else {

                            try {

                                $sql = "INSERT INTO perros
                                    (nombre, edad, raza, tamano, sexo,
                                     descripcion, imagen, estado, fecha_publicacion)
                                    VALUES (?, ?, ?, ?, ?, ?, ?, 'disponible', NOW())";

                                $stmt = $conexion->prepare($sql);

                                $stmt->bind_param(
                                    "sisssss",
                                    $nombre,
                                    $edad,
                                    $raza,
                                    $tamano,
                                    $sexo,
                                    $descripcion,
                                    $ruta_bd
                                );

                                $stmt->execute();
                                $stmt->close();

                                $mensaje_exito = $texto['exito'];

                            } catch (Throwable $e) {

                                if (file_exists($destino)) {
                                    unlink($destino);
                                }

                                $mensaje_error = $texto['error'];
                            }
                        }
                    }
                }
            }
        }
    }
}

$sql = "SELECT id_perro, nombre, edad, raza, tamano,
               sexo, estado, fecha_publicacion
        FROM perros
        ORDER BY id_perro DESC";

$resultado = $conexion->query($sql);

$perros = [];

while ($fila = $resultado->fetch_assoc()) {
    $perros[] = $fila;
}
?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($idioma, ENT_QUOTES, 'UTF-8') ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= $texto['titulo'] ?> - PawMatch</title>

    <link rel="stylesheet" href="../css/estilos.css">
</head>

<body>

<main class="container">

    <h1>PawMatch</h1>

    <h2><?= $texto['titulo'] ?></h2>

    <p><?= $texto['descripcion'] ?></p>

    <p>
        <a href="../index.php">
            <?= $texto['regresar'] ?>
        </a>
    </p>

    <hr>

    <h2><?= $texto['nuevo'] ?></h2>

    <?php if ($mensaje_error !== ''): ?>
        <p><?= htmlspecialchars($mensaje_error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if ($mensaje_exito !== ''): ?>
        <p><?= htmlspecialchars($mensaje_exito, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_admin_perros'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <label for="nombre"><?= $texto['nombre'] ?></label>
        <input type="text" id="nombre" name="nombre" maxlength="100" required>

        <label for="edad"><?= $texto['edad'] ?></label>
        <input type="number" id="edad" name="edad" min="0" required>

        <label for="raza"><?= $texto['raza'] ?></label>
        <input type="text" id="raza" name="raza" maxlength="100" required>

        <label for="tamano"><?= $texto['tamano'] ?></label>
        <select id="tamano" name="tamano" required>
            <option value=""><?= $texto['seleccionar'] ?></option>
            <option value="pequeno"><?= $texto['pequeno'] ?></option>
            <option value="mediano"><?= $texto['mediano'] ?></option>
            <option value="grande"><?= $texto['grande'] ?></option>
        </select>

        <label for="sexo"><?= $texto['sexo'] ?></label>
        <select id="sexo" name="sexo" required>
            <option value=""><?= $texto['seleccionar'] ?></option>
            <option value="macho"><?= $texto['macho'] ?></option>
            <option value="hembra"><?= $texto['hembra'] ?></option>
        </select>

        <label for="descripcion"><?= $texto['descripcion_perro'] ?></label>
        <textarea id="descripcion" name="descripcion" required></textarea>

        <label for="imagen"><?= $texto['imagen'] ?></label>
        <input
            type="file"
            id="imagen"
            name="imagen"
            accept=".jpg,.jpeg,.png,.webp"
            required
        >

        <p>Formatos permitidos: JPG, PNG y WEBP. Máximo 5 MB.</p>

        <button type="submit">
            <?= $texto['registrar'] ?>
        </button>

    </form>

    <hr>

    <h2><?= $texto['tabla'] ?></h2>

    <?php if (empty($perros)): ?>

        <p><?= $texto['sin_perros'] ?></p>

    <?php else: ?>

        <table border="1" cellpadding="8">

            <thead>
                <tr>
                    <th>ID</th>
                    <th><?= $texto['nombre'] ?></th>
                    <th><?= $texto['edad'] ?></th>
                    <th><?= $texto['raza'] ?></th>
                    <th><?= $texto['tamano'] ?></th>
                    <th><?= $texto['sexo'] ?></th>
                    <th><?= $texto['estado'] ?></th>
                    <th><?= $texto['fecha'] ?></th>
                    <th>Acciones</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($perros as $perro): ?>

                    <tr>
                        <td><?= (int) $perro['id_perro'] ?></td>

                        <td>
                            <?= htmlspecialchars($perro['nombre'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td><?= (int) $perro['edad'] ?></td>

                        <td>
                            <?= htmlspecialchars($perro['raza'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= $texto[$perro['tamano']] ?? htmlspecialchars($perro['tamano']) ?>
                        </td>

                        <td>
                            <?= $texto[$perro['sexo']] ?? htmlspecialchars($perro['sexo']) ?>
                        </td>

                        <td>
                            <?= $texto[$perro['estado']] ?? htmlspecialchars($perro['estado']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($perro['fecha_publicacion'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <a href="editar_perro.php?id=<?= (int) $perro['id_perro'] ?>">
                                Editar
                            </a>

                            <form method="POST" action="cambiar_estado_perro.php">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION['csrf_admin_perros'], ENT_QUOTES, 'UTF-8') ?>"
                                >

                                <input
                                    type="hidden"
                                    name="id_perro"
                                    value="<?= (int) $perro['id_perro'] ?>"
                                >

                                <input
                                    type="hidden"
                                    name="estado"
                                    value="<?= $perro['estado'] === 'disponible' ? 'adoptado' : 'disponible' ?>"
                                >

                                <button type="submit">
                                    <?= $perro['estado'] === 'disponible'
                                        ? 'Marcar como adoptado'
                                        : 'Marcar como disponible' ?>
                                </button>

                            </form>


                            <form
                                method="POST"
                                action="eliminar_perro.php"
                                onsubmit="return confirm('¿Estás seguro de eliminar este perro? También se eliminarán sus favoritos y solicitudes asociadas. Esta acción no se puede deshacer.');"
                            >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION['csrf_admin_perros'], ENT_QUOTES, 'UTF-8') ?>"
                                >

                                <input
                                    type="hidden"
                                    name="id_perro"
                                    value="<?= (int) $perro['id_perro'] ?>"
                                >

                                <button type="submit">
                                    Eliminar
                                </button>

                            </form>

                        </td>
                                                
                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    <?php endif; ?>

</main>

</body>
</html>
