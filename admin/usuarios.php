
<?php

require_once __DIR__ . "/../includes/verificar_admin.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/idioma.php";

// Traducciones adicionales de administracion
$textos_admin = [

    'es' => [
        'descripcion_admin' => 'Consulta y gestiona los usuarios registrados.',
        'resumen_usuarios' => 'Resumen de usuarios',
        'total_cuentas' => 'Total de cuentas',
        'usuarios_normales' => 'Usuarios normales',
        'administradores' => 'Administradores',
        'usuarios_registrados' => 'Usuarios registrados',
        'fecha_registro' => 'Fecha de registro',
        'acciones' => 'Acciones',
        'sin_telefono' => 'Sin teléfono',
        'rol_usuario' => 'Usuario',
        'rol_admin' => 'Administrador',
        'confirmar_eliminar' => '¿Seguro que deseas eliminar este usuario y sus registros asociados?',
        'usuario_eliminado' => 'Usuario eliminado correctamente.',
        'error_eliminar' => 'No se pudo eliminar el usuario.',
        'usuario_no_encontrado' => 'El usuario no existe o está protegido.',
        'no_eliminar_admin' => 'No puedes eliminar tu propia cuenta.',
        'id_invalido' => 'Identificador de usuario no válido.'
    ],

    'en' => [
        'descripcion_admin' => 'View and manage registered users.',
        'resumen_usuarios' => 'User summary',
        'total_cuentas' => 'Total accounts',
        'usuarios_normales' => 'Regular users',
        'administradores' => 'Administrators',
        'usuarios_registrados' => 'Registered users',
        'fecha_registro' => 'Registration date',
        'acciones' => 'Actions',
        'sin_telefono' => 'No phone number',
        'rol_usuario' => 'User',
        'rol_admin' => 'Administrator',
        'confirmar_eliminar' => 'Are you sure you want to delete this user and their associated records?',
        'usuario_eliminado' => 'User deleted successfully.',
        'error_eliminar' => 'The user could not be deleted.',
        'usuario_no_encontrado' => 'The user does not exist or is protected.',
        'no_eliminar_admin' => 'You cannot delete your own account.',
        'id_invalido' => 'Invalid user ID.'
    ]
];

$traducciones = array_merge(
    $traducciones,
    $textos_admin[$idioma]
);

$error = "";
$exito = "";

// Procesar la eliminacion de usuarios
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? "";

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {

        $error = traducir('solicitud_invalida');

    } else {

        $id_eliminar = filter_var(
            $_POST['id_usuario'] ?? "",
            FILTER_VALIDATE_INT
        );

        if (!$id_eliminar || $id_eliminar < 1) {

            $error = traducir('id_invalido');

        } elseif ($id_eliminar == $_SESSION['id_usuario']) {

            $error = traducir('no_eliminar_admin');

        } else {

            try {

                // Eliminar solamente usuarios normales
                $stmt = $conexion->prepare(
                    "DELETE FROM usuarios
                     WHERE id_usuario = ?
                     AND rol = 'usuario'"
                );

                $stmt->bind_param("i", $id_eliminar);
                $stmt->execute();

                if ($stmt->affected_rows > 0) {

                    $exito = traducir('usuario_eliminado');

                } else {

                    $error = traducir('usuario_no_encontrado');

                }

                $stmt->close();

            } catch (mysqli_sql_exception $e) {

                error_log($e->getMessage());

                $error = traducir('error_eliminar');

            }
        }
    }
}

// Consultar usuarios registrados
$resultado = $conexion->query(
    "SELECT id_usuario, nombre, usuario,
            correo, telefono, rol, fecha_registro
     FROM usuarios
     ORDER BY id_usuario ASC"
);

$usuarios = [];

$total_usuarios = 0;
$total_normales = 0;
$total_admin = 0;

