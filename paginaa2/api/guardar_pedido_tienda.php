<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

require_once __DIR__ . '/pedido_tienda_helper.php';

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

$resultado = crearPedidoTienda($data);
if (!$resultado['ok']) {
    jsonOut(['ok' => false, 'error' => $resultado['error']], $resultado['code'] ?? 422);
    exit;
}

jsonOut(['ok' => true, 'mensaje' => 'Pedido guardado.', 'pedido' => $resultado['pedido']], 201);
