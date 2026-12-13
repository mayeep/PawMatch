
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
        'regresar' => 'Volver al inicio',
        'acciones' => 'Acciones',
        'editar' => 'Editar',
        'eliminar' => 'Eliminar',
        'marcar_adoptado' => 'Marcar como adoptado',
        'marcar_disponible' => 'Marcar como disponible',
        'confirmar_eliminar' => '¿Estás seguro de eliminar este perro? También se eliminarán sus favoritos y solicitudes asociadas. Esta acción no se puede deshacer.',
        'formatos' => 'Formatos permitidos: JPG, PNG y WEBP. Máximo 5 MB.',
        'meses' => 'meses',
        'id' => 'ID',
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
        'regresar' => 'Back to home',
        'acciones' => 'Actions',
        'editar' => 'Edit',
        'eliminar' => 'Delete',
        'marcar_adoptado' => 'Mark as adopted',
        'marcar_disponible' => 'Mark as available',
        'confirmar_eliminar' => 'Are you sure you want to delete this dog? Its associated favorites and applications will also be deleted. This action cannot be undone.',
        'formatos' => 'Allowed formats: JPG, PNG and WEBP. Maximum 5 MB.',
        'meses' => 'months',
        'id' => 'ID'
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
               sexo, estado, imagen, fecha_publicacion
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

    <style>
        .admin-perros {
            max-width: 1100px;
            margin: 0 auto;
            padding: 25px;
        }

        .admin-perros h2 {
            margin-bottom: 10px;
        }

        .admin-descripcion {
            margin-bottom: 20px;
        }

        .admin-volver {
            display: inline-block;
            margin: 10px 0 25px;
            padding: 10px 18px;
            background-color: #e8e8e8;
            color: #333;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
        }

        .admin-volver:hover {
            background-color: #d8d8d8;
        }

        .admin-mensaje {
            padding: 13px 16px;
            margin: 15px 0;
            border-radius: 8px;
        }

        .admin-error {
            background-color: #fde8e8;
            color: #a12626;
        }

        .admin-exito {
            background-color: #e5f6e9;
            color: #236b37;
        }

        .formulario-perro {
            background-color: #fff;
            padding: 25px;
            border-radius: 14px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
            margin: 25px 0 40px;
        }

        .formulario-perro label {
            display: block;
            margin: 15px 0 6px;
            font-weight: bold;
        }

        .formulario-perro input,
        .formulario-perro select,
        .formulario-perro textarea {
            width: 100%;
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 7px;
            box-sizing: border-box;
            font-size: 15px;
        }

        .formulario-perro textarea {
            min-height: 100px;
            resize: vertical;
        }

        .formulario-perro button {
            margin-top: 20px;
            padding: 12px 22px;
            background-color: #397b68;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
        }

        .formulario-perro button:hover {
            background-color: #2c6253;
        }

        .perros-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 25px;
            margin-top: 25px;
        }

        .perro-card {
            background-color: #fff;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.09);
        }

        .perro-foto {
            width: 100%;
            height: 230px;
            object-fit: cover;
            display: block;
        }

        .perro-contenido {
            padding: 20px;
        }

        .perro-contenido h3 {
            margin: 0 0 12px;
            font-size: 22px;
        }

        .perro-dato {
            margin: 8px 0;
            color: #555;
        }

        .perro-dato strong {
            color: #333;
        }

        .perro-estado {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
            margin-top: 8px;
        }

        .estado-disponible {
            background-color: #e2f5e8;
            color: #267341;
        }

        .estado-adoptado {
            background-color: #fce8e8;
            color: #a12c2c;
        }

        .perro-acciones {
            display: flex;
            flex-wrap: wrap;
            gap: 9px;
            margin-top: 20px;
            align-items: center;
        }

        .perro-acciones a,
        .perro-acciones button {
            display: inline-block;
            padding: 9px 13px;
            border: none;
            border-radius: 7px;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
        }

        .boton-editar {
            background-color: #e5efff;
            color: #24569b;
        }

        .boton-estado {
            background-color: #fff0d9;
            color: #895b16;
        }

        .boton-eliminar {
            background-color: #fde5e5;
            color: #a12626;
        }

        .perro-acciones form {
            margin: 0;
        }

        .perro-fecha {
            margin-top: 15px;
            color: #888;
            font-size: 13px;
        }

        .perros-vacio {
            padding: 25px;
            background-color: #f5f5f5;
            border-radius: 10px;
            text-align: center;
            color: #666;
        }
    </style>
</head>

<body>

