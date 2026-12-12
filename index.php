
<?php

require_once __DIR__ . "/includes/verificar_sesion.php";

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <title>Inicio - PawMatch</title>
</head>

<body>

    <h1>PawMatch</h1>

    <h2>
        Bienvenido, <?= htmlspecialchars($_SESSION['nombre']) ?>
    </h2>

    <p>Has iniciado sesión correctamente.</p>

    <a href="perfil/mi_perfil.php">Mi perfil</a>

    <br><br>

    <h3>Información de la sesión</h3>

    <p>
        ID: <?= htmlspecialchars((string) $_SESSION['id_usuario']) ?>
    </p>

    <p>
        Usuario: <?= htmlspecialchars($_SESSION['usuario']) ?>
    </p>

    <p>
        Rol: <?= htmlspecialchars($_SESSION['rol']) ?>
    </p>

   <?php if ($_SESSION['rol'] === "admin"): ?>

    <h3>Panel de administración</h3>
    <p>Tienes permisos de administrador.</p>

    <a href="admin/usuarios.php">
        Administrar usuarios
    </a>

    <br><br>

    <?php endif; ?>

    <form action="auth/logout.php" method="POST">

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
