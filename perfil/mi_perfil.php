
<?php

require_once __DIR__ . "/../includes/verificar_sesion.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/idioma.php";

// Traducciones adicionales del perfil
$textos_perfil = [

    'es' => [
        'id_usuario' => 'ID de usuario',
        'rol_usuario' => 'Usuario',
        'rol_admin' => 'Administrador',
        'confirmar_nueva' => 'Confirmar nueva contraseña',
        'datos_actualizados' => 'Datos actualizados correctamente.',
        'error_actualizar' => 'No se pudieron actualizar los datos.',
        'admin_protegido' => 'No puedes cambiar el usuario administrador.',
        'password_admin' => 'La contraseña del administrador debe conservarse.',
        'password_incorrecta' => 'La contraseña actual es incorrecta.',
        'password_actualizada' => 'Contraseña actualizada correctamente.'
    ],

    'en' => [
        'id_usuario' => 'User ID',
        'rol_usuario' => 'User',
        'rol_admin' => 'Administrator',
        'confirmar_nueva' => 'Confirm new password',
        'datos_actualizados' => 'Information updated successfully.',
        'error_actualizar' => 'Information could not be updated.',
        'admin_protegido' => 'You cannot change the administrator username.',
        'password_admin' => 'The administrator password must remain unchanged.',
        'password_incorrecta' => 'The current password is incorrect.',
        'password_actualizada' => 'Password updated successfully.'
    ]
];

$traducciones = array_merge(
    $traducciones,
    $textos_perfil[$idioma]
);

$id_usuario = $_SESSION['id_usuario'];

$error = "";
$exito = "";

// Consultar los datos del usuario
$stmt = $conexion->prepare(
    "SELECT * FROM usuarios WHERE id_usuario = ?"
);

$stmt->bind_param("i", $id_usuario);
$stmt->execute();

$usuario = $stmt->get_result()->fetch_assoc();

$stmt->close();

if (!$usuario) {
    $_SESSION = [];
    session_destroy();
    header("Location: ../auth/login.php");
    exit();
}

