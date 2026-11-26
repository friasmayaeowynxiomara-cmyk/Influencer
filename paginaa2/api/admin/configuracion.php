<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/upload.php';

sessionStart();
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'No autorizado.']);
    exit;
}

function jsonOut(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function youtubeValido(string $url): bool
{
    if (!filter_var($url, FILTER_VALIDATE_URL)) return false;
    $partes = parse_url($url);
    $host = strtolower($partes['host'] ?? '');
    return in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be'], true);
}

function mediaValida(string $url): bool
{
    if ($url === '') return true;
    if (preg_match('/^https?:\/\//i', $url)) return filter_var($url, FILTER_VALIDATE_URL) !== false;
    return (bool)preg_match('/^(?:\/|uploads\/tv\/|imagenes\/|imagenes random\/)[^?#]*$/i', $url);
}

function configuracionPublica(array $fila): array
{
    $fila['smtp_configurada'] = ($fila['smtp_password'] ?? '') !== '' && ($fila['smtp_usuario'] ?? '') !== '';
    $fila['api_secret_configurada'] = ($fila['api_secret'] ?? '') !== '';
    unset($fila['smtp_password'], $fila['api_secret']);
    return $fila;
}

$columnas = 'id,correo_destino,smtp_usuario,smtp_password,telefono_whatsapp,
    proveedor_mensajeria,webhook_url,api_key,api_secret,remitente,tv_canal_tipo,tv_canal_media';
$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $fila = $pdo->query('SELECT ' . $columnas . ' FROM perfil_config LIMIT 1')->fetch() ?: [];
    jsonOut(['ok' => true, 'data' => configuracionPublica($fila)]);
    exit;
}

if ($method !== 'POST') {
    jsonOut(['ok' => false, 'error' => 'Método no permitido.'], 405);
    exit;
}

$actual = $pdo->query('SELECT ' . $columnas . ' FROM perfil_config LIMIT 1')->fetch() ?: [];
$datos = $actual + [
    'correo_destino' => '',
    'smtp_usuario' => '',
    'smtp_password' => '',
    'telefono_whatsapp' => '',
    'proveedor_mensajeria' => 'ninguno',
    'webhook_url' => '',
    'api_key' => '',
    'api_secret' => '',
    'remitente' => '',
    'tv_canal_tipo' => 'video',
    'tv_canal_media' => '',
];

$limites = [
    'correo_destino' => 255,
    'smtp_usuario' => 255,
    'smtp_password' => 255,
    'telefono_whatsapp' => 40,
    'proveedor_mensajeria' => 20,
    'webhook_url' => 500,
    'api_key' => 255,
    'api_secret' => 255,
    'remitente' => 120,
    'tv_canal_tipo' => 20,
    'tv_canal_media' => 500,
];
foreach ($limites as $campo => $limite) {
    if (!array_key_exists($campo, $_POST)) {
        continue;
    }
    $valor = mb_substr(trim((string)$_POST[$campo]), 0, $limite);
    if (in_array($campo, ['smtp_password', 'api_secret'], true) && $valor === '') {
        continue;
    }
    $datos[$campo] = $valor;
}
$datos['proveedor_mensajeria'] = strtolower($datos['proveedor_mensajeria']);
$datos['tv_canal_tipo'] = strtolower($datos['tv_canal_tipo']);

$errores = [];
if ($datos['correo_destino'] !== '' && filter_var($datos['correo_destino'], FILTER_VALIDATE_EMAIL) === false) $errores[] = 'Escribe un correo válido.';
if ($datos['smtp_usuario'] !== '' && filter_var($datos['smtp_usuario'], FILTER_VALIDATE_EMAIL) === false) $errores[] = 'El usuario SMTP debe ser un correo de Gmail válido.';
if ($datos['telefono_whatsapp'] !== '' && strlen(preg_replace('/\D/', '', $datos['telefono_whatsapp'])) < 7) $errores[] = 'Escribe un teléfono válido.';
if (!in_array($datos['proveedor_mensajeria'], ['ninguno', 'webhook', 'twilio', 'ultramsg'], true)) $errores[] = 'Proveedor no válido.';
if ($datos['webhook_url'] !== '' && !preg_match('/^https?:\/\//i', $datos['webhook_url'])) $errores[] = 'La URL del webhook no es válida.';
if (!in_array($datos['tv_canal_tipo'], ['imagen', 'video', 'youtube'], true)) $errores[] = 'Tipo de TV no válido.';
if ($datos['tv_canal_tipo'] === 'youtube' && $datos['tv_canal_media'] !== '' && !youtubeValido($datos['tv_canal_media'])) $errores[] = 'Pega un enlace válido de YouTube.';
if ($datos['tv_canal_tipo'] !== 'youtube' && !mediaValida($datos['tv_canal_media'])) $errores[] = 'La URL del canal no es válida.';

