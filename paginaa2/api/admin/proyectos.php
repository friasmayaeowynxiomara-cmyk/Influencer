<?php
/**
 * api/admin/proyectos.php
 * GET             → lista proyectos
 * POST            → crea proyecto
 * POST _method=PUT    → edita
 * POST _method=DELETE → elimina el registro y sus archivos locales
 */
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/upload.php';

sessionStart();
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'No autorizado']);
    exit;
}

function respuesta(int $codigo, array $datos): void
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function plataformaDesdeUrl(string $url): string
{
    $host = strtolower((string)parse_url($url, PHP_URL_HOST));
    return match (true) {
        str_contains($host, 'youtube.com'), str_contains($host, 'youtu.be') => 'youtube',
        str_contains($host, 'instagram.com') => 'instagram',
        str_contains($host, 'tiktok.com') => 'tiktok',
        str_contains($host, 'pinterest.') => 'pinterest',
        default => 'web',
    };
}

function youtubeId(string $url): ?string
{
    $partes = parse_url($url);
    if ($partes === false) {
        return null;
    }
    $host = strtolower((string)($partes['host'] ?? ''));
    $ruta = (string)($partes['path'] ?? '');
    $id = '';
    if (str_contains($host, 'youtu.be')) {
        $id = trim(explode('/', ltrim($ruta, '/'))[0]);
    } elseif (preg_match('~^/(?:shorts|embed)/~', $ruta)) {
        $id = explode('/', ltrim($ruta, '/'))[1] ?? '';
    } else {
        parse_str((string)($partes['query'] ?? ''), $query);
        $id = (string)($query['v'] ?? '');
    }
    return preg_match('/^[a-zA-Z0-9_-]{11}$/', $id) ? $id : null;
}

