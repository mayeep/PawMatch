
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
<html lang="<?= htmlspecialchars($idioma, ENT_QUOTES, 'UTF-8') ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= traducir('administrar_usuarios') ?> - PawMatch</title>

    <link rel="stylesheet" href="../css/estilos.css">

    <style>
        .admin-usuarios {
            max-width: 1100px;
            margin: 0 auto;
            padding: 25px;
        }

        .usuarios-descripcion {
            color: #666;
            margin-bottom: 20px;
        }

        .usuarios-volver {
            display: inline-block;
            margin: 10px 0 25px;
            padding: 10px 18px;
            background: #e8e8e8;
            color: #333;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
        }

        .usuarios-volver:hover {
            background: #d8d8d8;
        }

        .selector-idioma {
            margin: 15px 0;
        }

        .selector-idioma a {
            color: #397b68;
            text-decoration: none;
            font-weight: bold;
            margin-right: 8px;
        }

        .selector-idioma a:hover {
            text-decoration: underline;
        }

        .mensaje-admin {
            padding: 13px 16px;
            margin: 15px 0;
            border-radius: 8px;
        }

        .mensaje-error {
            background: #fde8e8;
            color: #a12626;
        }

        .mensaje-exito {
            background: #e5f6e9;
            color: #236b37;
        }

        .resumen-usuarios {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
            margin: 25px 0 40px;
        }

        .resumen-card {
            background: white;
            padding: 22px;
            border-radius: 13px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
            text-align: center;
        }

        .resumen-card p {
            color: #666;
            margin-bottom: 8px;
        }

        .resumen-numero {
            font-size: 32px;
            font-weight: bold;
            color: #397b68;
            margin: 0;
        }

        .resumen-admin .resumen-numero {
            color: #8061a5;
        }

        .resumen-normal .resumen-numero {
            color: #397b68;
        }

        .usuarios-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 22px;
            margin-top: 25px;
        }

        .usuario-card {
            background: white;
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.09);
        }

        .usuario-card h3 {
            font-size: 21px;
            margin: 0 0 6px;
            color: #333;
        }

        .usuario-id {
            font-size: 13px;
            color: #999;
            margin-bottom: 17px;
        }

        .usuario-dato {
            margin: 11px 0;
            color: #666;
            overflow-wrap: anywhere;
        }

        .usuario-dato strong {
            color: #333;
        }

        .usuario-rol {
            display: inline-block;
            padding: 7px 13px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
            margin-top: 8px;
        }

        .rol-normal {
            background: #e2f5e8;
            color: #267341;
        }

        .rol-administrador {
            background: #eee6f8;
            color: #704a9a;
        }

        .usuario-fecha {
            font-size: 13px;
            color: #888;
            margin-top: 17px;
        }

        .usuario-acciones {
            border-top: 1px solid #eee;
            margin-top: 20px;
            padding-top: 17px;
        }

        .boton-eliminar-usuario {
            padding: 10px 16px;
            border: none;
            border-radius: 7px;
            background: #fde5e5;
            color: #a12626;
            font-weight: bold;
            cursor: pointer;
        }

        .boton-eliminar-usuario:hover {
            background: #f8cccc;
        }

        .cuenta-protegida {
            display: inline-block;
            padding: 9px 13px;
            border-radius: 7px;
            background: #f0edf4;
            color: #755b91;
            font-size: 13px;
            font-weight: bold;
        }

        .usuarios-vacio {
            padding: 25px;
            background: #f5f5f5;
            border-radius: 10px;
            text-align: center;
            color: #666;
        }

        .cerrar-sesion {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
        }

        .cerrar-sesion button {
            padding: 11px 20px;
            background: #555;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
        }

        .cerrar-sesion button:hover {
            background: #333;
        }
    </style>
</head>

<body>

