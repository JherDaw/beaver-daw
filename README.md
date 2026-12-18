# Beaver – Proyecto DAW G03

Plataforma web para contratar servicios a domicilio: el cliente busca un profesional, le envía fotos del problema y recibe un **presupuesto cerrado** que puede aceptar o rechazar antes de que vaya a su casa.

Proyecto del módulo 04DAW.A · CEAC FP · Curso 2026-2027.

## Equipo
- Jheremy Ricky Brañez Siles – Coordinación y frontend
- Borja Argaiz Santolaya – Backend y base de datos
- Álvaro Torres González – Análisis, documentación y pruebas

## Tecnologías
HTML5, CSS3 (responsive, mobile first), JavaScript sin librerías, PHP 8 con PDO y MySQL/MariaDB. Sin dependencias externas: no hace falta Composer ni npm.

## Requisitos
- PHP 8.1 o superior con las extensiones `pdo_mysql` y `fileinfo` (vienen activadas en XAMPP).
- MySQL 5.7+ o MariaDB 10.4+.
- XAMPP 8.x sirve para todo lo anterior.

## Instalación en local (XAMPP)
1. Copia la carpeta del proyecto en `C:\xampp\htdocs\beaver` (en Linux/Mac: `/opt/lampp/htdocs/beaver`).
2. Arranca **Apache** y **MySQL** desde el panel de XAMPP.
3. Abre `http://localhost/phpmyadmin`, crea una base de datos llamada **`beaver_db`** con cotejamiento `utf8mb4_general_ci`.
4. En esa base de datos, pestaña **Importar**:
   1. importa `sql/beaver_db.sql` (crea las 8 tablas);
   2. importa `sql/datos_prueba.sql` (categorías, usuarios y servicios de ejemplo).
5. Abre `http://localhost/beaver/public/index.php`.

Por defecto la aplicación conecta a `localhost` con el usuario `root` sin contraseña (lo normal en XAMPP). Si tu MySQL usa otros datos, crea el archivo `src/config.php`:

```php
<?php
putenv('DB_HOST=localhost');
putenv('DB_NAME=beaver_db');
putenv('DB_USER=mi_usuario');
putenv('DB_PASS=mi_contraseña');
```

Ese archivo no se sube a GitHub (está en `.gitignore`).

## Cuentas de prueba
Todas tienen la contraseña **`Beaver2026!`**

| Rol | Correo |
|---|---|
| Administrador | admin@beaver.test |
| Profesional | marta@beaver.test · jordi@beaver.test · lucia@beaver.test · carlos@beaver.test (cuota vencida) |
| Cliente | ana@beaver.test · pedro@beaver.test |

## Despliegue en un hosting (Apache + PHP + MySQL)
1. Crea una base de datos MySQL en el panel del hosting e importa los dos `.sql`.
2. Sube por FTP o administrador de archivos todo el proyecto a una carpeta, por ejemplo `public_html/beaver/`.
3. Crea `src/config.php` con los datos de la base de datos del hosting.
4. Comprueba que la carpeta `public/uploads/` tiene permisos de escritura (755).
5. Entra en `https://tu-dominio/beaver/public/`.

## Estructura
```
css/        estilos.css (diseño responsive)
js/         validacion.js (validación de formularios, vista previa de fotos, menú móvil)
public/     páginas que ve el usuario
  admin/    gestión de usuarios y categorías (solo administrador)
  uploads/  fotos que suben los clientes (no ejecuta PHP)
src/        conexion.php (PDO), sesion.php (sesión, CSRF, permisos), vistas/ (cabecera y pie)
sql/        beaver_db.sql (estructura) y datos_prueba.sql (datos de ejemplo)
tests/      pruebas.py: 38 pruebas automáticas con Playwright (ver cabecera del archivo)
```

## Páginas
| Ruta | Quién | Qué hace |
|---|---|---|
| index.php | todos | Portada con buscador y categorías |
| registro.php · login.php · logout.php | todos | Cuentas de usuario |
| buscar.php | todos | Buscar servicios por categoría, zona, palabra y precio |
| perfil_profesional.php?id= | todos | Servicios y valoraciones de un profesional |
| solicitud_nueva.php?servicio= | cliente | Pedir presupuesto con descripción y de 1 a 5 fotos |
| mis_solicitudes.php | cliente | Ver solicitudes y presupuestos |
| presupuesto_responder.php | cliente | Aceptar o rechazar un presupuesto (POST) |
| valorar.php?solicitud= | cliente | Valorar un trabajo terminado |
| panel_profesional.php | profesional | Solicitudes recibidas, marcar trabajos, cuota mensual |
| presupuesto_nuevo.php?solicitud= | profesional | Enviar un presupuesto cerrado o rechazar la solicitud |
| mis_servicios.php | profesional | Publicar, editar y borrar servicios |
| admin/usuarios.php | admin | Cambiar roles y borrar usuarios |
| admin/categorias.php | admin | Crear, editar y borrar categorías |
| admin/moderacion.php | admin | Moderar valoraciones y servicios |

## Seguridad
- Contraseñas con `password_hash` (bcrypt).
- Consultas preparadas con PDO en todas las páginas (sin inyección SQL).
- Todo el texto se escapa con `htmlspecialchars` (sin XSS).
- Token CSRF en todos los formularios POST.
- Control de acceso por rol en cada página y comprobación de que los datos son del usuario.
- Fotos: de 1 a 5 por solicitud, 5 MB cada una, tipo real comprobado con `finfo` y nombre aleatorio; la carpeta `uploads` no ejecuta PHP.
