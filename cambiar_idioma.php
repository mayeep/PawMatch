<?php

session_start();

// Idiomas permitidos
$idiomas_permitidos = ['es', 'en'];

// Paginas permitidas para regresar
$paginas_permitidas = [
    'index.php',
    'auth/login.php',
    'auth/registro.php',
    'perfil/mi_perfil.php',
    'admin/usuarios.php',
    'perros/catalogo.php',
    'perros/detalle.php',
    'perros/favoritos.php',
    'solicitudes/solicitar.php',
    'solicitudes/mis_solicitudes.php',
    'admin/publicar_perro.php',
    'admin/gestionar_perros.php',
    'admin/editar_perro.php',
    'admin/solicitudes_admin.php'
];

// Obtener el idioma seleccionado
$idioma = $_GET['idioma'] ?? 'es';

// Obtener la pagina de regreso
$pagina = $_GET['pagina'] ?? 'index.php';

// Guardar el idioma
if (in_array($idioma, $idiomas_permitidos, true)) {
    $_SESSION['idioma'] = $idioma;
}

// Validar la pagina de regreso
if (!in_array($pagina, $paginas_permitidas, true)) {
    $pagina = 'index.php';
}

// Regresar a la pagina correspondiente
header("Location: /PawMatch/" . $pagina);
exit();