<?php
/** CU03 · Buscar profesionales por categoría, zona y texto. */
require __DIR__ . '/../src/sesion.php';
require __DIR__ . '/../src/conexion.php';

$pdo = conexion();
$categorias = $pdo->query('SELECT id, nombre FROM categorias ORDER BY nombre')->fetchAll();

$categoria = (int) ($_GET['categoria'] ?? 0);
$zona      = trim($_GET['zona'] ?? '');
$texto     = trim($_GET['q'] ?? '');
$precioMin = is_numeric($_GET['min'] ?? '') ? (float) $_GET['min'] : null;
$precioMax = is_numeric($_GET['max'] ?? '') ? (float) $_GET['max'] : null;
$orden     = ($_GET['orden'] ?? '') === 'precio' ? 'precio' : 'valoracion';

// Se construye la consulta solo con los filtros rellenados.
// RF13: solo se muestran los profesionales con la cuota al día.
$filtros = [SQL_CUOTA_AL_DIA];
$valores = [];
if ($categoria > 0) {
    $filtros[] = 's.id_categoria = ?';
    $valores[] = $categoria;
}
if ($zona !== '') {
    $filtros[] = 's.zona LIKE ?';
    $valores[] = '%' . $zona . '%';
}
if ($texto !== '') {
    $filtros[] = '(s.titulo LIKE ? OR s.descripcion LIKE ? OR u.nombre LIKE ?)';
    array_push($valores, "%$texto%", "%$texto%", "%$texto%");
}
if ($precioMin !== null) {
    $filtros[] = 's.precio >= ?';
    $valores[] = $precioMin;
}
if ($precioMax !== null) {
    $filtros[] = 's.precio <= ?';
    $valores[] = $precioMax;
}
$donde = $filtros ? 'WHERE ' . implode(' AND ', $filtros) : '';

// Orden: por valoración media (CU03 paso 4) o por precio.
$ordenSql = $orden === 'precio' ? 's.precio ASC' : 'media IS NULL, media DESC, s.precio ASC';
$sql = "
    SELECT s.id, s.titulo, s.descripcion, s.precio, s.zona,
           c.nombre AS categoria, u.id AS id_profesional, u.nombre AS profesional,
           (SELECT AVG(v.puntuacion) FROM valoraciones v
              JOIN solicitudes so ON so.id = v.id_solicitud
              JOIN servicios se ON se.id = so.id_servicio
             WHERE se.id_usuario = u.id) AS media
      FROM servicios s
      JOIN usuarios u   ON u.id = s.id_usuario
      JOIN categorias c ON c.id = s.id_categoria
      $donde
     ORDER BY $ordenSql
     LIMIT 50";
$consulta = $pdo->prepare($sql);
$consulta->execute($valores);
$resultados = $consulta->fetchAll();

$titulo = 'Buscar profesionales';
require __DIR__ . '/../src/vistas/cabecera.php';
?>
<section class="contenedor seccion">
    <h1>Buscar profesionales</h1>

    <form class="buscador buscador--claro" method="get">
        <select name="categoria" aria-label="Categoría">
            <option value="">Todas las categorías</option>
            <?php foreach ($categorias as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= $categoria === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="zona" placeholder="Código postal o municipio" aria-label="Zona" value="<?= e($zona) ?>">
        <input type="search" name="q" placeholder="Palabra clave (ej. grifo)" aria-label="Palabra clave" value="<?= e($texto) ?>">
        <button type="submit" class="boton">Buscar</button>
        <div class="buscador__extra">
            <label>Precio desde <input type="number" name="min" min="0" step="1" value="<?= $precioMin !== null ? e((string) $precioMin) : '' ?>" placeholder="0"> €</label>
            <label>hasta <input type="number" name="max" min="0" step="1" value="<?= $precioMax !== null ? e((string) $precioMax) : '' ?>" placeholder="sin límite"> €</label>
            <label>Ordenar por
                <select name="orden">
                    <option value="valoracion">Mejor valorados</option>
                    <option value="precio" <?= $orden === 'precio' ? 'selected' : '' ?>>Precio más bajo</option>
                </select>
            </label>
        </div>
    </form>

    <p class="resultado-total"><?= count($resultados) ?> servicio(s) encontrado(s)</p>

    <?php if (!$resultados): ?>
        <div class="vacio">
            <p>No hay profesionales para esa búsqueda. Prueba con otra zona, categoría o rango de precio.</p>
        </div>
    <?php endif; ?>

    <div class="lista-servicios">
        <?php foreach ($resultados as $r): ?>
            <article class="servicio">
                <div class="servicio__cabeza">
                    <span class="etiqueta"><?= e($r['categoria']) ?></span>
                </div>
                <h2 class="servicio__titulo"><?= e($r['titulo']) ?></h2>
                <p class="servicio__texto"><?= e($r['descripcion']) ?></p>
                <p class="servicio__datos">
                    <a href="perfil_profesional.php?id=<?= (int) $r['id_profesional'] ?>"><?= e($r['profesional']) ?></a>
                    · <?= e($r['zona']) ?>
                    <?php if ($r['media'] !== null): ?>
                        · <span class="estrellas" title="<?= number_format((float) $r['media'], 1, ',', '') ?> de 5"><?= estrellas($r['media']) ?></span>
                    <?php endif; ?>
                </p>
                <div class="servicio__pie">
                    <span class="precio">Desde <?= euros($r['precio']) ?></span>
                    <a class="boton" href="perfil_profesional.php?id=<?= (int) $r['id_profesional'] ?>">Ver profesional</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/../src/vistas/pie.php'; ?>
