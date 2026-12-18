<?php
/** CU09 · El profesional envía un presupuesto cerrado o rechaza la solicitud. */
require __DIR__ . '/../src/sesion.php';
require __DIR__ . '/../src/conexion.php';

$usuario = requerir_rol('profesional');
$pdo = conexion();

// Precondición del CU09: la cuota tiene que estar al día (RF13).
if (!cuota_al_dia($pdo, $usuario['id'])) {
    aviso('Para enviar presupuestos necesitas tener la cuota mensual al día.', 'error');
    redirigir('panel_profesional.php');
}

$idSolicitud = (int) ($_GET['solicitud'] ?? $_POST['solicitud'] ?? 0);
// Solo solicitudes de sus propios servicios que aún esperan presupuesto.
$consulta = $pdo->prepare(
    "SELECT so.id, so.descripcion, so.direccion, s.titulo, s.precio, c.nombre AS cliente
       FROM solicitudes so
       JOIN servicios s ON s.id = so.id_servicio
       JOIN usuarios c  ON c.id = so.id_cliente
      WHERE so.id = ? AND s.id_usuario = ? AND so.estado = 'pendiente'"
);
$consulta->execute([$idSolicitud, $usuario['id']]);
$solicitud = $consulta->fetch();

if (!$solicitud) {
    aviso('Esa solicitud no existe o ya no está pendiente.', 'error');
    redirigir('panel_profesional.php');
}

$errores = [];
$precio = '';
$incluye = '';
$fechaPropuesta = '';
$hoy = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $precio  = str_replace(',', '.', trim($_POST['precio'] ?? ''));
    $incluye = trim($_POST['incluye'] ?? '');
    $fechaPropuesta = $_POST['fecha_propuesta'] ?? '';

    if (!comprobar_csrf()) {
        $errores[] = 'La sesión ha caducado. Vuelve a enviar el formulario.';
    } elseif (($_POST['accion'] ?? '') === 'rechazar') {
        // CU09 3a: el profesional no puede hacer el trabajo.
        $pdo->prepare("UPDATE solicitudes SET estado = 'rechazada' WHERE id = ?")->execute([$solicitud['id']]);
        aviso('Has rechazado la solicitud. El cliente podrá buscar otro profesional.');
        redirigir('panel_profesional.php');
    }
    $fechaValida = DateTime::createFromFormat('Y-m-d', $fechaPropuesta);
    if (!$fechaValida || $fechaValida->format('Y-m-d') !== $fechaPropuesta || $fechaPropuesta < $hoy) {
        $errores[] = 'Elige una fecha propuesta a partir de hoy.';
    }
    if (!is_numeric($precio) || (float) $precio <= 0 || (float) $precio > 99999) {
        $errores[] = 'El precio total debe ser un número mayor que 0.';
    }
    if (mb_strlen($incluye) < 5 || mb_strlen($incluye) > 255) {
        $errores[] = 'Explica qué incluye el precio (entre 5 y 255 caracteres).';
    }

    if (!$errores) {
        $pdo->beginTransaction();
        $pdo->prepare("INSERT INTO presupuestos (id_solicitud, precio_total, fecha_propuesta, estado, incluye) VALUES (?, ?, ?, 'pendiente', ?)")
            ->execute([$solicitud['id'], round((float) $precio, 2), $fechaPropuesta . ' 09:00:00', $incluye]);
        $pdo->prepare("UPDATE solicitudes SET estado = 'presupuestada' WHERE id = ?")
            ->execute([$solicitud['id']]);
        $pdo->commit();
        aviso('Presupuesto enviado. Te avisaremos cuando el cliente responda.');
        redirigir('panel_profesional.php');
    }
}

$titulo = 'Enviar presupuesto';
require __DIR__ . '/../src/vistas/cabecera.php';
?>
<section class="contenedor formulario-caja formulario-caja--ancha">
    <h1>Enviar presupuesto</h1>
    <div class="resumen-servicio">
        <p><strong><?= e($solicitud['titulo']) ?></strong> · <?= e($solicitud['cliente']) ?></p>
        <p><?= nl2br(e($solicitud['descripcion'])) ?></p>
        <p class="ficha__meta"><?= e($solicitud['direccion']) ?></p>
    </div>

    <?php if ($errores): ?>
        <div class="aviso aviso--error" role="alert">
            <ul><?php foreach ($errores as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <form method="post" class="formulario" id="form-presupuesto" novalidate>
        <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
        <input type="hidden" name="solicitud" value="<?= (int) $solicitud['id'] ?>">

        <label for="precio">Precio total cerrado (€)</label>
        <input type="number" id="precio" name="precio" min="1" max="99999" step="0.01" required value="<?= e($precio) ?>">
        <small class="ayuda">Tu precio de referencia para este servicio es <?= euros($solicitud['precio']) ?>. El cliente pagará exactamente lo que pongas aquí.</small>

        <label for="incluye">¿Qué incluye?</label>
        <textarea id="incluye" name="incluye" rows="3" minlength="5" maxlength="255" required placeholder="Mano de obra, desplazamiento y material"><?= e($incluye) ?></textarea>

        <label for="fecha_propuesta">Fecha propuesta para hacer el trabajo</label>
        <input type="date" id="fecha_propuesta" name="fecha_propuesta" min="<?= $hoy ?>" required value="<?= e($fechaPropuesta) ?>">
        <small class="ayuda">Si el cliente no acepta antes de esa fecha, el presupuesto caduca.</small>

        <button type="submit" class="boton boton--ancho">Enviar presupuesto</button>
    </form>
    <form method="post" class="rechazo" data-confirmar="¿Rechazar esta solicitud? El cliente verá que no puedes hacer el trabajo.">
        <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
        <input type="hidden" name="solicitud" value="<?= (int) $solicitud['id'] ?>">
        <button class="enlace-peligro" name="accion" value="rechazar">No puedo hacer este trabajo: rechazar la solicitud</button>
    </form>
</section>
<?php require __DIR__ . '/../src/vistas/pie.php'; ?>
