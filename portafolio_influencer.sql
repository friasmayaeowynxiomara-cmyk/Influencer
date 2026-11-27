-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 27-11-2026 a las 13:26:38
-- Versión del servidor: 10.11.19-MariaDB
-- Versión de PHP: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `portafolio_influencer`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `anuncios`
--

CREATE TABLE `anuncios` (
  `id` int(10) UNSIGNED NOT NULL,
  `categoria` varchar(40) NOT NULL,
  `titulo` varchar(150) NOT NULL,
  `contenido` text NOT NULL,
  `fecha_publicacion` datetime NOT NULL DEFAULT current_timestamp(),
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `anuncios`
--

INSERT INTO `anuncios` (`id`, `categoria`, `titulo`, `contenido`, `fecha_publicacion`, `activo`) VALUES
(1, 'Mensaje', '¡Bienvenida a mi mundo!', 'Aquí encontrarás nuevas publicaciones, colaboraciones y novedades de la Tiendita.', '2026-11-27 01:32:19', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categorias_proyecto`
--

CREATE TABLE `categorias_proyecto` (
  `id` int(10) UNSIGNED NOT NULL,
  `slug` varchar(40) NOT NULL,
  `nombre` varchar(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `categorias_proyecto`
--

INSERT INTO `categorias_proyecto` (`id`, `slug`, `nombre`) VALUES
(1, 'video', 'Videos'),
(2, 'foto', 'Fotografías'),
(3, 'ilus', 'Ilustraciones');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `colaboraciones`
--

CREATE TABLE `colaboraciones` (
  `id` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `correo` varchar(255) NOT NULL,
  `marca` varchar(255) DEFAULT NULL,
  `mensaje` text NOT NULL,
  `creado_en` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `colaboraciones`
--

INSERT INTO `colaboraciones` (`id`, `nombre`, `correo`, `marca`, `mensaje`, `creado_en`) VALUES
(4, 'pancho', 'fedep7090@gmail.com', 'gsddkfksdjuhf', 'sdfhsukjghfkusdfghu', '2026-11-26 06:17:00'),
(6, 'FRIAS', 'friasmayaeowynxiomara@gmail.com', 'ropa1232', 'quere3mos colabirar', '2026-11-26 08:41:24');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `lugares_mapa`
--

CREATE TABLE `lugares_mapa` (
  `id` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `latitud` decimal(10,7) NOT NULL,
  `longitud` decimal(10,7) NOT NULL,
  `foto_url` varchar(300) DEFAULT NULL,
  `resena` text DEFAULT NULL,
  `fecha_visita` date DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `lugares_mapa`
--

INSERT INTO `lugares_mapa` (`id`, `nombre`, `latitud`, `longitud`, `foto_url`, `resena`, `fecha_visita`, `activo`) VALUES
(1, 'París', 48.8566000, 2.3522000, 'imagenes random/img1.jpg', 'La ciudad de las luces, cafés con croissants y atardeceres en el Sena', '2024-03-15', 1),
(2, 'Madrid', 40.4168000, -3.7038000, 'imagenes random/img2.jpg', 'Mercado de San Miguel, museos increíbles y churros con chocolate', '2024-05-20', 1),
(3, 'Barcelona', 41.3851000, 2.1734000, 'imagenes random/img3.jpg', 'Gaudí, la playa y las mejores tapas de mi vida', '2024-07-04', 0),
(4, 'Londres', 51.5074000, -0.1278000, 'imagenes random/img4.jpg', 'Aesthetic total: Big Ben, mercados vintage y el mejor brunch', '2024-09-11', 1),
(5, 'Test Lugar Editado', 48.8500000, 2.3000000, NULL, 'Reseña editada', NULL, 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pedidos`
--

CREATE TABLE `pedidos` (
  `id` int(10) UNSIGNED NOT NULL,
  `folio` varchar(20) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `email` varchar(255) NOT NULL,
  `direccion_envio` varchar(1000) NOT NULL DEFAULT '',
  `especificaciones` text DEFAULT NULL,
  `detalle` longtext NOT NULL COMMENT 'JSON de productos, cantidades y subtotales',
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `correo_estado` varchar(30) DEFAULT 'pendiente',
  `correo_mensaje` varchar(500) DEFAULT NULL,
  `correo_token` char(32) DEFAULT NULL,
  `correo_en` timestamp NULL DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `creado_en` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `pedidos`
--

INSERT INTO `pedidos` (`id`, `folio`, `nombre`, `email`, `direccion_envio`, `especificaciones`, `detalle`, `subtotal`, `total`, `correo_estado`, `correo_mensaje`, `correo_token`, `correo_en`, `activo`, `creado_en`) VALUES
(1, '#ORD-2026-9594', 'Maya', '', '', NULL, '[{\"id\":1,\"nombre\":\"MINI TV RETRO\",\"precio\":240,\"cantidad\":1,\"subtotal\":240,\"imagen_url\":\"imagenes/img1.jpg\"},{\"id\":5,\"nombre\":\"SPRING MIX CD\",\"precio\":230,\"cantidad\":1,\"subtotal\":230,\"imagen_url\":\"imagenes/img5.jpg\"},{\"id\":2,\"nombre\":\"Y2K PHONE CHARM\",\"precio\":160,\"cantidad\":1,\"subtotal\":160,\"imagen_url\":\"imagenes/img2.jpg\"},{\"id\":3,\"nombre\":\"SECRET ARCHIVE\",\"precio\":170,\"cantidad\":1,\"subtotal\":170,\"imagen_url\":\"imagenes/img3.jpg\"},{\"id\":6,\"nombre\":\"DIRECTOR CLAPPER\",\"precio\":270,\"cantidad\":1,\"subtotal\":270,\"imagen_url\":\"imagenes/img1.jpg\"}]', 1070.00, 1070.00, 'pendiente', NULL, NULL, NULL, 1, '2026-11-26 08:11:31'),
(2, '#ORD-2026-5035', 'Maya', '', '', NULL, '[{\"id\":1,\"nombre\":\"MINI TV RETRO\",\"descripcion\":null,\"precio\":240,\"cantidad\":1,\"subtotal\":240,\"imagen_url\":\"\"},{\"id\":2,\"nombre\":\"Y2K PHONE CHARM\",\"descripcion\":null,\"precio\":160,\"cantidad\":1,\"subtotal\":160,\"imagen_url\":\"\"},{\"id\":3,\"nombre\":\"SECRET ARCHIVE\",\"descripcion\":null,\"precio\":170,\"cantidad\":1,\"subtotal\":170,\"imagen_url\":\"\"}]', 570.00, 570.00, 'pendiente', 'El pedido quedó guardado; el correo automático está pendiente de configuración.', '4698c458f6f44a879f7176ed23f01db5', '2026-11-26 12:22:52', 1, '2026-11-26 12:20:09'),
(3, '#ORD-2026-1821', 'Maya', '', '', NULL, '[{\"id\":1,\"nombre\":\"MINI TV RETRO\",\"descripcion\":null,\"precio\":240,\"cantidad\":1,\"subtotal\":240,\"imagen_url\":\"\"},{\"id\":2,\"nombre\":\"Y2K PHONE CHARM\",\"descripcion\":null,\"precio\":160,\"cantidad\":1,\"subtotal\":160,\"imagen_url\":\"\"}]', 400.00, 400.00, 'pendiente', 'El pedido quedó guardado; el correo automático está pendiente de configuración.', 'cc8d6d30832e57eb071a5ad7a6133fc7', '2026-11-26 14:40:43', 1, '2026-11-26 14:40:43'),
(8, '#ORD-2026-4291', 'Maya', 'friasmayaeowynxiomara@gmail.com', '', NULL, '[{\"id\":1,\"nombre\":\"MINI TV RETRO\",\"descripcion\":null,\"precio\":240,\"cantidad\":1,\"subtotal\":240,\"imagen_url\":\"uploads/productos/470b7b53251cac480d64edaa39560815.jpg\"},{\"id\":3,\"nombre\":\"SECRET ARCHIVE\",\"descripcion\":null,\"precio\":170,\"cantidad\":1,\"subtotal\":170,\"imagen_url\":\"uploads/productos/6517d422dd1eec453ee68fc2e062c95c.jpg\"},{\"id\":6,\"nombre\":\"DIRECTOR CLAPPER\",\"descripcion\":null,\"precio\":270,\"cantidad\":1,\"subtotal\":270,\"imagen_url\":\"uploads/productos/21b3adfdff40df8b4d8933fb69f5e4ab.png\"}]', 680.00, 680.00, 'pendiente', 'El pedido quedó guardado; el correo automático quedó pendiente.', '3cf0ca914f4603382461fa09d6105e24', NULL, 1, '2026-11-27 11:27:13');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pedidos_pasteleria`
--

CREATE TABLE `pedidos_pasteleria` (
  `id` int(10) UNSIGNED NOT NULL,
  `folio` varchar(20) NOT NULL,
  `cliente` varchar(120) NOT NULL,
  `nombre_pastel` varchar(150) NOT NULL,
  `ingredientes` text DEFAULT NULL,
  `total` decimal(9,2) NOT NULL DEFAULT 0.00,
  `activo` tinyint(1) DEFAULT 1,
  `creado_en` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pedidos_tienda`
--

CREATE TABLE `pedidos_tienda` (
  `id` int(10) UNSIGNED NOT NULL,
  `folio` varchar(20) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `telefono` varchar(40) NOT NULL,
  `notas` text DEFAULT NULL,
  `detalle` longtext NOT NULL COMMENT 'JSON de productos, cantidades y subtotales',
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `activo` tinyint(1) DEFAULT 1,
  `creado_en` timestamp NULL DEFAULT current_timestamp(),
  `envio_metodo` varchar(20) DEFAULT NULL,
  `envio_estado` varchar(30) DEFAULT 'pendiente',
  `envio_mensaje` varchar(500) DEFAULT NULL,
  `envio_token` char(32) DEFAULT NULL,
  `envio_en` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `pedidos_tienda`
--

INSERT INTO `pedidos_tienda` (`id`, `folio`, `nombre`, `telefono`, `notas`, `detalle`, `subtotal`, `total`, `activo`, `creado_en`, `envio_metodo`, `envio_estado`, `envio_mensaje`, `envio_token`, `envio_en`) VALUES
(3, '#ORD-2026-9594', 'Maya', '555555555', 'fhbdfksujdhgf', '[{\"id\":1,\"nombre\":\"MINI TV RETRO\",\"precio\":240,\"cantidad\":1,\"subtotal\":240,\"imagen_url\":\"imagenes/img1.jpg\"},{\"id\":5,\"nombre\":\"SPRING MIX CD\",\"precio\":230,\"cantidad\":1,\"subtotal\":230,\"imagen_url\":\"imagenes/img5.jpg\"},{\"id\":2,\"nombre\":\"Y2K PHONE CHARM\",\"precio\":160,\"cantidad\":1,\"subtotal\":160,\"imagen_url\":\"imagenes/img2.jpg\"},{\"id\":3,\"nombre\":\"SECRET ARCHIVE\",\"precio\":170,\"cantidad\":1,\"subtotal\":170,\"imagen_url\":\"imagenes/img3.jpg\"},{\"id\":6,\"nombre\":\"DIRECTOR CLAPPER\",\"precio\":270,\"cantidad\":1,\"subtotal\":270,\"imagen_url\":\"imagenes/img1.jpg\"}]', 1070.00, 1070.00, 1, '2026-11-26 08:11:31', NULL, 'pendiente', NULL, NULL, NULL),
(7, '#ORD-2026-5035', 'Maya', '+525622062435', 'dhgfhjgfdshfjgdhf', '[{\"id\":1,\"nombre\":\"MINI TV RETRO\",\"descripcion\":null,\"precio\":240,\"cantidad\":1,\"subtotal\":240,\"imagen_url\":\"\"},{\"id\":2,\"nombre\":\"Y2K PHONE CHARM\",\"descripcion\":null,\"precio\":160,\"cantidad\":1,\"subtotal\":160,\"imagen_url\":\"\"},{\"id\":3,\"nombre\":\"SECRET ARCHIVE\",\"descripcion\":null,\"precio\":170,\"cantidad\":1,\"subtotal\":170,\"imagen_url\":\"\"}]', 570.00, 570.00, 1, '2026-11-26 12:20:09', 'whatsapp', 'pendiente', 'Configura una URL de webhook válida.', '4698c458f6f44a879f7176ed23f01db5', '2026-11-26 12:22:52'),
(9, '#ORD-2026-1821', 'Maya', '+525622062435', 'direccion .... casa .....', '[{\"id\":1,\"nombre\":\"MINI TV RETRO\",\"descripcion\":null,\"precio\":240,\"cantidad\":1,\"subtotal\":240,\"imagen_url\":\"\"},{\"id\":2,\"nombre\":\"Y2K PHONE CHARM\",\"descripcion\":null,\"precio\":160,\"cantidad\":1,\"subtotal\":160,\"imagen_url\":\"\"}]', 400.00, 400.00, 1, '2026-11-26 14:40:43', 'sms', 'pendiente', 'Configura una URL de webhook válida.', 'cc8d6d30832e57eb071a5ad7a6133fc7', '2026-11-26 14:40:43');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `perfil_config`
--

CREATE TABLE `perfil_config` (
  `id` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(120) NOT NULL DEFAULT 'Your Name',
  `handle` varchar(80) NOT NULL DEFAULT '@yourhandle',
  `subtitulo` varchar(160) DEFAULT '',
  `ubicacion` varchar(120) DEFAULT '',
  `bio` text DEFAULT NULL,
  `fav_quote` varchar(300) DEFAULT '✦ dreams come true ♡ ✦',
  `foto_url` varchar(300) DEFAULT NULL,
  `foto_caption` varchar(120) DEFAULT '✦ main character ✦',
  `stat_posts` varchar(20) DEFAULT '0',
  `stat_seguidores` varchar(20) DEFAULT '0',
  `stat_siguiendo` varchar(20) DEFAULT '0',
  `cancion_titulo` varchar(120) DEFAULT 'my playlist ✨',
  `cancion_artista` varchar(120) DEFAULT '— aesthetic vibes —',
  `tags` varchar(500) DEFAULT NULL COMMENT 'CSV separado por comas',
  `actualizado_en` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `correo_destino` varchar(160) DEFAULT 'tu_correo@gmail.com',
  `tv_canal_tipo` varchar(20) NOT NULL DEFAULT 'imagen',
  `tv_canal_media` varchar(500) DEFAULT 'imagenes/img1.jpg',
  `smtp_usuario` varchar(255) DEFAULT '',
  `smtp_password` varchar(255) DEFAULT '',
  `instagram_url` varchar(500) DEFAULT '',
  `ig_posts` varchar(20) DEFAULT '0',
  `ig_seguidores` varchar(20) DEFAULT '0',
  `ig_siguiendo` varchar(20) DEFAULT '0',
  `ig_actualizado_en` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `perfil_config`
--

INSERT INTO `perfil_config` (`id`, `nombre`, `handle`, `subtitulo`, `ubicacion`, `bio`, `fav_quote`, `foto_url`, `foto_caption`, `stat_posts`, `stat_seguidores`, `stat_siguiendo`, `cancion_titulo`, `cancion_artista`, `tags`, `actualizado_en`, `correo_destino`, `tv_canal_tipo`, `tv_canal_media`, `smtp_usuario`, `smtp_password`, `instagram_url`, `ig_posts`, `ig_seguidores`, `ig_siguiendo`, `ig_actualizado_en`) VALUES
(1, 'Strawcherry', '@Strawcherry_Tuki', 'Content creator', 'CDMX', 'Coleccionista de lo bonito', '', 'uploads/perfil/b8210be7cfc5902dd6305613dde8dbbb.jpg', '', '59', '2,317K', '923', NULL, NULL, 'Art, Fashion, Photography', '2026-11-27 11:00:03', 'friasmayaeowynxiomara@gmail.com', 'video', 'imagenes random/gato television.mp4', 'friasmayaeowynxiomara@gmail.com', 'Maya12345', 'https://www.instagram.com/strawcherry_tuki?hvrq=MWZrOXQ2ODJqNWV6cg==', '59', '2,317K', '923', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `productos_tienda`
--

CREATE TABLE `productos_tienda` (
  `id` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `subtitulo` varchar(160) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `etiqueta_badge` varchar(40) DEFAULT 'EXCLUSIVE!',
  `precio` decimal(10,2) NOT NULL DEFAULT 0.00,
  `imagen_url` varchar(255) NOT NULL DEFAULT 'imagenes/img1.jpg',
  `agotado` tinyint(1) NOT NULL DEFAULT 0,
  `orden` int(11) NOT NULL DEFAULT 0,
  `creado_en` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `productos_tienda`
--

INSERT INTO `productos_tienda` (`id`, `nombre`, `subtitulo`, `descripcion`, `etiqueta_badge`, `precio`, `imagen_url`, `agotado`, `orden`, `creado_en`) VALUES
(1, 'MINI TV RETRO', 'VINTAGE DESK DECOR', NULL, '100% GUARANTEED', 240.00, 'uploads/productos/470b7b53251cac480d64edaa39560815.jpg', 0, 1, '2026-11-26 06:55:06'),
(3, 'SECRET ARCHIVE', 'PHOTOCARD & ZINE PACK', NULL, '!! TOP SECRET !!', 170.00, 'uploads/productos/6517d422dd1eec453ee68fc2e062c95c.jpg', 0, 3, '2026-11-26 06:55:06'),
(4, 'PLUSHIE BUNNY', 'SOFT BESTIE KEYCHAIN', NULL, 'HEARTWARMING', 180.00, 'uploads/productos/7e731741bdd6cf8ecffb0d751b698a02.jpg', 0, 4, '2026-11-26 06:55:06'),
(5, 'SPRING MIX CD', 'CUSTOM PLAYLIST + STICKERS', NULL, 'FRESH!', 230.00, 'uploads/productos/436e8117f941f6fee52b403de03a2818.png', 0, 5, '2026-11-26 06:55:06'),
(6, 'DIRECTOR CLAPPER', 'LIMITED CREATOR MERCH', NULL, '★ HOT ★', 270.00, 'uploads/productos/21b3adfdff40df8b4d8933fb69f5e4ab.png', 0, 6, '2026-11-26 06:55:06');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `proyectos`
--

CREATE TABLE `proyectos` (
  `id` int(10) UNSIGNED NOT NULL,
  `titulo` varchar(150) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `media_url` varchar(300) NOT NULL,
  `tipo_media` enum('imagen','video') NOT NULL DEFAULT 'imagen',
  `portada_url` varchar(300) DEFAULT NULL,
  `categoria_id` int(10) UNSIGNED DEFAULT NULL,
  `orden` smallint(5) UNSIGNED DEFAULT 0,
  `activo` tinyint(1) DEFAULT 1,
  `creado_en` timestamp NULL DEFAULT current_timestamp(),
  `plataforma` varchar(40) DEFAULT '',
  `url_externa` varchar(500) DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `proyectos`
--

INSERT INTO `proyectos` (`id`, `titulo`, `descripcion`, `media_url`, `tipo_media`, `portada_url`, `categoria_id`, `orden`, `activo`, `creado_en`, `plataforma`, `url_externa`) VALUES
(7, 'Test Proyecto', 'prueba', 'uploads/proyectos/30a188485613aff3b9b36765c0410833.jpg', 'imagen', 'uploads/proyectos/30a188485613aff3b9b36765c0410833.jpg', 1, 0, 0, '2026-11-24 04:08:30', '', ''),
(8, '.', 'MacDonald\'s', 'uploads/proyectos/c8d58c7afe9594ac9e88de7bcb3ca810.jpg', 'imagen', 'uploads/proyectos/b6bb2b768a7d403835d19f5c114ee6c0.jpg', 2, 1, 1, '2026-11-26 12:30:12', 'local', ''),
(13, '..', '', 'uploads/proyectos/d65f92263f801f8c43d3b7912215a847.mp4', 'video', 'uploads/proyectos/1e0987f9a527a88bf9fb6dc8e9ee9bce.png', 1, 1, 1, '2026-11-27 11:03:12', 'local', ''),
(14, '.', '', 'uploads/proyectos/5c771efcb558946ae219a30e0115900c.mp4', 'video', 'uploads/proyectos/a1c99008f9b5b91c009ef302ff04e2a3.png', 1, 2, 1, '2026-11-27 11:14:06', 'local', ''),
(15, '....', '', 'uploads/proyectos/637b2f8bd94f62fef78a396f3644f45a.mp4', 'video', 'uploads/proyectos/bcdf6fd46d089d1ace708e7f561e0aea.png', 1, 3, 1, '2026-11-27 11:15:22', 'local', ''),
(16, '........', '', 'uploads/proyectos/ad744d2225184a537cbbfaa468f5e927.jpg', 'imagen', 'uploads/proyectos/b37f4f25d080eb39eb630b185072073d.jpg', 2, 0, 1, '2026-11-27 11:16:47', 'local', ''),
(17, '...........', '', 'uploads/proyectos/37d5e371d5f54b5be7d39de67786ed13.jpg', 'imagen', 'uploads/proyectos/edc68e49083d4c783f15546cb13b273b.jpg', 2, 4, 1, '2026-11-27 11:17:32', 'local', ''),
(18, '......', '', 'uploads/proyectos/33cdbc4237fee55ac27aa6f4f9aa65b6.jpg', 'imagen', 'uploads/proyectos/4eaf4e6c62b4c7bcbab6fdd78bd91c63.jpg', 2, 4, 1, '2026-11-27 11:21:51', 'local', ''),
(19, '.........', '', 'https://www.instagram.com/p/ClMdygJPMWV/?jplx=eG95OXVuaDQ3am9s', 'imagen', 'uploads/proyectos/5ff24ce33c02ae50c061a6f37c19c96e.jpg', 3, 1, 1, '2026-11-27 11:31:56', 'instagram', 'https://www.instagram.com/p/ClMdygJPMWV/?jplx=eG95OXVuaDQ3am9s');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `redes_sociales`
--

CREATE TABLE `redes_sociales` (
  `id` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(80) NOT NULL,
  `handle` varchar(120) NOT NULL,
  `url` varchar(300) NOT NULL,
  `icono_emoji` varchar(10) DEFAULT '?',
  `data_red` varchar(10) DEFAULT NULL,
  `orden` smallint(5) UNSIGNED DEFAULT 0,
  `activo` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `redes_sociales`
--

INSERT INTO `redes_sociales` (`id`, `nombre`, `handle`, `url`, `icono_emoji`, `data_red`, `orden`, `activo`) VALUES
(1, 'Instagram', '@strawcherry_tuki', 'https://www.instagram.com/strawcherry_tuki?hvrq=MWZrOXQ2ODJqNWV6cg==', '📸', 'ig', 1, 1),
(2, 'TikTok', '@strawcherry.tuki', 'https://tiktok.com/@strawcherry.tuki?_r=1&_t=ZS-9Bh2ivLsx2U', '🎵', 'tt', 2, 1),
(3, '', '', '', '▶️', 'yt', 3, 0),
(4, '', '', '', '📌', 'pi', 4, 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios_admin`
--

CREATE TABLE `usuarios_admin` (
  `id` int(10) UNSIGNED NOT NULL,
  `usuario` varchar(60) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `nombre` varchar(120) DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios_admin`
--

INSERT INTO `usuarios_admin` (`id`, `usuario`, `password_hash`, `nombre`, `creado_en`) VALUES
(1, 'admin', '$2y$12$XdI8aFtWV3xqg13pCdzNae6GFEmjY9MrTIWg6EDJ7UZWX1mXZFt5W', 'Administrador', '2026-11-24 04:06:34');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `anuncios`
--
ALTER TABLE `anuncios`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_anuncios_activo_fecha` (`activo`,`fecha_publicacion`);

--
-- Indices de la tabla `categorias_proyecto`
--
ALTER TABLE `categorias_proyecto`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indices de la tabla `colaboraciones`
--
ALTER TABLE `colaboraciones`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `lugares_mapa`
--
ALTER TABLE `lugares_mapa`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `pedidos`
--
ALTER TABLE `pedidos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `folio` (`folio`),
  ADD KEY `idx_pedidos_activo_fecha` (`activo`,`creado_en`);

--
-- Indices de la tabla `pedidos_pasteleria`
--
ALTER TABLE `pedidos_pasteleria`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `folio` (`folio`);

--
-- Indices de la tabla `pedidos_tienda`
--
ALTER TABLE `pedidos_tienda`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `folio` (`folio`);

--
-- Indices de la tabla `perfil_config`
--
ALTER TABLE `perfil_config`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `productos_tienda`
--
ALTER TABLE `productos_tienda`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `proyectos`
--
ALTER TABLE `proyectos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `categoria_id` (`categoria_id`);

--
-- Indices de la tabla `redes_sociales`
--
ALTER TABLE `redes_sociales`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `usuarios_admin`
--
ALTER TABLE `usuarios_admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `usuario` (`usuario`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `anuncios`
--
ALTER TABLE `anuncios`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `categorias_proyecto`
--
ALTER TABLE `categorias_proyecto`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `colaboraciones`
--
ALTER TABLE `colaboraciones`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `lugares_mapa`
--
ALTER TABLE `lugares_mapa`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `pedidos`
--
ALTER TABLE `pedidos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT de la tabla `pedidos_pasteleria`
--
ALTER TABLE `pedidos_pasteleria`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT de la tabla `pedidos_tienda`
--
ALTER TABLE `pedidos_tienda`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `perfil_config`
--
ALTER TABLE `perfil_config`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `productos_tienda`
--
ALTER TABLE `productos_tienda`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `proyectos`
--
ALTER TABLE `proyectos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT de la tabla `redes_sociales`
--
ALTER TABLE `redes_sociales`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `usuarios_admin`
--
ALTER TABLE `usuarios_admin`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `proyectos`
--
ALTER TABLE `proyectos`
  ADD CONSTRAINT `proyectos_ibfk_1` FOREIGN KEY (`categoria_id`) REFERENCES `categorias_proyecto` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
