<?php
/**
 * api/admin/perfil.php
 * GET  → devuelve perfil_config + redes_sociales
 * POST → actualiza perfil (acepta multipart con foto opcional)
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

/* GET */
if ($method === 'GET') {
    $perfil = $pdo->query("SELECT * FROM perfil_config LIMIT 1")->fetch();
    $redes  = $pdo->query("SELECT * FROM redes_sociales ORDER BY orden ASC")->fetchAll();
    echo json_encode(['ok'=>true,'data'=>['perfil'=>$perfil,'redes'=>$redes]],
                     JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}

/* POST */
if ($method === 'POST') {
    $campos = ['nombre','handle','subtitulo','ubicacion','bio','fav_quote','foto_caption',
               'stat_posts','stat_seguidores','stat_siguiendo','cancion_titulo','cancion_artista','tags'];
    $d = [];
    foreach ($campos as $c) $d[$c] = isset($_POST[$c]) ? trim($_POST[$c]) : null;

    // Foto opcional
    $fotoUrl = null;
    if (!empty($_FILES['foto']['name'])) {
        $res = subirArchivo($_FILES['foto'], UPLOAD_DIR_PERFIL, UPLOAD_MIME_IMAGEN);
        if (!$res['ok']) { http_response_code(422); echo json_encode(['ok'=>false,'error'=>$res['error']]); exit; }
        $fotoUrl = $res['url'];
    }

    try {
        $existe = (int)$pdo->query("SELECT COUNT(*) FROM perfil_config")->fetchColumn() > 0;
        $fotoSql = $fotoUrl ? ', foto_url=:foto_url' : '';

        if ($existe) {
            $sql = "UPDATE perfil_config SET
                nombre=:nombre, handle=:handle, subtitulo=:subtitulo, ubicacion=:ubicacion,
                bio=:bio, fav_quote=:fav_quote, foto_caption=:foto_caption,
                stat_posts=:stat_posts, stat_seguidores=:stat_seguidores,
                stat_siguiendo=:stat_siguiendo, cancion_titulo=:cancion_titulo,
                cancion_artista=:cancion_artista, tags=:tags $fotoSql
                WHERE id=(SELECT id FROM (SELECT id FROM perfil_config LIMIT 1) t)";
        } else {
            $fotoCol = $fotoUrl ? ',foto_url' : '';
            $fotoVal = $fotoUrl ? ',:foto_url' : '';
            $sql = "INSERT INTO perfil_config
                (nombre,handle,subtitulo,ubicacion,bio,fav_quote,foto_caption,
                 stat_posts,stat_seguidores,stat_siguiendo,cancion_titulo,cancion_artista,tags$fotoCol)
                VALUES(:nombre,:handle,:subtitulo,:ubicacion,:bio,:fav_quote,:foto_caption,
                       :stat_posts,:stat_seguidores,:stat_siguiendo,:cancion_titulo,:cancion_artista,:tags$fotoVal)";
        }

        $stmt = $pdo->prepare($sql);
        foreach ($campos as $c) $stmt->bindValue(":$c", $d[$c]);
        if ($fotoUrl) $stmt->bindValue(':foto_url', $fotoUrl);
        $stmt->execute();

        // Actualizar redes si se enviaron
        if (!empty($_POST['redes'])) {
            $redes = json_decode($_POST['redes'], true);
            if (is_array($redes)) {
                $stmtR = $pdo->prepare(
                    "UPDATE redes_sociales SET nombre=:n,handle=:h,url=:u WHERE id=:id");
                foreach ($redes as $r) {
                    if (empty($r['id'])) continue;
                    $stmtR->execute([
                        ':id'=>(int)$r['id'],
                        ':n' =>mb_substr(trim($r['nombre']??''),0,80),
                        ':h' =>mb_substr(trim($r['handle'] ??''),0,120),
                        ':u' =>mb_substr(trim($r['url']    ??''),0,300),
                    ]);
                }
            }
        }

        echo json_encode(['ok'=>true,'mensaje'=>'Perfil actualizado.','foto_url'=>$fotoUrl],
                         JSON_UNESCAPED_UNICODE);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
    }
    exit;
}

http_response_code(405);
echo json_encode(['ok'=>false,'error'=>'Método no permitido']);
