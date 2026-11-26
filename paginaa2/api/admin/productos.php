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

function imagenValida(string $url): bool
{
    if ($url === '') return false;
    if (preg_match('/^https?:\/\//i', $url)) return filter_var($url, FILTER_VALIDATE_URL) !== false;
    return (bool)preg_match('/^(?:\/|uploads\/|imagenes\/|imagenes random\/)[^?#]*$/i', $url);
}

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$override = strtoupper(trim($_POST['_method'] ?? $_GET['_method'] ?? ''));
if (in_array($override, ['PUT', 'DELETE'], true)) $method = $override;

if ($method === 'GET') {
    $rows = $pdo->query('SELECT id,nombre,subtitulo,descripcion,etiqueta_badge,precio,imagen_url,agotado,orden,creado_en
        FROM productos_tienda ORDER BY orden ASC,id ASC')->fetchAll();
    foreach ($rows as &$row) {
        $row['precio'] = (float)$row['precio'];
        $row['agotado'] = (int)$row['agotado'];
    }
    unset($row);
    jsonOut(['ok' => true, 'data' => $rows]);
    exit;
}

if ($method === 'DELETE') {
    $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
    if (!$id) {
        jsonOut(['ok' => false, 'error' => 'ID requerido.'], 422);
        exit;
    }
    try {
        $stmt = $pdo->prepare('DELETE FROM productos_tienda WHERE id = :id');
        $stmt->execute([':id' => $id]);
        if ($stmt->rowCount() === 0) {
            jsonOut(['ok' => false, 'error' => 'El producto no existe.'], 404);
            exit;
        }
        jsonOut(['ok' => true, 'mensaje' => 'Producto eliminado.']);
    } catch (PDOException $e) {
        error_log('Error eliminando producto: ' . $e->getMessage());
        jsonOut(['ok' => false, 'error' => 'No se pudo eliminar el producto.'], 500);
    }
    exit;
}

if ($method === 'POST' || $override === 'PUT') {
    $id = (int)($_POST['id'] ?? 0);
    $editando = $override === 'PUT';
    $nombre = mb_substr(trim((string)($_POST['nombre'] ?? '')), 0, 120);
    $subtitulo = mb_substr(trim((string)($_POST['subtitulo'] ?? '')), 0, 160);
    $descripcion = mb_substr(trim((string)($_POST['descripcion'] ?? '')), 0, 1000);
    $precioRaw = trim((string)($_POST['precio'] ?? ''));
    $orden = max(0, (int)($_POST['orden'] ?? 0));
    $agotado = !empty($_POST['agotado']) ? 1 : 0;
    $badge = mb_substr(trim((string)($_POST['etiqueta_badge'] ?? 'EXCLUSIVE!')), 0, 40);
    $badges = ['EXCLUSIVE!', 'FRESH!', '★ HOT ★', 'HEARTWARMING', '!! TOP SECRET !!', 'COMING SOON', '100% GUARANTEED'];

    $errores = [];
    if ($editando && !$id) $errores[] = 'ID requerido.';
    if ($nombre === '') $errores[] = 'El nombre del producto es obligatorio.';
    if (!is_numeric($precioRaw) || (float)$precioRaw < 0) $errores[] = 'Escribe un precio válido.';
    if (!in_array($badge, $badges, true)) $errores[] = 'Selecciona un cintillo válido.';
    if ($errores) {
        jsonOut(['ok' => false, 'error' => implode(' ', $errores)], 422);
        exit;
    }

    try {
        $imagenUrl = '';
        if ($editando) {
            $existing = $pdo->prepare('SELECT imagen_url FROM productos_tienda WHERE id = :id');
            $existing->execute([':id' => $id]);
            $row = $existing->fetch();
            if (!$row) {
                jsonOut(['ok' => false, 'error' => 'El producto no existe.'], 404);
                exit;
            }
            $imagenUrl = (string)$row['imagen_url'];
        }

        $urlExterna = trim((string)($_POST['imagen_url'] ?? ''));
        if ($urlExterna !== '') {
            if (!imagenValida($urlExterna)) {
                jsonOut(['ok' => false, 'error' => 'La URL de imagen no es válida.'], 422);
                exit;
            }
            $imagenUrl = $urlExterna;
        }

        if (!empty($_FILES['imagen']['name'])) {
            if (($_FILES['imagen']['size'] ?? 0) > 5 * 1024 * 1024) {
                jsonOut(['ok' => false, 'error' => 'La imagen no puede superar 5 MB.'], 422);
                exit;
            }
            $upload = subirArchivo($_FILES['imagen'], UPLOAD_DIR_PRODUCTOS, UPLOAD_MIME_IMAGEN);
            if (!$upload['ok']) {
                jsonOut(['ok' => false, 'error' => $upload['error']], 422);
                exit;
            }
            $imagenUrl = $upload['url'];
        }

        if ($imagenUrl !== '' && !imagenValida($imagenUrl)) {
            jsonOut(['ok' => false, 'error' => 'La imagen actual no es válida.'], 422);
            exit;
        }

        $params = [
            ':nombre' => $nombre,
            ':subtitulo' => $subtitulo,
            ':descripcion' => $descripcion !== '' ? $descripcion : null,
            ':badge' => $badge,
            ':precio' => round((float)$precioRaw, 2),
            ':imagen' => $imagenUrl,
            ':agotado' => $agotado,
            ':orden' => $orden,
        ];

        if ($editando) {
            $params[':id'] = $id;
            $pdo->prepare('UPDATE productos_tienda SET nombre=:nombre,subtitulo=:subtitulo,descripcion=:descripcion,
                etiqueta_badge=:badge,precio=:precio,imagen_url=:imagen,agotado=:agotado,orden=:orden
                WHERE id=:id')->execute($params);
            $mensaje = 'Producto actualizado.';
        } else {
            $pdo->prepare('INSERT INTO productos_tienda
                (nombre,subtitulo,descripcion,etiqueta_badge,precio,imagen_url,agotado,orden)
                VALUES(:nombre,:subtitulo,:descripcion,:badge,:precio,:imagen,:agotado,:orden)')->execute($params);
            $id = (int)$pdo->lastInsertId();
            $mensaje = 'Producto creado.';
        }

        $stmt = $pdo->prepare('SELECT id,nombre,subtitulo,descripcion,etiqueta_badge,precio,imagen_url,agotado,orden
            FROM productos_tienda WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $producto = $stmt->fetch();
        $producto['precio'] = (float)$producto['precio'];
        $producto['agotado'] = (int)$producto['agotado'];
        jsonOut(['ok' => true, 'mensaje' => $mensaje, 'data' => $producto]);
    } catch (PDOException $e) {
        error_log('Error guardando producto: ' . $e->getMessage());
        jsonOut(['ok' => false, 'error' => 'No se pudo guardar el producto.'], 500);
    }
    exit;
}

jsonOut(['ok' => false, 'error' => 'Método no permitido.'], 405);
