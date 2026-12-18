<?php
/** RF09 · El cliente consulta sus solicitudes y los presupuestos recibidos. */
require __DIR__ . '/../src/sesion.php';
require __DIR__ . '/../src/conexion.php';

$usuario = requerir_rol('cliente');
$pdo = conexion();

$consulta = $pdo->prepare(
    'SELECT so.id, so.fecha_solicitud, so.estado, so.descripcion, so.direccion,
            s.titulo, u.nombre AS profesional, u.id AS id_profesional, u.telefono, u.email,
            p.id AS id_presupuesto, p.precio_total, p.incluye, p.estado AS estado_presupuesto, p.fecha_propuesta,
            v.id AS id_valoracion, v.puntuacion
       FROM solicitudes so
       JOIN servicios s ON s.id = so.id_servicio
       JOIN usuarios u  ON u.id = s.id_usuario
  LEFT JOIN presupuestos p ON p.id = (SELECT MAX(p2.id) FROM presupuestos p2 WHERE p2.id_solicitud = so.id)
  LEFT JOIN valoraciones v ON v.id_solicitud = so.id
      WHERE so.id_cliente = ?
   ORDER BY so.fecha_solicitud DESC'
);
$consulta->execute([$usuario['id']]);
$solicitudes = $consulta->fetchAll();

// Fotos de todas las solicitudes en una sola consulta.
$fotos = [];
if ($solicitudes) {
    $ids = array_column($solicitudes, 'id');
    $marcas = implode(',', array_fill(0, count($ids), '?'));
    $f = $pdo->prepare("SELECT id_solicitud, ruta FROM fotos WHERE id_solicitud IN ($marcas)");
    $f->execute($ids);
    foreach ($f as $fila) {
        $fotos[$fila['id_solicitud']][] = $fila['ruta'];
    }
}

$titulo = 'Mis solicitudes';
require __DIR__ . '/../src/vistas/cabecera.php';
?>
<section class="contenedor seccion">
    <h1>Mis solicitudes</h1>

    <?php if (!$solicitudes): ?>
        <div class="vacio">
            <p>Aún no has pedido ningún presupuesto.</p>
            <a class="boton" href="buscar.php">Buscar un profesional</a>
        </div>
    <?php endif; ?>

    <?php foreach ($solicitudes as $s): ?>
        <article class="ficha" id="solicitud-<?= (int) $s['id'] ?>">
            <header class="ficha__cabeza">
                <div>
                    <h2><?= e($s['titulo']) ?></h2>
                    <p class="ficha__meta">
                        <a href="perfil_profesional.php?id=<?= (int) $s['id_profesional'] ?>"><?= e($s['profesional']) ?></a>
                        · Enviada el <?= fecha($s['fecha_solicitud']) ?>
                    </p>
                </div>
                <span class="estado estado--<?= e($s['estado']) ?>"><?= e(etiqueta_estado($s['estado'])) ?></span>
            </header>

            <p><?= nl2br(e($s['descripcion'])) ?></p>
            <p class="ficha__meta">Dirección: <?= e($s['direccion']) ?></p>

            <?php if (!empty($fotos[$s['id']])): ?>
                <div class="galeria">
                    <?php foreach ($fotos[$s['id']] as $ruta): ?>
                        <a href="<?= e($ruta) ?>" target="_blank" rel="noopener"><img src="<?= e($ruta) ?>" alt="Foto del problema" loading="lazy"></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($s['id_presupuesto']): ?>
                <div class="presupuesto">
                    <p class="presupuesto__precio"><?= euros($s['precio_total']) ?> <small>precio total cerrado</small></p>
                    <p>Incluye: <?= e($s['incluye']) ?></p>
                    <p>Fecha propuesta: <strong><?= fecha($s['fecha_propuesta']) ?></strong></p>
                    <?php if ($s['estado_presupuesto'] === 'caducado'): ?><p class="ficha__meta">Este presupuesto caducó.</p><?php endif; ?>
                    <?php if ($s['estado'] === 'aceptada' || $s['estado'] === 'completada'): ?>
                        <p class="contacto">Contacto del profesional: <?= e($s['telefono'] ?: '') ?> <?= $s['telefono'] ? '·' : '' ?> <a href="mailto:<?= e($s['email']) ?>"><?= e($s['email']) ?></a></p>
                    <?php endif; ?>

                    <?php if ($s['estado_presupuesto'] === 'pendiente'): ?>
                        <form method="post" action="presupuesto_responder.php" class="acciones">
                            <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
                            <input type="hidden" name="presupuesto" value="<?= (int) $s['id_presupuesto'] ?>">
                            <button class="boton" name="respuesta" value="aceptar">Aceptar presupuesto</button>
                            <button class="boton boton--borde" name="respuesta" value="rechazar">Rechazar</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($s['estado'] === 'completada' && !$s['id_valoracion']): ?>
                <a class="boton" href="valorar.php?solicitud=<?= (int) $s['id'] ?>">Valorar el trabajo</a>
            <?php elseif ($s['id_valoracion']): ?>
                <p class="ficha__meta">Tu valoración: <span class="estrellas"><?= estrellas($s['puntuacion']) ?></span></p>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
<?php require __DIR__ . '/../src/vistas/pie.php'; ?>