function portadaValida(string $url): bool
{
    if ($url === '') {
        return true;
    }
    if (preg_match('~^https?://~i', $url)) {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
    if (preg_match('~^(?:/|\./|uploads/|imagenes/|imagenes random/)~i', $url)) {
        return !preg_match('~(?:^|/)\.\.(?:/|$)~', $url) && !preg_match('/[\x00-\x1F\x7F]/', $url);
    }
    return false;
}

function normalizarPlataforma(string $plataforma, string $url): string
{
    $plataforma = strtolower(trim($plataforma));
    $permitidas = ['local', 'youtube', 'instagram', 'tiktok', 'pinterest', 'web'];
    return in_array($plataforma, $permitidas, true) ? $plataforma : plataformaDesdeUrl($url);
}

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$override = strtoupper(trim($_POST['_method'] ?? $_GET['_method'] ?? ''));
if (in_array($override, ['PUT', 'DELETE'], true)) {
    $method = $override;
}

if ($method === 'GET') {
    $rows = $pdo->query("SELECT p.id,p.titulo,p.descripcion,p.media_url,p.tipo_media,
        p.portada_url,p.plataforma,p.url_externa,p.orden,p.activo,
        c.id AS categoria_id,c.slug AS categoria_slug,c.nombre AS categoria_nombre
        FROM proyectos p LEFT JOIN categorias_proyecto c ON c.id=p.categoria_id
        ORDER BY p.orden ASC,p.id DESC")->fetchAll();
    respuesta(200, ['ok' => true, 'data' => $rows]);
}

if ($method === 'POST' || $method === 'PUT') {
    $editando = $method === 'PUT';
    $id = (int)($_POST['id'] ?? 0);
    $titulo = mb_substr(trim((string)($_POST['titulo'] ?? '')), 0, 150);
    $descripcion = trim((string)($_POST['descripcion'] ?? ''));
    $categoriaId = (int)($_POST['categoria_id'] ?? 0);
    $orden = max(0, min(65535, (int)($_POST['orden'] ?? 0)));
    $urlExterna = mb_substr(trim((string)($_POST['url_externa'] ?? '')), 0, 500);
    $portadaTexto = mb_substr(trim((string)($_POST['portada_url'] ?? '')), 0, 500);
    $plataforma = normalizarPlataforma((string)($_POST['plataforma'] ?? ''), $urlExterna);
    $anterior = null;

    if ($titulo === '') {
        respuesta(422, ['ok' => false, 'error' => 'Título obligatorio.']);
    }
    if (!portadaValida($portadaTexto)) {
        respuesta(422, ['ok' => false, 'error' => 'La portada debe ser una URL http(s) o una ruta local válida.']);
    }

    if ($editando) {
        if ($id < 1) {
            respuesta(422, ['ok' => false, 'error' => 'ID obligatorio.']);
        }
        $stmt = $pdo->prepare('SELECT * FROM proyectos WHERE id=:id');
        $stmt->execute([':id' => $id]);
        $anterior = $stmt->fetch();
        if (!$anterior) {
            respuesta(404, ['ok' => false, 'error' => 'Proyecto no encontrado.']);
        }
        if ($plataforma === '' || $plataforma === 'web' && $urlExterna === '' && empty($_FILES['archivo']['name']) && ($anterior['url_externa'] ?? '') === '') {
            $plataforma = $anterior['plataforma'] ?: (($anterior['url_externa'] ?? '') !== '' ? plataformaDesdeUrl($anterior['url_externa']) : 'local');
        }
    } elseif ($plataforma === 'local' && $urlExterna !== '') {
        respuesta(422, ['ok' => false, 'error' => 'Para un archivo local deja vacío el enlace externo.']);
    }

    if ($urlExterna !== '' && !filter_var($urlExterna, FILTER_VALIDATE_URL)) {
        respuesta(422, ['ok' => false, 'error' => 'URL externa no válida.']);
    }
    if ($urlExterna !== '' && !in_array(parse_url($urlExterna, PHP_URL_SCHEME), ['http', 'https'], true)) {
        respuesta(422, ['ok' => false, 'error' => 'El enlace externo debe usar http o https.']);
    }

    $archivosNuevos = [];
    $huboPortada = !empty($_FILES['portada']['name']);
    $portadaConservada = $editando && !$huboPortada && $portadaTexto === (string)($anterior['portada_url'] ?? '');
    $mediaUrl = (string)($anterior['media_url'] ?? '');
    $tipoMedia = (string)($anterior['tipo_media'] ?? 'imagen');
    $portadaUrl = $portadaTexto;

    if (!empty($_FILES['archivo']['name'])) {
        $res = subirArchivo($_FILES['archivo'], UPLOAD_DIR_PROYECTOS, UPLOAD_MIME_TODOS);
        if (!$res['ok']) {
            respuesta(422, ['ok' => false, 'error' => $res['error']]);
        }
        $archivosNuevos[] = $res['url'];
        $mediaUrl = $res['url'];
        $tipoMedia = str_ends_with(strtolower($mediaUrl), '.mp4') || str_ends_with(strtolower($mediaUrl), '.webm') ? 'video' : 'imagen';
        $plataforma = 'local';
        $urlExterna = '';
        if ($portadaUrl === '' && !$huboPortada && !$portadaConservada && $tipoMedia === 'imagen') {
            $portadaUrl = $mediaUrl;
        }
    }

    if (!empty($_FILES['portada']['name'])) {
        $res = subirArchivo($_FILES['portada'], UPLOAD_DIR_PROYECTOS, UPLOAD_MIME_IMAGEN);
        if (!$res['ok']) {
            foreach ($archivosNuevos as $archivo) {
                eliminarArchivoSubido($archivo);
            }
            respuesta(422, ['ok' => false, 'error' => $res['error']]);
        }
        $archivosNuevos[] = $res['url'];
        $portadaUrl = $res['url'];
    }

    if ($plataforma === 'local') {
        if ($mediaUrl === '' || $urlExterna !== '') {
            foreach ($archivosNuevos as $archivo) {
                eliminarArchivoSubido($archivo);
            }
            respuesta(422, ['ok' => false, 'error' => 'Sube una imagen o video local.']);
        }
        if ((!$editando || !empty($_FILES['archivo']['name'])) && !$huboPortada && ($portadaConservada || $portadaTexto === '')) {
            $portadaUrl = $tipoMedia === 'imagen' ? $mediaUrl : '';
        }
    } else {
        if ($urlExterna === '') {
            foreach ($archivosNuevos as $archivo) {
                eliminarArchivoSubido($archivo);
            }
            respuesta(422, ['ok' => false, 'error' => 'Pega el enlace de la publicación externa.']);
        }
        $mediaUrl = $urlExterna;
        $tipoMedia = $plataforma === 'youtube' ? 'video' : 'imagen';
        if ($portadaUrl === '' && $plataforma === 'youtube') {
            $idYoutube = youtubeId($urlExterna);
            if ($idYoutube !== null) {
                $portadaUrl = 'https://i.ytimg.com/vi/' . $idYoutube . '/hqdefault.jpg';
            }
        }
    }

    try {
        if ($editando) {
            if ($portadaUrl === '' && !$huboPortada && ($anterior['portada_url'] ?? '') !== '') {
                $portadaUrl = (string)$anterior['portada_url'];
            }
            $stmt = $pdo->prepare('UPDATE proyectos SET titulo=:t,descripcion=:d,media_url=:m,tipo_media=:ti,
                portada_url=:p,plataforma=:pl,url_externa=:u,categoria_id=:c,orden=:o WHERE id=:id');
            $stmt->execute([
                ':t' => $titulo, ':d' => $descripcion, ':m' => $mediaUrl, ':ti' => $tipoMedia,
                ':p' => $portadaUrl, ':pl' => $plataforma, ':u' => $urlExterna,
                ':c' => $categoriaId ?: null, ':o' => $orden, ':id' => $id,
            ]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO proyectos
                (titulo,descripcion,media_url,tipo_media,portada_url,plataforma,url_externa,categoria_id,orden)
                VALUES(:t,:d,:m,:ti,:p,:pl,:u,:c,:o)');
            $stmt->execute([
                ':t' => $titulo, ':d' => $descripcion, ':m' => $mediaUrl, ':ti' => $tipoMedia,
                ':p' => $portadaUrl, ':pl' => $plataforma, ':u' => $urlExterna,
                ':c' => $categoriaId ?: null, ':o' => $orden,
            ]);
            $id = (int)$pdo->lastInsertId();
        }
    } catch (PDOException $e) {
        foreach ($archivosNuevos as $archivo) {
            eliminarArchivoSubido($archivo);
        }
        error_log('Error guardando proyecto: ' . $e->getMessage());
        respuesta(500, ['ok' => false, 'error' => 'No se pudo guardar el proyecto.']);
    }

    if ($editando) {
        $aEliminar = [];
        foreach (['media_url', 'portada_url'] as $campo) {
            $viejo = (string)($anterior[$campo] ?? '');
            if ($viejo !== '' && $viejo !== $mediaUrl && $viejo !== $portadaUrl) {
                $aEliminar[] = $viejo;
            }
        }
        foreach (array_unique($aEliminar) as $archivo) {
            eliminarArchivoSubido($archivo);
        }
    }

    respuesta(200, [
        'ok' => true,
        'id' => $id,
        'mensaje' => $editando ? 'Proyecto actualizado.' : 'Proyecto publicado.',
    ]);
}

if ($method === 'DELETE') {
    $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
    if ($id < 1) {
        respuesta(422, ['ok' => false, 'error' => 'ID requerido.']);
    }
    $stmt = $pdo->prepare('SELECT media_url,portada_url FROM proyectos WHERE id=:id');
    $stmt->execute([':id' => $id]);
    $proyecto = $stmt->fetch();
    if (!$proyecto) {
        respuesta(404, ['ok' => false, 'error' => 'Proyecto no encontrado.']);
    }
    try {
        $pdo->prepare('DELETE FROM proyectos WHERE id=:id')->execute([':id' => $id]);
    } catch (PDOException $e) {
        error_log('Error eliminando proyecto: ' . $e->getMessage());
        respuesta(500, ['ok' => false, 'error' => 'No se pudo eliminar el proyecto.']);
    }
    foreach (array_unique([(string)$proyecto['media_url'], (string)$proyecto['portada_url']]) as $archivo) {
        eliminarArchivoSubido($archivo);
    }
    respuesta(200, ['ok' => true, 'mensaje' => 'Proyecto eliminado.']);
}

respuesta(405, ['ok' => false, 'error' => 'Método no permitido']);
