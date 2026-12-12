
<?php

require_once __DIR__ . "/../includes/verificar_admin.php";
require_once __DIR__ . "/../config/conexion.php";

$error = "";
$exito = "";

// Procesar la eliminacion de usuarios
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id_eliminar = filter_var(
        $_POST['id_usuario'] ?? "",
        FILTER_VALIDATE_INT
    );

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ""
    )) {

        $error = "Solicitud no valida.";

    } elseif (!$id_eliminar || $id_eliminar < 1) {

        $error = "Usuario no valido.";

    } elseif ($id_eliminar == $_SESSION['id_usuario']) {

        $error = "No puedes eliminar tu propia cuenta.";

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

                $exito = "Usuario eliminado correctamente.";

            } else {

                $error = "No se puede eliminar esta cuenta.";

            }

            $stmt->close();

        } catch (mysqli_sql_exception $e) {

            error_log($e->getMessage());
            $error = "No se pudo eliminar el usuario.";

        }
    }
}

// Consultar todos los usuarios
$resultado = $conexion->query(
    "SELECT id_usuario, nombre, usuario, correo,
            telefono, rol, fecha_registro
     FROM usuarios
     ORDER BY id_usuario ASC"
);

$usuarios = $resultado->fetch_all(MYSQLI_ASSOC);

// Contar las cuentas
$total = count($usuarios);
$total_admin = 0;
$total_usuarios = 0;

foreach ($usuarios as $cuenta) {

    if ($cuenta['rol'] === "admin") {
        $total_admin++;
    } else {
        $total_usuarios++;
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Administrar usuarios - PawMatch</title>

</head>

<body>

    <h1>PawMatch</h1>

    <h2>Administrar usuarios</h2>

    <p>Consulta y gestiona los usuarios registrados.</p>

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

    <h3>Resumen de usuarios</h3>

    <p>Total de cuentas: <?= $total ?></p>

    <p>Usuarios normales: <?= $total_usuarios ?></p>

    <p>Administradores: <?= $total_admin ?></p>

    <hr>

    <h3>Usuarios registrados</h3>

    <table border="1" cellpadding="8">

        <thead>

            <tr>
                <th>ID</th>
                <th>Nombre completo</th>
                <th>Usuario</th>
                <th>Correo</th>
                <th>Telefono</th>
                <th>Rol</th>
                <th>Fecha de registro</th>
                <th>Acciones</th>
            </tr>

        </thead>

        <tbody>

            <?php foreach ($usuarios as $cuenta): ?>

                <tr>

                    <td>
                        <?= (int) $cuenta['id_usuario'] ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($cuenta['nombre']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($cuenta['usuario']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($cuenta['correo']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($cuenta['telefono'] ?? "Sin telefono") ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($cuenta['rol']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($cuenta['fecha_registro']) ?>
                    </td>

                    <td>

                        <?php if ($cuenta['rol'] === "admin"): ?>

                            Cuenta protegida

                        <?php else: ?>

                            <form method="POST"
                                  onsubmit="return confirm('¿Seguro que deseas eliminar este usuario y sus registros asociados?');">

                                <input type="hidden"
                                       name="id_usuario"
                                       value="<?= (int) $cuenta['id_usuario'] ?>">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                <button type="submit">
                                    Eliminar
                                </button>

                            </form>

                        <?php endif; ?>

                    </td>

                </tr>

            <?php endforeach; ?>

        </tbody>

    </table>

    <br>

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
