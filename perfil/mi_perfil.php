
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
<html lang="<?= htmlspecialchars($idioma) ?>">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?= traducir('perfil') ?> - PawMatch</title>

</head>

<body>

    <h1>PawMatch</h1>

    <!-- Selector de idiomas -->

    <p>
        <?= traducir('idioma') ?>:

        <a href="../cambiar_idioma.php?idioma=es&amp;pagina=perfil/mi_perfil.php">
            Español
        </a>

        |

        <a href="../cambiar_idioma.php?idioma=en&amp;pagina=perfil/mi_perfil.php">
            English
        </a>
    </p>

<hr>

    <h2><?= traducir('perfil') ?></h2>

    <p><?= traducir('descripcion_perfil') ?></p>

        <a href="../index.php">
            <?= traducir('regresar_inicio') ?>
        </a>

         <p>
            <a href="../favoritos/">
                <?= $idioma === 'en' ? 'My favorites' : 'Mis favoritos' ?>
            </a>
        </p>

        <p>
            <a href="../solicitudes/">
                <?= $idioma === 'en' ? 'My adoption requests' : 'Mis solicitudes de adopción' ?>
            </a>
        </p>

<hr>

    <?php if ($error !== ""): ?>

        <p style="color: red;">
            <?= $error ?>
        </p>

    <?php endif; ?>

    <?php if ($exito !== ""): ?>

        <p style="color: green;">
            <?= $exito ?>
        </p>

    <?php endif; ?>

    <h3><?= traducir('informacion_personal') ?></h3>

    <form method="POST">

        <input type="hidden"
               name="accion"
               value="actualizar_datos">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <label><?= traducir('id_usuario') ?>:</label>
        <br>

        <input type="text"
               value="<?= (int) $usuario['id_usuario'] ?>"
               disabled>

        <br><br>

        <label><?= traducir('nombre') ?>:</label>
        <br>

        <input type="text"
               name="nombre"
               maxlength="100"
               value="<?= htmlspecialchars($usuario['nombre']) ?>"
               required>

        <br><br>

        <label><?= traducir('usuario') ?>:</label>
        <br>

        <input type="text"
               name="usuario"
               maxlength="50"
               value="<?= htmlspecialchars($usuario['usuario']) ?>"
               <?= $usuario['rol'] === "admin" ? "readonly" : "" ?>
               required>

        <br><br>

        <label><?= traducir('correo') ?>:</label>
        <br>

        <input type="email"
               name="correo"
               maxlength="150"
               value="<?= htmlspecialchars($usuario['correo']) ?>"
               required>

        <br><br>

        <label><?= traducir('telefono') ?>:</label>
        <br>

        <input type="tel"
               name="telefono"
               maxlength="20"
               value="<?= htmlspecialchars($usuario['telefono'] ?? "") ?>">

        <br><br>

        <label><?= traducir('rol') ?>:</label>
        <br>

        <input type="text"
               value="<?= traducir(
                   $usuario['rol'] === 'admin'
                   ? 'rol_admin'
                   : 'rol_usuario'
               ) ?>"
               disabled>

        <br><br>

        <button type="submit">
            <?= traducir('guardar_cambios') ?>
        </button>

    </form>

    <?php if ($usuario['rol'] !== "admin"): ?>

        <hr>

        <h3><?= traducir('cambiar_password') ?></h3>

        <form method="POST">

            <input type="hidden"
                   name="accion"
                   value="cambiar_password">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <label><?= traducir('password_actual') ?>:</label>
            <br>

            <input type="password"
                   name="password_actual"
                   autocomplete="current-password"
                   required>

            <br><br>

            <label><?= traducir('password_nueva') ?>:</label>
            <br>

            <input type="password"
                   name="password_nueva"
                   minlength="8"
                   autocomplete="new-password"
                   required>

            <br><br>

            <label><?= traducir('confirmar_nueva') ?>:</label>
            <br>

            <input type="password"
                   name="confirmar_password"
                   minlength="8"
                   autocomplete="new-password"
                   required>

            <br><br>

            <button type="submit">
                <?= traducir('actualizar_password') ?>
            </button>

        </form>

    <?php endif; ?>

    <hr>

    <form action="../auth/logout.php" method="POST">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <button type="submit">
            <?= traducir('cerrar_sesion') ?>
        </button>

    </form>

    <script>
        window.addEventListener("pageshow", function (event) {
            if (event.persisted) {
                window.location.reload();
            }
        });
    </script>

</body>

</html>