<main class="container admin-perros">

    <h1>PawMatch</h1>

    <h2><?= $texto['titulo'] ?></h2>

    <p class="admin-descripcion">
        <?= $texto['descripcion'] ?>
    </p>

    <a class="admin-volver" href="../index.php">
        ← <?= $texto['regresar'] ?>
    </a>

    <?php if ($mensaje_error !== ''): ?>
        <p class="admin-mensaje admin-error">
            <?= htmlspecialchars($mensaje_error, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <?php if ($mensaje_exito !== ''): ?>
        <p class="admin-mensaje admin-exito">
            <?= htmlspecialchars($mensaje_exito, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>


    <!-- FORMULARIO PARA REGISTRAR PERROS -->

    <h2><?= $texto['nuevo'] ?></h2>

    <form class="formulario-perro" method="POST" enctype="multipart/form-data">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_admin_perros'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <label for="nombre"><?= $texto['nombre'] ?></label>
        <input
            type="text"
            id="nombre"
            name="nombre"
            maxlength="100"
            required
        >

        <label for="edad"><?= $texto['edad'] ?></label>
        <input
            type="number"
            id="edad"
            name="edad"
            min="0"
            required
        >

        <label for="raza"><?= $texto['raza'] ?></label>
        <input
            type="text"
            id="raza"
            name="raza"
            maxlength="100"
            required
        >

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

        <p><?= $texto['formatos'] ?></p>

        <button type="submit">
            <?= $texto['registrar'] ?>
        </button>

    </form>


    <!-- LISTADO DE PERROS EN TARJETAS -->

    <h2><?= $texto['tabla'] ?></h2>

    <?php if (empty($perros)): ?>

        <div class="perros-vacio">
            <?= $texto['sin_perros'] ?>
        </div>

    <?php else: ?>

        <div class="perros-grid">

            <?php foreach ($perros as $perro): ?>

                <article class="perro-card">

                    <img
                        class="perro-foto"
                        src="../<?= htmlspecialchars($perro['imagen'], ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars($perro['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                    >

                    <div class="perro-contenido">

                        <h3>
                            <?= htmlspecialchars($perro['nombre'], ENT_QUOTES, 'UTF-8') ?>
                        </h3>

                        <p class="perro-dato">
                            <strong><?= $texto['id'] ?>:</strong>
                            <?= (int) $perro['id_perro'] ?>
                        </p>

                        <p class="perro-dato">
                            <strong><?= $texto['edad'] ?>:</strong>
                            <?= (int) $perro['edad'] ?> <?= $texto['meses'] ?>
                        </p>

                        <p class="perro-dato">
                            <strong><?= $texto['raza'] ?>:</strong>
                            <?= htmlspecialchars($perro['raza'], ENT_QUOTES, 'UTF-8') ?>
                        </p>

                        <p class="perro-dato">
                            <strong><?= $texto['tamano'] ?>:</strong>
                            <?= $texto[$perro['tamano']] ?? htmlspecialchars($perro['tamano'], ENT_QUOTES, 'UTF-8') ?>
                        </p>

                        <p class="perro-dato">
                            <strong><?= $texto['sexo'] ?>:</strong>
                            <?= $texto[$perro['sexo']] ?? htmlspecialchars($perro['sexo'], ENT_QUOTES, 'UTF-8') ?>
                        </p>

                        <span class="perro-estado <?= $perro['estado'] === 'disponible' ? 'estado-disponible' : 'estado-adoptado' ?>">
                            <?= $texto[$perro['estado']] ?? htmlspecialchars($perro['estado'], ENT_QUOTES, 'UTF-8') ?>
                        </span>

                        <p class="perro-fecha">
                            <strong><?= $texto['fecha'] ?>:</strong>
                            <?= htmlspecialchars($perro['fecha_publicacion'], ENT_QUOTES, 'UTF-8') ?>
                        </p>


                        <!-- ACCIONES -->

                        <div class="perro-acciones">

                            <a
                                class="boton-editar"
                                href="editar_perro.php?id=<?= (int) $perro['id_perro'] ?>"
                            >
                                <?= $texto['editar'] ?>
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

                                <button class="boton-estado" type="submit">
                                    <?= $perro['estado'] === 'disponible'
                                        ? $texto['marcar_adoptado']
                                        : $texto['marcar_disponible'] ?>
                                </button>

                            </form>


                            <form
                                method="POST"
                                action="eliminar_perro.php"
                                onsubmit="return confirm(<?= htmlspecialchars(json_encode($texto['confirmar_eliminar']), ENT_QUOTES, 'UTF-8') ?>);"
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

                                <button class="boton-eliminar" type="submit">
                                    <?= $texto['eliminar'] ?>
                                </button>

                            </form>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>

</body>
</html>