<?php
/** CU05 · El cliente pide un presupuesto con descripción, dirección y fotos. */
require __DIR__ . '/../src/sesion.php';
require __DIR__ . '/../src/conexion.php';

$usuario = requerir_rol('cliente');
$pdo = conexion();

const MAX_FOTOS = 5;                 // RF06
const MAX_BYTES = 5 * 1024 * 1024;   // RNF05: 5 MB por foto
const TIPOS_FOTO = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

$idServicio = (int) ($_GET['servicio'] ?? $_POST['servicio'] ?? 0);
$consulta = $pdo->prepare(
    'SELECT s.id, s.titulo, s.precio, s.zona, u.nombre AS profesional, u.id AS id_profesional
       FROM servicios s JOIN usuarios u ON u.id = s.id_usuario
      WHERE s.id = ? AND ' . SQL_CUOTA_AL_DIA
);
$consulta->execute([$idServicio]);
$servicio = $consulta->fetch();

if (!$servicio) {
    aviso('Ese servicio no existe.', 'error');
    redirigir('buscar.php');
}

$errores = [];
$datos = ['descripcion' => '', 'direccion' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos['descripcion'] = trim($_POST['descripcion'] ?? '');
    $datos['direccion']   = trim($_POST['direccion'] ?? '');

    if (!comprobar_csrf()) {
        $errores[] = 'La sesión ha caducado. Vuelve a enviar el formulario.';
    }
    if (mb_strlen($datos['descripcion']) < 20 || mb_strlen($datos['descripcion']) > 500) {
        $errores[] = 'Describe el problema con entre 20 y 500 caracteres.';
    }
    if ($datos['direccion'] === '' || mb_strlen($datos['direccion']) > 255) {
        $errores[] = 'Escribe la dirección donde se hará el trabajo.';
    }

    // Comprobación de las fotos: número, tamaño y tipo real del archivo.
    $fotos = [];
    $subidas = $_FILES['fotos'] ?? null;
    if ($subidas && is_array($subidas['name'])) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        foreach ($subidas['name'] as $i => $nombre) {
            if ($subidas['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($subidas['error'][$i] !== UPLOAD_ERR_OK || $subidas['size'][$i] > MAX_BYTES) {
                $errores[] = "La foto «{$nombre}» pesa más de 5 MB o no se pudo subir.";
                continue;
            }
            $tipo = $finfo->file($subidas['tmp_name'][$i]);
            if (!isset(TIPOS_FOTO[$tipo])) {
                $errores[] = "La foto «{$nombre}» debe ser JPG, PNG o WEBP.";
                continue;
            }
            $fotos[] = ['tmp' => $subidas['tmp_name'][$i], 'ext' => TIPOS_FOTO[$tipo]];
        }
    }
    if (!$fotos && !$errores) {
        $errores[] = 'Adjunta al menos una foto del problema: así el profesional puede darte un precio cerrado.';
    }
    if (count($fotos) > MAX_FOTOS) {
        $errores[] = 'Puedes subir como máximo ' . MAX_FOTOS . ' fotos.';
    }

    if (!$errores) {
        $pdo->beginTransaction();
        try {
            $alta = $pdo->prepare(
                "INSERT INTO solicitudes (id_servicio, id_cliente, fecha_solicitud, estado, descripcion, direccion)
                 VALUES (?, ?, NOW(), 'pendiente', ?, ?)"
            );
            $alta->execute([$servicio['id'], $usuario['id'], $datos['descripcion'], $datos['direccion']]);
            $idSolicitud = (int) $pdo->lastInsertId();

            // Nombre aleatorio: el usuario no decide el nombre del archivo.
            $guardarFoto = $pdo->prepare('INSERT INTO fotos (id_solicitud, ruta) VALUES (?, ?)');
            foreach ($fotos as $f) {
                $ruta = 'uploads/' . bin2hex(random_bytes(12)) . '.' . $f['ext'];
                if (!move_uploaded_file($f['tmp'], __DIR__ . '/' . $ruta)) {
                    throw new RuntimeException('No se pudo guardar la foto.');
                }
                $guardarFoto->execute([$idSolicitud, $ruta]);
            }
            $pdo->commit();
            aviso('Solicitud enviada. El profesional te enviará un presupuesto cerrado.');
            redirigir('mis_solicitudes.php');
        } catch (Throwable $ex) {
            $pdo->rollBack();
            $errores[] = 'No se pudo guardar la solicitud. Inténtalo de nuevo.';
        }
    }
}

$titulo = 'Pedir presupuesto';
require __DIR__ . '/../src/vistas/cabecera.php';
?>
<section class="contenedor formulario-caja formulario-caja--ancha">
    <h1>Pedir presupuesto</h1>
    <p class="resumen-servicio">
        <strong><?= e($servicio['titulo']) ?></strong><br>
        <?= e($servicio['profesional']) ?> · <?= e($servicio['zona']) ?> · desde <?= euros($servicio['precio']) ?>
    </p>

    <?php if ($errores): ?>
        <div class="aviso aviso--error" role="alert">
            <ul><?php foreach ($errores as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="formulario" id="form-solicitud" novalidate>
        <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
        <input type="hidden" name="servicio" value="<?= (int) $servicio['id'] ?>">

        <label for="descripcion">¿Qué problema tienes?</label>
        <textarea id="descripcion" name="descripcion" rows="5" minlength="20" maxlength="500" required><?= e($datos['descripcion']) ?></textarea>
        <small class="ayuda">Cuanto más detalle, más ajustado será el presupuesto (mínimo 20 caracteres).</small>

        <label for="direccion">Dirección del trabajo</label>
        <input type="text" id="direccion" name="direccion" maxlength="255" required value="<?= e($datos['direccion']) ?>">

        <label for="fotos">Fotos del problema <span class="opcional">(de 1 a 5, JPG/PNG/WEBP, máx. 5 MB cada una)</span></label>
        <input type="file" id="fotos" name="fotos[]" accept="image/jpeg,image/png,image/webp" multiple required data-max="5" data-max-mb="5">
        <div class="previsualizacion" id="previsualizacion" aria-live="polite"></div>

        <button type="submit" class="boton boton--ancho">Enviar solicitud</button>
    </form>
</section>
<?php require __DIR__ . '/../src/vistas/pie.php'; ?>
