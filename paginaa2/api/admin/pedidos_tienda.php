<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';

sessionStart();
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'No autorizado.']);
    exit;
}

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$override = strtoupper(trim($_POST['_method'] ?? $_GET['_method'] ?? ''));
if ($override === 'DELETE') $method = 'DELETE';

if ($method === 'GET') {
    $rows = $pdo->query('SELECT id,folio,nombre,telefono,notas,detalle,subtotal,total,creado_en,activo
        FROM pedidos_tienda ORDER BY id DESC')->fetchAll();
    foreach ($rows as &$row) {
        $row['detalle'] = json_decode($row['detalle'], true);
        $row['subtotal'] = (float)$row['subtotal'];
        $row['total'] = (float)$row['total'];
    }
    unset($row);
    echo json_encode(['ok' => true, 'data' => $rows], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($method === 'DELETE') {
    $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
    if (!$id) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'ID requerido.']);
        exit;
    }
    try {
        $pdo->prepare('UPDATE pedidos_tienda SET activo = 0 WHERE id = :id')->execute([':id' => $id]);
        echo json_encode(['ok' => true, 'mensaje' => 'Pedido eliminado.'], JSON_UNESCAPED_UNICODE);
    } catch (PDOException $e) {
        error_log('Error eliminando pedido tienda: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'No se pudo eliminar el pedido.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Método no permitido.']);