if ($errores) {
    jsonOut(['ok' => false, 'error' => implode(' ', $errores)], 422);
    exit;
}

$tvAnterior = (string)($actual['tv_canal_media'] ?? '');
try {
    if (!empty($_FILES['tv_archivo']['name'])) {
        $mimes = $datos['tv_canal_tipo'] === 'imagen' ? UPLOAD_MIME_IMAGEN : ($datos['tv_canal_tipo'] === 'video' ? UPLOAD_MIME_VIDEO : []);
        if (!$mimes) {
            jsonOut(['ok' => false, 'error' => 'Selecciona imagen o video antes de subir un archivo.'], 422);
            exit;
        }
        $limite = $datos['tv_canal_tipo'] === 'imagen' ? 10 * 1024 * 1024 : UPLOAD_MAX_BYTES;
        if (($_FILES['tv_archivo']['size'] ?? 0) > $limite) {
            jsonOut(['ok' => false, 'error' => $datos['tv_canal_tipo'] === 'imagen' ? 'La imagen no puede superar 10 MB.' : 'El video no puede superar 50 MB.'], 422);
            exit;
        }
        $upload = subirArchivo($_FILES['tv_archivo'], UPLOAD_DIR_TV, $mimes);
        if (!$upload['ok']) {
            jsonOut(['ok' => false, 'error' => $upload['error']], 422);
            exit;
        }
        $datos['tv_canal_media'] = $upload['url'];
    }

    $params = [
        ':correo' => $datos['correo_destino'],
        ':smtp_usuario' => $datos['smtp_usuario'],
        ':smtp_password' => $datos['smtp_password'],
        ':telefono' => $datos['telefono_whatsapp'],
        ':proveedor' => $datos['proveedor_mensajeria'],
        ':webhook' => $datos['webhook_url'],
        ':api_key' => $datos['api_key'],
        ':api_secret' => $datos['api_secret'],
        ':remitente' => $datos['remitente'],
        ':tv_tipo' => $datos['tv_canal_tipo'],
        ':tv_media' => $datos['tv_canal_media'],
    ];

    if (!$actual) {
        $pdo->prepare('INSERT INTO perfil_config
            (correo_destino,smtp_usuario,smtp_password,telefono_whatsapp,proveedor_mensajeria,
             webhook_url,api_key,api_secret,remitente,tv_canal_tipo,tv_canal_media)
            VALUES(:correo,:smtp_usuario,:smtp_password,:telefono,:proveedor,:webhook,
                   :api_key,:api_secret,:remitente,:tv_tipo,:tv_media)')->execute($params);
    } else {
        $pdo->prepare('UPDATE perfil_config SET
            correo_destino=:correo,smtp_usuario=:smtp_usuario,smtp_password=:smtp_password,
            telefono_whatsapp=:telefono,proveedor_mensajeria=:proveedor,webhook_url=:webhook,
            api_key=:api_key,api_secret=:api_secret,remitente=:remitente,
            tv_canal_tipo=:tv_tipo,tv_canal_media=:tv_media WHERE id=:id')->execute($params + [':id' => $actual['id']]);
    }

    if ($tvAnterior !== '' && $tvAnterior !== $datos['tv_canal_media']) {
        eliminarArchivoSubido($tvAnterior);
    }

    $fila = $pdo->query('SELECT ' . $columnas . ' FROM perfil_config LIMIT 1')->fetch() ?: [];
    jsonOut(['ok' => true, 'mensaje' => 'Configuración guardada.', 'data' => configuracionPublica($fila)]);
} catch (Throwable $e) {
    error_log('Error guardando configuración: ' . $e->getMessage());
    jsonOut(['ok' => false, 'error' => 'No se pudo guardar la configuración.'], 500);
}
