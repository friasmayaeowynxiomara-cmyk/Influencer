<?php
/**
 * api/setup_db.php
 * Ejecutar UNA SOLA VEZ: http://localhost/paginaa2/api/setup_db.php
 * Crea todas las tablas e inserta datos de ejemplo.
 * ¡Eliminar o restringir acceso antes de producción!
 */
declare(strict_types=1);
header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/../config/db.php';

$pasos = $errores = [];
function paso(string $desc, callable $fn): void
{
    global $pasos, $errores;
    try { $fn(); $pasos[] = "✦ $desc"; }
    catch (Throwable $e) { $errores[] = "✦ Error: $desc — " . $e->getMessage(); }
}

try { $pdo = getDB(); }
catch (PDOException $e) {
    die('<pre style="color:red">✦ Conexión fallida: '.htmlspecialchars($e->getMessage()).'</pre>');
}

/* ══════════════ TABLAS ══════════════ */

paso('Crear perfil_config', function() use($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS perfil_config (
        id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nombre           VARCHAR(120)  NOT NULL DEFAULT 'Your Name',
        handle           VARCHAR(80)   NOT NULL DEFAULT '@yourhandle',
        subtitulo        VARCHAR(160)  DEFAULT '',
        ubicacion        VARCHAR(120)  DEFAULT '',
        bio              TEXT,
        fav_quote        VARCHAR(300)  DEFAULT '✦ dreams come true ♡ ✦',
        foto_url         VARCHAR(300),
        foto_caption     VARCHAR(120)  DEFAULT '✦ main character ✦',
        stat_posts       VARCHAR(20)   DEFAULT '0',
        stat_seguidores  VARCHAR(20)   DEFAULT '0',
        stat_siguiendo   VARCHAR(20)   DEFAULT '0',
        cancion_titulo   VARCHAR(120)  DEFAULT 'my playlist',
        cancion_artista  VARCHAR(120)  DEFAULT '— aesthetic vibes —',
        tags             VARCHAR(500)  COMMENT 'CSV separado por comas',
        correo_destino   VARCHAR(255)  DEFAULT '',
        smtp_usuario     VARCHAR(255)  DEFAULT '',
        smtp_password    VARCHAR(255)  DEFAULT '',
        telefono_whatsapp VARCHAR(40)  DEFAULT '',
        proveedor_mensajeria VARCHAR(20) DEFAULT 'ninguno',
        webhook_url      VARCHAR(500)  DEFAULT '',
        api_key          VARCHAR(255)  DEFAULT '',
        api_secret       VARCHAR(255)  DEFAULT '',
        remitente        VARCHAR(120)  DEFAULT '',
        mensajeria_proveedor VARCHAR(20) DEFAULT 'ninguno',
        mensajeria_webhook_url VARCHAR(500) DEFAULT '',
        mensajeria_api_key VARCHAR(255) DEFAULT '',
        mensajeria_api_secret VARCHAR(255) DEFAULT '',
        mensajeria_remitente VARCHAR(120) DEFAULT '',
        tv_canal_tipo    VARCHAR(20)   DEFAULT 'video',
        tv_canal_media   VARCHAR(500)  DEFAULT 'imagenes random/gato television.mp4',
        actualizado_en   TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
});

paso('Ampliar perfil_config', function() use($pdo) {
    $columnas = [
        "correo_destino VARCHAR(255) DEFAULT ''",
        "smtp_usuario VARCHAR(255) DEFAULT ''",
        "smtp_password VARCHAR(255) DEFAULT ''",
        "telefono_whatsapp VARCHAR(40) DEFAULT ''",
        "proveedor_mensajeria VARCHAR(20) DEFAULT 'ninguno'",
        "webhook_url VARCHAR(500) DEFAULT ''",
        "api_key VARCHAR(255) DEFAULT ''",
        "api_secret VARCHAR(255) DEFAULT ''",
        "remitente VARCHAR(120) DEFAULT ''",
        "mensajeria_proveedor VARCHAR(20) DEFAULT 'ninguno'",
        "mensajeria_webhook_url VARCHAR(500) DEFAULT ''",
        "mensajeria_api_key VARCHAR(255) DEFAULT ''",
        "mensajeria_api_secret VARCHAR(255) DEFAULT ''",
        "mensajeria_remitente VARCHAR(120) DEFAULT ''",
        "tv_canal_tipo VARCHAR(20) DEFAULT 'video'",
        "tv_canal_media VARCHAR(500) DEFAULT 'imagenes random/gato television.mp4'",
    ];
    foreach ($columnas as $definicion) {
        $pdo->exec('ALTER TABLE perfil_config ADD COLUMN IF NOT EXISTS ' . $definicion);
    }
});

paso('Crear categorias_proyecto', function() use($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS categorias_proyecto (
        id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        slug   VARCHAR(40)  NOT NULL UNIQUE,
        nombre VARCHAR(80)  NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
});

paso('Crear proyectos', function() use($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS proyectos (
        id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        titulo       VARCHAR(150)  NOT NULL,
        descripcion  TEXT,
        media_url    VARCHAR(300)  NOT NULL,
        tipo_media   ENUM('imagen','video') NOT NULL DEFAULT 'imagen',
        portada_url  VARCHAR(300),
        plataforma   VARCHAR(40) DEFAULT '',
        url_externa  VARCHAR(500) DEFAULT '',
        categoria_id INT UNSIGNED,
        orden        SMALLINT UNSIGNED DEFAULT 0,
        activo       TINYINT(1)        DEFAULT 1,
        creado_en    TIMESTAMP         DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (categoria_id) REFERENCES categorias_proyecto(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
});

paso('Ampliar proyectos', function() use($pdo) {
    $columnas = [
        'plataforma VARCHAR(40) DEFAULT \'\'',
        'url_externa VARCHAR(500) DEFAULT \'\'',
    ];
    foreach ($columnas as $definicion) {
        $pdo->exec('ALTER TABLE proyectos ADD COLUMN IF NOT EXISTS ' . $definicion);
    }
});

paso('Migrar configuración de mensajería', function() use($pdo) {
    $pdo->exec("UPDATE perfil_config SET
        proveedor_mensajeria = CASE WHEN proveedor_mensajeria = '' OR proveedor_mensajeria = 'ninguno' THEN mensajeria_proveedor ELSE proveedor_mensajeria END,
        webhook_url = CASE WHEN webhook_url = '' THEN mensajeria_webhook_url ELSE webhook_url END,
        api_key = CASE WHEN api_key = '' THEN mensajeria_api_key ELSE api_key END,
        api_secret = CASE WHEN api_secret = '' THEN mensajeria_api_secret ELSE api_secret END,
        remitente = CASE WHEN remitente = '' THEN mensajeria_remitente ELSE remitente END");
});

paso('Asegurar carpeta de subidas', function() {
    $dir = __DIR__ . '/../uploads/';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new RuntimeException('No se pudo crear uploads/.');
    }
});

paso('Crear redes_sociales', function() use($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS redes_sociales (
        id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nombre      VARCHAR(80)  NOT NULL,
        handle      VARCHAR(120) NOT NULL,
        url         VARCHAR(300) NOT NULL,
        icono_emoji VARCHAR(10)  DEFAULT '✦',
        data_red    VARCHAR(10),
        orden       SMALLINT UNSIGNED DEFAULT 0,
        activo      TINYINT(1)        DEFAULT 1
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
});

paso('Crear lugares_mapa', function() use($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS lugares_mapa (
        id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nombre       VARCHAR(150)  NOT NULL,
        latitud      DECIMAL(10,7) NOT NULL,
        longitud     DECIMAL(10,7) NOT NULL,
        foto_url     VARCHAR(300),
        resena       TEXT,
        fecha_visita DATE,
        activo       TINYINT(1) DEFAULT 1
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
});

paso('Crear colaboraciones', function() use($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS colaboraciones (
        id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nombre    VARCHAR(255) NOT NULL,
        correo    VARCHAR(255) NOT NULL,
        marca     VARCHAR(255),
        mensaje   TEXT         NOT NULL,
        creado_en DATETIME     NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
});

paso('Crear productos_tienda', function() use($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS productos_tienda (
        id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nombre           VARCHAR(120) NOT NULL,
        subtitulo        VARCHAR(160) DEFAULT NULL,
        descripcion      TEXT,
        etiqueta_badge   VARCHAR(40)  DEFAULT 'EXCLUSIVE!',
        precio           DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        imagen_url       VARCHAR(255) NOT NULL DEFAULT '',
        agotado          TINYINT(1)   NOT NULL DEFAULT 0,
        orden            INT          NOT NULL DEFAULT 0,
        creado_en        TIMESTAMP    NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
});

paso('Ampliar productos_tienda', function() use($pdo) {
    $pdo->exec('ALTER TABLE productos_tienda ADD COLUMN IF NOT EXISTS descripcion TEXT NULL AFTER subtitulo');
});

paso('Crear pedidos_tienda', function() use($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS pedidos_tienda (
        id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        folio       VARCHAR(20)   NOT NULL UNIQUE,
        nombre      VARCHAR(120)  NOT NULL,
        telefono    VARCHAR(40)   NOT NULL,
        notas       TEXT,
        detalle     LONGTEXT      NOT NULL COMMENT 'JSON de productos, cantidades y subtotales',
        subtotal    DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        total       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        envio_metodo VARCHAR(20) DEFAULT NULL,
        envio_estado VARCHAR(30) DEFAULT 'pendiente',
        envio_mensaje VARCHAR(500) DEFAULT NULL,
        envio_token CHAR(32) DEFAULT NULL,
        envio_en TIMESTAMP NULL DEFAULT NULL,
        activo      TINYINT(1)    DEFAULT 1,
        creado_en   TIMESTAMP     NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
});

paso('Ampliar pedidos_tienda', function() use($pdo) {
    $columnas = [
        "envio_metodo VARCHAR(20) DEFAULT NULL",
        "envio_estado VARCHAR(30) DEFAULT 'pendiente'",
        "envio_mensaje VARCHAR(500) DEFAULT NULL",
        "envio_token CHAR(32) DEFAULT NULL",
        "envio_en TIMESTAMP NULL DEFAULT NULL",
    ];
    foreach ($columnas as $definicion) {
        $pdo->exec('ALTER TABLE pedidos_tienda ADD COLUMN IF NOT EXISTS ' . $definicion);
    }
});

paso('Crear usuarios_admin', function() use($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS usuarios_admin (
        id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        usuario       VARCHAR(60)  NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        nombre        VARCHAR(120),
        creado_en     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
});

/* ══════════════ DATOS DE EJEMPLO ══════════════ */

paso('Insertar perfil de ejemplo', function() use($pdo) {
    if ((int)$pdo->query('SELECT COUNT(*) FROM perfil_config')->fetchColumn() > 0) return;
    $pdo->prepare("INSERT INTO perfil_config
        (nombre,handle,subtitulo,ubicacion,bio,fav_quote,foto_caption,
         stat_posts,stat_seguidores,stat_siguiendo,cancion_titulo,cancion_artista,tags)
        VALUES('Tu Nombre','@tuhandle','Content creator','Ciudad, País',
               'Hola! Soy creadora de contenido.\nAmante del aesthetic, la moda y los momentos bonitos.\nBienvenida a mi mundo digital.',
               '✦ dreams come true ♡ ✦',
               '✦ main character ✦','128','42K','891',
               'my playlist','— aesthetic vibes —',
               'Lifestyle,Photography,Fashion,Beauty')")->execute();
});

paso('Insertar categorías', function() use($pdo) {
    if ((int)$pdo->query('SELECT COUNT(*) FROM categorias_proyecto')->fetchColumn() > 0) return;
    $pdo->exec("INSERT INTO categorias_proyecto (slug,nombre) VALUES
        ('video','Videos'),('foto','Fotografías'),('ilus','Ilustraciones')");
});

paso('Insertar proyectos de ejemplo', function() use($pdo) {
    if ((int)$pdo->query('SELECT COUNT(*) FROM proyectos')->fetchColumn() > 0) return;
    $cats = $pdo->query("SELECT slug,id FROM categorias_proyecto")->fetchAll(PDO::FETCH_KEY_PAIR);
    $stmt = $pdo->prepare("INSERT INTO proyectos
        (titulo,descripcion,media_url,tipo_media,portada_url,categoria_id,orden)
        VALUES(:t,:d,:m,:ti,:p,:c,:o)");
    $data = [
        ['Vlog Paris','Un día en las calles de París, luces, cafés y mucho aesthetic.',
         'imagenes random/img1.jpg','imagen','imagenes random/img1.jpg','video',1],
        ['Golden Hour','Sesión fotográfica al atardecer, tonos dorados y sombras suaves.',
         'imagenes random/img2.jpg','imagen','imagenes random/img2.jpg','foto',2],
        ['Dreamy Girl','Ilustración digital de personaje kawaii en paleta pastel.',
         'imagenes random/img3.jpg','imagen','imagenes random/img3.jpg','ilus',3],
        ['Café Mood','Mañana lenta, luz suave y el mejor café de la ciudad.',
         'imagenes random/img4.jpg','imagen','imagenes random/img4.jpg','foto',4],
        ['GRWM Noche','Get Ready With Me para una noche especial.',
         'imagenes random/img5.jpg','imagen','imagenes random/img5.jpg','video',5],
        ['Sticker Pack','Set de stickers kawaii para stories y mensajes.',
         'imagenes random/img6.jpg','imagen','imagenes random/img6.jpg','ilus',6],
    ];
    foreach ($data as [$t,$d,$m,$ti,$p,$cs,$o]) {
        $stmt->execute([':t'=>$t,':d'=>$d,':m'=>$m,':ti'=>$ti,':p'=>$p,
                        ':c'=>$cats[$cs]??null,':o'=>$o]);
    }
});

paso('Insertar redes sociales de ejemplo', function() use($pdo) {
    if ((int)$pdo->query('SELECT COUNT(*) FROM redes_sociales')->fetchColumn() > 0) return;
    $pdo->exec("INSERT INTO redes_sociales (nombre,handle,url,icono_emoji,data_red,orden) VALUES
        ('Instagram','@tuhandle','https://instagram.com/','✦','ig',1),
        ('TikTok','@tuhandle','https://tiktok.com/','✦','tt',2)");
});

paso('Insertar lugares de ejemplo', function() use($pdo) {
    if ((int)$pdo->query('SELECT COUNT(*) FROM lugares_mapa')->fetchColumn() > 0) return;
    $pdo->exec("INSERT INTO lugares_mapa (nombre,latitud,longitud,foto_url,resena,fecha_visita) VALUES
        ('París',48.8566,2.3522,'imagenes random/img1.jpg',
         'La ciudad de las luces, cafés con croissants y atardeceres en el Sena.','2024-03-15'),
        ('Madrid',40.4168,-3.7038,'imagenes random/img2.jpg',
         'Mercado de San Miguel, museos increíbles y churros con chocolate.','2024-05-20'),
        ('Barcelona',41.3851,2.1734,'imagenes random/img3.jpg',
         'Gaudí, la playa y las mejores tapas de mi vida.','2024-07-04'),
        ('Londres',51.5074,-0.1278,'imagenes random/img4.jpg',
         'Aesthetic total: Big Ben, mercados vintage y el mejor brunch.','2024-09-11')");
});

paso('Insertar productos de ejemplo', function() use($pdo) {
    if ((int)$pdo->query('SELECT COUNT(*) FROM productos_tienda')->fetchColumn() > 0) return;
    $stmt = $pdo->prepare("INSERT INTO productos_tienda
        (nombre,subtitulo,descripcion,etiqueta_badge,precio,imagen_url,agotado,orden)
        VALUES(:n,:s,:d,:b,:p,:i,:a,:o)");
    $data = [
        ['MINI TV RETRO','VINTAGE DESK DECOR','Televisor decorativo estilo retro para tu escritorio.','100% GUARANTEED',240.00,'',0,1],
        ['Y2K PHONE CHARM','PASTEL EDITION','Dije de teléfono con acabado pastel y diseño Y2K.','COMING SOON',160.00,'',0,2],
        ['SECRET ARCHIVE','PHOTOCARD & ZINE PACK','Fotografías y mini fanzine de edición limitada.','!! TOP SECRET !!',170.00,'',0,3],
        ['PLUSHIE BUNNY','SOFT BESTIE KEYCHAIN','Llavero de conejo suave para llevar contigo.','HEARTWARMING',180.00,'',0,4],
        ['SPRING MIX CD','CUSTOM PLAYLIST + STICKERS','Selección musical primaveral con stickers exclusivos.','FRESH!',230.00,'',0,5],
        ['DIRECTOR CLAPPER','LIMITED CREATOR MERCH','Claqueta de director para fans de la creación.','★ HOT ★',270.00,'',0,6],
    ];
    foreach ($data as [$n,$s,$d,$b,$p,$i,$a,$o]) {
        $stmt->execute([':n'=>$n,':s'=>$s,':d'=>$d,':b'=>$b,':p'=>$p,':i'=>$i,':a'=>$a,':o'=>$o]);
    }
});

paso('Insertar usuario admin (usuario:admin | pass:admin123)', function() use($pdo) {
    if ((int)$pdo->query('SELECT COUNT(*) FROM usuarios_admin')->fetchColumn() > 0) return;
    $hash = password_hash('admin123', PASSWORD_BCRYPT);
    $pdo->prepare("INSERT INTO usuarios_admin (usuario,password_hash,nombre)
                   VALUES ('admin',:h,'Administrador')")->execute([':h'=>$hash]);
});

?><!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"><title>Setup DB ✦</title>
  <style>
    body{font-family:'Segoe UI',sans-serif;background:#fff0f5;color:#5a2a4a;padding:32px}
    h1{color:#ff85aa;margin-bottom:20px}
    li{margin:5px 0;font-size:14px}
    .ok{color:#228833}.err{color:#cc2244}
    .warn{background:#fff3cd;border:1px solid #ffc107;padding:12px 16px;border-radius:6px;margin-top:20px}
    a{color:#ff85aa;font-weight:700}
  </style>
</head>
<body>
  <h1>✦ Setup portafolio_influencer</h1>
  <ul>
    <?php foreach($pasos   as $p) echo "<li class='ok'>$p</li>"; ?>
    <?php foreach($errores as $e) echo "<li class='err'>$e</li>"; ?>
  </ul>
  <?php if(empty($errores)): ?>
    <p class="ok" style="font-size:16px;margin-top:16px">
      ✦ Base de datos lista.<br><br>
      → <a href="../index.php">Abrir el portfolio</a><br>
      → <a href="../login.php">Ir al panel admin</a>
        (usuario: <strong>admin</strong> / contraseña: <strong>admin123</strong>)
    </p>
  <?php endif; ?>
  <div class="warn">
    ✦ <strong>Elimina o protege este archivo</strong> antes de subir a producción.
  </div>
</body>
</html>
