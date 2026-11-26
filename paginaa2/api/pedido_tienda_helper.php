<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

function crearPedidoTienda(array $data): array
{
    $nombre = mb_substr(trim((string)($data['nombre'] ?? '')), 0, 120);
    $telefono = mb_substr(trim((string)($data['telefono'] ?? '')), 0, 40);
    $notas = mb_substr(trim((string)($data['notas'] ?? '')), 0, 1000);
    $itemsRaw = $data['items'] ?? [];
    $metodoEnvio = strtolower(trim((string)($data['metodo_envio'] ?? '')));

    if (is_string($itemsRaw)) {
        $itemsRaw = json_decode($itemsRaw, true);
    }

    $errores = [];
    if ($nombre === '') $errores[] = 'El nombre es obligatorio.';
    if ($telefono === '' || strlen(preg_replace('/\D/', '', $telefono)) < 7) {
        $errores[] = 'Escribe un teléfono o WhatsApp válido.';
    }
    if (!is_array($itemsRaw) || !$itemsRaw) $errores[] = 'Agrega al menos un producto.';
    if (!in_array($metodoEnvio, ['', 'whatsapp', 'sms'], true)) {
        $errores[] = 'Selecciona WhatsApp o SMS.';
    }

    if ($errores) {
        return ['ok' => false, 'error' => implode(' ', $errores), 'code' => 422];
    }

    $cantidades = [];
    foreach ($itemsRaw as $item) {
        if (!is_array($item)) {
            return ['ok' => false, 'error' => 'Los productos del carrito no son válidos.', 'code' => 422];
        }
        $id = (int)($item['id'] ?? 0);
        $cantidad = (int)($item['cantidad'] ?? 0);
        if ($id <= 0 || $cantidad < 1 || $cantidad > 99) {
            return ['ok' => false, 'error' => 'Revisa las cantidades del carrito.', 'code' => 422];
        }
        $cantidades[$id] = ($cantidades[$id] ?? 0) + $cantidad;
        if ($cantidades[$id] > 99) {
            return ['ok' => false, 'error' => 'La cantidad máxima por producto es 99.', 'code' => 422];
        }
    }

    try {
        $pdo = getDB();
        $pdo->beginTransaction();

        $ids = array_keys($cantidades);
        $placeholders = [];
        $params = [];
        foreach ($ids as $index => $id) {
            $key = ':id' . $index;
            $placeholders[] = $key;
            $params[$key] = $id;
        }

        $stmt = $pdo->prepare('SELECT id,nombre,descripcion,precio,imagen_url,agotado
            FROM productos_tienda WHERE id IN (' . implode(',', $placeholders) . ') FOR UPDATE');
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        $porId = [];
        foreach ($rows as $row) $porId[(int)$row['id']] = $row;

        $detalle = [];
        $total = 0.0;
        foreach ($cantidades as $id => $cantidad) {
            if (!isset($porId[$id])) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Uno de los productos ya no está disponible.', 'code' => 409];
            }
            if ((int)$porId[$id]['agotado'] === 1) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => $porId[$id]['nombre'] . ' está agotado.', 'code' => 409];
            }

            $precio = (float)$porId[$id]['precio'];
            $subtotal = round($precio * $cantidad, 2);
            $total += $subtotal;
            $detalle[] = [
                'id' => (int)$id,
                'nombre' => $porId[$id]['nombre'],
                'descripcion' => $porId[$id]['descripcion'],
                'precio' => $precio,
                'cantidad' => $cantidad,
                'subtotal' => $subtotal,
                'imagen_url' => $porId[$id]['imagen_url'],
            ];
        }
        $total = round($total, 2);

        $folio = '';
        for ($intento = 0; $intento < 10; $intento++) {
            $candidato = '#ORD-' . date('Y') . '-' . random_int(1000, 9999);
            $check = $pdo->prepare('SELECT COUNT(*) FROM pedidos_tienda WHERE folio = :folio');
            $check->execute([':folio' => $candidato]);
            if ((int)$check->fetchColumn() === 0) {
                $folio = $candidato;
                break;
            }
        }
        if ($folio === '') {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'No se pudo generar el folio. Intenta de nuevo.', 'code' => 500];
        }

        $insert = $pdo->prepare('INSERT INTO pedidos_tienda
            (folio,nombre,telefono,notas,detalle,subtotal,total,envio_metodo,envio_estado,envio_token)
            VALUES(:folio,:nombre,:telefono,:notas,:detalle,:subtotal,:total,:metodo,:estado,:token)');
        $insert->execute([
            ':folio' => $folio,
            ':nombre' => $nombre,
            ':telefono' => $telefono,
            ':notas' => $notas !== '' ? $notas : null,
            ':detalle' => json_encode($detalle, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ':subtotal' => $total,
            ':total' => $total,
            ':metodo' => $metodoEnvio !== '' ? $metodoEnvio : null,
            ':estado' => 'pendiente',
            ':token' => bin2hex(random_bytes(16)),
        ]);

        $orderId = (int)$pdo->lastInsertId();
        $select = $pdo->prepare('SELECT id,folio,nombre,telefono,notas,detalle,subtotal,total,
            envio_metodo,envio_estado,envio_mensaje,envio_token,envio_en,creado_en
            FROM pedidos_tienda WHERE id = :id');
        $select->execute([':id' => $orderId]);
        $pedido = $select->fetch();
        $pedido['detalle'] = json_decode($pedido['detalle'], true);
        $pedido['subtotal'] = (float)$pedido['subtotal'];
        $pedido['total'] = (float)$pedido['total'];

        $pdo->commit();
        return ['ok' => true, 'pedido' => $pedido];
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Error creando pedido tienda: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'No se pudo guardar el pedido. Intenta de nuevo.', 'code' => 500];
    }
}

function cargarPedidoParaEnvio(array $data): ?array
{
    $id = (int)($data['pedido_id'] ?? 0);
    $token = trim((string)($data['envio_token'] ?? ''));
    if ($id <= 0 || $token === '') return null;

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT id,folio,nombre,telefono,notas,detalle,subtotal,total,
            envio_metodo,envio_estado,envio_mensaje,envio_token,envio_en,creado_en
            FROM pedidos_tienda WHERE id = :id AND activo = 1');
        $stmt->execute([':id' => $id]);
        $pedido = $stmt->fetch();
        if (!$pedido || !hash_equals((string)$pedido['envio_token'], $token)) return null;

        $pedido['detalle'] = json_decode($pedido['detalle'], true);
        $pedido['subtotal'] = (float)$pedido['subtotal'];
        $pedido['total'] = (float)$pedido['total'];
        return $pedido;
    } catch (Throwable $e) {
        error_log('Error cargando pedido para envío: ' . $e->getMessage());
        return null;
    }
}

function guardarEstadoEnvio(int $pedidoId, string $metodo, bool $correcto, string $mensaje): void
{
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('UPDATE pedidos_tienda
            SET envio_metodo = :metodo,
                envio_estado = :estado,
                envio_mensaje = :mensaje,
                envio_en = CURRENT_TIMESTAMP
            WHERE id = :id');
        $stmt->execute([
            ':metodo' => $metodo,
            ':estado' => $correcto ? 'enviado' : 'pendiente',
            ':mensaje' => mb_substr($mensaje, 0, 500),
            ':id' => $pedidoId,
        ]);
    } catch (Throwable $e) {
        error_log('Error guardando estado de envío: ' . $e->getMessage());
    }
}
