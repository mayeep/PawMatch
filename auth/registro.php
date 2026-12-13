
<?php

session_start();

require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/idioma.php";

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
$exito = "";

$nombre = "";
$usuario = "";
$correo = "";
$telefono = "";

// Token de seguridad
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Procesar el formulario
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = trim($_POST['nombre'] ?? "");
    $usuario = trim($_POST['usuario'] ?? "");
    $correo = trim($_POST['correo'] ?? "");
    $telefono = trim($_POST['telefono'] ?? "");
    $password = $_POST['password'] ?? "";
    $confirmar = $_POST['confirmar'] ?? "";

    // Validar los datos
    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ""
    )) {

        $error = traducir('solicitud_invalida');

    } elseif (empty($nombre) || empty($usuario) ||
              empty($correo) || empty($password) ||
              empty($confirmar)) {

        $error = traducir('campos_obligatorios');

    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {

        $error = traducir('correo_invalido');

    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $usuario)) {

        $error = traducir('usuario_invalido');

    } elseif (mb_strlen($nombre) > 100 ||
              mb_strlen($correo) > 150 ||
              mb_strlen($telefono) > 20) {

        $error = traducir('longitud_invalida');

    } elseif (strlen($password) < 8 ||
              strlen($password) > 72) {

        $error = traducir('password_longitud');

    } elseif ($password !== $confirmar) {

        $error = traducir('password_no_coincide');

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

            $error = traducir('usuario_duplicado');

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

                $exito = traducir('registro_exitoso');

                $nombre = "";
                $usuario = "";
                $correo = "";
                $telefono = "";

            } catch (mysqli_sql_exception $e) {

                if ($e->getCode() === 1062) {

                    $error = traducir('usuario_duplicado');

                } else {

                    error_log($e->getMessage());
                    $error = traducir('error_registro');

                }
            }

            $stmt->close();
        }

        $consulta->close();
    }
}
?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($idioma) ?>">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?= traducir('registro') ?> - PawMatch</title>
    <link rel="stylesheet" href="../css/estilos.css">
</head>

<body>
<main class="auth-container">
    <section class="auth-card auth-card-registro">
    <h1>PawMatch</h1>

    <!-- Selector de idiomas -->

    <p>
        <?= traducir('idioma') ?>:

        <a href="../cambiar_idioma.php?idioma=es&amp;pagina=auth/registro.php">
            Español
        </a>

        |

        <a href="../cambiar_idioma.php?idioma=en&amp;pagina=auth/registro.php">
            English
        </a>
    </p>

    <hr>

    <h2><?= traducir('crea_tu_cuenta') ?></h2>

    <p><?= traducir('eslogan') ?></p>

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

    <form method="POST" class="auth-form">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <label><?= traducir('nombre') ?>:</label>
        <br>

        <input type="text"
               name="nombre"
               maxlength="100"
               value="<?= htmlspecialchars($nombre) ?>"
               required>

        <br><br>

        <label><?= traducir('usuario') ?>:</label>
        <br>

        <input type="text"
               name="usuario"
               maxlength="50"
               value="<?= htmlspecialchars($usuario) ?>"
               required>

        <br><br>

        <label><?= traducir('correo') ?>:</label>
        <br>

        <input type="email"
               name="correo"
               maxlength="150"
               value="<?= htmlspecialchars($correo) ?>"
               required>

        <br><br>

        <label>
            <?= traducir('telefono') ?>
            (<?= traducir('opcional') ?>):
        </label>
        <br>

        <input type="tel"
               name="telefono"
               maxlength="20"
               value="<?= htmlspecialchars($telefono) ?>">

        <br><br>

        <label><?= traducir('password') ?>:</label>
        <br>

        <input type="password"
               name="password"
               minlength="8"
               autocomplete="new-password"
               required>

        <br><br>

        <label><?= traducir('confirmar_password') ?>:</label>
        <br>

        <input type="password"
               name="confirmar"
               minlength="8"
               autocomplete="new-password"
               required>

        <br><br>

        <button type="submit">
            <?= traducir('crear_cuenta') ?>
        </button>

    </form>

    <p>

        <?= traducir('ya_tienes_cuenta') ?>

        <a href="login.php">
            <?= traducir('iniciar_sesion') ?>
        </a>

    </p>

    <script>
        window.addEventListener("pageshow", function (event) {
            if (event.persisted) {
                window.location.reload();
            }
        });
    </script>
    </section>
</main>
</body>

</html>
