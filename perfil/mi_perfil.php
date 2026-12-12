
<?php

require_once __DIR__ . "/../includes/verificar_sesion.php";
require_once __DIR__ . "/../config/conexion.php";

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

        $error = "Solicitud no valida.";

    } elseif ($accion === "actualizar_datos") {

        $nombre = trim($_POST['nombre'] ?? "");
        $nombre_usuario = trim($_POST['usuario'] ?? "");
        $correo = trim($_POST['correo'] ?? "");
        $telefono = trim($_POST['telefono'] ?? "");

        // Validar los datos
        if (empty($nombre) || empty($nombre_usuario) ||
            empty($correo)) {

            $error = "Completa los campos obligatorios.";

        } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {

            $error = "Ingresa un correo valido.";

        } elseif (!preg_match(
            '/^[a-zA-Z0-9_]{3,50}$/',
            $nombre_usuario
        )) {

            $error = "El nombre de usuario no es valido.";

        } elseif (mb_strlen($nombre) > 100 ||
                  mb_strlen($correo) > 150 ||
                  mb_strlen($telefono) > 20) {

            $error = "Uno de los campos es demasiado largo.";

        } elseif ($usuario['rol'] === "admin" &&
                  $nombre_usuario !== $usuario['usuario']) {

            $error = "No puedes cambiar el usuario administrador.";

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

                $error = "El usuario o correo ya esta registrado.";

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

                    $exito = "Datos actualizados correctamente.";

                } catch (mysqli_sql_exception $e) {

                    error_log($e->getMessage());
                    $error = "No se pudieron actualizar los datos.";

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

            $error = "La contrasena del administrador debe conservarse.";

        } elseif (!password_verify(
            $actual,
            $usuario['password']
        )) {

            $error = "La contrasena actual es incorrecta.";

        } elseif (strlen($nueva) < 8 ||
                  strlen($nueva) > 72) {

            $error = "La nueva contrasena debe tener entre 8 y 72 bytes.";

        } elseif ($nueva !== $confirmar) {

            $error = "Las contrasenas no coinciden.";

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

            $actualizar->execute();
            $actualizar->close();

            session_regenerate_id(true);

            $exito = "Contrasena actualizada correctamente.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Mi perfil - PawMatch</title>

</head>

<body>

    <h1>PawMatch</h1>

    <h2>Mi perfil</h2>

    <p>Consulta y actualiza tu información personal.</p>

    <a href="../index.php">Regresar al inicio</a>

    <hr>

    <?php if ($error !== ""): ?>

        <p style="color: red;">
            <?= htmlspecialchars($error) ?>
        </p>

    <?php endif; ?>

    <?php if ($exito !== ""): ?>

        <p style="color: green;">
            <?= htmlspecialchars($exito) ?>
        </p>

    <?php endif; ?>

    <h3>Información personal</h3>

    <form method="POST">

        <input type="hidden"
               name="accion"
               value="actualizar_datos">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <label>ID de usuario:</label>
        <br>

        <input type="text"
               value="<?= htmlspecialchars((string) $usuario['id_usuario']) ?>"
               disabled>

        <br><br>

        <label>Nombre completo:</label>
        <br>

        <input type="text"
               name="nombre"
               maxlength="100"
               value="<?= htmlspecialchars($usuario['nombre']) ?>"
               required>

        <br><br>

        <label>Nombre de usuario:</label>
        <br>

        <input type="text"
               name="usuario"
               maxlength="50"
               value="<?= htmlspecialchars($usuario['usuario']) ?>"
               <?= $usuario['rol'] === "admin" ? "readonly" : "" ?>
               required>

        <br><br>

        <label>Correo electrónico:</label>
        <br>

        <input type="email"
               name="correo"
               maxlength="150"
               value="<?= htmlspecialchars($usuario['correo']) ?>"
               required>

        <br><br>

        <label>Teléfono:</label>
        <br>

        <input type="tel"
               name="telefono"
               maxlength="20"
               value="<?= htmlspecialchars($usuario['telefono'] ?? "") ?>">

        <br><br>

        <label>Rol:</label>
        <br>

        <input type="text"
               value="<?= htmlspecialchars($usuario['rol']) ?>"
               disabled>

        <br><br>

        <button type="submit">
            Guardar cambios
        </button>

    </form>

    <?php if ($usuario['rol'] !== "admin"): ?>

        <hr>

        <h3>Cambiar contraseña</h3>

        <form method="POST">

            <input type="hidden"
                   name="accion"
                   value="cambiar_password">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <label>Contraseña actual:</label>
            <br>

            <input type="password"
                   name="password_actual"
                   autocomplete="current-password"
                   required>

            <br><br>

            <label>Nueva contraseña:</label>
            <br>

            <input type="password"
                   name="password_nueva"
                   minlength="8"
                   autocomplete="new-password"
                   required>

            <br><br>

            <label>Confirmar nueva contraseña:</label>
            <br>

            <input type="password"
                   name="confirmar_password"
                   minlength="8"
                   autocomplete="new-password"
                   required>

            <br><br>

            <button type="submit">
                Actualizar contraseña
            </button>

        </form>

    <?php endif; ?>

    <hr>

    <form action="../auth/logout.php" method="POST">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <button type="submit">
            Cerrar sesión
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
