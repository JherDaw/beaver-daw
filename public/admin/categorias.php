<?php
/** CU12 · El administrador gestiona las categorías de servicios. */
const RAIZ = '../';
require __DIR__ . '/../../src/sesion.php';
require __DIR__ . '/../../src/conexion.php';

requerir_rol('admin');
$pdo = conexion();

$errores = [];
$datos = ['id' => 0, 'nombre' => '', 'descripcion' => ''];

if (isset($_GET['editar'])) {
    $c = $pdo->prepare('SELECT id, nombre, descripcion FROM categorias WHERE id = ?');
    $c->execute([(int) $_GET['editar']]);
    $datos = $c->fetch() ?: $datos;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!comprobar_csrf()) {
        aviso('La sesión ha caducado. Inténtalo de nuevo.', 'error');
        redirigir('categorias.php');
    }

    if (($_POST['accion'] ?? '') === 'borrar') {
        $id = (int) ($_POST['id'] ?? 0);
        $usada = $pdo->prepare('SELECT COUNT(*) FROM servicios WHERE id_categoria = ?');
        $usada->execute([$id]);
        if ($usada->fetchColumn() > 0) {
            aviso('No se puede borrar: hay servicios en esta categoría.', 'error');
        } else {
            $pdo->prepare('DELETE FROM categorias WHERE id = ?')->execute([$id]);
            aviso('Categoría borrada.');
        }
        redirigir('categorias.php');
    }

    $datos = [
        'id'          => (int) ($_POST['id'] ?? 0),
        'nombre'      => trim($_POST['nombre'] ?? ''),
        'descripcion' => trim($_POST['descripcion'] ?? ''),
    ];
    if ($datos['nombre'] === '' || mb_strlen($datos['nombre']) > 100) {
        $errores[] = 'Escribe un nombre (máximo 100 caracteres).';
    }
    if (mb_strlen($datos['descripcion']) > 400) {
        $errores[] = 'La descripción no puede pasar de 400 caracteres.';
    }
    $repetida = $pdo->prepare('SELECT id FROM categorias WHERE nombre = ? AND id <> ?');
    $repetida->execute([$datos['nombre'], $datos['id']]);
    if ($repetida->fetch()) {
        $errores[] = 'Ya existe una categoría con ese nombre.';
    }

    if (!$errores) {
        if ($datos['id']) {
            $pdo->prepare('UPDATE categorias SET nombre = ?, descripcion = ? WHERE id = ?')
                ->execute([$datos['nombre'], $datos['descripcion'] ?: null, $datos['id']]);
            aviso('Categoría actualizada.');
        } else {
            $pdo->prepare('INSERT INTO categorias (nombre, descripcion) VALUES (?, ?)')
                ->execute([$datos['nombre'], $datos['descripcion'] ?: null]);
            aviso('Categoría creada.');
        }
        redirigir('categorias.php');
    }
}

$categorias = $pdo->query(
    'SELECT c.id, c.nombre, c.descripcion, COUNT(s.id) AS servicios
       FROM categorias c LEFT JOIN servicios s ON s.id_categoria = c.id
   GROUP BY c.id, c.nombre, c.descripcion ORDER BY c.nombre'
)->fetchAll();

$titulo = 'Categorías';
require __DIR__ . '/../../src/vistas/cabecera.php';
?>
<section class="contenedor seccion dos-columnas">
    <div>
        <h1>Categorías</h1>
        <div class="tabla-scroll">
        <table class="tabla">
            <thead><tr><th>Nombre</th><th>Descripción</th><th>Servicios</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($categorias as $c): ?>
                <tr>
                    <td><?= e($c['nombre']) ?></td>
                    <td><?= e($c['descripcion']) ?></td>
                    <td><?= (int) $c['servicios'] ?></td>
                    <td class="tabla__acciones">
                        <a href="?editar=<?= (int) $c['id'] ?>">Editar</a>
                        <?php if (!$c['servicios']): ?>
                            <form method="post" class="en-linea" data-confirmar="¿Borrar la categoría <?= e($c['nombre']) ?>?">
                                <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
                                <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                <button class="enlace-peligro" name="accion" value="borrar">Borrar</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>

    <div class="formulario-caja formulario-caja--lateral">
        <h2><?= $datos['id'] ? 'Editar categoría' : 'Nueva categoría' ?></h2>
        <?php if ($errores): ?>
            <div class="aviso aviso--error" role="alert">
                <ul><?php foreach ($errores as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>
        <form method="post" class="formulario" id="form-categoria" novalidate>
            <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
            <input type="hidden" name="id" value="<?= (int) $datos['id'] ?>">
            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" maxlength="100" required value="<?= e($datos['nombre']) ?>">
            <label for="descripcion">Descripción</label>
            <textarea id="descripcion" name="descripcion" rows="3" maxlength="400"><?= e($datos['descripcion']) ?></textarea>
            <button type="submit" class="boton boton--ancho"><?= $datos['id'] ? 'Guardar cambios' : 'Crear categoría' ?></button>
            <?php if ($datos['id']): ?><a class="cancelar" href="categorias.php">Cancelar</a><?php endif; ?>
        </form>
    </div>
</section>
<?php require __DIR__ . '/../../src/vistas/pie.php'; ?>
