
<?php

session_start();

require_once __DIR__ . "/../config/conexion.php";

// Evitar almacenar la pagina en cache
header("Cache-Control: no-store, no-cache, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Si ya inicio sesion, redirigir al inicio
if (isset($_SESSION['id_usuario'])) {
    header("Location: ../index.php");
    exit();
}

$error = "";
$identificador = "";

// Token de seguridad
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Comprobar si se envio el formulario
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $identificador = trim($_POST['identificador'] ?? "");
    $password = $_POST['password'] ?? "";

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? "")) {

        $error = "Solicitud no valida.";

    } elseif (empty($identificador) || empty($password)) {

        $error = "Completa todos los campos.";

    } else {

        // Buscar al usuario por nombre de usuario o correo
        $stmt = $conexion->prepare(
            "SELECT id_usuario, nombre, usuario, correo, password, rol
             FROM usuarios
             WHERE usuario = ? OR correo = ?
             LIMIT 1"
        );

        $stmt->bind_param(
            "ss",
            $identificador,
            $identificador
        );

        $stmt->execute();

        $resultado = $stmt->get_result();
        $cuenta = $resultado->fetch_assoc();

        // Verificar la contrasena
        if ($cuenta && password_verify($password, $cuenta['password'])) {

            // Regenerar el identificador de sesion
            session_regenerate_id(true);

            // Guardar los datos de la sesion
            $_SESSION['id_usuario'] = $cuenta['id_usuario'];
            $_SESSION['nombre'] = $cuenta['nombre'];
            $_SESSION['usuario'] = $cuenta['usuario'];
            $_SESSION['rol'] = $cuenta['rol'];
            $_SESSION['idioma'] = $_SESSION['idioma'] ?? "es";
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            $stmt->close();

            // Redirigir a la pagina principal
            header("Location: ../index.php");
            exit();

        } else {

            $error = "Usuario o contrasena incorrectos.";

        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Iniciar sesión - PawMatch</title>
</head>

<body>

    <h1>PawMatch</h1>

    <h2>Iniciar sesión</h2>

    <p>Tu próximo mejor amigo te está esperando.</p>

    <?php if ($error !== ""): ?>

        <p style="color: red;">
            <?= htmlspecialchars($error) ?>
        </p>

    <?php endif; ?>

    <form method="POST">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <label>Nombre de usuario o correo electrónico:</label>
        <br>

        <input type="text"
               name="identificador"
               maxlength="150"
               autocomplete="username"
               value="<?= htmlspecialchars($identificador) ?>"
               required>

        <br><br>

        <label>Contraseña:</label>
        <br>

        <input type="password"
               name="password"
               autocomplete="current-password"
               required>

        <br><br>

        <button type="submit">
            Iniciar sesión
        </button>

    </form>

    <p>
        ¿No tienes una cuenta?
        <a href="registro.php">Regístrate</a>
    </p>

</body>
</html>
