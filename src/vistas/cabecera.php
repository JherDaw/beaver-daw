<?php
/**
 * Cabecera común. Antes de incluirla, definir $titulo.
 * Las páginas de /admin definen RAIZ = '../' para que los enlaces funcionen.
 */
$usuario = usuario_actual();
$raiz = defined('RAIZ') ? RAIZ : '';
$avisos = recoger_avisos();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo ?? 'Beaver') ?> · Beaver</title>
    <link rel="stylesheet" href="<?= $raiz ?>../css/estilos.css">
</head>
<body>
<header class="cabecera">
    <div class="contenedor cabecera__fila">
        <a class="logo" href="<?= $raiz ?>index.php"><span class="logo__icono" aria-hidden="true">🦫</span> Beaver</a>
        <button class="menu-boton" type="button" aria-expanded="false" aria-controls="menu">Menú</button>
        <nav class="menu" id="menu">
            <a href="<?= $raiz ?>buscar.php">Buscar</a>
            <?php if ($usuario): ?>
                <?php if ($usuario['rol'] === 'cliente'): ?>
                    <a href="<?= $raiz ?>mis_solicitudes.php">Mis solicitudes</a>
                <?php elseif ($usuario['rol'] === 'profesional'): ?>
                    <a href="<?= $raiz ?>panel_profesional.php">Mi panel</a>
                    <a href="<?= $raiz ?>mis_servicios.php">Mis servicios</a>
                <?php elseif ($usuario['rol'] === 'admin'): ?>
                    <a href="<?= $raiz ?>admin/usuarios.php">Usuarios</a>
                    <a href="<?= $raiz ?>admin/categorias.php">Categorías</a>
                    <a href="<?= $raiz ?>admin/moderacion.php">Moderación</a>
                <?php endif; ?>
                <span class="menu__saludo">Hola, <?= e($usuario['nombre']) ?></span>
                <a href="<?= $raiz ?>logout.php" class="boton boton--borde">Cerrar sesión</a>
            <?php else: ?>
                <a href="<?= $raiz ?>login.php">Iniciar sesión</a>
                <a href="<?= $raiz ?>registro.php" class="boton">Registrarse</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main>
<?php if ($avisos): ?>
    <div class="contenedor avisos">
        <?php foreach ($avisos as $a): ?>
            <div class="aviso aviso--<?= $a['tipo'] === 'error' ? 'error' : 'ok' ?>" role="status"><?= e($a['texto']) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