// Procesar los formularios
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $accion = $_POST['accion'] ?? "";

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ""
    )) {

        $error = traducir('solicitud_invalida');

    } elseif ($accion === "actualizar_datos") {

        $nombre = trim($_POST['nombre'] ?? "");
        $nombre_usuario = trim($_POST['usuario'] ?? "");
        $correo = trim($_POST['correo'] ?? "");
        $telefono = trim($_POST['telefono'] ?? "");

        // Validar los datos
        if (empty($nombre) || empty($nombre_usuario) ||
            empty($correo)) {

            $error = traducir('campos_obligatorios');

        } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {

            $error = traducir('correo_invalido');

        } elseif (!preg_match(
            '/^[a-zA-Z0-9_]{3,50}$/',
            $nombre_usuario
        )) {

            $error = traducir('usuario_invalido');

        } elseif (mb_strlen($nombre) > 100 ||
                  mb_strlen($correo) > 150 ||
                  mb_strlen($telefono) > 20) {

            $error = traducir('longitud_invalida');

        } elseif ($usuario['rol'] === "admin" &&
                  $nombre_usuario !== $usuario['usuario']) {

            $error = traducir('admin_protegido');

        } else {

            // Comprobar usuarios y correos duplicados
            $consulta = $conexion->prepare(
                "SELECT id_usuario FROM usuarios
                 WHERE (usuario = ? OR correo = ?)
                 AND id_usuario != ?"
            );

            $consulta->bind_param(
                "ssi",
                $nombre_usuario,
                $correo,
                $id_usuario
            );

            $consulta->execute();
            $consulta->store_result();

            if ($consulta->num_rows > 0) {

                $error = traducir('usuario_duplicado');

            } else {

                // Actualizar los datos
                $actualizar = $conexion->prepare(
                    "UPDATE usuarios
                     SET nombre = ?, usuario = ?,
                         correo = ?, telefono = ?
                     WHERE id_usuario = ?"
                );

                $actualizar->bind_param(
                    "ssssi",
                    $nombre,
                    $nombre_usuario,
                    $correo,
                    $telefono,
                    $id_usuario
                );

                try {

                    $actualizar->execute();

                    // Actualizar los datos de la sesion
                    $_SESSION['nombre'] = $nombre;
                    $_SESSION['usuario'] = $nombre_usuario;

                    // Actualizar los datos mostrados
                    $usuario['nombre'] = $nombre;
                    $usuario['usuario'] = $nombre_usuario;
                    $usuario['correo'] = $correo;
                    $usuario['telefono'] = $telefono;

                    $exito = traducir('datos_actualizados');

                } catch (mysqli_sql_exception $e) {

                    if ($e->getCode() === 1062) {

                        $error = traducir('usuario_duplicado');

                    } else {

                        error_log($e->getMessage());
                        $error = traducir('error_actualizar');

                    }
                }

                $actualizar->close();
            }

            $consulta->close();
        }

    } elseif ($accion === "cambiar_password") {

        $actual = $_POST['password_actual'] ?? "";
        $nueva = $_POST['password_nueva'] ?? "";
        $confirmar = $_POST['confirmar_password'] ?? "";

        if ($usuario['rol'] === "admin") {

            $error = traducir('password_admin');

        } elseif (!password_verify(
            $actual,
            $usuario['password']
        )) {

            $error = traducir('password_incorrecta');

        } elseif (strlen($nueva) < 8 ||
                  strlen($nueva) > 72) {

            $error = traducir('password_longitud');

        } elseif ($nueva !== $confirmar) {

            $error = traducir('password_no_coincide');

        } else {

            $hash = password_hash(
                $nueva,
                PASSWORD_DEFAULT
            );

            $actualizar = $conexion->prepare(
                "UPDATE usuarios SET password = ?
                 WHERE id_usuario = ?"
            );

            $actualizar->bind_param(
                "si",
                $hash,
                $id_usuario
            );

            try {

                $actualizar->execute();

                session_regenerate_id(true);

                $exito = traducir('password_actualizada');

            } catch (mysqli_sql_exception $e) {

                error_log($e->getMessage());
                $error = traducir('error_actualizar');

            }

            $actualizar->close();
        }
    }
}
?>


