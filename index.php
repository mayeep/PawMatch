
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
    <link rel="stylesheet" href="css/estilos.css">
    <title><?= traducir('inicio') ?> - PawMatch</title>

</head>

<body>
<main class="container inicio-container">
    
    <section class="inicio-bienvenida">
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

            <nav class="acciones-inicio">
                <a href="perfil/mi_perfil.php" class="btn-principal">
                    <?= traducir('perfil') ?>
                </a>

                <a href="perros/index.php" class="btn-principal">
                    <?= $idioma === 'en' ? 'Explore dogs' : 'Explorar perros' ?>
                </a>
            </nav>
        </section>


    <br><br>


        <section class="inicio-informacion">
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

                <nav class="acciones-inicio">
                    <a href="admin/perros.php" class="btn-principal">
                        <?= $idioma === 'en' ? 'Manage dogs' : 'Administrar perros' ?>
                    </a>

                    <a href="admin/solicitudes.php" class="btn-principal">
                        <?= $idioma === 'en' ? 'Manage applications' : 'Administrar solicitudes' ?>
                    </a>

                    <a href="admin/usuarios.php" class="btn-principal">
                        <?= traducir('administrar_usuarios') ?>
                    </a>
                </nav>

            <?php endif; ?>
        </section>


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
</main>
</body>

</html>
