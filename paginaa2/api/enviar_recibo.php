<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

require_once __DIR__ . '/pedido_tienda_helper.php';
require_once __DIR__ . '/../config/mensajeria.php';

function jsonOut(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonOut(['ok' => false, 'error' => 'Método no permitido.'], 405);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) $data = $_POST;

$reenvio = isset($data['pedido_id']) || isset($data['envio_token']);
$metodo = strtolower(trim((string)($data['metodo_envio'] ?? 'whatsapp')));
if ($metodo === '') $metodo = 'whatsapp';
if (!in_array($metodo, ['whatsapp', 'sms'], true)) {
    jsonOut(['ok' => false, 'error' => 'Selecciona WhatsApp o SMS.'], 422);
    exit;
}

try {
    if ($reenvio) {
        $pedido = cargarPedidoParaEnvio($data);
        if (!$pedido) {
            jsonOut(['ok' => false, 'error' => 'No se pudo validar el recibo.'], 403);
            exit;
        }
    } else {
        $data['metodo_envio'] = $metodo;
        $resultado = crearPedidoTienda($data);
        if (!$resultado['ok']) {
            jsonOut(['ok' => false, 'error' => $resultado['error']], $resultado['code'] ?? 422);
            exit;
        }
        $pedido = $resultado['pedido'];
    }

    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT telefono_whatsapp,proveedor_mensajeria,
        webhook_url,api_key,api_secret,remitente FROM perfil_config LIMIT 1');
    $stmt->execute();
    $config = $stmt->fetch() ?: [];

    $envio = enviarMensajePedido($pedido, $metodo, $config);
    guardarEstadoEnvio((int)$pedido['id'], $metodo, $envio['ok'], $envio['mensaje']);

    $pedido['envio_metodo'] = $metodo;
    $pedido['envio_estado'] = $envio['ok'] ? 'enviado' : 'pendiente';
    $pedido['envio_mensaje'] = $envio['mensaje'];
    $pedido['envio_ok'] = $envio['ok'];
    $pedido['envio_en'] = date('Y-m-d H:i:s');

    jsonOut([
        'ok' => true,
        'mensaje' => $reenvio ? 'Recibo actualizado.' : 'Pedido guardado.',
        'recibo_confirmado' => $envio['ok'],
        'envio' => $envio,
        'pedido' => $pedido,
    ], $reenvio ? 200 : 201);
} catch (Throwable $e) {
    error_log('Error enviando recibo: ' . $e->getMessage());
    jsonOut(['ok' => false, 'error' => 'No se pudo procesar el recibo. Intenta de nuevo.'], 500);
}
