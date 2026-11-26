<?php
/**
 * api/guardar_pastel.php
 * Guarda un pedido de pastelería en MySQL — tabla pedidos_pasteleria.
 * CREATE TABLE IF NOT EXISTS — créala automáticamente.
 *
 * POST (JSON): cliente, nombre_pastel, ingredientes (string), total
 * GET        : devuelve el último pedido ({ultimo_folio}) o lista
 */
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-store');

function jsonOut(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

$method = $_SERVER['REQUEST_METHOD'];
$raw    = file_get_contents('php://input');
$data   = json_decode($raw, true);
if (!is_array($data)) $data = $_POST;

/* ── Validación ─────────────────────────────────────────────── */
$cliente = trim((string)($data['cliente'] ?? ''));
$nombre  = trim((string)($data['nombre_pastel'] ?? ''));
$total   = (float)($data['total'] ?? 0.0);
$ingredientes = mb_substr(trim((string)($data['ingredientes'] ?? '')), 0, 1000);

if ($cliente === '') {
    jsonOut(['ok' => false, 'error' => 'El nombre del cliente es obligatorio.'], 422);
    exit;
}
if ($nombre === '') {
    jsonOut(['ok' => false, 'error' => 'El nombre del pastel es obligatorio.'], 422);
    exit;
}
if ($total < 0) {
    jsonOut(['ok' => false, 'error' => 'El total no puede ser negativo.'], 422);
    exit;
}

require_once __DIR__ . '/../config/db.php';

/* ── Crear tabla si no existe ──────────────────────────────── */
try {
    $pdo = getDB();
    $pdo->exec("CREATE TABLE IF NOT EXISTS pedidos_pasteleria (
        id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        folio          VARCHAR(20)   NOT NULL UNIQUE,
        cliente        VARCHAR(120)  NOT NULL,
        nombre_pastel  VARCHAR(150)  NOT NULL,
        ingredientes   TEXT,
        total          DECIMAL(9,2)  NOT NULL DEFAULT 0,
        activo         TINYINT(1)    DEFAULT 1,
        creado_en      TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    /* Migración segura: añadir columna activo si falta */
    $cols = $pdo->query("SHOW COLUMNS FROM pedidos_pasteleria LIKE 'activo'")->fetchAll();
    if (empty($cols)) {
        $pdo->exec("ALTER TABLE pedidos_pasteleria ADD COLUMN activo TINYINT(1) DEFAULT 1 AFTER total");
    }
} catch (PDOException $e) {
    jsonOut(['ok' => false, 'error' => 'No se pudo preparar la tabla pedidos_pasteleria: ' . $e->getMessage()], 500);
    exit;
}

/* ── GET: último folio ──────────────────────────────────────── */
if ($method === 'GET') {
    try {
        $last = $pdo->query("SELECT folio, cliente, nombre_pastel, ingredientes, total, creado_en
                             FROM pedidos_pasteleria ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        jsonOut(['ok' => true, 'data' => ['ultimo_folio' => $last['folio'] ?? '', 'ultimo' => $last ?: null]]);
    } catch (PDOException $e) {
        jsonOut(['ok' => false, 'error' => $e->getMessage()], 500);
    }
    exit;
}

/* ── POST: guardar pedido ───────────────────────────────────── */
if ($method === 'POST') {
    try {
        $folio = '';
        for ($i = 0; $i < 5; $i++) {
            $folio = '#CAKE-' . date('Y') . '-' . str_pad((string)(1000 + mt_rand(0, 8999)), 4, '0', STR_PAD_LEFT);
            $check = $pdo->prepare("SELECT COUNT(*) FROM pedidos_pasteleria WHERE folio = :f");
            $check->execute([':f' => $folio]);
            if ((int)$check->fetchColumn() === 0) break;
        }

        $stmt = $pdo->prepare(
            "INSERT INTO pedidos_pasteleria (folio, cliente, nombre_pastel, ingredientes, total)
             VALUES (:f, :c, :n, :i, :t)"
        );
        $stmt->execute([
            ':f' => $folio,
            ':c' => $cliente,
            ':n' => $nombre,
            ':i' => $ingredientes ?: null,
            ':t' => $total,
        ]);

        jsonOut([
            'ok' => true,
            'mensaje' => 'Pedido guardado.',
            'folio' => $folio,
        ]);
    } catch (PDOException $e) {
        jsonOut(['ok' => false, 'error' => $e->getMessage()], 500);
    }
    exit;
}

jsonOut(['ok' => false, 'error' => 'Método no permitido'], 405);