<!DOCTYPE html>
<html lang="<?= htmlspecialchars($idioma, ENT_QUOTES, 'UTF-8') ?>">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= traducir('perfil') ?> - PawMatch</title>

    <link rel="stylesheet" href="../css/estilos.css">

    <style>
        .perfil-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 25px;
        }

        .perfil-descripcion {
            color: #666;
            margin-bottom: 20px;
        }

        .perfil-idioma {
            margin: 15px 0;
        }

        .perfil-idioma a {
            color: #397b68;
            text-decoration: none;
            font-weight: bold;
        }

        .perfil-idioma a:hover {
            text-decoration: underline;
        }

        .perfil-volver {
            display: inline-block;
            margin: 10px 0 20px;
            padding: 10px 18px;
            background: #e8e8e8;
            color: #333;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
        }

        .perfil-volver:hover {
            background: #d8d8d8;
        }

        .perfil-navegacion {
            display: flex;
            gap: 12px;
            margin: 15px 0 30px;
            flex-wrap: wrap;
        }

        .perfil-navegacion a {
            display: inline-block;
            padding: 11px 17px;
            background: #e6f1ec;
            color: #397b68;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
        }

        .perfil-navegacion a:hover {
            background: #d2e7dc;
        }

        .perfil-resumen {
            background: #fff;
            padding: 25px;
            border-radius: 14px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
            margin: 20px 0 30px;
        }

        .perfil-resumen h3 {
            margin-top: 0;
        }

        .perfil-rol {
            display: inline-block;
            padding: 7px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
            margin-top: 8px;
        }

        .perfil-rol-usuario {
            background: #e2f5e8;
            color: #267341;
        }

        .perfil-rol-admin {
            background: #eee6f8;
            color: #704a9a;
        }

        .perfil-mensaje {
            padding: 13px 16px;
            margin: 15px 0;
            border-radius: 8px;
        }

        .perfil-error {
            background: #fde8e8;
            color: #a12626;
        }

        .perfil-exito {
            background: #e5f6e9;
            color: #236b37;
        }

        .perfil-formularios {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 25px;
            align-items: start;
            margin-top: 20px;
        }

        .perfil-card {
            background: #fff;
            padding: 25px;
            border-radius: 14px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
        }

        .perfil-card h3 {
            margin-top: 0;
            margin-bottom: 20px;
        }

        .perfil-card label {
            display: block;
            margin: 15px 0 7px;
            font-weight: bold;
            color: #444;
        }

        .perfil-card input {
            width: 100%;
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 7px;
            box-sizing: border-box;
            font-size: 15px;
        }

        .perfil-card input:focus {
            outline: none;
            border-color: #397b68;
            box-shadow: 0 0 0 2px rgba(57, 123, 104, 0.12);
        }

        .perfil-card input:disabled,
        .perfil-card input:read-only {
            background: #f1f1f1;
            color: #777;
        }

        .perfil-card button {
            width: 100%;
            margin-top: 22px;
            padding: 12px;
            border: none;
            border-radius: 8px;
            background: #397b68;
            color: white;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
        }

        .perfil-card button:hover {
            background: #2c6253;
        }

        .perfil-password button {
            background: #8061a5;
        }

        .perfil-password button:hover {
            background: #684b8b;
        }

        .perfil-ayuda {
            color: #888;
            font-size: 13px;
            margin-top: 12px;
        }

        .perfil-cerrar {
            margin-top: 35px;
            padding-top: 22px;
            border-top: 1px solid #ddd;
        }

        .perfil-cerrar button {
            padding: 11px 20px;
            background: #555;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
        }

        .perfil-cerrar button:hover {
            background: #333;
        }

    </style>

</head>

<body>

