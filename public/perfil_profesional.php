<?php
/** CU04 · Ver el perfil de un profesional: servicios y valoraciones. */
require __DIR__ . '/../src/sesion.php';
require __DIR__ . '/../src/conexion.php';

$pdo = conexion();
$id = (int) ($_GET['id'] ?? 0);

$consulta = $pdo->prepare("SELECT id, nombre, telefono, fecha_de_registro FROM usuarios WHERE id = ? AND rol = 'profesional'");
$consulta->execute([$id]);
$profesional = $consulta->fetch();
$usuario = usuario_actual();

// RF13: sin cuota al día el perfil no es público (salvo para él mismo y el admin).
if ($profesional && !cuota_al_dia($pdo, $id)
    && !($usuario && ($usuario['id'] === $id || $usuario['rol'] === 'admin'))) {
    $profesional = false;
}

if (!$profesional) {
    http_response_code(404);
    $titulo = 'Profesional no encontrado';
    require __DIR__ . '/../src/vistas/cabecera.php';
    echo '<section class="contenedor seccion"><h1>Profesional no encontrado</h1><p><a href="buscar.php">Volver a la búsqueda</a></p></section>';
    require __DIR__ . '/../src/vistas/pie.php';
    exit;
}

$servicios = $pdo->prepare(
    'SELECT s.id, s.titulo, s.descripcion, s.precio, s.zona, c.nombre AS categoria
       FROM servicios s JOIN categorias c ON c.id = s.id_categoria
      WHERE s.id_usuario = ? ORDER BY s.titulo'
);
$servicios->execute([$id]);
$servicios = $servicios->fetchAll();

$valoraciones = $pdo->prepare(
    'SELECT v.puntuacion, v.comentario, v.fecha, u.nombre AS cliente, s.titulo AS servicio
       FROM valoraciones v
       JOIN solicitudes so ON so.id = v.id_solicitud
       JOIN servicios s    ON s.id = so.id_servicio
       JOIN usuarios u     ON u.id = so.id_cliente
      WHERE s.id_usuario = ?
      ORDER BY v.fecha DESC'
);
$valoraciones->execute([$id]);
$valoraciones = $valoraciones->fetchAll();

$media = $valoraciones ? array_sum(array_column($valoraciones, 'puntuacion')) / count($valoraciones) : null;

$titulo = $profesional['nombre'];
require __DIR__ . '/../src/vistas/cabecera.php';
?>
<section class="contenedor seccion">
    <div class="perfil">
        <div class="perfil__avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($profesional['nombre'], 0, 1))) ?></div>
        <div>
            <h1><?= e($profesional['nombre']) ?></h1>
            <p class="perfil__datos">
                <?php if ($media !== null): ?>
                    <span class="estrellas"><?= estrellas($media) ?></span>
                    <?= number_format($media, 1, ',', '') ?> de 5 (<?= count($valoraciones) ?> valoraciones)
                <?php else: ?>
                    Sin valoraciones todavía
                <?php endif; ?>
                · En Beaver desde <?= fecha($profesional['fecha_de_registro']) ?>
            </p>
        </div>
    </div>

    <h2>Servicios</h2>
    <?php if (!$servicios): ?>
        <p class="vacio">Este profesional aún no ha publicado servicios.</p>
    <?php endif; ?>
    <div class="lista-servicios">
        <?php foreach ($servicios as $s): ?>
            <article class="servicio">
                <span class="etiqueta"><?= e($s['categoria']) ?></span>
                <h3 class="servicio__titulo"><?= e($s['titulo']) ?></h3>
                <p class="servicio__texto"><?= e($s['descripcion']) ?></p>
                <p class="servicio__datos">Zona: <?= e($s['zona']) ?></p>
                <div class="servicio__pie">
                    <span class="precio">Desde <?= euros($s['precio']) ?></span>
                    <?php if (!$usuario || $usuario['rol'] === 'cliente'): ?>
                        <a class="boton" href="solicitud_nueva.php?servicio=<?= (int) $s['id'] ?>">Pedir presupuesto</a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <h2>Valoraciones</h2>
    <?php if (!$valoraciones): ?>
        <p class="vacio">Todavía no hay valoraciones.</p>
    <?php endif; ?>
    <ul class="valoraciones">
        <?php foreach ($valoraciones as $v): ?>
            <li class="valoracion">
                <p><span class="estrellas"><?= estrellas($v['puntuacion']) ?></span> <strong><?= e($v['cliente']) ?></strong> · <?= e($v['servicio']) ?> · <?= fecha($v['fecha']) ?></p>
                <p><?= e($v['comentario']) ?></p>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php require __DIR__ . '/../src/vistas/pie.php'; ?>
