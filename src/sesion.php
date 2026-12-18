<?php
/**
 * Funciones comunes: sesión, usuario conectado, protección CSRF
 * y escape de texto para evitar XSS.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

/** Escapa un texto antes de mostrarlo en HTML. */
function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

/** Devuelve el usuario conectado o null. */
function usuario_actual(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

/** Guarda el usuario en la sesión después de registrarse o iniciar sesión. */
function iniciar_sesion(array $usuario): void
{
    session_regenerate_id(true);
    $_SESSION['usuario'] = [
        'id'     => (int) $usuario['id'],
        'nombre' => $usuario['nombre'],
        'rol'    => $usuario['rol'],
    ];
}

/** Token CSRF para los formularios. */
function token_csrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function comprobar_csrf(): bool
{
    $enviado = $_POST['csrf'] ?? '';
    return is_string($enviado) && hash_equals($_SESSION['csrf'] ?? '', $enviado);
}

/** Redirige y termina la ejecución. */
function redirigir(string $ruta): never
{
    header('Location: ' . $ruta);
    exit;
}

/**
 * Obliga a tener sesión iniciada y, si se indica, uno de los roles.
 * Si no se cumple, manda al login o a la portada (RNF02: control de acceso).
 */
function requerir_rol(string ...$roles): array
{
    $usuario = usuario_actual();
    $raiz = defined('RAIZ') ? RAIZ : '';
    if (!$usuario) {
        // CU05 1a: después de iniciar sesión se vuelve a la página que se pedía.
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $_SESSION['volver'] = $_SERVER['REQUEST_URI'];
        }
        aviso('Inicia sesión para continuar.', 'error');
        redirigir($raiz . 'login.php');
    }
    if ($roles && !in_array($usuario['rol'], $roles, true)) {
        aviso('No tienes permiso para ver esa página.', 'error');
        redirigir($raiz . 'index.php');
    }
    return $usuario;
}

/** Guarda un mensaje para mostrarlo en la página siguiente. */
function aviso(string $texto, string $tipo = 'ok'): void
{
    $_SESSION['avisos'][] = ['texto' => $texto, 'tipo' => $tipo];
}

/** Devuelve y borra los mensajes pendientes. */
function recoger_avisos(): array
{
    $avisos = $_SESSION['avisos'] ?? [];
    unset($_SESSION['avisos']);
    return $avisos;
}

/** RF13: ¿el profesional tiene la cuota mensual al día? */
function cuota_al_dia(PDO $pdo, int $idProfesional): ?string
{
    $c = $pdo->prepare(
        "SELECT MAX(fecha_fin) FROM suscripciones
          WHERE id_profesional = ? AND estado = 'activa' AND NOW() BETWEEN fecha_inicio AND fecha_fin"
    );
    $c->execute([$idProfesional]);
    return $c->fetchColumn() ?: null;
}

/** Condición SQL reutilizable: el profesional u tiene la cuota al día. */
const SQL_CUOTA_AL_DIA = "EXISTS (SELECT 1 FROM suscripciones su
    WHERE su.id_profesional = u.id AND su.estado = 'activa' AND NOW() BETWEEN su.fecha_inicio AND su.fecha_fin)";

/** Formatea un precio en euros. */
function euros($cantidad): string
{
    return number_format((float) $cantidad, 2, ',', '.') . ' €';
}

/** Formatea una fecha de la base de datos como dd/mm/aaaa. */
function fecha($valor): string
{
    return $valor ? date('d/m/Y', strtotime($valor)) : '';
}

/** Estrellas de texto para una puntuación de 1 a 5. */
function estrellas($media): string
{
    $n = (int) round((float) $media);
    return str_repeat('★', $n) . str_repeat('☆', 5 - $n);
}

/** Etiqueta visible de cada estado de una solicitud. */
function etiqueta_estado(string $estado): string
{
    return [
        'pendiente'    => 'Pendiente de presupuesto',
        'presupuestada'=> 'Presupuesto recibido',
        'aceptada'     => 'Presupuesto aceptado',
        'rechazada'    => 'Rechazada',
        'completada'   => 'Trabajo realizado',
        'cancelada'    => 'Cancelada',
    ][$estado] ?? $estado;
}