<main class="container perfil-container">

    <h1>PawMatch</h1>

    <!-- IDIOMA -->

    <div class="perfil-idioma">

        <?= traducir('idioma') ?>:

        <a href="../cambiar_idioma.php?idioma=es&amp;pagina=perfil/mi_perfil.php">
            Español
        </a>

        |

        <a href="../cambiar_idioma.php?idioma=en&amp;pagina=perfil/mi_perfil.php">
            English
        </a>

    </div>


    <!-- ENCABEZADO -->

    <h2><?= traducir('perfil') ?></h2>

    <p class="perfil-descripcion">
        <?= traducir('descripcion_perfil') ?>
    </p>

    <a class="perfil-volver" href="../index.php">
        ← <?= traducir('regresar_inicio') ?>
    </a>


    <!-- ACCESOS -->

    <nav class="perfil-navegacion">

        <a href="../favoritos/">
            <?= $idioma === 'en' ? 'My favorites' : 'Mis favoritos' ?>
        </a>

        <a href="../solicitudes/">
            <?= $idioma === 'en' ? 'My adoption requests' : 'Mis solicitudes de adopción' ?>
        </a>

    </nav>


    <!-- MENSAJES -->

    <?php if ($error !== ""): ?>

        <div class="perfil-mensaje perfil-error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>

    <?php endif; ?>

    <?php if ($exito !== ""): ?>

        <div class="perfil-mensaje perfil-exito">
            <?= htmlspecialchars($exito, ENT_QUOTES, 'UTF-8') ?>
        </div>

    <?php endif; ?>


    <!-- RESUMEN DEL PERFIL -->

    <section class="perfil-resumen">

        <h3>
            <?= htmlspecialchars($usuario['nombre'], ENT_QUOTES, 'UTF-8') ?>
        </h3>

        <p>
            @<?= htmlspecialchars($usuario['usuario'], ENT_QUOTES, 'UTF-8') ?>
        </p>

        <span class="perfil-rol <?= $usuario['rol'] === 'admin' ? 'perfil-rol-admin' : 'perfil-rol-usuario' ?>">

            <?= traducir(
                $usuario['rol'] === 'admin'
                ? 'rol_admin'
                : 'rol_usuario'
            ) ?>

        </span>

    </section>


    <!-- FORMULARIOS -->

    <div class="perfil-formularios">


        <!-- INFORMACIÓN PERSONAL -->

        <section class="perfil-card">

            <h3><?= traducir('informacion_personal') ?></h3>

            <form method="POST">

                <input
                    type="hidden"
                    name="accion"
                    value="actualizar_datos"
                >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                >

                <label>
                    <?= traducir('id_usuario') ?>
                </label>

                <input
                    type="text"
                    value="<?= (int) $usuario['id_usuario'] ?>"
                    disabled
                >


                <label>
                    <?= traducir('nombre') ?>
                </label>

                <input
                    type="text"
                    name="nombre"
                    maxlength="100"
                    value="<?= htmlspecialchars($usuario['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                    required
                >


                <label>
                    <?= traducir('usuario') ?>
                </label>

                <input
                    type="text"
                    name="usuario"
                    maxlength="50"
                    value="<?= htmlspecialchars($usuario['usuario'], ENT_QUOTES, 'UTF-8') ?>"
                    <?= $usuario['rol'] === "admin" ? "readonly" : "" ?>
                    required
                >


                <label>
                    <?= traducir('correo') ?>
                </label>

                <input
                    type="email"
                    name="correo"
                    maxlength="150"
                    value="<?= htmlspecialchars($usuario['correo'], ENT_QUOTES, 'UTF-8') ?>"
                    required
                >


                <label>
                    <?= traducir('telefono') ?>
                </label>

                <input
                    type="tel"
                    name="telefono"
                    maxlength="20"
                    value="<?= htmlspecialchars($usuario['telefono'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                >


                <label>
                    <?= traducir('rol') ?>
                </label>

                <input
                    type="text"
                    value="<?= htmlspecialchars(traducir(
                        $usuario['rol'] === 'admin'
                        ? 'rol_admin'
                        : 'rol_usuario'
                    ), ENT_QUOTES, 'UTF-8') ?>"
                    disabled
                >


                <button type="submit">
                    <?= traducir('guardar_cambios') ?>
                </button>

            </form>

        </section>


        <!-- CAMBIAR CONTRASEÑA -->

        <?php if ($usuario['rol'] !== "admin"): ?>

            <section class="perfil-card perfil-password">

                <h3><?= traducir('cambiar_password') ?></h3>

                <form method="POST">

                    <input
                        type="hidden"
                        name="accion"
                        value="cambiar_password"
                    >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                    >


                    <label>
                        <?= traducir('password_actual') ?>
                    </label>

                    <input
                        type="password"
                        name="password_actual"
                        autocomplete="current-password"
                        required
                    >


                    <label>
                        <?= traducir('password_nueva') ?>
                    </label>

                    <input
                        type="password"
                        name="password_nueva"
                        minlength="8"
                        maxlength="72"
                        autocomplete="new-password"
                        required
                    >


                    <label>
                        <?= traducir('confirmar_nueva') ?>
                    </label>

                    <input
                        type="password"
                        name="confirmar_password"
                        minlength="8"
                        maxlength="72"
                        autocomplete="new-password"
                        required
                    >

                    <p class="perfil-ayuda">
                        <?= $idioma === 'en'
                            ? 'The new password must contain at least 8 characters.'
                            : 'La nueva contraseña debe tener al menos 8 caracteres.' ?>
                    </p>


                    <button type="submit">
                        <?= traducir('actualizar_password') ?>
                    </button>

                </form>

            </section>

        <?php endif; ?>

    </div>


    <!-- CERRAR SESIÓN -->

    <div class="perfil-cerrar">

        <form action="../auth/logout.php" method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <button type="submit">
                <?= traducir('cerrar_sesion') ?>
            </button>

        </form>

    </div>

</main>


<script>

    window.addEventListener("pageshow", function (event) {

        if (event.persisted) {
            window.location.reload();
        }

    });

</script>

</body>
</html>
