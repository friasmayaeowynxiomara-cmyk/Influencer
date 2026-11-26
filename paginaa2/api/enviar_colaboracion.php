<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido.']);
    exit;
}

$raw = file_get_contents('php://input');
$body = json_decode($raw, true);
if (!is_array($body)) $body = $_POST;

function campoColaboracion(array $src, string $clave, int $max = 255): string
{
    return mb_substr(trim((string)($src[$clave] ?? '')), 0, $max);
}

$nombre = campoColaboracion($body, 'nombre');
$correo = campoColaboracion($body, 'correo');
$marca = campoColaboracion($body, 'marca');
$mensaje = campoColaboracion($body, 'mensaje', 2000);

$errores = [];
if ($nombre === '') $errores[] = 'El nombre es obligatorio.';
if ($correo === '') $errores[] = 'El correo es obligatorio.';
elseif (filter_var($correo, FILTER_VALIDATE_EMAIL) === false) $errores[] = 'El correo no es válido.';
if ($mensaje === '') $errores[] = 'El mensaje es obligatorio.';

if ($errores) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => implode(' ', $errores)]);
    exit;
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/smtp.php';

try {
    $pdo = getDB();
    $pdo->prepare('INSERT INTO colaboraciones (nombre,correo,marca,mensaje,creado_en)
        VALUES(:n,:c,:m,:msg,NOW())')
        ->execute([':n' => $nombre, ':c' => $correo, ':m' => $marca, ':msg' => $mensaje]);

    $stmt = $pdo->query('SELECT correo_destino,smtp_usuario,smtp_password FROM perfil_config LIMIT 1');
    $config = $stmt->fetch() ?: [];
    $destino = trim((string)($config['correo_destino'] ?? ''));
    $correoListo = filter_var($destino, FILTER_VALIDATE_EMAIL) !== false
        && !preg_match('/(?:ejemplo|example)\.(?:com|org|net)$/i', $destino)
        && !preg_match('/^tu_correo@/i', $destino);

    $asunto = 'Nueva colaboración — ' . ($marca !== '' ? $marca : $nombre);
    $cuerpo = "Nombre: $nombre\nCorreo: $correo\nMarca / Empresa: $marca\n\nMensaje:\n$mensaje\n";
    $mailto = $correoListo
        ? 'mailto:' . $destino . '?subject=' . rawurlencode($asunto) . '&body=' . rawurlencode($cuerpo)
        : '';

    $correoEnviado = false;
    $correoError = '';
    if ($correoListo) {
        $respuesta = enviarCorreoSMTP($config, $destino, $asunto, $cuerpo);
        $correoEnviado = $respuesta['ok'];
        if (!$correoEnviado) {
            $correoError = $respuesta['mensaje'];
        }
    } elseif ($destino !== '') {
        $correoError = 'Configura un correo de destino real en el panel de administración.';
    } else {
        $correoError = 'Configura el correo de destino en el panel de administración.';
    }

    echo json_encode([
        'ok' => true,
        'mensaje' => $correoEnviado ? 'Mensaje guardado y correo enviado.' : 'Mensaje guardado en MySQL.',
        'correo_listo' => $correoListo,
        'correo_enviado' => $correoEnviado,
        'correo_error' => $correoError,
        'mailto' => $mailto,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    error_log('Error colaboraciones: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'No se pudo guardar el mensaje. Intenta de nuevo.']);
}
