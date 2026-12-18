<?php
/** CU11 · El administrador gestiona los usuarios. */
const RAIZ = '../';
require __DIR__ . '/../../src/sesion.php';
require __DIR__ . '/../../src/conexion.php';

$admin = requerir_rol('admin');
$pdo = conexion();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!comprobar_csrf()) {
        aviso('La sesión ha caducado. Inténtalo de nuevo.', 'error');
        redirigir('usuarios.php');
    }
    $id = (int) ($_POST['id'] ?? 0);
    $accion = $_POST['accion'] ?? '';

    if ($id === $admin['id']) {
        aviso('No puedes modificar tu propia cuenta desde aquí.', 'error');
    } elseif ($accion === 'rol' && in_array($_POST['rol'] ?? '', ['cliente', 'profesional', 'admin'], true)) {
        $pdo->prepare('UPDATE usuarios SET rol = ? WHERE id = ?')->execute([$_POST['rol'], $id]);
        aviso('Rol actualizado.');
    } elseif ($accion === 'borrar') {
        // Se borra todo lo que depende del usuario dentro de una transacción.
        $pdo->beginTransaction();
        try {
            $solicitudes = "SELECT so.id FROM solicitudes so JOIN servicios s ON s.id = so.id_servicio
                             WHERE so.id_cliente = ? OR s.id_usuario = ?";
            $ids = $pdo->prepare($solicitudes);
            $ids->execute([$id, $id]);
            $ids = $ids->fetchAll(PDO::FETCH_COLUMN);
            if ($ids) {
                $marcas = implode(',', array_fill(0, count($ids), '?'));
                $rutas = $pdo->prepare("SELECT ruta FROM fotos WHERE id_solicitud IN ($marcas)");
                $rutas->execute($ids);
                foreach ($rutas->fetchAll(PDO::FETCH_COLUMN) as $ruta) {
                    @unlink(__DIR__ . '/../' . $ruta);
                }
                $pdo->prepare("DELETE FROM fotos WHERE id_solicitud IN ($marcas)")->execute($ids);
                // presupuestos y valoraciones se borran en cascada.
                $pdo->prepare("DELETE FROM solicitudes WHERE id IN ($marcas)")->execute($ids);
            }
            $pdo->prepare('DELETE FROM servicios WHERE id_usuario = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM usuarios WHERE id = ?')->execute([$id]);
            $pdo->commit();
            aviso('Usuario borrado junto con sus datos.');
        } catch (Throwable $ex) {
            $pdo->rollBack();
            aviso('No se pudo borrar el usuario.', 'error');
        }
    }
    redirigir('usuarios.php');
}

$buscar = trim($_GET['q'] ?? '');
$consulta = $pdo->prepare(
    'SELECT id, nombre, email, telefono, rol, fecha_de_registro FROM usuarios
      WHERE nombre LIKE ? OR email LIKE ? ORDER BY fecha_de_registro DESC'
);
$consulta->execute(["%$buscar%", "%$buscar%"]);
$usuarios = $consulta->fetchAll();

$titulo = 'Usuarios';
require __DIR__ . '/../../src/vistas/cabecera.php';
?>
<section class="contenedor seccion">
    <h1>Usuarios</h1>
    <form method="get" class="buscador buscador--claro buscador--simple">
        <input type="search" name="q" placeholder="Nombre o correo" aria-label="Buscar usuario" value="<?= e($buscar) ?>">
        <button class="boton">Buscar</button>
    </form>

    <div class="tabla-scroll">
    <table class="tabla">
        <thead><tr><th>Nombre</th><th>Correo</th><th>Teléfono</th><th>Alta</th><th>Rol</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($usuarios as $u): ?>
            <tr>
                <td><?= e($u['nombre']) ?></td>
                <td><?= e($u['email']) ?></td>
                <td><?= e($u['telefono']) ?></td>
                <td><?= fecha($u['fecha_de_registro']) ?></td>
                <td>
                    <?php if ((int) $u['id'] === $admin['id']): ?>
                        <?= e($u['rol']) ?> (tú)
                    <?php else: ?>
                        <form method="post" class="en-linea">
                            <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                            <input type="hidden" name="accion" value="rol">
                            <select name="rol" aria-label="Rol de <?= e($u['nombre']) ?>" data-autoenviar>
                                <?php foreach (['cliente', 'profesional', 'admin'] as $r): ?>
                                    <option value="<?= $r ?>" <?= $u['rol'] === $r ? 'selected' : '' ?>><?= $r ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    <?php endif; ?>
                </td>
                <td class="tabla__acciones">
                    <?php if ($u['rol'] === 'profesional'): ?>
                        <a href="../perfil_profesional.php?id=<?= (int) $u['id'] ?>">Perfil</a>
                    <?php endif; ?>
                    <?php if ((int) $u['id'] !== $admin['id']): ?>
                        <form method="post" class="en-linea" data-confirmar="¿Borrar a <?= e($u['nombre']) ?> y todos sus datos?">
                            <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                            <button class="enlace-peligro" name="accion" value="borrar">Borrar</button>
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
