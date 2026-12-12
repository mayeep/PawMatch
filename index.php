
<?php

require_once __DIR__ . "/includes/verificar_sesion.php";
require_once __DIR__ . "/includes/idioma.php";

?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($idioma) ?>">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?= traducir('inicio') ?> - PawMatch</title>

</head>

<body>

    <h1>PawMatch</h1>

    <!-- Selector de idiomas -->

    <p>
        <?= traducir('idioma') ?>:

        <a href="cambiar_idioma.php?idioma=es&pagina=index.php">
            Español
        </a>

        |

        <a href="cambiar_idioma.php?idioma=en&pagina=index.php">
            English
        </a>
    </p>

    <hr>

    <h2>
        <?= traducir('bienvenido') ?>,
        <?= htmlspecialchars($_SESSION['nombre']) ?>
    </h2>

    <p><?= traducir('mensaje_inicio') ?></p>

    <a href="perfil/mi_perfil.php">
        <?= traducir('perfil') ?>
    </a>

    <br><br>

    <h3><?= traducir('informacion_sesion') ?></h3>

    <p>
        ID: <?= (int) $_SESSION['id_usuario'] ?>
    </p>

    <p>
        <?= traducir('usuario') ?>:
        <?= htmlspecialchars($_SESSION['usuario']) ?>
    </p>

    <p>
        <?= traducir('rol') ?>:
        <?= $_SESSION['rol'] === 'admin'
            ? ($idioma === 'es' ? 'Administrador' : 'Administrator')
            : ($idioma === 'es' ? 'Usuario' : 'User') ?>
    </p>

    <?php if ($_SESSION['rol'] === "admin"): ?>

        <h3><?= traducir('panel_admin') ?></h3>

        <p><?= traducir('permisos_admin') ?></p>

        <a href="admin/usuarios.php">
            <?= traducir('administrar_usuarios') ?>
        </a>

        <br><br>

    <?php endif; ?>

    <form action="auth/logout.php" method="POST">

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
