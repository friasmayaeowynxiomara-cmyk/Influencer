<?php
/**
 * api/admin/lugares.php
 * GET / POST / POST _method=PUT / POST _method=DELETE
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
$over   = strtoupper(trim($_POST['_method']??$_GET['_method']??''));
if ($over==='PUT'||$over==='DELETE') $method=$over;

/* GET */
if ($method==='GET') {
    $rows=$pdo->query("SELECT id,nombre,latitud,longitud,foto_url,resena,fecha_visita,activo
        FROM lugares_mapa ORDER BY fecha_visita DESC")->fetchAll();
    foreach($rows as &$r){$r['latitud']=(float)$r['latitud'];$r['longitud']=(float)$r['longitud'];}
    echo json_encode(['ok'=>true,'data'=>$rows],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}

function camposLugar(array $post): array {
    return [
        'nombre'      => mb_substr(trim($post['nombre']??''),0,150),
        'latitud'     => (float)($post['latitud']??0),
        'longitud'    => (float)($post['longitud']??0),
        'resena'      => trim($post['resena']??''),
        'fecha'       => preg_match('/^\d{4}-\d{2}-\d{2}$/',$post['fecha_visita']??'')?$post['fecha_visita']:null,
    ];
}

/* POST — crear */
if ($method==='POST') {
    $c=camposLugar($_POST);
    if ($c['nombre']===''){http_response_code(422);echo json_encode(['ok'=>false,'error'=>'Nombre obligatorio.']);exit;}
    $fotoUrl=null;
    if (!empty($_FILES['foto']['name'])){
        $res=subirArchivo($_FILES['foto'],UPLOAD_DIR_LUGARES,UPLOAD_MIME_IMAGEN);
        if (!$res['ok']){http_response_code(422);echo json_encode(['ok'=>false,'error'=>$res['error']]);exit;}
        $fotoUrl=$res['url'];
    }
    try {
        $pdo->prepare("INSERT INTO lugares_mapa (nombre,latitud,longitud,foto_url,resena,fecha_visita)
            VALUES(:n,:lat,:lng,:foto,:r,:f)")
            ->execute([':n'=>$c['nombre'],':lat'=>$c['latitud'],':lng'=>$c['longitud'],
                       ':foto'=>$fotoUrl,':r'=>$c['resena'],':f'=>$c['fecha']]);
        echo json_encode(['ok'=>true,'id'=>$pdo->lastInsertId(),'mensaje'=>'Lugar agregado.'],JSON_UNESCAPED_UNICODE);
    } catch(PDOException $e){http_response_code(500);echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);}
    exit;
}

/* PUT — editar */
if ($method==='PUT') {
    $id=(int)($_POST['id']??$_GET['id']??0);
    $c=camposLugar($_POST);
    if (!$id||$c['nombre']===''){http_response_code(422);echo json_encode(['ok'=>false,'error'=>'ID y nombre obligatorios.']);exit;}
    $extraSet='';$extraParams=[];
    if (!empty($_FILES['foto']['name'])){
        $res=subirArchivo($_FILES['foto'],UPLOAD_DIR_LUGARES,UPLOAD_MIME_IMAGEN);
        if ($res['ok']){$extraSet=',foto_url=:foto';$extraParams[':foto']=$res['url'];}
    }
    try {
        $pdo->prepare("UPDATE lugares_mapa SET nombre=:n,latitud=:lat,longitud=:lng,
            resena=:r,fecha_visita=:f $extraSet WHERE id=:id")
            ->execute(array_merge([':n'=>$c['nombre'],':lat'=>$c['latitud'],':lng'=>$c['longitud'],
                                   ':r'=>$c['resena'],':f'=>$c['fecha'],':id'=>$id],$extraParams));
        echo json_encode(['ok'=>true,'mensaje'=>'Lugar actualizado.'],JSON_UNESCAPED_UNICODE);
    } catch(PDOException $e){http_response_code(500);echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);}
    exit;
}

/* DELETE */
if ($method==='DELETE') {
    $id=(int)($_POST['id']??$_GET['id']??0);
    if (!$id){http_response_code(422);echo json_encode(['ok'=>false,'error'=>'ID requerido']);exit;}
    try {
        $pdo->prepare("UPDATE lugares_mapa SET activo=0 WHERE id=:id")->execute([':id'=>$id]);
        echo json_encode(['ok'=>true,'mensaje'=>'Lugar eliminado.']);
    } catch(PDOException $e){http_response_code(500);echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);}
    exit;
}

http_response_code(405);echo json_encode(['ok'=>false,'error'=>'Método no permitido']);