<main class="container admin-usuarios">

    <h1>PawMatch</h1>

    <div class="selector-idioma">
        <?= traducir('idioma') ?>:

        <a href="../cambiar_idioma.php?idioma=es&amp;pagina=admin/usuarios.php">
            Español
        </a>

        |

        <a href="../cambiar_idioma.php?idioma=en&amp;pagina=admin/usuarios.php">
            English
        </a>
    </div>

    <h2><?= traducir('administrar_usuarios') ?></h2>

    <p class="usuarios-descripcion">
        <?= traducir('descripcion_admin') ?>
    </p>

    <a class="usuarios-volver" href="../index.php">
        ← <?= traducir('regresar_inicio') ?>
    </a>


    <!-- MENSAJES -->

    <?php if ($error !== ""): ?>

        <div class="mensaje-admin mensaje-error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>

    <?php endif; ?>

    <?php if ($exito !== ""): ?>

        <div class="mensaje-admin mensaje-exito">
            <?= htmlspecialchars($exito, ENT_QUOTES, 'UTF-8') ?>
        </div>

    <?php endif; ?>


    <!-- RESUMEN -->

    <h2><?= traducir('resumen_usuarios') ?></h2>

    <div class="resumen-usuarios">

        <div class="resumen-card">
            <p><?= traducir('total_cuentas') ?></p>
            <div class="resumen-numero">
                <?= $total_usuarios ?>
            </div>
        </div>

        <div class="resumen-card resumen-normal">
            <p><?= traducir('usuarios_normales') ?></p>
            <div class="resumen-numero">
                <?= $total_normales ?>
            </div>
        </div>

        <div class="resumen-card resumen-admin">
            <p><?= traducir('administradores') ?></p>
            <div class="resumen-numero">
                <?= $total_admin ?>
            </div>
        </div>

    </div>


    <!-- USUARIOS REGISTRADOS -->

    <h2><?= traducir('usuarios_registrados') ?></h2>

    <?php if (empty($usuarios)): ?>

        <div class="usuarios-vacio">
            <?= traducir('sin_usuarios') ?>
        </div>

    <?php else: ?>

        <div class="usuarios-grid">

            <?php foreach ($usuarios as $fila): ?>

                <article class="usuario-card">

                    <h3>
                        <?= htmlspecialchars($fila['nombre'], ENT_QUOTES, 'UTF-8') ?>
                    </h3>

                    <p class="usuario-id">
                        ID: <?= (int) $fila['id_usuario'] ?>
                    </p>

                    <p class="usuario-dato">
                        <strong><?= traducir('usuario') ?>:</strong>
                        <?= htmlspecialchars($fila['usuario'], ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <p class="usuario-dato">
                        <strong><?= traducir('correo') ?>:</strong>
                        <?= htmlspecialchars($fila['correo'], ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <p class="usuario-dato">
                        <strong><?= traducir('telefono') ?>:</strong>

                        <?= !empty($fila['telefono'])
                            ? htmlspecialchars($fila['telefono'], ENT_QUOTES, 'UTF-8')
                            : traducir('sin_telefono') ?>
                    </p>

                    <?php if ($fila['rol'] === 'admin'): ?>

                        <span class="usuario-rol rol-administrador">
                            <?= traducir('rol_admin') ?>
                        </span>

                    <?php else: ?>

                        <span class="usuario-rol rol-normal">
                            <?= traducir('rol_usuario') ?>
                        </span>

                    <?php endif; ?>

                    <p class="usuario-fecha">
                        <strong><?= traducir('fecha_registro') ?>:</strong>
                        <?= htmlspecialchars($fila['fecha_registro'], ENT_QUOTES, 'UTF-8') ?>
                    </p>


                    <!-- ACCIONES -->

                    <div class="usuario-acciones">

                        <?php if ($fila['rol'] === 'admin'): ?>

                            <span class="cuenta-protegida">
                                <?= traducir('cuenta_protegida') ?>
                            </span>

                        <?php else: ?>

                            <form
                                method="POST"
                                class="form-eliminar"
                                data-confirmacion="<?= htmlspecialchars(traducir('confirmar_eliminar'), ENT_QUOTES, 'UTF-8') ?>"
                            >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                                >

                                <input
                                    type="hidden"
                                    name="id_usuario"
                                    value="<?= (int) $fila['id_usuario'] ?>"
                                >

                                <button
                                    type="submit"
                                    class="boton-eliminar-usuario"
                                >
                                    <?= traducir('eliminar') ?>
                                </button>

                            </form>

                        <?php endif; ?>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>


    <!-- CERRAR SESIÓN -->

    <div class="cerrar-sesion">

        <form action="../auth/logout.php" method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <button type="submit">
                <?= traducir('cerrar_sesion') ?>
            </button>

        </form>

    </div>

</main>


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

    // Evitar mostrar páginas privadas después de cerrar sesión
    window.addEventListener("pageshow", function (event) {

        if (event.persisted) {
            window.location.reload();
        }

    });

</script>

</body>
</html>