// Calcular los contadores
while ($fila = $resultado->fetch_assoc()) {

    $usuarios[] = $fila;

    $total_usuarios++;

    if ($fila['rol'] === 'admin') {

        $total_admin++;

    } else {

        $total_normales++;

    }
}
?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($idioma) ?>">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        <?= traducir('administrar_usuarios') ?> - PawMatch
    </title>

</head>

<body>

    <h1>PawMatch</h1>

    <!-- Selector de idiomas -->

    <p>
        <?= traducir('idioma') ?>:

        <a href="../cambiar_idioma.php?idioma=es&amp;pagina=admin/usuarios.php">
            Español
        </a>

        |

        <a href="../cambiar_idioma.php?idioma=en&amp;pagina=admin/usuarios.php">
            English
        </a>
    </p>

    <hr>

    <h2><?= traducir('administrar_usuarios') ?></h2>

    <p><?= traducir('descripcion_admin') ?></p>

    <a href="../index.php">
        <?= traducir('regresar_inicio') ?>
    </a>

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

    <!-- Resumen de usuarios -->

    <h3><?= traducir('resumen_usuarios') ?></h3>

    <p>
        <?= traducir('total_cuentas') ?>:
        <?= $total_usuarios ?>
    </p>

    <p>
        <?= traducir('usuarios_normales') ?>:
        <?= $total_normales ?>
    </p>

    <p>
        <?= traducir('administradores') ?>:
        <?= $total_admin ?>
    </p>

    <hr>

    <h3><?= traducir('usuarios_registrados') ?></h3>

    <!-- Tabla de usuarios -->

    <table border="1" cellpadding="8">

        <thead>

            <tr>

                <th>ID</th>

                <th><?= traducir('nombre') ?></th>

                <th><?= traducir('usuario') ?></th>

                <th><?= traducir('correo') ?></th>

                <th><?= traducir('telefono') ?></th>

                <th><?= traducir('rol') ?></th>

                <th><?= traducir('fecha_registro') ?></th>

                <th><?= traducir('acciones') ?></th>

            </tr>

        </thead>

        <tbody>

            <?php foreach ($usuarios as $fila): ?>

                <tr>

                    <td>
                        <?= (int) $fila['id_usuario'] ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($fila['nombre']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($fila['usuario']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($fila['correo']) ?>
                    </td>

                    <td>
                        <?= !empty($fila['telefono'])
                            ? htmlspecialchars($fila['telefono'])
                            : traducir('sin_telefono') ?>
                    </td>

                    <td>
                        <?= traducir(
                            $fila['rol'] === 'admin'
                            ? 'rol_admin'
                            : 'rol_usuario'
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($fila['fecha_registro']) ?>
                    </td>

                    <td>

                        <?php if ($fila['rol'] === 'admin'): ?>

                            <?= traducir('cuenta_protegida') ?>

                        <?php else: ?>

                            <form method="POST"
                                  class="form-eliminar"
                                  data-confirmacion="<?= traducir('confirmar_eliminar') ?>">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                <input type="hidden"
                                       name="id_usuario"
                                       value="<?= (int) $fila['id_usuario'] ?>">

                                <button type="submit">
                                    <?= traducir('eliminar') ?>
                                </button>

                            </form>

                        <?php endif; ?>

                    </td>

                </tr>

            <?php endforeach; ?>

        </tbody>

    </table>

    <br>

    <!-- Cerrar sesion -->

    <form action="../auth/logout.php" method="POST">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <button type="submit">
            <?= traducir('cerrar_sesion') ?>
        </button>

    </form>

    <script>

        // Confirmar antes de eliminar un usuario
        document.querySelectorAll(".form-eliminar")
            .forEach(function (formulario) {

                formulario.addEventListener("submit", function (event) {

                    if (!confirm(formulario.dataset.confirmacion)) {

                        event.preventDefault();

                    }

                });

            });

        // Evitar mostrar paginas privadas despues de cerrar sesion
        window.addEventListener("pageshow", function (event) {

            if (event.persisted) {

                window.location.reload();

            }

        });

    </script>

</body>

</html>
