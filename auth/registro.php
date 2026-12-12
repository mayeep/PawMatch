
<?php

session_start();

require_once __DIR__ . "/../config/conexion.php";

// Si ya inicio sesion, redirigir al inicio
if (isset($_SESSION['id_usuario'])) {
    header("Location: ../index.php");
    exit();
}

$error = "";
$exito = "";

$nombre = "";
$usuario = "";
$correo = "";
$telefono = "";

// Token de seguridad del formulario
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Comprobar si se envio el formulario
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = trim($_POST['nombre'] ?? "");
    $usuario = trim($_POST['usuario'] ?? "");
    $correo = trim($_POST['correo'] ?? "");
    $telefono = trim($_POST['telefono'] ?? "");
    $password = $_POST['password'] ?? "";
    $confirmar = $_POST['confirmar'] ?? "";

    // Validar los datos
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? "")) {

        $error = "Solicitud no valida.";

    } elseif (empty($nombre) || empty($usuario) ||
              empty($correo) || empty($password) ||
              empty($confirmar)) {

        $error = "Completa todos los campos obligatorios.";

    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {

        $error = "Ingresa un correo electronico valido.";

    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $usuario)) {

        $error = "El usuario debe tener entre 3 y 50 caracteres, sin espacios.";

    } elseif (mb_strlen($nombre) > 100 ||
              mb_strlen($correo) > 150 ||
              mb_strlen($telefono) > 20) {

        $error = "Uno de los campos supera la longitud permitida.";

    } elseif (strlen($password) < 8 ||
              strlen($password) > 72) {

        $error = "La contrasena debe tener entre 8 y 72 bytes.";

    } elseif ($password !== $confirmar) {

        $error = "Las contrasenas no coinciden.";

    } else {

        // Comprobar si el usuario o correo ya existe
        $consulta = $conexion->prepare(
            "SELECT id_usuario FROM usuarios
             WHERE usuario = ? OR correo = ?"
        );

        $consulta->bind_param("ss", $usuario, $correo);
        $consulta->execute();
        $consulta->store_result();

        if ($consulta->num_rows > 0) {

            $error = "El usuario o correo ya esta registrado.";

        } else {

            // Proteger la contrasena
            $password_hash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $rol = "usuario";

            // Insertar el nuevo usuario
            $stmt = $conexion->prepare(
                "INSERT INTO usuarios
                (nombre, usuario, correo, telefono, password, rol)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssssss",
                $nombre,
                $usuario,
                $correo,
                $telefono,
                $password_hash,
                $rol
            );

            try {

                $stmt->execute();

                $exito = "Cuenta creada correctamente.";

                $nombre = "";
                $usuario = "";
                $correo = "";
                $telefono = "";

            } catch (mysqli_sql_exception $e) {

                if ($e->getCode() === 1062) {
                    $error = "El usuario o correo ya esta registrado.";
                } else {
                    error_log($e->getMessage());
                    $error = "No se pudo completar el registro.";
                }

            }

            $stmt->close();
        }

        $consulta->close();
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Registro - PawMatch</title>
</head>

<body>

    <h1>PawMatch</h1>
    <h2>Crea tu cuenta</h2>

    <p>Encuentra a tu próximo mejor amigo.</p>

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

    <form method="POST">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <label>Nombre completo:</label>
        <br>
        <input type="text"
               name="nombre"
               maxlength="100"
               value="<?= htmlspecialchars($nombre) ?>"
               required>

        <br><br>

        <label>Nombre de usuario:</label>
        <br>
        <input type="text"
               name="usuario"
               maxlength="50"
               value="<?= htmlspecialchars($usuario) ?>"
               required>

        <br><br>

        <label>Correo electrónico:</label>
        <br>
        <input type="email"
               name="correo"
               maxlength="150"
               value="<?= htmlspecialchars($correo) ?>"
               required>

        <br><br>

        <label>Teléfono (opcional):</label>
        <br>
        <input type="tel"
               name="telefono"
               maxlength="20"
               value="<?= htmlspecialchars($telefono) ?>">

        <br><br>

        <label>Contraseña:</label>
        <br>
        <input type="password"
               name="password"
               minlength="8"
               autocomplete="new-password"
               required>

        <br><br>

        <label>Confirmar contraseña:</label>
        <br>
        <input type="password"
               name="confirmar"
               minlength="8"
               autocomplete="new-password"
               required>

        <br><br>

        <button type="submit">
            Crear cuenta
        </button>

    </form>

    <p>
        ¿Ya tienes una cuenta?
        <a href="login.php">Inicia sesión</a>
    </p>

</body>
</html>
