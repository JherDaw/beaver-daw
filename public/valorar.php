<?php
/** CU07 · El cliente valora un trabajo terminado (una sola vez). */
require __DIR__ . '/../src/sesion.php';
require __DIR__ . '/../src/conexion.php';

$usuario = requerir_rol('cliente');
$pdo = conexion();

$idSolicitud = (int) ($_GET['solicitud'] ?? $_POST['solicitud'] ?? 0);
$consulta = $pdo->prepare(
    "SELECT so.id, s.titulo, u.nombre AS profesional
       FROM solicitudes so
       JOIN servicios s ON s.id = so.id_servicio
       JOIN usuarios u  ON u.id = s.id_usuario
      WHERE so.id = ? AND so.id_cliente = ? AND so.estado = 'completada'
        AND NOT EXISTS (SELECT 1 FROM valoraciones v WHERE v.id_solicitud = so.id)"
);
$consulta->execute([$idSolicitud, $usuario['id']]);
$solicitud = $consulta->fetch();

if (!$solicitud) {
    aviso('Solo puedes valorar trabajos terminados y una sola vez.', 'error');
    redirigir('mis_solicitudes.php');
}

$errores = [];
$puntuacion = 0;
$comentario = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $puntuacion = (int) ($_POST['puntuacion'] ?? 0);
    $comentario = trim($_POST['comentario'] ?? '');

    if (!comprobar_csrf()) {
        $errores[] = 'La sesión ha caducado. Vuelve a enviar el formulario.';
    }
    if ($puntuacion < 1 || $puntuacion > 5) {
        $errores[] = 'Elige una puntuación de 1 a 5 estrellas.';
    }
    if (mb_strlen($comentario) < 5 || mb_strlen($comentario) > 255) {
        $errores[] = 'Escribe un comentario de entre 5 y 255 caracteres.';
    }

    if (!$errores) {
        $pdo->prepare('INSERT INTO valoraciones (id_solicitud, puntuacion, comentario, fecha) VALUES (?, ?, ?, NOW())')
            ->execute([$solicitud['id'], $puntuacion, $comentario]);
        aviso('¡Gracias! Tu valoración ya aparece en el perfil del profesional.');
        redirigir('mis_solicitudes.php');
    }
}

$titulo = 'Valorar trabajo';
require __DIR__ . '/../src/vistas/cabecera.php';
?>
<section class="contenedor formulario-caja">
    <h1>Valorar trabajo</h1>
    <p class="resumen-servicio"><strong><?= e($solicitud['titulo']) ?></strong><br><?= e($solicitud['profesional']) ?></p>

    <?php if ($errores): ?>
        <div class="aviso aviso--error" role="alert">
            <ul><?php foreach ($errores as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <form method="post" class="formulario" id="form-valorar" novalidate>
        <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
        <input type="hidden" name="solicitud" value="<?= (int) $solicitud['id'] ?>">

        <fieldset class="puntuacion">
            <legend>Puntuación</legend>
            <?php for ($i = 5; $i >= 1; $i--): ?>
                <input type="radio" id="p<?= $i ?>" name="puntuacion" value="<?= $i ?>" <?= $puntuacion === $i ? 'checked' : '' ?> required>
                <label for="p<?= $i ?>" title="<?= $i ?> estrellas">★</label>
            <?php endfor; ?>
        </fieldset>

        <label for="comentario">Comentario</label>
        <textarea id="comentario" name="comentario" rows="4" minlength="5" maxlength="255" required><?= e($comentario) ?></textarea>

        <button type="submit" class="boton boton--ancho">Publicar valoración</button>
    </form>
</section>
<?php require __DIR__ . '/../src/vistas/pie.php'; ?>
