<?php
/** CU08 · El profesional publica, edita y borra sus servicios. */
require __DIR__ . '/../src/sesion.php';
require __DIR__ . '/../src/conexion.php';

$usuario = requerir_rol('profesional');
$pdo = conexion();
$categorias = $pdo->query('SELECT id, nombre FROM categorias ORDER BY nombre')->fetchAll();
$idsCategorias = array_map('intval', array_column($categorias, 'id'));

$errores = [];
$vacio = ['id' => 0, 'titulo' => '', 'descripcion' => '', 'precio' => '', 'id_categoria' => 0, 'zona' => ''];
$datos = $vacio;

// Cargar un servicio para editarlo (solo si es suyo).
if (isset($_GET['editar'])) {
    $c = $pdo->prepare('SELECT id, titulo, descripcion, precio, id_categoria, zona FROM servicios WHERE id = ? AND id_usuario = ?');
    $c->execute([(int) $_GET['editar'], $usuario['id']]);
    $datos = $c->fetch() ?: $vacio;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!comprobar_csrf()) {
        aviso('La sesión ha caducado. Inténtalo de nuevo.', 'error');
        redirigir('mis_servicios.php');
    }

    if (($_POST['accion'] ?? '') === 'borrar') {
        $id = (int) ($_POST['id'] ?? 0);
        // No se borra un servicio con solicitudes: se perdería el historial del cliente.
        $usado = $pdo->prepare('SELECT COUNT(*) FROM solicitudes WHERE id_servicio = ?');
        $usado->execute([$id]);
        if ($usado->fetchColumn() > 0) {
            aviso('No puedes borrar un servicio que ya tiene solicitudes.', 'error');
        } else {
            $pdo->prepare('DELETE FROM servicios WHERE id = ? AND id_usuario = ?')->execute([$id, $usuario['id']]);
            aviso('Servicio borrado.');
        }
        redirigir('mis_servicios.php');
    }

    $datos = [
        'id'           => (int) ($_POST['id'] ?? 0),
        'titulo'       => trim($_POST['titulo'] ?? ''),
        'descripcion'  => trim($_POST['descripcion'] ?? ''),
        'precio'       => str_replace(',', '.', trim($_POST['precio'] ?? '')),
        'id_categoria' => (int) ($_POST['id_categoria'] ?? 0),
        'zona'         => trim($_POST['zona'] ?? ''),
    ];

    if ($datos['titulo'] === '' || mb_strlen($datos['titulo']) > 100) {
        $errores[] = 'Escribe un título (máximo 100 caracteres).';
    }
    if (mb_strlen($datos['descripcion']) < 10 || mb_strlen($datos['descripcion']) > 500) {
        $errores[] = 'La descripción debe tener entre 10 y 500 caracteres.';
    }
    if (!is_numeric($datos['precio']) || (float) $datos['precio'] <= 0) {
        $errores[] = 'El precio orientativo debe ser mayor que 0.';
    }
    if (!in_array($datos['id_categoria'], $idsCategorias, true)) {
        $errores[] = 'Elige una categoría.';
    }
    if ($datos['zona'] === '' || mb_strlen($datos['zona']) > 100) {
        $errores[] = 'Indica la zona donde trabajas.';
    }

    if (!$errores) {
        $valores = [$datos['titulo'], $datos['descripcion'], round((float) $datos['precio'], 2), $datos['id_categoria'], $datos['zona']];
        if ($datos['id']) {
            $pdo->prepare('UPDATE servicios SET titulo = ?, descripcion = ?, precio = ?, id_categoria = ?, zona = ? WHERE id = ? AND id_usuario = ?')
                ->execute([...$valores, $datos['id'], $usuario['id']]);
            aviso('Servicio actualizado.');
        } else {
            $pdo->prepare('INSERT INTO servicios (titulo, descripcion, precio, id_categoria, zona, id_usuario) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([...$valores, $usuario['id']]);
            aviso('Servicio publicado. Ya aparece en la búsqueda.');
        }
        redirigir('mis_servicios.php');
    }
}

$lista = $pdo->prepare(
    'SELECT s.id, s.titulo, s.precio, s.zona, c.nombre AS categoria,
            (SELECT COUNT(*) FROM solicitudes so WHERE so.id_servicio = s.id) AS solicitudes
       FROM servicios s JOIN categorias c ON c.id = s.id_categoria
      WHERE s.id_usuario = ? ORDER BY s.titulo'
);
$lista->execute([$usuario['id']]);
$lista = $lista->fetchAll();

$titulo = 'Mis servicios';
require __DIR__ . '/../src/vistas/cabecera.php';
?>
<section class="contenedor seccion dos-columnas">
    <div>
        <h1>Mis servicios</h1>
        <p><a href="perfil_profesional.php?id=<?= (int) $usuario['id'] ?>">Ver mi perfil público</a></p>
        <?php if (!$lista): ?>
            <p class="vacio">Aún no has publicado servicios. Usa el formulario para crear el primero.</p>
        <?php else: ?>
            <div class="tabla-scroll">
            <table class="tabla">
                <thead><tr><th>Servicio</th><th>Categoría</th><th>Zona</th><th>Desde</th><th>Solicitudes</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($lista as $s): ?>
                    <tr>
                        <td><?= e($s['titulo']) ?></td>
                        <td><?= e($s['categoria']) ?></td>
                        <td><?= e($s['zona']) ?></td>
                        <td><?= euros($s['precio']) ?></td>
                        <td><?= (int) $s['solicitudes'] ?></td>
                        <td class="tabla__acciones">
                            <a href="?editar=<?= (int) $s['id'] ?>">Editar</a>
                            <?php if (!$s['solicitudes']): ?>
                                <form method="post" class="en-linea" data-confirmar="¿Borrar este servicio?">
                                    <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                    <button class="enlace-peligro" name="accion" value="borrar">Borrar</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="formulario-caja formulario-caja--lateral">
        <h2><?= $datos['id'] ? 'Editar servicio' : 'Nuevo servicio' ?></h2>
        <?php if ($errores): ?>
            <div class="aviso aviso--error" role="alert">
                <ul><?php foreach ($errores as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>
        <form method="post" class="formulario" id="form-servicio" novalidate>
            <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
            <input type="hidden" name="id" value="<?= (int) $datos['id'] ?>">

            <label for="titulo">Título</label>
            <input type="text" id="titulo" name="titulo" maxlength="100" required value="<?= e($datos['titulo']) ?>" placeholder="Reparación de fugas">

            <label for="id_categoria">Categoría</label>
            <select id="id_categoria" name="id_categoria" required>
                <option value="">Elige…</option>
                <?php foreach ($categorias as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= (int) $datos['id_categoria'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="descripcion">Descripción</label>
            <textarea id="descripcion" name="descripcion" rows="4" minlength="10" maxlength="500" required><?= e($datos['descripcion']) ?></textarea>

            <label for="precio">Precio orientativo desde (€)</label>
            <input type="number" id="precio" name="precio" min="1" step="0.01" required value="<?= e((string) $datos['precio']) ?>">

            <label for="zona">Zona de trabajo</label>
            <input type="text" id="zona" name="zona" maxlength="100" required value="<?= e($datos['zona']) ?>" placeholder="Barcelona, L'Hospitalet">

            <button type="submit" class="boton boton--ancho"><?= $datos['id'] ? 'Guardar cambios' : 'Publicar servicio' ?></button>
            <?php if ($datos['id']): ?><a class="cancelar" href="mis_servicios.php">Cancelar</a><?php endif; ?>
        </form>
    </div>
</section>
<?php require __DIR__ . '/../src/vistas/pie.php'; ?>
