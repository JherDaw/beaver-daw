<?php
/** RF11 · El administrador modera servicios y valoraciones. */
const RAIZ = '../';
require __DIR__ . '/../../src/sesion.php';
require __DIR__ . '/../../src/conexion.php';

requerir_rol('admin');
$pdo = conexion();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!comprobar_csrf()) {
        aviso('La sesión ha caducado. Inténtalo de nuevo.', 'error');
        redirigir('moderacion.php');
    }
    $id = (int) ($_POST['id'] ?? 0);
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'borrar_valoracion') {
        $pdo->prepare('DELETE FROM valoraciones WHERE id = ?')->execute([$id]);
        aviso('Valoración eliminada.');
    } elseif ($accion === 'borrar_servicio') {
        $usado = $pdo->prepare('SELECT COUNT(*) FROM solicitudes WHERE id_servicio = ?');
        $usado->execute([$id]);
        if ($usado->fetchColumn() > 0) {
            aviso('Ese servicio tiene solicitudes: no se borra para no perder el historial de los clientes.', 'error');
        } else {
            $pdo->prepare('DELETE FROM servicios WHERE id = ?')->execute([$id]);
            aviso('Servicio eliminado.');
        }
    }
    redirigir('moderacion.php');
}

$valoraciones = $pdo->query(
    'SELECT v.id, v.puntuacion, v.comentario, v.fecha, c.nombre AS cliente, p.nombre AS profesional
       FROM valoraciones v
       JOIN solicitudes so ON so.id = v.id_solicitud
       JOIN usuarios c     ON c.id = so.id_cliente
       JOIN servicios s    ON s.id = so.id_servicio
       JOIN usuarios p     ON p.id = s.id_usuario
   ORDER BY v.fecha DESC LIMIT 100'
)->fetchAll();

$servicios = $pdo->query(
    'SELECT s.id, s.titulo, s.precio, s.zona, u.nombre AS profesional,
            (SELECT COUNT(*) FROM solicitudes so WHERE so.id_servicio = s.id) AS solicitudes
       FROM servicios s JOIN usuarios u ON u.id = s.id_usuario
   ORDER BY s.id DESC LIMIT 100'
)->fetchAll();

$titulo = 'Moderación';
require __DIR__ . '/../../src/vistas/cabecera.php';
?>
<section class="contenedor seccion">
    <h1>Moderación</h1>

    <h2>Valoraciones</h2>
    <div class="tabla-scroll">
    <table class="tabla">
        <thead><tr><th>Fecha</th><th>Cliente</th><th>Profesional</th><th>Puntuación</th><th>Comentario</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($valoraciones as $v): ?>
            <tr>
                <td><?= fecha($v['fecha']) ?></td>
                <td><?= e($v['cliente']) ?></td>
                <td><?= e($v['profesional']) ?></td>
                <td><span class="estrellas"><?= estrellas($v['puntuacion']) ?></span></td>
                <td><?= e($v['comentario']) ?></td>
                <td>
                    <form method="post" class="en-linea" data-confirmar="¿Eliminar esta valoración?">
                        <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
                        <input type="hidden" name="id" value="<?= (int) $v['id'] ?>">
                        <button class="enlace-peligro" name="accion" value="borrar_valoracion">Eliminar</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <h2>Servicios publicados</h2>
    <div class="tabla-scroll">
    <table class="tabla">
        <thead><tr><th>Servicio</th><th>Profesional</th><th>Zona</th><th>Desde</th><th>Solicitudes</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($servicios as $s): ?>
            <tr>
                <td><?= e($s['titulo']) ?></td>
                <td><?= e($s['profesional']) ?></td>
                <td><?= e($s['zona']) ?></td>
                <td><?= euros($s['precio']) ?></td>
                <td><?= (int) $s['solicitudes'] ?></td>
                <td>
                    <?php if (!$s['solicitudes']): ?>
                        <form method="post" class="en-linea" data-confirmar="¿Eliminar el servicio «<?= e($s['titulo']) ?>»?">
                            <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
                            <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                            <button class="enlace-peligro" name="accion" value="borrar_servicio">Eliminar</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</section>
<?php require __DIR__ . '/../../src/vistas/pie.php'; ?>
