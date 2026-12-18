<?php
/** RF09 y RF13 · Panel del profesional: solicitudes recibidas y cuota mensual. */
require __DIR__ . '/../src/sesion.php';
require __DIR__ . '/../src/conexion.php';

$usuario = requerir_rol('profesional');
$pdo = conexion();

// Acciones del panel (POST): marcar trabajo como hecho o activar la suscripción.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!comprobar_csrf()) {
        aviso('La sesión ha caducado. Inténtalo de nuevo.', 'error');
        redirigir('panel_profesional.php');
    }
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'completar') {
        $cambio = $pdo->prepare(
            "UPDATE solicitudes so JOIN servicios s ON s.id = so.id_servicio
                SET so.estado = 'completada'
              WHERE so.id = ? AND s.id_usuario = ? AND so.estado = 'aceptada'"
        );
        $cambio->execute([(int) ($_POST['solicitud'] ?? 0), $usuario['id']]);
        aviso($cambio->rowCount() ? 'Trabajo marcado como realizado. El cliente ya puede valorarlo.' : 'No se pudo cambiar el estado.',
              $cambio->rowCount() ? 'ok' : 'error');
    } elseif ($accion === 'suscribir') {
        // RF13 · Prototipo del pago de la cuota: activa 30 días sin pasarela de pago real.
        $pdo->prepare(
            "INSERT INTO suscripciones (id_profesional, fecha_inicio, fecha_fin, estado)
             VALUES (?, NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY), 'activa')"
        )->execute([$usuario['id']]);
        aviso('Cuota pagada: tus servicios se muestran en la búsqueda durante 30 días.');
    }
    redirigir('panel_profesional.php');
}

$cuotaHasta = cuota_al_dia($pdo, $usuario['id']);

$filtro = $_GET['estado'] ?? '';
$estados = ['pendiente', 'presupuestada', 'aceptada', 'completada', 'rechazada'];
$condicion = in_array($filtro, $estados, true) ? 'AND so.estado = ?' : '';
$valores = [$usuario['id']];
if ($condicion) {
    $valores[] = $filtro;
}

$consulta = $pdo->prepare(
    "SELECT so.id, so.fecha_solicitud, so.estado, so.descripcion, so.direccion,
            s.titulo, c.nombre AS cliente, c.telefono, c.email,
            p.precio_total, p.estado AS estado_presupuesto
       FROM solicitudes so
       JOIN servicios s ON s.id = so.id_servicio
       JOIN usuarios c  ON c.id = so.id_cliente
  LEFT JOIN presupuestos p ON p.id = (SELECT MAX(p2.id) FROM presupuestos p2 WHERE p2.id_solicitud = so.id)
      WHERE s.id_usuario = ? $condicion
   ORDER BY FIELD(so.estado, 'pendiente', 'aceptada', 'presupuestada', 'completada', 'rechazada'), so.fecha_solicitud DESC"
);
$consulta->execute($valores);
$solicitudes = $consulta->fetchAll();

// Resumen por estado para las tarjetas de arriba.
$resumen = $pdo->prepare(
    'SELECT so.estado, COUNT(*) AS total FROM solicitudes so
       JOIN servicios s ON s.id = so.id_servicio WHERE s.id_usuario = ? GROUP BY so.estado'
);
$resumen->execute([$usuario['id']]);
$resumen = array_column($resumen->fetchAll(), 'total', 'estado');

$fotos = [];
if ($solicitudes) {
    $ids = array_column($solicitudes, 'id');
    $f = $pdo->prepare('SELECT id_solicitud, ruta FROM fotos WHERE id_solicitud IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
    $f->execute($ids);
    foreach ($f as $fila) {
        $fotos[$fila['id_solicitud']][] = $fila['ruta'];
    }
}

$titulo = 'Mi panel';
require __DIR__ . '/../src/vistas/cabecera.php';
?>
<section class="contenedor seccion">
    <h1>Mi panel</h1>

    <div class="cifras">
        <a class="cifra" href="?estado=pendiente"><strong><?= (int) ($resumen['pendiente'] ?? 0) ?></strong> por presupuestar</a>
        <a class="cifra" href="?estado=presupuestada"><strong><?= (int) ($resumen['presupuestada'] ?? 0) ?></strong> esperando respuesta</a>
        <a class="cifra" href="?estado=aceptada"><strong><?= (int) ($resumen['aceptada'] ?? 0) ?></strong> aceptadas</a>
        <a class="cifra" href="?estado=completada"><strong><?= (int) ($resumen['completada'] ?? 0) ?></strong> realizadas</a>
    </div>

    <div class="suscripcion">
        <?php if ($cuotaHasta): ?>
            <p><strong>Cuota al día</strong> hasta el <?= fecha($cuotaHasta) ?>. Tus servicios se muestran en la búsqueda.</p>
        <?php else: ?>
            <p><strong>Cuota pendiente.</strong> Tus servicios no se muestran y no puedes enviar presupuestos.</p>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
                <button class="boton" name="accion" value="suscribir">Pagar cuota mensual (simulado)</button>
            </form>
        <?php endif; ?>
    </div>

    <h2>Solicitudes recibidas <?php if ($condicion): ?><small>(<?= e(etiqueta_estado($filtro)) ?> · <a href="panel_profesional.php">ver todas</a>)</small><?php endif; ?></h2>

    <?php if (!$solicitudes): ?>
        <div class="vacio">
            <p>No hay solicitudes<?= $condicion ? ' en este estado' : ' todavía' ?>.</p>
            <a class="boton boton--borde" href="mis_servicios.php">Revisar mis servicios</a>
        </div>
    <?php endif; ?>

    <?php foreach ($solicitudes as $s): ?>
        <article class="ficha">
            <header class="ficha__cabeza">
                <div>
                    <h3><?= e($s['titulo']) ?></h3>
                    <p class="ficha__meta"><?= e($s['cliente']) ?> · <?= fecha($s['fecha_solicitud']) ?> · <?= e($s['direccion']) ?></p>
                </div>
                <span class="estado estado--<?= e($s['estado']) ?>"><?= e(etiqueta_estado($s['estado'])) ?></span>
            </header>
            <p><?= nl2br(e($s['descripcion'])) ?></p>

            <?php if (!empty($fotos[$s['id']])): ?>
                <div class="galeria">
                    <?php foreach ($fotos[$s['id']] as $ruta): ?>
                        <a href="<?= e($ruta) ?>" target="_blank" rel="noopener"><img src="<?= e($ruta) ?>" alt="Foto enviada por el cliente" loading="lazy"></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($s['precio_total'] !== null): ?>
                <p class="ficha__meta">Presupuesto enviado: <strong><?= euros($s['precio_total']) ?></strong></p>
            <?php endif; ?>

            <div class="acciones">
                <?php if ($s['estado'] === 'pendiente'): ?>
                    <a class="boton" href="presupuesto_nuevo.php?solicitud=<?= (int) $s['id'] ?>">Responder: presupuesto o rechazo</a>
                <?php elseif ($s['estado'] === 'aceptada'): ?>
                    <p class="ficha__meta">Contacto: <?= e(trim(($s['telefono'] ?? '') . ' · ' . $s['email'], ' ·')) ?></p>
                    <form method="post">
                        <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
                        <input type="hidden" name="solicitud" value="<?= (int) $s['id'] ?>">
                        <button class="boton" name="accion" value="completar">Marcar como realizado</button>
                    </form>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</section>
<?php require __DIR__ . '/../src/vistas/pie.php'; ?>
