# PawMatch

## Descripción del proyecto

Plataforma web de adopción de perros desarrollada como proyecto semestral de Desarrollo Web.

El sistema permite a los usuarios explorar perros disponibles para adopción, guardar favoritos y enviar solicitudes de adopción.

## Tecnologías utilizadas

- HTML5
- CSS3
- PHP
- MySQL
- JavaScript
- XAMPP
- Git y GitHub

## Funcionalidades principales

- Registro e inicio de sesión.
- Cierre de sesión y seguridad.
- Catálogo de perros.
- Favoritos.
- Solicitudes de adopción.
- Perfil de usuario.
- Administración de usuarios.
- Administración de perros.
- Gestión de solicitudes.
- Cambio de idioma español/inglés.

## Distribución del trabajo

### Persona 1
- Configuración inicial del proyecto.
- Base de datos.
- Autenticación y seguridad.
- Perfil de usuario.
- Administración de usuarios.
- Sistema de idiomas.

### Persona 2
- Diseño de la interfaz.
- Página de inicio.
- Catálogo de perros.
- Favoritos.
- Solicitudes de adopción.
- Administración de perros y solicitudes.

## Instalación del proyecto

1. Clonar el repositorio dentro de la carpeta htdocs de XAMPP.
2. Iniciar Apache y MySQL desde XAMPP.
3. Abrir http://localhost/phpmyadmin/
4. Crear una base de datos llamada pawmatch_db.
5. Seleccionar el cotejamiento utf8mb4_unicode_ci.
6. Seleccionar la base de datos e importar database.sql.
7. Verificar la configuración de config/conexion.php.
8. Abrir http://localhost/PawMatch/

## Configuración de MySQL

- Servidor: localhost
- Usuario: root
- Contraseña: vacía (configuración local predeterminada)
- Base de datos: pawmatch_db

## Acuerdos de desarrollo

- La variable de conexión será $conexion.
- La edad de los perros se almacena en meses.
- Las fotografías se guardan en la carpeta imagenes.
- Los roles permitidos son usuario y admin.
- No modificar la estructura de MySQL sin consultarlo.
- Descargar los cambios de GitHub antes de comenzar a trabajar.
- No subir información personal ni contraseñas reales.

## Variables de sesión

- $_SESSION['id_usuario']
- $_SESSION['nombre']
- $_SESSION['rol']
- $_SESSION['idioma']

## Estados de los perros

- disponible
- adoptado

## Estados de las solicitudes

- pendiente
- aprobada
- rechazada