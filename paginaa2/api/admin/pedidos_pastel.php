<?php
/**
 * api/admin/pedidos_pastel.php
 * GET    → lista pedidos de pastelería (CRUD de lectura)
 * POST   → crea un pedido (CRUD de escritura, para el panel admin)
 * DELETE → baja un pedido a activo=0 (CRUD de eliminación)
 */
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/upload.php';

sessionStart();
if (!isLoggedIn()) { http_response_code(401); echo json_encode(['ok'=>false,'error'=>'No autorizado']); exit; }

$pdo    = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$over   = strtoupper(trim($_POST['_method'] ?? $_GET['_method'] ?? ''));
if ($over === 'DELETE') $method = 'DELETE';
if ($over === 'POST' && $method !== 'POST') $method = 'POST';

/* GET — lista */
if ($method === 'GET') {
    $rows = $pdo->query("SELECT id,folio,cliente,nombre_pastel,ingredientes,total,creado_en,activo
                         FROM pedidos_pasteleria
                         ORDER BY id DESC")->fetchAll();
    echo json_encode(['ok'=>true,'data'=>$rows], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}

/* DELETE — baja el pedido */
if ($method === 'DELETE') {
    $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
    if (!$id) { http_response_code(422); echo json_encode(['ok'=>false,'error'=>'ID requerido']); exit; }
    try {
        $pdo->prepare("UPDATE pedidos_pasteleria SET activo = 0 WHERE id = :id")->execute([':id'=>$id]);
        echo json_encode(['ok'=>true,'mensaje'=>'Pedido eliminado.']);
    } catch (PDOException $e) {
        http_response_code(500); echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
    }
    exit;
}

http_response_code(405);
echo json_encode(['ok'=>false,'error'=>'Método no permitido']);
