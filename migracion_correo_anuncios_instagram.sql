-- Migración segura para portafolio_influencer
-- Acceso administrador, correo electrónico, envíos, anuncios e Instagram.

USE portafolio_influencer;

CREATE TABLE IF NOT EXISTS usuarios_admin (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(60) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    nombre VARCHAR(120) DEFAULT 'Admin',
    creado_en TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE perfil_config ADD COLUMN IF NOT EXISTS instagram_url VARCHAR(500) DEFAULT '' AFTER stat_siguiendo;
ALTER TABLE perfil_config ADD COLUMN IF NOT EXISTS ig_posts VARCHAR(20) DEFAULT '0' AFTER instagram_url;
ALTER TABLE perfil_config ADD COLUMN IF NOT EXISTS ig_seguidores VARCHAR(20) DEFAULT '0' AFTER ig_posts;
ALTER TABLE perfil_config ADD COLUMN IF NOT EXISTS ig_siguiendo VARCHAR(20) DEFAULT '0' AFTER ig_seguidores;
ALTER TABLE perfil_config ADD COLUMN IF NOT EXISTS ig_actualizado_en DATETIME NULL DEFAULT NULL AFTER ig_siguiendo;

UPDATE perfil_config SET
    ig_posts = CASE WHEN ig_posts = '0' AND stat_posts NOT IN ('','0') THEN stat_posts ELSE ig_posts END,
    ig_seguidores = CASE WHEN ig_seguidores = '0' AND stat_seguidores NOT IN ('','0') THEN stat_seguidores ELSE ig_seguidores END,
    ig_siguiendo = CASE WHEN ig_siguiendo = '0' AND stat_siguiendo NOT IN ('','0') THEN stat_siguiendo ELSE ig_siguiendo END;

ALTER TABLE perfil_config DROP COLUMN IF EXISTS telefono_whatsapp;
ALTER TABLE perfil_config DROP COLUMN IF EXISTS proveedor_mensajeria;
ALTER TABLE perfil_config DROP COLUMN IF EXISTS webhook_url;
ALTER TABLE perfil_config DROP COLUMN IF EXISTS api_key;
ALTER TABLE perfil_config DROP COLUMN IF EXISTS api_secret;
ALTER TABLE perfil_config DROP COLUMN IF EXISTS remitente;
ALTER TABLE perfil_config DROP COLUMN IF EXISTS mensajeria_proveedor;
ALTER TABLE perfil_config DROP COLUMN IF EXISTS mensajeria_webhook_url;
ALTER TABLE perfil_config DROP COLUMN IF EXISTS mensajeria_api_key;
ALTER TABLE perfil_config DROP COLUMN IF EXISTS mensajeria_api_secret;
ALTER TABLE perfil_config DROP COLUMN IF EXISTS mensajeria_remitente;

SET @existe_redes_sociales = (
    SELECT COUNT(*) FROM information_schema.tables
    WHERE table_schema = DATABASE() AND table_name = 'redes_sociales'
);
SET @vincular_instagram = IF(
    @existe_redes_sociales > 0,
    "UPDATE perfil_config p
        LEFT JOIN redes_sociales r ON r.nombre = 'Instagram' AND r.activo = 1
        SET p.instagram_url = r.url
        WHERE (p.instagram_url IS NULL OR p.instagram_url = '') AND r.url IS NOT NULL",
    'SELECT 1'
);
PREPARE stmt_vincular_instagram FROM @vincular_instagram;
EXECUTE stmt_vincular_instagram;
DEALLOCATE PREPARE stmt_vincular_instagram;

CREATE TABLE IF NOT EXISTS pedidos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    folio VARCHAR(20) NOT NULL UNIQUE,
    nombre VARCHAR(120) NOT NULL,
    email VARCHAR(255) NOT NULL,
    direccion_envio VARCHAR(1000) NOT NULL DEFAULT '',
    especificaciones TEXT NULL DEFAULT NULL,
    detalle LONGTEXT NOT NULL COMMENT 'JSON de productos, cantidades y subtotales',
    subtotal DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    correo_estado VARCHAR(30) DEFAULT 'pendiente',
    correo_mensaje VARCHAR(500) DEFAULT NULL,
    correo_token CHAR(32) DEFAULT NULL,
    correo_en TIMESTAMP NULL DEFAULT NULL,
    activo TINYINT(1) DEFAULT 1,
    creado_en TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_pedidos_activo_fecha (activo, creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE pedidos ADD COLUMN IF NOT EXISTS direccion_envio VARCHAR(1000) NOT NULL DEFAULT '' AFTER email;
ALTER TABLE pedidos ADD COLUMN IF NOT EXISTS especificaciones TEXT NULL DEFAULT NULL AFTER direccion_envio;

SET @existe_pedidos_tienda = (
    SELECT COUNT(*) FROM information_schema.tables
    WHERE table_schema = DATABASE() AND table_name = 'pedidos_tienda'
);
SET @migrar_pedidos = IF(
    @existe_pedidos_tienda > 0,
    "INSERT IGNORE INTO pedidos
        (folio,nombre,email,detalle,subtotal,total,correo_estado,correo_mensaje,correo_token,correo_en,activo,creado_en)
     SELECT folio,nombre,'',detalle,subtotal,total,
        CASE WHEN envio_estado = 'enviado' THEN 'enviado' ELSE 'pendiente' END,
        envio_mensaje,envio_token,envio_en,activo,creado_en
     FROM pedidos_tienda",
    'SELECT 1'
);
PREPARE stmt_migrar_pedidos FROM @migrar_pedidos;
EXECUTE stmt_migrar_pedidos;
DEALLOCATE PREPARE stmt_migrar_pedidos;

UPDATE pedidos
SET correo_mensaje = 'El pedido quedó guardado; el correo automático está pendiente de configuración.'
WHERE correo_estado = 'pendiente'
  AND LOWER(COALESCE(correo_mensaje, '')) REGEXP 'webhook|whatsapp|sms|twilio|ultramsg';

CREATE TABLE IF NOT EXISTS anuncios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    categoria VARCHAR(40) NOT NULL,
    titulo VARCHAR(150) NOT NULL,
    contenido TEXT NOT NULL,
    fecha_publicacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    KEY idx_anuncios_activo_fecha (activo, fecha_publicacion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE anuncios SET categoria='Mensaje' WHERE categoria='Mensaje/Aviso';
