<?php
/** CU06 · El cliente acepta o rechaza un presupuesto. Solo acepta POST. */
require __DIR__ . '/../src/sesion.php';
require __DIR__ . '/../src/conexion.php';

$usuario = requerir_rol('cliente');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !comprobar_csrf()) {
    aviso('La petición no es válida.', 'error');
    redirigir('mis_solicitudes.php');
}

$pdo = conexion();
$idPresupuesto = (int) ($_POST['presupuesto'] ?? 0);
$respuesta = $_POST['respuesta'] ?? '';

// El presupuesto tiene que ser de una solicitud de este cliente y seguir pendiente.
$consulta = $pdo->prepare(
    "SELECT p.id, p.id_solicitud, p.fecha_propuesta FROM presupuestos p
       JOIN solicitudes so ON so.id = p.id_solicitud
      WHERE p.id = ? AND so.id_cliente = ? AND p.estado = 'pendiente'"
);
$consulta->execute([$idPresupuesto, $usuario['id']]);
$presupuesto = $consulta->fetch();

if (!$presupuesto || !in_array($respuesta, ['aceptar', 'rechazar'], true)) {
    aviso('Ese presupuesto ya no se puede responder.', 'error');
    redirigir('mis_solicitudes.php');
}

// CU06 3b: si la fecha propuesta ya ha pasado, el presupuesto ha caducado.
if ($respuesta === 'aceptar' && strtotime($presupuesto['fecha_propuesta']) < strtotime('today')) {
    $pdo->prepare("UPDATE presupuestos SET estado = 'caducado' WHERE id = ?")->execute([$presupuesto['id']]);
    $pdo->prepare("UPDATE solicitudes SET estado = 'rechazada' WHERE id = ?")->execute([$presupuesto['id_solicitud']]);
    aviso('Ese presupuesto ha caducado porque la fecha propuesta ya pasó. Puedes pedir otro.', 'error');
    redirigir('mis_solicitudes.php');
}

$aceptado = $respuesta === 'aceptar';
$pdo->beginTransaction();
$pdo->prepare('UPDATE presupuestos SET estado = ? WHERE id = ?')
    ->execute([$aceptado ? 'aceptado' : 'rechazado', $presupuesto['id']]);
$pdo->prepare('UPDATE solicitudes SET estado = ? WHERE id = ?')
    ->execute([$aceptado ? 'aceptada' : 'rechazada', $presupuesto['id_solicitud']]);
$pdo->commit();

aviso($aceptado
    ? 'Presupuesto aceptado. Ya tienes los datos de contacto del profesional.'
    : 'Presupuesto rechazado. Puedes buscar otro profesional.');
redirigir('mis_solicitudes.php#solicitud-' . (int) $presupuesto['id_solicitud']);
