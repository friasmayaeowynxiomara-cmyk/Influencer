<?php
/**
 * api/get_data.php
 * GET  api/get_data.php           → devuelve perfil, proyectos, redes, lugares
 * GET  api/get_data.php?solo=xxx  → devuelve solo esa sección
 */
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok'=>false,'error'=>'Método no permitido']);
    exit;
}

require_once __DIR__ . '/../config/db.php';

$VALIDAS = ['perfil','proyectos','redes','lugares','productos'];
$solo    = isset($_GET['solo']) ? trim($_GET['solo']) : null;

if ($solo !== null && !in_array($solo, $VALIDAS, true)) {
    http_response_code(400);
    echo json_encode(['ok'=>false,'error'=>'Sección no válida']);
    exit;
}

try {
    $pdo  = getDB();
    $data = [];

    /* ── PERFIL ── */
    if ($solo === null || $solo === 'perfil') {
        $stmt = $pdo->prepare('SELECT
            nombre, handle, subtitulo, ubicacion, bio, fav_quote,
            foto_url, foto_caption,
            stat_posts, stat_seguidores, stat_siguiendo,
            cancion_titulo, cancion_artista, tags,
            telefono_whatsapp, tv_canal_tipo, tv_canal_media
            FROM perfil_config LIMIT 1');
        $stmt->execute();
        $row = $stmt->fetch();
        if ($row) {
            $row['tags'] = $row['tags']
                ? array_map('trim', explode(',', $row['tags']))
                : [];
        }
        $data['perfil'] = $row ?: null;
    }

    /* ── PROYECTOS ── */
    if ($solo === null || $solo === 'proyectos') {
        $stmt = $pdo->prepare('SELECT
            p.id, p.titulo, p.descripcion, p.media_url, p.tipo_media,
            p.portada_url, p.plataforma, p.url_externa, p.orden,
            c.slug AS categoria_slug, c.nombre AS categoria_nombre
            FROM proyectos p
            LEFT JOIN categorias_proyecto c ON c.id = p.categoria_id
            WHERE p.activo = 1
            ORDER BY p.orden ASC, p.id DESC');
        $stmt->execute();
        $data['proyectos'] = $stmt->fetchAll();
    }

    /* ── REDES ── */
    if ($solo === null || $solo === 'redes') {
        $stmt = $pdo->prepare('SELECT id,nombre,handle,url,data_red
            FROM redes_sociales WHERE activo=1 AND data_red IN (\'ig\',\'tt\') ORDER BY orden ASC');
        $stmt->execute();
        $data['redes'] = $stmt->fetchAll();
    }

    /* ── LUGARES ── */
    if ($solo === null || $solo === 'lugares') {
        $stmt = $pdo->prepare('SELECT id,nombre,latitud,longitud,foto_url,resena,fecha_visita
            FROM lugares_mapa WHERE activo=1 ORDER BY fecha_visita DESC');
        $stmt->execute();
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['latitud']  = (float)$r['latitud'];
            $r['longitud'] = (float)$r['longitud'];
        }
        unset($r);
        $data['lugares'] = $rows;
    }

    /* ── PRODUCTOS DE LA TIENDA ── */
    if ($solo === null || $solo === 'productos') {
        $stmt = $pdo->query('SELECT id,nombre,subtitulo,descripcion,etiqueta_badge,precio,imagen_url,agotado,orden
            FROM productos_tienda ORDER BY orden ASC,id ASC');
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row['precio'] = (float)$row['precio'];
            $row['agotado'] = (int)$row['agotado'];
        }
        unset($row);
        $data['productos'] = $rows;
    }

    echo json_encode(['ok'=>true,'data'=>$data],
                     JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>'DB error: '.$e->getMessage()]);
}
