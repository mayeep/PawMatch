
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

        $error = traducir('solicitud_invalida');

    } elseif (empty($identificador) || empty($password)) {

        $error = traducir('campos_obligatorios');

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
            header("Location: ../index.php", true, 303);
            exit();

        } else {

            $error = traducir('credenciales_incorrectas');

        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($idioma) ?>">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?= traducir('iniciar_sesion') ?> - PawMatch</title>
    <link rel="stylesheet" href="../css/estilos.css">
</head>

<body>
<main class="auth-container">
    <section class="auth-card">
    <h1>PawMatch</h1>

    <!-- Selector de idiomas -->

    <p>
        <?= traducir('idioma') ?>:

        <a href="../cambiar_idioma.php?idioma=es&amp;pagina=auth/login.php">
            Español
        </a>

        |

        <a href="../cambiar_idioma.php?idioma=en&amp;pagina=auth/login.php">
            English
        </a>
    </p>

    <hr>

    <h2><?= traducir('iniciar_sesion') ?></h2>

    <p><?= traducir('eslogan_login') ?></p>

    <?php if ($error !== ""): ?>

        <p style="color: red;">
            <?= $error ?>
        </p>

    <?php endif; ?>

    <form method="POST" class="auth-form">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <label><?= traducir('usuario_o_correo') ?>:</label>
        <br>

        <input type="text"
               name="identificador"
               maxlength="150"
               autocomplete="username"
               value="<?= htmlspecialchars($identificador) ?>"
               required>

        <br><br>

        <label><?= traducir('password') ?>:</label>
        <br>

        <input type="password"
               name="password"
               autocomplete="current-password"
               required>

        <br><br>

        <button type="submit">
            <?= traducir('iniciar_sesion') ?>
        </button>

    </form>

    <p>
        <?= traducir('no_tienes_cuenta') ?>

        <a href="registro.php">
            <?= traducir('registrate') ?>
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
