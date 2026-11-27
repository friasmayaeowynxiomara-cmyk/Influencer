<?php
/**
 * admin.php — Panel de Administración ✦ Portfolio Influencer
 * Estética Y2K rosa pastel — 5 pestañas:
 *   1. Editar Perfil y Descripción
 *   2. Gestionar Fotos y Videos del Portafolio
 *   3. Gestionar Ubicaciones en el Mapa
 *   4. Gestionar Productos de la Tiendita
 *   5. Consultar Pedidos de la Tiendita
 *   6. Gestionar el Tablón de Anuncios
 */
declare(strict_types=1);
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';

exigirAdministrador();

$pdo         = getDB();
$adminNombre = (string)($_SESSION['admin_nombre'] ?? 'Admin');
$categorias  = $pdo->query("SELECT id,slug,nombre FROM categorias_proyecto ORDER BY id")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Panel ✦</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
<style>
/* ═══════════════════════════════════════════════════════════
   VARIABLES & RESET
═══════════════════════════════════════════════════════════ */
:root{
  --pk1:#ffb3cc;--pk2:#ff85aa;--pk3:#ffd6e8;
  --li1:#e8c8f0;--li2:#cc99e0;
  --pearl:#fff8fc;--silver:#d4b8c8;--text:#5a2a4a;
  --win-bar:linear-gradient(90deg,#e889b4,#d070a0 40%,#b060c0);
  --shadow:3px 3px 0 var(--silver),5px 5px 12px rgba(200,100,140,.14);
  --pf:'Press Start 2P',monospace;
  --nf:'Nunito',sans-serif;
  --radius:5px;
  --top:52px;--tab:46px;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
[hidden]{display:none!important}
html,body{height:100%;font-family:var(--nf);color:var(--text);
  background:linear-gradient(135deg,#fff0f8 0%,#fce8f4 50%,#f8e8ff 100%);
  overflow:hidden}
::-webkit-scrollbar{width:7px;height:7px}
::-webkit-scrollbar-track{background:var(--pk3)}
::-webkit-scrollbar-thumb{background:var(--pk2);border-radius:4px}

/* ═══════════════════════════════════════════════════════════
   TOPBAR
═══════════════════════════════════════════════════════════ */
.topbar{
  position:fixed;top:0;left:0;right:0;height:var(--top);z-index:300;
  background:var(--win-bar);
  display:flex;align-items:center;padding:0 18px;gap:14px;
  box-shadow:0 2px 10px rgba(180,80,140,.28);
}
.topbar-logo{
  font-family:var(--pf);font-size:9px;color:#fff;
  text-shadow:1px 1px 0 rgba(0,0,0,.3);
  letter-spacing:1px;flex-shrink:0;
}
.topbar-greet{
  font-family:var(--pf);font-size:7px;
  color:rgba(255,255,255,.8);
  display:flex;align-items:center;gap:5px;
}
.topbar-spacer{flex:1}
.btn-top{
  font-family:var(--pf);font-size:7px;
  background:rgba(255,255,255,.18);color:#fff;
  border:1.5px solid rgba(255,255,255,.4);border-radius:3px;
  padding:5px 12px;cursor:pointer;text-decoration:none;
  display:inline-flex;align-items:center;gap:5px;
  transition:background .15s,transform .1s;
}
.btn-top:hover{background:rgba(255,255,255,.3);transform:translateY(-1px)}
.btn-top.danger{background:rgba(220,60,100,.35);border-color:rgba(255,120,160,.5)}
.btn-top.danger:hover{background:rgba(220,60,100,.55)}

/* ═══════════════════════════════════════════════════════════
   TABS
═══════════════════════════════════════════════════════════ */
.tabs-wrap{
  position:fixed;top:var(--top);left:0;right:0;z-index:290;
  background:var(--pk3);
  border-bottom:2px solid var(--silver);
  display:flex;overflow-x:auto;scrollbar-width:none;
}
.tabs-wrap::-webkit-scrollbar{display:none}
.tab-btn{
  font-family:var(--pf);font-size:8px;color:var(--text);
  background:transparent;border:none;border-right:1px solid var(--silver);
  padding:12px 20px;cursor:pointer;white-space:nowrap;flex-shrink:0;
  transition:background .15s,color .15s;
}
.tab-btn:hover{background:rgba(255,133,170,.2)}
.tab-btn.active{
  background:var(--pearl);color:var(--pk2);
  border-bottom:3px solid var(--pk2);
  font-weight:700;
}

/* ═══════════════════════════════════════════════════════════
   MAIN SCROLL AREA
═══════════════════════════════════════════════════════════ */
.main{
  position:fixed;
  top:calc(var(--top) + var(--tab));
  left:0;right:0;bottom:0;
  overflow-y:auto;
  padding:22px 20px 40px;
}
.tab-panel{display:none}
.tab-panel.active{display:block}

/* ═══════════════════════════════════════════════════════════
   WIN98 CARD
═══════════════════════════════════════════════════════════ */
.card{
  background:var(--pearl);
  border:2px solid var(--silver);
  border-radius:var(--radius);
  box-shadow:var(--shadow);
  overflow:hidden;
  margin-bottom:20px;
}
.card-bar{
  background:var(--win-bar);height:28px;
  display:flex;align-items:center;padding:0 10px;gap:7px;
}
.cb-icon{font-size:14px}
.cb-title{
  flex:1;font-family:var(--pf);font-size:7px;color:#fff;
  text-shadow:1px 1px 0 rgba(0,0,0,.3);letter-spacing:1px;
}
.card-body{padding:16px 18px}

/* ═══════════════════════════════════════════════════════════
   FORM HELPERS
═══════════════════════════════════════════════════════════ */
.fg{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.fg3{grid-template-columns:1fr 1fr 1fr}
.fg.full{grid-column:1/-1}
.fgroup{display:flex;flex-direction:column;gap:4px}
.fgroup.full{grid-column:1/-1}
.flabel{font-family:var(--pf);font-size:7px;color:var(--text);display:flex;align-items:center;gap:5px}
.flabel .hint{font-family:var(--nf);font-size:11px;color:var(--li2);font-weight:400}
.finput,.ftextarea,.fselect{
  padding:9px 12px;background:var(--pearl);
  border:2px solid var(--silver);border-radius:3px;
  font-family:var(--nf);font-size:14px;color:var(--text);
  outline:none;transition:border-color .15s,box-shadow .15s;
}
.finput:focus,.ftextarea:focus,.fselect:focus{
  border-color:var(--pk2);box-shadow:0 0 0 2px rgba(255,133,170,.22);
}
.ftextarea{resize:vertical;min-height:80px}
.fselect{cursor:pointer}

/* File picker */
.file-lbl{
  display:flex;align-items:center;gap:8px;padding:9px 12px;
  background:var(--pk3);border:2px dashed var(--pk2);border-radius:3px;
  cursor:pointer;font-size:13px;color:var(--text);
  transition:background .15s;
}
.file-lbl:hover{background:var(--pk1)}
.file-lbl input[type="file"]{display:none}

/* Thumbnail preview */
.thumb-prev{
  width:88px;height:88px;object-fit:cover;
  border:2px solid var(--silver);border-radius:4px;
  display:none;
}
.thumb-prev.show{display:block}

/* ═══════════════════════════════════════════════════════════
   BUTTONS
═══════════════════════════════════════════════════════════ */
.btn{
  font-family:var(--pf);font-size:7px;
  border:2px solid var(--silver);border-radius:3px;
  padding:9px 18px;cursor:pointer;
  box-shadow:2px 2px 0 var(--silver);
  display:inline-flex;align-items:center;gap:6px;
  transition:filter .15s,transform .1s;
}
.btn:hover{filter:brightness(1.07);transform:translateY(-1px)}
.btn:active{transform:translateY(1px);box-shadow:1px 1px 0 var(--silver)}
.btn-primary{
  background:linear-gradient(135deg,var(--pk2),var(--li2));
  color:#fff;text-shadow:1px 1px 0 rgba(80,0,60,.3);
}
.btn-secondary{background:var(--pearl);color:var(--text)}
.btn-danger{
  background:linear-gradient(135deg,#ffaacc,#ff6699);
  color:#fff;text-shadow:1px 1px 0 rgba(80,0,40,.3);
}
.btn-sm{padding:5px 10px;font-size:6px}
.btn-row{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px;align-items:center}

/* ═══════════════════════════════════════════════════════════
   TOAST
═══════════════════════════════════════════════════════════ */
#toast{
  position:fixed;bottom:20px;right:20px;z-index:999;
  font-family:var(--pf);font-size:8px;
  padding:12px 18px;border-radius:5px;
  border:2px solid var(--silver);
  box-shadow:3px 3px 0 var(--silver);
  opacity:0;transform:translateY(10px);
  transition:opacity .3s,transform .3s;
  pointer-events:none;max-width:280px;
}
#toast.show{opacity:1;transform:translateY(0)}
#toast.ok{background:var(--pk3);color:var(--text)}
#toast.err{background:#ffe0ea;color:#c0205a;border-color:#ff85aa}

/* ═══════════════════════════════════════════════════════════
   PESTAÑA 1 — PERFIL
═══════════════════════════════════════════════════════════ */
.perfil-preview{
  display:flex;gap:16px;align-items:flex-start;
  flex-wrap:wrap;
  background:linear-gradient(135deg,var(--pk3),var(--li1));
  border:2px solid var(--silver);border-radius:var(--radius);
  padding:14px;margin-bottom:16px;
}
.perfil-preview-photo{
  width:110px;height:110px;object-fit:cover;
  border:3px solid var(--silver);border-radius:4px;
  box-shadow:3px 3px 0 var(--silver);
  flex-shrink:0;
  background:var(--pk1);
  display:flex;align-items:center;justify-content:center;
  font-size:36px;
}
.perfil-preview-photo img{width:100%;height:100%;object-fit:cover;border-radius:2px}
.perfil-preview-info{flex:1;min-width:140px}
.prev-name{font-family:var(--pf);font-size:10px;color:var(--pk2);text-shadow:1px 1px 0 var(--li2)}
.prev-handle{font-size:12px;color:var(--li2);margin:3px 0 6px}
.prev-bio{font-size:13px;color:var(--text);line-height:1.5}

/* Redes editor */
.red-row{
  display:grid;grid-template-columns:38px 1fr 1fr 1fr;gap:8px;align-items:center;
  background:var(--pk3);border:1.5px solid var(--silver);
  border-radius:4px;padding:9px 12px;margin-bottom:8px;
}
.red-emoji{font-size:22px;text-align:center}

/* ═══════════════════════════════════════════════════════════
   PESTAÑA 2 — PORTAFOLIO
═══════════════════════════════════════════════════════════ */
.gallery{
  display:grid;
  grid-template-columns:repeat(auto-fill,minmax(155px,1fr));
  gap:14px;margin-top:16px;
}
.gitem{
  background:var(--pearl);border:2px solid var(--silver);
  border-radius:var(--radius);overflow:hidden;
  box-shadow:var(--shadow);transition:transform .2s;
}
.gitem:hover{transform:translateY(-3px)}
.gthumb{width:100%;aspect-ratio:4/3;object-fit:cover;display:block}
.gthumb-vid{
  width:100%;aspect-ratio:4/3;
  background:linear-gradient(135deg,var(--pk3),var(--pearl));
  display:flex;flex-direction:column;align-items:center;justify-content:center;
  gap:5px;padding:10px;text-align:center;color:var(--text);
}
.gthumb-vid[hidden]{display:none}
.gthumb-vid span{font-size:9px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--pk1)}
.gthumb-vid strong{font-family:var(--pf);font-size:9px;line-height:1.3}
.ginfo{padding:8px 10px}
.gtitle{
  font-family:var(--pf);font-size:6px;color:var(--text);
  overflow:hidden;text-overflow:ellipsis;white-space:nowrap;margin-bottom:3px;
}
.gcat{font-size:10px;color:var(--li2);margin-bottom:5px}
.gactions{display:flex;gap:5px;flex-wrap:wrap}

/* Productos de la tiendita */
.product-card{
  position:relative;background:var(--pearl);border:2px solid var(--silver);
  border-radius:var(--radius);overflow:hidden;box-shadow:var(--shadow)
}
.product-thumb{position:relative;width:100%;aspect-ratio:4/3;background:var(--pk3)}
.product-thumb img{width:100%;height:100%;object-fit:cover;display:block}
.product-info{padding:12px 10px;display:flex;flex-direction:column;gap:5px;min-height:116px}
.product-info strong{font-size:13px;color:var(--text);line-height:1.3}
.product-info>span{font-size:11px;color:var(--li2);line-height:1.4}
.product-badge{
  align-self:flex-start;display:inline-block;padding:4px 7px;color:#fff;background:var(--pk2);
  border:1px solid var(--silver);font-family:var(--pf);font-size:5px;
  line-height:1.5;transform:rotate(-3deg);box-shadow:2px 2px 0 var(--silver)
}
.product-price{color:var(--pk2);font-family:'Boogaloo',cursive;font-size:22px;line-height:1.1}
.product-sold{
  position:absolute;top:50%;left:50%;transform:translate(-50%,-50%) rotate(-12deg);
  padding:8px 12px;background:#fff0f5;border:3px solid #c0205a;color:#c0205a;
  font-family:var(--pf);font-size:8px;box-shadow:3px 3px 0 rgba(90,42,74,.2)
}
.card-actions{display:flex;gap:6px;justify-content:flex-end;padding:0 10px 10px}
.empty-state{padding:24px;text-align:center;color:var(--li2);font-size:13px}
.check-lbl{display:inline-flex;align-items:center;gap:7px;font-family:var(--nf);font-size:12px;font-weight:800;cursor:pointer}
.check-lbl input{width:17px;height:17px;accent-color:var(--pk2)}
.product-image-empty{
  width:100%;aspect-ratio:4/3;display:flex;align-items:center;justify-content:center;
  background:linear-gradient(135deg,var(--pk3),var(--li1));font-size:34px
}

/* ═══════════════════════════════════════════════════════════
   PESTAÑA 3 — MAPA
═══════════════════════════════════════════════════════════ */
#map-picker{
  width:100%;height:270px;
  border:2px solid var(--silver);border-radius:4px;
  overflow:hidden;margin-top:6px;
}
/* Leaflet popups en el mini-mapa admin */
.leaflet-popup-content-wrapper{
  background:var(--pearl)!important;border:2px solid var(--silver)!important;
  border-radius:5px!important;box-shadow:3px 3px 0 var(--silver)!important;
}
.leaflet-popup-tip{background:var(--pearl)!important}
.coord-info{
  font-family:var(--pf);font-size:7px;color:var(--li2);
  margin-top:5px;min-height:16px;
}

/* Tabla de lugares */
.twrap{overflow-x:auto;margin-top:14px}
table{width:100%;border-collapse:collapse;font-size:13px}
th{
  font-family:var(--pf);font-size:7px;
  background:var(--pk3);color:var(--text);
  padding:7px 10px;text-align:left;
  border-bottom:2px solid var(--silver);
}
td{padding:7px 10px;border-bottom:1px solid var(--pk3);vertical-align:middle}
tr:hover td{background:rgba(255,210,232,.3)}
.anuncio-categoria-admin{
  display:inline-block;padding:4px 7px;color:var(--text);background:var(--pk3);
  border:1px solid var(--silver);font-family:var(--pf);font-size:6px;line-height:1.5;
}

/* ═══════════════════════════════════════════════════════════
   SPINNER
═══════════════════════════════════════════════════════════ */
.sp{
  display:inline-block;width:13px;height:13px;
  border:2px solid rgba(255,255,255,.4);
  border-top-color:#fff;border-radius:50%;
  animation:spin .6s linear infinite;vertical-align:middle;
}
@keyframes spin{to{transform:rotate(360deg)}}

/* Section heading */
.section-heading{
  font-family:var(--pf);font-size:11px;color:var(--pk2);
  text-shadow:1px 1px 0 var(--li2);
  margin-bottom:16px;display:flex;align-items:center;gap:8px;
}

@media(max-width:600px){
  .fg,.fg3{grid-template-columns:1fr}
  .red-row{grid-template-columns:1fr}
  .topbar-logo{font-size:7px}
}
</style>
</head>
<body>

<!-- ══════════════ TOPBAR ════════════════════════════════════ -->
<header class="topbar">
  <span class="topbar-logo">Admin Panel</span>
  <div class="topbar-greet"><?= htmlspecialchars($adminNombre, ENT_QUOTES, 'UTF-8') ?></div>
  <div class="topbar-spacer"></div>
  <a href="index.php" class="btn-top" target="_blank">Ver Sitio</a>
  <a href="logout.php" class="btn-top">Salir</a>
</header>

<!-- ══════════════ TABS ══════════════════════════════════════ -->
<nav class="tabs-wrap">
  <button class="tab-btn active" data-tab="perfil">Perfil y Descripción</button>
  <button class="tab-btn" data-tab="contenido">Portfolio +</button>
  <button class="tab-btn" data-tab="lugares">Mapa de Lugares</button>
  <button class="tab-btn" data-tab="productos">Productos</button>
  <button class="tab-btn" data-tab="pedidos">Pedidos Tienda</button>
  <button class="tab-btn" data-tab="anuncios">Tablón de Anuncios</button>
</nav>

<!-- ══════════════ MAIN ══════════════════════════════════════ -->
<main class="main">

  <!-- ════════════════════════════════════════════════════════
       PESTAÑA 1 — PERFIL Y DESCRIPCIÓN
  ════════════════════════════════════════════════════════ -->
  <div class="tab-panel active" id="panel-perfil">
    <p class="section-heading">Editar Perfil y Descripción</p>

    <!-- Vista previa en vivo -->
    <div class="perfil-preview" id="perfil-preview-box">
      <div class="perfil-preview-photo" id="prev-photo-wrap">
        <span></span>
      </div>
      <div class="perfil-preview-info">
        <p class="prev-name" id="prev-name">✦ Tu Nombre ✦</p>
        <p class="prev-handle" id="prev-handle">@tuhandle</p>
        <p class="prev-bio" id="prev-bio">Tu biografía aparecerá aquí...</p>
      </div>
    </div>

    <div class="card">
      <div class="card-bar">
        <span class="cb-icon">✦</span>
        <span class="cb-title">Datos personales</span>
      </div>
      <div class="card-body">
        <form id="form-perfil" enctype="multipart/form-data">
          <div class="fg">

            <div class="fgroup">
              <label class="flabel">Nombre artístico</label>
              <input class="finput" type="text" name="nombre" id="p-nombre"
                     maxlength="120" placeholder="Tu Nombre..."/>
            </div>
            <div class="fgroup">
              <label class="flabel">Handle <span class="hint">(con @)</span></label>
              <input class="finput" type="text" name="handle" id="p-handle"
                     maxlength="80" placeholder="@tuhandle"/>
            </div>
            <div class="fgroup">
              <label class="flabel">Subtítulo <span class="hint">(tagline)</span></label>
              <input class="finput" type="text" name="subtitulo" id="p-subtitulo"
                     maxlength="160" placeholder="Content creator "/>
            </div>
            <div class="fgroup">
              <label class="flabel">Ubicación</label>
              <input class="finput" type="text" name="ubicacion" id="p-ubicacion"
                     maxlength="120" placeholder="Ciudad, País "/>
            </div>

            <!-- Biografía — campo clave -->
            <div class="fgroup full">
              <label class="flabel">Biografía / Descripción</label>
              <textarea class="ftextarea" name="bio" id="p-bio" rows="4"
                        placeholder="Hola! Soy creadora de contenido &#10;Amante del aesthetic, la moda y los momentos bonitos &#10;Bienvenida a mi mundo digital "></textarea>
            </div>

            <div class="fgroup full">
              <label class="flabel">✦ Cita del pie de página</label>
              <input class="finput" type="text" name="fav_quote" id="p-quote"
                     maxlength="300" placeholder="✦ dreams come true ♡ ✦"/>
            </div>

            <!-- Foto de perfil -->
            <div class="fgroup full">
              <label class="flabel">Foto de perfil
                <span class="hint">(.jpg .png .webp .gif)</span>
              </label>
              <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
                <label class="file-lbl">
                   Elegir foto
                  <input type="file" name="foto" id="p-foto-input"
                         accept=".jpg,.jpeg,.png,.webp,.gif"/>
                </label>
                <img id="p-foto-prev" class="thumb-prev" src="" alt="Preview foto"/>
                <span id="p-foto-actual" style="font-size:12px;color:var(--li2)"></span>
              </div>
            </div>

            <div class="fgroup">
              <label class="flabel">Tags <span class="hint">(coma: Lifestyle, Fashion)</span></label>
              <input class="finput" type="text" name="tags" id="p-tags"
                     maxlength="500" placeholder="Lifestyle, Fashion, Beauty"/>
            </div>
            <div class="fgroup">
              <label class="flabel">Caption Polaroid</label>
              <input class="finput" type="text" name="foto_caption" id="p-caption"
                     maxlength="120" placeholder="✦ main character ✦"/>
            </div>

            <!-- Estadísticas -->
            <div class="fgroup">
              <label class="flabel">Posts</label>
              <input class="finput" type="text" name="stat_posts" id="p-posts"
                     maxlength="20" placeholder="128"/>
            </div>
            <div class="fgroup">
              <label class="flabel">Seguidores</label>
              <input class="finput" type="text" name="stat_seguidores" id="p-segs"
                     maxlength="20" placeholder="42K"/>
            </div>
            <div class="fgroup">
              <label class="flabel">Siguiendo</label>
              <input class="finput" type="text" name="stat_siguiendo" id="p-sigos"
                     maxlength="20" placeholder="891"/>
            </div>

          </div><!-- /fg -->
          <div class="btn-row">
            <button type="submit" class="btn btn-primary">Guardar Perfil</button>
          </div>
        </form>
      </div>
    </div><!-- /card perfil -->

    <!-- Estadísticas de Instagram -->
    <div class="card">
      <div class="card-bar">
        <span class="cb-icon">✦</span>
        <span class="cb-title">Estadísticas de Instagram</span>
      </div>
      <div class="card-body">
        <form id="form-instagram">
          <div class="fg">
            <div class="fgroup full">
              <label class="flabel">URL del perfil público de Instagram</label>
              <input class="finput" type="url" name="instagram_url" id="p-instagram-url"
                     maxlength="500" placeholder="https://www.instagram.com/tu_perfil/"/>
            </div>
            <div class="fgroup">
              <label class="flabel">Posts</label>
              <input class="finput" type="text" name="ig_posts" id="p-ig-posts"
                     maxlength="20" placeholder="128"/>
            </div>
            <div class="fgroup">
              <label class="flabel">Seguidores</label>
              <input class="finput" type="text" name="ig_seguidores" id="p-ig-seguidores"
                     maxlength="20" placeholder="42K"/>
            </div>
            <div class="fgroup">
              <label class="flabel">Siguiendo</label>
              <input class="finput" type="text" name="ig_siguiendo" id="p-ig-siguiendo"
                     maxlength="20" placeholder="891"/>
            </div>
          </div>
          <p class="hint" id="instagram-sync-status" style="margin-top:10px">
            Estos valores manuales se muestran si Instagram no está disponible.
          </p>
          <div class="btn-row">
            <button type="submit" class="btn btn-primary">Guardar Instagram</button>
            <button type="button" class="btn btn-secondary" id="btn-sync-instagram">Sincronizar desde Instagram</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Redes sociales -->
    <div class="card">
      <div class="card-bar">
        <span class="cb-icon">✦</span>
        <span class="cb-title">Redes sociales</span>
      </div>
      <div class="card-body">
        <div id="redes-editor">
          <p style="font-size:13px;color:var(--li2)">Cargando redes... </p>
        </div>
        <div class="btn-row">
          <button class="btn btn-primary" id="btn-save-redes">Guardar Redes</button>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-bar">
        <span class="cb-icon">✦</span>
        <span class="cb-title">Correo Electrónico y SMTP</span>
      </div>
      <div class="card-body">
        <form id="form-configuracion" enctype="multipart/form-data">
          <div class="fg">
            <div class="fgroup">
              <label class="flabel">Correo de destino</label>
              <input class="finput" type="email" name="correo_destino" id="cfg-correo" maxlength="255" placeholder="correo@ejemplo.com"/>
            </div>
            <div class="fgroup">
              <label class="flabel">Usuario SMTP de Gmail</label>
              <input class="finput" type="email" name="smtp_usuario" id="cfg-smtp-usuario" maxlength="255" placeholder="tu_cuenta@gmail.com" autocomplete="off"/>
            </div>
            <div class="fgroup">
              <label class="flabel">Contraseña de aplicación de Gmail</label>
              <input class="finput" type="password" name="smtp_password" id="cfg-smtp-password" maxlength="255" placeholder="Dejar vacío para conservar" autocomplete="new-password"/>
            </div>
          </div>
          <div class="btn-row">
            <button type="submit" class="btn btn-primary">Guardar configuración</button>
            <button type="button" class="btn btn-secondary" id="btn-probar-smtp">Probar SMTP</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-bar">
        <span class="cb-icon">✦</span>
        <span class="cb-title">TV Channel</span>
      </div>
      <div class="card-body">
        <form id="form-tv" enctype="multipart/form-data">
          <div class="fg">
            <div class="fgroup">
              <label class="flabel">Tipo de canal</label>
              <select class="fselect" name="tv_canal_tipo" id="cfg-tv-tipo">
                <option value="imagen">Imagen / GIF</option>
                <option value="video">Video MP4 / WebM</option>
                <option value="youtube">YouTube</option>
              </select>
            </div>
            <div class="fgroup">
              <label class="flabel">URL / enlace de YouTube</label>
              <input class="finput" type="text" name="tv_canal_media" id="cfg-tv-media" maxlength="500" placeholder="Pega una URL o ruta de uploads/tv/..."/>
            </div>
            <div class="fgroup full">
              <label class="flabel">Subir imagen o video</label>
              <label class="file-lbl">
                Elegir archivo
                <input type="file" name="tv_archivo" id="cfg-tv-archivo" accept=".jpg,.jpeg,.png,.webp,.gif,.mp4,.webm"/>
              </label>
            </div>
          </div>
          <div class="btn-row">
            <button type="submit" class="btn btn-primary">Guardar TV Channel</button>
          </div>
        </form>
      </div>
    </div>

  </div><!-- /panel-perfil -->

  <!-- ════════════════════════════════════════════════════════
       PESTAÑA 2 — FOTOS Y VIDEOS
  ════════════════════════════════════��═══════════════════ -->
  <div class="tab-panel" id="panel-contenido">
    <p class="section-heading">Portfolio / Publicaciones</p>

    <!-- Formulario nuevo / editar -->
    <div class="card">
      <div class="card-bar">
        <span class="cb-icon">✦</span>
        <span class="cb-title" id="form-proyecto-title">Nuevo proyecto</span>
      </div>
      <div class="card-body">
        <form id="form-proyecto" enctype="multipart/form-data">
          <input type="hidden" name="_method" value="POST"/>
          <input type="hidden" name="proyecto_id" id="proy-id" value=""/>
          <div class="fg">

            <div class="fgroup">
              <label class="flabel">Título *</label>
              <input class="finput" type="text" name="titulo" id="proy-titulo"
                     maxlength="150" placeholder="Nombre del proyecto..." required/>
            </div>
            <div class="fgroup">
              <label class="flabel">Categoría *</label>
              <select class="fselect" name="categoria_id" id="proy-cat">
                <?php foreach($categorias as $c): ?>
                  <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="fgroup full">
              <label class="flabel">Descripción</label>
              <textarea class="ftextarea" name="descripcion" id="proy-desc"
                        placeholder="Cuéntanos sobre este proyecto"></textarea>
            </div>

            <div class="fgroup">
              <label class="flabel">Plataforma *</label>
              <select class="fselect" name="plataforma" id="proy-plataforma">
                <option value="local">Archivo local</option>
                <option value="youtube">YouTube</option>
                <option value="instagram">Instagram</option>
                <option value="tiktok">TikTok</option>
                <option value="pinterest">Pinterest</option>
                <option value="web">Web</option>
              </select>
            </div>
            <div class="fgroup">
              <label class="flabel">Orden <span class="hint">(menor = primero)</span></label>
              <input class="finput" type="number" name="orden" id="proy-orden"
                     value="0" min="0" max="999"/>
            </div>

            <div class="fgroup full">
              <label class="flabel">
                Archivo local
                <span class="hint">(.jpg .jpeg .png .webp .gif .mp4 .webm — máx. 50 MB)</span>
              </label>
              <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
                <label class="file-lbl">
                  Elegir archivo
                  <input type="file" name="archivo" id="proy-archivo-input"
                         accept=".jpg,.jpeg,.png,.webp,.gif,.mp4,.webm"/>
                </label>
                <img id="proy-prev" class="thumb-prev" src="" alt="Vista previa del archivo" loading="lazy" referrerpolicy="no-referrer" onerror="this.onerror=null;this.hidden=true;"/>
                <span id="proy-prev-label" style="font-size:12px;color:var(--li2)"></span>
              </div>
            </div>

            <div class="fgroup full">
              <label class="flabel">
                Enlace externo
                <span class="hint">(Instagram, TikTok, YouTube, Pinterest o Web)</span>
              </label>
              <input class="finput" type="url" name="url_externa" id="proy-url"
                     maxlength="500" placeholder="https://..."/>
            </div>

            <div class="fgroup full" id="proy-portada-wrap">
              <label class="flabel">
                Portada / miniatura
                <span class="hint">(URL de imagen opcional, separada del enlace externo)</span>
              </label>
              <input class="finput" type="text" name="portada_url" id="proy-portada-url"
                     maxlength="500" placeholder="https://... o uploads/proyectos/..."/>
              <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:8px">
                <label class="file-lbl">
                  Elegir portada
                  <input type="file" name="portada" id="proy-portada-input"
                         accept=".jpg,.jpeg,.png,.webp,.gif"/>
                </label>
                <img id="proy-portada-prev" class="thumb-prev" src="" alt="Vista previa de portada" loading="lazy" referrerpolicy="no-referrer" onerror="this.onerror=null;this.hidden=true;"/>
              </div>
            </div>

          </div>
          <div class="btn-row">
            <button type="submit" class="btn btn-primary" id="btn-proy-submit">
               Publicar
            </button>
            <button type="button" class="btn btn-secondary" id="btn-proy-cancel"
                    style="display:none">✕ Cancelar</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Galería existente -->
    <div class="card">
      <div class="card-bar">
        <span class="cb-icon">✦</span>
        <span class="cb-title">Galería</span>
      </div>
      <div class="card-body">
        <div class="gallery" id="gallery-proyectos">
          <p style="font-size:13px;color:var(--li2)">Cargando proyectos... </p>
        </div>
      </div>
    </div>

  </div><!-- /panel-contenido -->

  <!-- ════════════════════════════════════════════════════════
       PESTAÑA 3 — MAPA DE LUGARES
  ════════════════════════════════════════════════════════ -->
  <div class="tab-panel" id="panel-lugares">
    <p class="section-heading">Gestionar Lugares Visitados</p>

    <!-- CTA visible para agregar -->
    <div style="margin-bottom:14px">
      <button class="btn btn-primary" id="btn-show-add-lugar" style="font-size:9px;padding:11px 20px">
        ✦ + Agregar Ubicación
      </button>
    </div>

    <!-- Formulario nuevo lugar (oculto por defecto) -->
    <div class="card" id="card-lugar-form" style="display:none">
      <div class="card-bar">
        <span class="cb-icon">✦</span>
        <span class="cb-title" id="lugar-form-title">Nuevo lugar</span>
      </div>
      <div class="card-body">
        <form id="form-lugar" enctype="multipart/form-data">
          <input type="hidden" name="_method" value="POST"/>
          <input type="hidden" name="lugar_id" id="lugar-id" value=""/>
          <div class="fg">

            <div class="fgroup">
              <label class="flabel">Nombre del lugar *</label>
              <input class="finput" type="text" name="nombre" id="lg-nombre"
                     maxlength="150" placeholder="París" required/>
            </div>
            <div class="fgroup">
              <label class="flabel">Fecha de visita</label>
              <input class="finput" type="date" name="fecha_visita" id="lg-fecha"/>
            </div>
            <div class="fgroup full">
              <label class="flabel">Reseña del lugar</label>
              <textarea class="ftextarea" name="resena" id="lg-resena" rows="3"
                        placeholder="¿Cómo fue? ¿Qué comiste? ¿Qué viste? "></textarea>
            </div>

            <!-- Foto del lugar -->
            <div class="fgroup full">
              <label class="flabel">Foto del lugar</label>
              <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
                <label class="file-lbl">
                   Elegir foto
                  <input type="file" name="foto" id="lg-foto-input"
                         accept=".jpg,.jpeg,.png,.webp"/>
                </label>
                <img id="lg-foto-prev" class="thumb-prev" src="" alt="Preview foto lugar"/>
              </div>
            </div>

            <!-- Mini-mapa + coordenadas -->
            <div class="fgroup full">
              <label class="flabel">
                 Coordenadas
                <span class="hint">— Haz clic en el mapa oscuro para fijar el pin</span>
              </label>
              <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:8px">
                <div style="flex:1;min-width:130px">
                  <span class="flabel" style="font-size:7px;margin-bottom:4px;display:block">Latitud</span>
                  <input class="finput" type="number" step="any"
                         name="latitud" id="lg-lat" placeholder="48.8566"/>
                </div>
                <div style="flex:1;min-width:130px">
                  <span class="flabel" style="font-size:7px;margin-bottom:4px;display:block">Longitud</span>
                  <input class="finput" type="number" step="any"
                         name="longitud" id="lg-lng" placeholder="2.3522"/>
                </div>
              </div>
              <div id="map-picker"></div>
              <p class="coord-info" id="coord-info">
                 Haz clic en el mapa para elegir la ubicación
              </p>
            </div>

          </div>
          <div class="btn-row">
            <button type="submit" class="btn btn-primary" id="btn-lugar-submit">
               Guardar Lugar
            </button>
            <button type="button" class="btn btn-secondary" id="btn-lugar-cancel">
              ✕ Cancelar
            </button>
          </div>
        </form>
      </div>
    </div><!-- /card-lugar-form -->

    <!-- Lista de lugares guardados -->
    <div class="card">
      <div class="card-bar">
        <span class="cb-icon">✦</span>
        <span class="cb-title">Lugares guardados</span>
      </div>
      <div class="card-body">
        <div class="twrap">
          <table>
            <thead>
              <tr>
                <th>Foto</th>
                <th>Lugar</th>
                <th>Coordenadas</th>
                <th>Fecha</th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody id="tbody-lugares">
              <tr><td colspan="5" style="text-align:center;color:var(--li2);padding:16px">
                Cargando lugares... 
              </td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </div><!-- /panel-lugares -->

  <!-- ════════════════════════════════════════════════════════
       PESTAÑA 4 — PRODUCTOS DE LA TIENDITA
  ════════════════════════════════════════════════════════ -->
  <section class="tab-panel" id="panel-productos">
    <p class="section-heading">Gestionar Productos de la Tiendita</p>

    <div class="card">
      <div class="card-bar">
        <span class="cb-icon">✦</span>
        <span class="cb-title" id="form-producto-title">Nuevo producto</span>
      </div>
      <div class="card-body">
        <form id="form-producto" enctype="multipart/form-data">
          <input type="hidden" name="id" id="prod-id" value=""/>
          <div class="fg">
            <div class="fgroup">
              <label class="flabel">Nombre del producto *</label>
              <input class="finput" type="text" name="nombre" id="prod-nombre" maxlength="120" placeholder="MINI TV RETRO..." required/>
            </div>
            <div class="fgroup">
              <label class="flabel">Subtítulo</label>
              <input class="finput" type="text" name="subtitulo" id="prod-subtitulo" maxlength="160" placeholder="VINTAGE DESK DECOR"/>
            </div>
            <div class="fgroup full">
              <label class="flabel">Descripción</label>
              <textarea class="ftextarea" name="descripcion" id="prod-descripcion" rows="3" maxlength="1000" placeholder="Describe el producto, materiales o detalles..."></textarea>
            </div>
            <div class="fgroup">
              <label class="flabel">Cintillo / Badge</label>
              <select class="fselect" name="etiqueta_badge" id="prod-badge">
                <option>EXCLUSIVE!</option>
                <option>FRESH!</option>
                <option>★ HOT ★</option>
                <option>HEARTWARMING</option>
                <option>!! TOP SECRET !!</option>
                <option>COMING SOON</option>
                <option>100% GUARANTEED</option>
              </select>
            </div>
            <div class="fgroup">
              <label class="flabel">Precio MXN *</label>
              <input class="finput" type="number" name="precio" id="prod-precio" min="0" step="0.01" placeholder="180.00" required/>
            </div>
            <div class="fgroup">
              <label class="flabel">Orden <span class="hint">(menor = primero)</span></label>
              <input class="finput" type="number" name="orden" id="prod-orden" min="0" value="0"/>
            </div>
            <div class="fgroup" style="justify-content:center">
              <label class="check-lbl"><input type="checkbox" name="agotado" id="prod-agotado"/> Producto agotado</label>
            </div>
            <div class="fgroup full">
              <label class="flabel">Imagen del producto <span class="hint">(opcional — .jpg .png .webp .gif — máx. 5 MB)</span></label>
              <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
                <label class="file-lbl">
                   Subir imagen
                  <input type="file" name="imagen" id="prod-imagen-input" accept=".jpg,.jpeg,.png,.webp,.gif"/>
                </label>
                <img id="prod-prev" class="thumb-prev" src="" alt="Vista previa del producto"/>
                <span id="prod-prev-label" style="font-size:12px;color:var(--li2)">Vista previa</span>
                <input type="hidden" id="prod-imagen-actual" value=""/>
              </div>
            </div>
            <div class="fgroup full">
              <label class="flabel" for="prod-imagen-url">O pega una URL o ruta de imagen</label>
              <input class="finput" type="text" name="imagen_url" id="prod-imagen-url" placeholder="https://... o uploads/productos/..."/>
            </div>
          </div>
          <div class="btn-row">
            <button type="submit" class="btn btn-primary" id="btn-prod-submit">Crear Producto</button>
            <button type="button" class="btn btn-secondary" id="btn-prod-cancel" hidden>✕ Cancelar</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-bar">
        <span class="cb-icon">✦</span>
        <span class="cb-title">Catálogo de productos</span>
      </div>
      <div class="card-body">
        <div class="gallery" id="gallery-productos">
          <p style="font-size:13px;color:var(--li2)">Cargando productos... </p>
        </div>
      </div>
    </div>
  </section>

  <section class="tab-panel" id="panel-pedidos">
    <p class="section-heading">Pedidos de la Tiendita</p>
    <div class="twrap">
      <table>
        <thead>
          <tr>
            <th>Folio</th>
            <th>Cliente</th>
            <th>Correo</th>
            <th>Dirección y notas</th>
            <th>Productos</th>
            <th>Total</th>
            <th>Estado del correo</th>
            <th>Fecha</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody id="tbody-pedidos-tienda">
          <tr><td colspan="9" style="text-align:center;color:var(--li2);padding:16px">Cargando pedidos... </td></tr>
        </tbody>
      </table>
    </div>
  </section>

  <section class="tab-panel" id="panel-anuncios">
    <p class="section-heading">Tablón de Anuncios</p>
    <div class="card">
      <div class="card-bar">
        <span class="cb-icon">✦</span>
        <span class="cb-title" id="anuncio-form-title">Nuevo anuncio</span>
      </div>
      <div class="card-body">
        <form id="form-anuncio">
          <input type="hidden" name="id" id="anuncio-id"/>
          <div class="fg">
            <div class="fgroup">
              <label class="flabel">Categoría</label>
              <select class="fselect" name="categoria" id="anuncio-categoria" required>
                <option value="Nueva Collab">Nueva Collab</option>
                <option value="Nueva Publicación">Nueva Publicación</option>
                <option value="Mensaje">Mensaje</option>
                <option value="Tiendita">Tiendita</option>
              </select>
            </div>
            <div class="fgroup">
              <label class="flabel">Fecha de publicación</label>
              <input class="finput" type="datetime-local" name="fecha_publicacion" id="anuncio-fecha"/>
            </div>
            <div class="fgroup full">
              <label class="flabel">Título</label>
              <input class="finput" type="text" name="titulo" id="anuncio-titulo" maxlength="150" required/>
            </div>
            <div class="fgroup full">
              <label class="flabel">Contenido</label>
              <textarea class="ftextarea" name="contenido" id="anuncio-contenido" rows="4" maxlength="5000" required></textarea>
            </div>
          </div>
          <div class="btn-row">
            <button type="submit" class="btn btn-primary" id="btn-anuncio-submit">Publicar anuncio</button>
            <button type="button" class="btn btn-secondary" id="btn-anuncio-cancel" hidden>✕ Cancelar</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-bar">
        <span class="cb-icon">✦</span>
        <span class="cb-title">Anuncios activos</span>
      </div>
      <div class="card-body">
        <div class="twrap">
          <table>
            <thead>
              <tr><th>Categoría</th><th>Título</th><th>Contenido</th><th>Publicación</th><th>Acciones</th></tr>
            </thead>
            <tbody id="tbody-anuncios">
              <tr><td colspan="5" style="text-align:center;color:var(--li2);padding:16px">Cargando anuncios...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </section>

</main><!-- /main -->

<!-- Toast -->
<div id="toast"></div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function(){
'use strict';

/* ── Utilidades ──────────────────────────────────────────── */
const qs  = (s,c=document) => c.querySelector(s);
const qsa = (s,c=document) => [...c.querySelectorAll(s)];

function sinEmoji(value){
  return String(value??'')
    .replace(/[\p{Extended_Pictographic}\u{1F1E6}-\u{1F1FF}]/gu,'')
    .replace(/[\uFE0E\uFE0F\u200D\u20E3]/g,'')
    .replace(/[ \t]{2,}/g,' ')
    .trim();
}

function toast(msg, tipo='ok'){
  const t=qs('#toast');
  t.textContent=sinEmoji(msg); t.className=`show ${tipo}`;
  clearTimeout(t._t);
  t._t=setTimeout(()=>t.classList.remove('show'),3400);
}

function esc(s){
  return sinEmoji(s).replace(/&/g,'&amp;').replace(/</g,'&lt;')
    .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function btnLoad(btn,on){
  if(on){btn._orig=btn.innerHTML;btn.innerHTML='<span class="sp"></span>';btn.disabled=true;}
  else{btn.innerHTML=btn._orig||btn.innerHTML;btn.disabled=false;}
}

function setupPrev(inputId,prevId,labelId){
  const inp=qs('#'+inputId), prev=qs('#'+prevId), lbl=labelId?qs('#'+labelId):null;
  if(!inp||!prev)return;
  inp.addEventListener('change',()=>{
    const f=inp.files[0]; if(!f){prev.style.display='none';return;}
    if(lbl)lbl.textContent=f.name;
    if(f.type.startsWith('image/')){
      prev.src=URL.createObjectURL(f);
      prev.classList.add('show');
    }
  });
}

/* ── Tabs ────────────────────────────────────────────────── */
qsa('.tab-btn').forEach(btn=>{
  btn.addEventListener('click',()=>{
    qsa('.tab-btn').forEach(b=>b.classList.remove('active'));
    qsa('.tab-panel').forEach(p=>p.classList.remove('active'));
    btn.classList.add('active');
    qs('#panel-'+btn.dataset.tab).classList.add('active');
    if(btn.dataset.tab==='lugares') initMapPicker();
    if(btn.dataset.tab==='productos') loadProductos();
    if(btn.dataset.tab==='pedidos') loadPedidosTienda();
    if(btn.dataset.tab==='anuncios') loadAnuncios();
  });
});

/* ══════════════════════════════════════════════════════════
   PESTAÑA 1 — PERFIL
══════════════════════════════════════════════════════════ */
let redesData=[];

async function loadPerfil(){
  try{
    const r=await fetch('api/admin/perfil.php',{credentials:'same-origin'});
    const j=await r.json();
    if(!j.ok) throw new Error(j.error);
    const p=j.data.perfil||{};
    const sv=(id,v)=>{const e=qs('#'+id);if(e)e.value=v??'';};
    sv('p-nombre',p.nombre); sv('p-handle',p.handle);
    sv('p-subtitulo',p.subtitulo); sv('p-ubicacion',p.ubicacion);
    sv('p-bio',p.bio); sv('p-quote',p.fav_quote);
    sv('p-tags',p.tags); sv('p-caption',p.foto_caption);
    sv('p-posts',p.stat_posts); sv('p-segs',p.stat_seguidores); sv('p-sigos',p.stat_siguiendo);
    sv('p-instagram-url',p.instagram_url); sv('p-ig-posts',p.ig_posts);
    sv('p-ig-seguidores',p.ig_seguidores); sv('p-ig-siguiendo',p.ig_siguiendo);
    qs('#instagram-sync-status').textContent=p.ig_actualizado_en
      ? 'Última sincronización: '+p.ig_actualizado_en+'. Los valores manuales siguen disponibles.'
      : 'Estos valores manuales se muestran si Instagram no está disponible.';

    // Vista previa
    updateLivePreview(p);

    if(p.foto_url) qs('#p-foto-actual').textContent=' '+p.foto_url;
    redesData=j.data.redes||[];
    if(!p.instagram_url){
      const ig=redesData.find(r=>String(r.data_red||'').toLowerCase()==='ig');
      if(ig) sv('p-instagram-url',ig.url);
    }
    renderRedes(redesData);
  }catch(e){toast('Error cargando perfil: '+e.message,'err');}
}

function updateLivePreview(p){
  if(!p)return;
  if(p.nombre) qs('#prev-name').textContent='✦ '+sinEmoji(p.nombre)+' ✦';
  if(p.handle) qs('#prev-handle').textContent=sinEmoji(p.handle);
  if(p.bio){
    qs('#prev-bio').textContent=sinEmoji(p.bio).substring(0,120)+(p.bio.length>120?'...':'');
  }
  if(p.foto_url){
    const wrap=qs('#prev-photo-wrap');
    wrap.innerHTML=`<img src="${esc(p.foto_url)}" alt="foto perfil" style="width:110px;height:110px;object-fit:cover;border-radius:3px"/>`;
  }
}

// Actualizar preview en tiempo real al escribir
['p-nombre','p-handle','p-bio'].forEach(id=>{
  const el=qs('#'+id); if(!el)return;
  el.addEventListener('input',()=>{
    if(id==='p-nombre') qs('#prev-name').textContent='✦ '+sinEmoji(el.value)+' ✦';
    if(id==='p-handle') qs('#prev-handle').textContent=sinEmoji(el.value);
    if(id==='p-bio')    qs('#prev-bio').textContent=sinEmoji(el.value).substring(0,120)+(el.value.length>120?'...':'');
  });
});

// Preview foto en vista previa también
qs('#p-foto-input').addEventListener('change',()=>{
  const f=qs('#p-foto-input').files[0]; if(!f)return;
  const url=URL.createObjectURL(f);
  qs('#p-foto-prev').src=url; qs('#p-foto-prev').classList.add('show');
  qs('#p-foto-actual').textContent=f.name;
  const wrap=qs('#prev-photo-wrap');
  wrap.innerHTML=`<img src="${url}" style="width:110px;height:110px;object-fit:cover;border-radius:3px"/>`;
});

function renderRedes(redes){
  const wrap=qs('#redes-editor');
  if(!redes.length){wrap.innerHTML='<p style="font-size:13px;color:var(--li2)">Sin redes registradas.</p>';return;}
  wrap.innerHTML=redes.map(r=>`
    <div class="red-row" data-id="${r.id}">
      <div class="red-emoji">✦</div>
      <div>
        <div class="flabel" style="font-size:6px;margin-bottom:3px">${esc(r.nombre)}</div>
        <input class="finput" type="text" data-field="nombre" value="${esc(r.nombre)}" maxlength="80"/>
      </div>
      <div>
        <div class="flabel" style="font-size:6px;margin-bottom:3px">Handle</div>
        <input class="finput" type="text" data-field="handle" value="${esc(r.handle)}" maxlength="120"/>
      </div>
      <div>
        <div class="flabel" style="font-size:6px;margin-bottom:3px">URL</div>
        <input class="finput" type="url" data-field="url" value="${esc(r.url)}" maxlength="300"/>
      </div>
    </div>`).join('');
}

qs('#btn-save-redes').addEventListener('click',async()=>{
  const btn=qs('#btn-save-redes'); btnLoad(btn,true);
  const redes=qsa('#redes-editor .red-row').map(row=>({
    id:row.dataset.id,
    nombre:qs('[data-field="nombre"]',row).value,
    handle:qs('[data-field="handle"]',row).value,
    url:qs('[data-field="url"]',row).value,
  }));
  const fd=new FormData();
  fd.append('redes',JSON.stringify(redes));
  try{
    const r=await fetch('api/admin/perfil.php',{method:'POST',body:fd,credentials:'same-origin'});
    const j=await r.json();
    toast(j.ok?'Redes actualizadas':j.error,j.ok?'ok':'err');
  }catch(e){toast('Error: '+e.message,'err');}
  btnLoad(btn,false);
});

qs('#form-perfil').addEventListener('submit',async(e)=>{
  e.preventDefault();
  const btn=qs('#form-perfil [type="submit"]'); btnLoad(btn,true);
  const fd=new FormData(e.target);
  const redesJson=JSON.stringify(qsa('#redes-editor .red-row').map(row=>({
    id:row.dataset.id,
    nombre:qs('[data-field="nombre"]',row).value,
    handle:qs('[data-field="handle"]',row).value,
    url:qs('[data-field="url"]',row).value,
  })));
  fd.append('redes',redesJson);
  try{
    const r=await fetch('api/admin/perfil.php',{method:'POST',body:fd,credentials:'same-origin'});
    const j=await r.json();
    if(j.ok){
      toast('Perfil guardado con éxito');
      if(j.foto_url){
        qs('#p-foto-actual').textContent=' '+j.foto_url;
        qs('#prev-photo-wrap').innerHTML=`<img src="${esc(j.foto_url)}" style="width:110px;height:110px;object-fit:cover;border-radius:3px"/>`;
      }
    } else toast(j.error||'Error al guardar','err');
  }catch(e){toast('Error de red: '+e.message,'err');}
  btnLoad(btn,false);
});

async function guardarInstagram(){
  const r=await fetch('api/admin/perfil.php',{
    method:'POST',body:new FormData(qs('#form-instagram')),credentials:'same-origin'
  });
  const j=await r.json();
  if(!j.ok){
    toast(j.error||'No se pudo guardar Instagram','err');
    qs('#instagram-sync-status').textContent=j.error||'No se pudo guardar Instagram.';
    return false;
  }
  toast('Datos de Instagram guardados');
  return true;
}

qs('#form-instagram').addEventListener('submit',async e=>{
  e.preventDefault();
  const btn=qs('#form-instagram [type="submit"]'); btnLoad(btn,true);
  try{await guardarInstagram();}
  catch(e){toast('Error de red: '+e.message,'err');}
  finally{btnLoad(btn,false);}
});

qs('#btn-sync-instagram').addEventListener('click',async()=>{
  const btn=qs('#btn-sync-instagram'); btnLoad(btn,true);
  qs('#instagram-sync-status').textContent='Consultando el perfil público de Instagram...';
  try{
    if(!await guardarInstagram())return;
    const r=await fetch('api/sync_instagram.php',{
      method:'POST',body:new URLSearchParams({forzar:'1'}),credentials:'same-origin'
    });
    const j=await r.json();
    if(!j.ok){
      qs('#instagram-sync-status').textContent=j.error||'No se pudo sincronizar. Se conservan los valores manuales.';
      toast(j.error||'No se pudo sincronizar Instagram','err');
      return;
    }
    const p=j.data||{};
    qs('#p-ig-posts').value=p.ig_posts??'';
    qs('#p-ig-seguidores').value=p.ig_seguidores??'';
    qs('#p-ig-siguiendo').value=p.ig_siguiendo??'';
    qs('#instagram-sync-status').textContent='Sincronización completada: '+(p.ig_actualizado_en||'ahora')+'.';
    toast(j.mensaje||'Instagram sincronizado');
  }catch(e){
    qs('#instagram-sync-status').textContent='Error de red. Se conservan los valores manuales.';
    toast('Error de red: '+e.message,'err');
  }finally{btnLoad(btn,false);}
});

async function loadConfiguracion(){
  try{
    const r=await fetch('api/admin/configuracion.php',{credentials:'same-origin'});
    const j=await r.json();
    if(!j.ok) throw new Error(j.error);
    const c=j.data||{};
    const sv=(id,v)=>{const e=qs('#'+id);if(e)e.value=v??'';};
    sv('cfg-correo',c.correo_destino);
    sv('cfg-smtp-usuario',c.smtp_usuario);
    sv('cfg-smtp-password','');
    if(c.smtp_configurada) qs('#cfg-smtp-password').placeholder='Contraseña guardada; dejar vacío para conservar';
    sv('cfg-tv-tipo',c.tv_canal_tipo||'video');
    sv('cfg-tv-media',c.tv_canal_media);
  }catch(e){toast('Error cargando configuración: '+e.message,'err');}
}

async function guardarConfiguracion(formId){
  const form=qs('#'+formId);
  const button=form.querySelector('[type="submit"]');
  btnLoad(button,true);
  try{
    const r=await fetch('api/admin/configuracion.php',{
      method:'POST',body:new FormData(form),credentials:'same-origin'
    });
    const j=await r.json();
    toast(j.ok?'Configuración guardada':j.error,j.ok?'ok':'err');
    if(j.ok) await loadConfiguracion();
    return j.ok;
  }catch(e){toast('Error de red: '+e.message,'err');return false;}
  finally{btnLoad(button,false);}
}

qs('#form-configuracion').addEventListener('submit',e=>{
  e.preventDefault();
  guardarConfiguracion('form-configuracion');
});

qs('#btn-probar-smtp').addEventListener('click',async()=>{
  const btn=qs('#btn-probar-smtp'); btnLoad(btn,true);
  try{
    if(!await guardarConfiguracion('form-configuracion'))return;
    const r=await fetch('api/admin/probar_smtp.php',{method:'POST',credentials:'same-origin'});
    const j=await r.json();
    toast(j.ok?j.mensaje:(j.error||'No se pudo probar SMTP'),j.ok?'ok':'err');
  }catch(e){toast('Error de red: '+e.message,'err');}
  finally{btnLoad(btn,false);}
});

qs('#form-tv').addEventListener('submit',e=>{
  e.preventDefault();
  guardarConfiguracion('form-tv');
});

/* ══════════════════════════════════════════════════════════
   PESTAÑA 2 — PROYECTOS
══════════════════════════════════════════════════════════ */
let proyectosData=[];

async function loadProyectos(){
  try{
    const r=await fetch('api/admin/proyectos.php',{credentials:'same-origin'});
    const j=await r.json();
    if(!j.ok) throw new Error(j.error);
    proyectosData=j.data;
    renderGaleria(proyectosData);
  }catch(e){toast('Error proyectos: '+e.message,'err');}
}

function projectPlatform(p){
  const declared=String(p.plataforma||'').toLowerCase();
  if(declared&&declared!=='local')return declared;
  const url=String(p.url_externa||p.media_url||'');
  try{
    const host=new URL(url,window.location.href).hostname.toLowerCase();
    if(host.includes('youtube.com')||host.includes('youtu.be'))return 'youtube';
    if(host.includes('instagram.com'))return 'instagram';
    if(host.includes('tiktok.com'))return 'tiktok';
    if(host.includes('pinterest.'))return 'pinterest';
    if(declared==='web'||/^(?:https?:)?\/\//i.test(url))return 'web';
  }catch{}
  return declared||'local';
}

function safeProjectImage(value){
  const url=String(value||'').trim();
  return /^(https?:\/\/|\/|imagenes\/|imagenes random\/|uploads\/|\.\/|\.\.\/)/i.test(url)?url:'';
}

function projectPlatformLabel(p){
  const platform=projectPlatform(p);
  const labels={youtube:'YouTube',instagram:'Instagram',tiktok:'TikTok',pinterest:'Pinterest',web:'Web',local:p.tipo_media==='video'?'Video local':'Archivo local'};
  return labels[platform]||'Publicación';
}

function renderGaleria(ps){
  const g=qs('#gallery-proyectos');
  const activos=ps.filter(p=>p.activo!='0');
  if(!activos.length){
    g.innerHTML='<p style="font-size:13px;color:var(--li2)">Sin proyectos aún. Sube el primero.</p>';
    return;
  }
  g.innerHTML=activos.map(p=>{
    const platform=projectPlatform(p);
    const cover=safeProjectImage(p.portada_url||(platform==='local'&&p.tipo_media!=='video'?p.media_url:''));
    const title=esc(p.titulo||'');
    const label=esc(projectPlatformLabel(p));
    const fallback=`<div class="gthumb-vid" hidden><span>${label}</span><strong>${title}</strong></div>`;
    const media=cover
      ?`<img class="gthumb" src="${esc(cover)}" alt="${title}" loading="lazy" referrerpolicy="no-referrer" onerror="this.onerror=null;this.hidden=true;const f=this.nextElementSibling;if(f)f.hidden=false;"/>${fallback}`
      :fallback.replace(' hidden','');
    return `<div class="gitem">
      ${media}
      <div class="ginfo">
        <p class="gtitle" title="${title}">${title}</p>
        <p class="gcat">${esc(p.categoria_nombre||'—')} · ${label}</p>
        <div class="gactions">
          <button class="btn btn-secondary btn-sm" onclick="editarProyecto(${p.id})">Editar</button>
          <button class="btn btn-danger btn-sm" onclick="eliminarProyecto(${p.id})">Eliminar</button>
        </div>
      </div>
    </div>`;
  }).join('');
}

qs('#proy-archivo-input').addEventListener('change',()=>{
  const f=qs('#proy-archivo-input').files[0]; if(!f)return;
  const isVid=f.type.startsWith('video/');
  qs('#proy-portada-wrap').style.display='block';
  qs('#proy-prev-label').textContent=f.name;
  if(!isVid){
    qs('#proy-prev').src=URL.createObjectURL(f);
    qs('#proy-prev').classList.add('show');
  } else {
    qs('#proy-prev').classList.remove('show');
  }
});

qs('#proy-portada-url').addEventListener('input',()=>{
  const url=safeProjectImage(qs('#proy-portada-url').value);
  const prev=qs('#proy-portada-prev');
  if(url){prev.src=url;prev.classList.add('show');}
  else prev.classList.remove('show');
});

setupPrev('proy-portada-input','proy-portada-prev',null);

qs('#form-proyecto').addEventListener('submit',async(e)=>{
  e.preventDefault();
  const btn=qs('#btn-proy-submit'); btnLoad(btn,true);
  const idVal=qs('#proy-id').value;
  const fd=new FormData(e.target);
  if(idVal){fd.set('_method','PUT');fd.append('id',idVal);}
  try{
    const r=await fetch('api/admin/proyectos.php',{method:'POST',body:fd,credentials:'same-origin'});
    const j=await r.json();
    if(j.ok){toast(j.mensaje||'Guardado');resetProy();loadProyectos();}
    else toast(j.error||'Error al guardar','err');
  }catch(e){toast('Error: '+e.message,'err');}
  btnLoad(btn,false);
});

qs('#btn-proy-cancel').addEventListener('click',resetProy);

function resetProy(){
  qs('#form-proyecto').reset();
  qs('#proy-id').value='';
  qs('#proy-plataforma').value='local';
  qs('#btn-proy-submit').textContent='Publicar';
  qs('#btn-proy-cancel').style.display='none';
  qs('#form-proyecto-title').textContent='Nuevo proyecto';
  qs('#proy-portada-wrap').style.display='block';
  qs('#proy-prev').classList.remove('show');
  qs('#proy-prev').removeAttribute('src');
  qs('#proy-portada-prev').classList.remove('show');
  qs('#proy-portada-prev').removeAttribute('src');
  qs('#proy-prev-label').textContent='';
}

window.editarProyecto=function(id){
  const p=proyectosData.find(x=>x.id==id); if(!p)return;
  const platform=projectPlatform(p);
  const external=platform!=='local';
  const url=external?String(p.url_externa||''):'';
  const cover=safeProjectImage(p.portada_url||(!external&&p.tipo_media!=='video'?p.media_url:''));
  qs('#proy-id').value=id;
  qs('#proy-titulo').value=p.titulo;
  qs('#proy-desc').value=p.descripcion||'';
  qs('#proy-cat').value=p.categoria_id||'';
  qs('#proy-orden').value=p.orden||0;
  qs('#proy-plataforma').value=platform;
  qs('#proy-url').value=url;
  qs('#proy-portada-url').value=p.portada_url||'';
  qs('#proy-portada-wrap').style.display='block';
  qs('#proy-prev-label').textContent=external?'Publicación externa':(p.media_url||'');
  if(!external&&p.tipo_media!=='video'&&safeProjectImage(p.media_url)){
    qs('#proy-prev').src=p.media_url;qs('#proy-prev').classList.add('show');
  }else qs('#proy-prev').classList.remove('show');
  if(cover){qs('#proy-portada-prev').src=cover;qs('#proy-portada-prev').classList.add('show');}
  else qs('#proy-portada-prev').classList.remove('show');
  qs('#btn-proy-submit').textContent='Actualizar';
  qs('#btn-proy-cancel').style.display='inline-flex';
  qs('#form-proyecto-title').textContent='Editar proyecto';
  qs('#panel-contenido .card').scrollIntoView({behavior:'smooth',block:'start'});
};

window.eliminarProyecto=async function(id){
  if(!confirm('¿Eliminar este proyecto y sus archivos subidos? Esta acción no se puede deshacer.'))return;
  const fd=new FormData(); fd.append('_method','DELETE'); fd.append('id',id);
  try{
    const r=await fetch('api/admin/proyectos.php',{method:'POST',body:fd,credentials:'same-origin'});
    const j=await r.json();
    toast(j.ok?'Proyecto eliminado':j.error,j.ok?'ok':'err');
    if(j.ok) loadProyectos();
  }catch(e){toast('Error: '+e.message,'err');}
};

/* ══════════════════════════════════════════════════════════
   PESTAÑA 3 — LUGARES
══════════════════════════════════════════════════════════ */
let lugaresData=[], mapPicker=null, mapPin=null;

/* Botón "+ Agregar Ubicación" */
qs('#btn-show-add-lugar').addEventListener('click',()=>{
  resetLugar();
  const card=qs('#card-lugar-form');
  card.style.display='block';
  card.scrollIntoView({behavior:'smooth',block:'start'});
  setTimeout(()=>initMapPicker(),200);
});

qs('#btn-lugar-cancel').addEventListener('click',()=>{
  resetLugar();
  qs('#card-lugar-form').style.display='none';
});

function initMapPicker(){
  if(mapPicker)return;

  mapPicker=L.map('map-picker',{center:[20,0],zoom:2});
  /* Esri Dark Gray — sin API key */
  L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Base/MapServer/tile/{z}/{y}/{x}',{
    maxZoom:16, attribution:'Tiles &copy; Esri',
  }).addTo(mapPicker);
  L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Reference/MapServer/tile/{z}/{y}/{x}',{
    maxZoom:16, attribution:'', opacity:0.9,
  }).addTo(mapPicker);

  mapPicker.on('click',e=>setCoords(e.latlng.lat,e.latlng.lng));

  setTimeout(()=>mapPicker.invalidateSize(),300);
}

function setCoords(lat,lng){
  qs('#lg-lat').value=lat.toFixed(6);
  qs('#lg-lng').value=lng.toFixed(6);
  qs('#coord-info').textContent=`Lat: ${lat.toFixed(5)}, Lng: ${lng.toFixed(5)}`;
  if(mapPin)mapPin.remove();
  if(mapPicker){
    /* Pin neón sobre fondo oscuro */
    const icon=L.divIcon({className:'',html:`
      <div style="width:22px;height:28px;
        background:linear-gradient(135deg,#ff4d8f,#e040fb);
        border:2px solid #ff99cc;border-radius:50% 50% 50% 0;
        transform:rotate(-45deg);
        box-shadow:0 0 8px rgba(255,77,143,.8);
        display:flex;align-items:center;justify-content:center;">
        <span style="transform:rotate(45deg);font-size:9px;color:#fff">✦</span>
      </div>`,iconSize:[22,28],iconAnchor:[11,28]});
    mapPin=L.marker([lat,lng],{icon}).addTo(mapPicker);
    mapPicker.setView([lat,lng],Math.max(mapPicker.getZoom(),6));
  }
}

['#lg-lat','#lg-lng'].forEach(id=>{
  qs(id).addEventListener('change',()=>{
    const lat=parseFloat(qs('#lg-lat').value), lng=parseFloat(qs('#lg-lng').value);
    if(!isNaN(lat)&&!isNaN(lng))setCoords(lat,lng);
  });
});

setupPrev('lg-foto-input','lg-foto-prev',null);

async function loadLugares(){
  try{
    const r=await fetch('api/admin/lugares.php',{credentials:'same-origin'});
    const j=await r.json();
    if(!j.ok) throw new Error(j.error);
    lugaresData=j.data;
    renderTablaLugares(lugaresData);
  }catch(e){toast('Error lugares: '+e.message,'err');}
}

function renderTablaLugares(lugares){
  const tb=qs('#tbody-lugares');
  const activos=lugares.filter(l=>l.activo!='0');
  if(!activos.length){
    tb.innerHTML='<tr><td colspan="5" style="text-align:center;color:var(--li2);padding:16px">Sin lugares guardados todavía </td></tr>';
    return;
  }
  tb.innerHTML=activos.map(l=>`
    <tr>
      <td>${l.foto_url?`<img src="${esc(l.foto_url)}"
        style="width:46px;height:34px;object-fit:cover;border:1.5px solid var(--silver);border-radius:3px">`:'—'}</td>
      <td><strong>${esc(l.nombre)}</strong></td>
      <td style="font-size:11px;color:var(--li2)">${l.latitud}, ${l.longitud}</td>
      <td style="font-size:12px">${l.fecha_visita||'—'}</td>
      <td>
        <div style="display:flex;gap:5px">
          <button class="btn btn-secondary btn-sm" onclick="editarLugar(${l.id})">Editar</button>
          <button class="btn btn-danger btn-sm" onclick="eliminarLugar(${l.id})">Borrar</button>
        </div>
      </td>
    </tr>`).join('');
}

qs('#form-lugar').addEventListener('submit',async(e)=>{
  e.preventDefault();
  const btn=qs('#btn-lugar-submit'); btnLoad(btn,true);
  const idVal=qs('#lugar-id').value;
  const fd=new FormData(e.target);
  fd.set('latitud',qs('#lg-lat').value);
  fd.set('longitud',qs('#lg-lng').value);
  if(idVal){fd.set('_method','PUT');fd.append('id',idVal);}
  try{
    const r=await fetch('api/admin/lugares.php',{method:'POST',body:fd,credentials:'same-origin'});
    const j=await r.json();
    if(j.ok){
      toast(j.mensaje||'Lugar guardado');
      resetLugar();
      qs('#card-lugar-form').style.display='none';
      loadLugares();
    } else toast(j.error||'Error','err');
  }catch(err){toast('Error: '+err.message,'err');}
  btnLoad(btn,false);
});

function resetLugar(){
  qs('#form-lugar').reset();
  qs('#lugar-id').value='';
  qs('#btn-lugar-submit').textContent='Guardar Lugar';
  qs('#lugar-form-title').textContent='Nuevo lugar';
  qs('#coord-info').textContent='Haz clic en el mapa para elegir la ubicación';
  qs('#lg-foto-prev').classList.remove('show');
  if(mapPin){mapPin.remove();mapPin=null;}
}

window.editarLugar=function(id){
  const l=lugaresData.find(x=>x.id==id); if(!l)return;
  qs('#lugar-id').value=id;
  qs('#lg-nombre').value=l.nombre;
  qs('#lg-resena').value=l.resena||'';
  qs('#lg-fecha').value=l.fecha_visita||'';
  qs('#btn-lugar-submit').textContent='Actualizar Lugar';
  qs('#lugar-form-title').textContent='Editar lugar';
  const card=qs('#card-lugar-form');
  card.style.display='block';
  card.scrollIntoView({behavior:'smooth',block:'start'});
  setTimeout(()=>{
    initMapPicker();
    if(l.latitud&&l.longitud) setCoords(parseFloat(l.latitud),parseFloat(l.longitud));
  },250);
};

window.eliminarLugar=async function(id){
  if(!confirm('¿Eliminar este lugar? '))return;
  const fd=new FormData(); fd.append('_method','DELETE'); fd.append('id',id);
  try{
    const r=await fetch('api/admin/lugares.php',{method:'POST',body:fd,credentials:'same-origin'});
    const j=await r.json();
    toast(j.ok?'Lugar eliminado':j.error,j.ok?'ok':'err');
    if(j.ok) loadLugares();
  }catch(e){toast('Error: '+e.message,'err');}
};

/* ══════════════════════════════════════════════════════════
   TIENDITA — PRODUCTOS Y PEDIDOS
   ══════════════════════════════════════════════════════════ */
let productosData=[];

async function loadProductos(){
  try{
    const r=await fetch('api/admin/productos.php',{credentials:'same-origin'});
    const j=await r.json();
    if(!j.ok) throw new Error(j.error);
    productosData=j.data;
    renderProductosAdmin(productosData);
  }catch(e){toast('Error productos: '+e.message,'err');}
}

function renderProductosAdmin(list){
  const grid=qs('#gallery-productos');
  if(!grid)return;
  if(!list.length){
    grid.innerHTML='<div class="empty-state" style="grid-column:1/-1">Aún no hay productos en la tiendita </div>';
    return;
  }
  grid.innerHTML=list.map(p=>{
    const imagen=safeProductImage(p.imagen_url);
    return `<article class="product-card">
      <div class="product-thumb">
        ${imagen?`<img src="${esc(imagen)}" alt="${esc(p.nombre)}" loading="lazy">`:'<div class="product-image-empty">Sin imagen</div>'}
        ${Number(p.agotado)?'<span class="product-sold">SOLD OUT!</span>':''}
      </div>
      <div class="product-info">
        <div class="product-badge">${esc(p.etiqueta_badge||'EXCLUSIVE!')}</div>
        <strong>${esc(p.nombre)}</strong>
        <span>${esc(p.subtitulo||'')}</span>
        <p style="font-size:11px;line-height:1.45;color:var(--li2)">${esc(p.descripcion||'')}</p>
        <div class="product-price">$ ${esc(Number(p.precio).toFixed(2))}</div>
      </div>
      <div class="card-actions">
        <button class="btn btn-secondary btn-sm" type="button" onclick="editarProducto(${p.id})">Editar</button>
        <button class="btn btn-danger btn-sm" type="button" onclick="eliminarProducto(${p.id})">Borrar</button>
      </div>
    </article>`;
  }).join('');
}

function safeProductImage(value){
  const url=String(value||'').trim();
  return /^(https?:\/\/|\/|imagenes\/|imagenes random\/|uploads\/|\.\/|\.\.\/)/i.test(url)?url:'';
}

function resetProducto(){
  const form=qs('#form-producto');
  if(!form)return;
  form.reset();
  qs('#prod-id').value='';
  qs('#prod-prev').src='';
  qs('#prod-prev').style.display='none';
  qs('#prod-prev-label').textContent='Vista previa';
  qs('#prod-imagen-actual').value='';
  qs('#btn-prod-submit').textContent='+ Crear producto';
  qs('#btn-prod-cancel').hidden=true;
}

function editarProducto(id){
  const p=productosData.find(item=>Number(item.id)===Number(id));
  if(!p)return;
  qs('#prod-id').value=p.id;
  qs('#prod-nombre').value=p.nombre||'';
  qs('#prod-subtitulo').value=p.subtitulo||'';
  qs('#prod-descripcion').value=p.descripcion||'';
  qs('#prod-badge').value=p.etiqueta_badge||'EXCLUSIVE!';
  qs('#prod-precio').value=p.precio||'0';
  qs('#prod-orden').value=p.orden||0;
  qs('#prod-agotado').checked=Number(p.agotado)===1;
  qs('#prod-imagen-url').value='';
  qs('#prod-imagen-actual').value=p.imagen_url||'';
  const imagen=safeProductImage(p.imagen_url);
  if(imagen){
    qs('#prod-prev').src=imagen;
    qs('#prod-prev').style.display='block';
  }else{
    qs('#prod-prev').src='';
    qs('#prod-prev').style.display='none';
  }
  qs('#prod-prev-label').textContent='Imagen actual';
  qs('#btn-prod-submit').textContent='♡ Guardar cambios';
  qs('#btn-prod-cancel').hidden=false;
  qs('#form-producto').scrollIntoView({behavior:'smooth',block:'center'});
}

window.editarProducto=editarProducto;

qs('#form-producto').addEventListener('submit',async e=>{
  e.preventDefault();
  const id=qs('#prod-id').value;
  const submit=qs('#btn-prod-submit');
  const fd=new FormData(e.currentTarget);
  if(id)fd.append('_method','PUT');
  submit.disabled=true;
  submit.textContent='Guardando...';
  try{
    const r=await fetch('api/admin/productos.php',{method:'POST',body:fd,credentials:'same-origin'});
    const j=await r.json();
    toast(j.ok?'Producto guardado':j.error,j.ok?'ok':'err');
    if(j.ok){
      resetProducto();
      await loadProductos();
    }
  }catch(error){toast('Error: '+error.message,'err');}
  finally{
    submit.disabled=false;
    submit.textContent=id?'♡ Guardar cambios':'+ Crear producto';
  }
});

qs('#prod-imagen-input').addEventListener('change',e=>{
  const file=e.target.files[0];
  const preview=qs('#prod-prev');
  if(!file){
    if(!qs('#prod-imagen-actual').value)preview.style.display='none';
    return;
  }
  const url=URL.createObjectURL(file);
  preview.src=url;
  preview.style.display='block';
  qs('#prod-prev-label').textContent='Vista previa';
  preview.onload=()=>URL.revokeObjectURL(url);
});

qs('#btn-prod-cancel').addEventListener('click',resetProducto);

window.eliminarProducto=async function(id){
  const p=productosData.find(item=>Number(item.id)===Number(id));
  if(!confirm(`¿Eliminar "${p?.nombre||'este producto'}"? `))return;
  const fd=new FormData(); fd.append('_method','DELETE'); fd.append('id',id);
  try{
    const r=await fetch('api/admin/productos.php',{method:'POST',body:fd,credentials:'same-origin'});
    const j=await r.json();
    toast(j.ok?'Producto eliminado':j.error,j.ok?'ok':'err');
    if(j.ok){
      if(Number(qs('#prod-id').value)===Number(id))resetProducto();
      await loadProductos();
    }
  }catch(e){toast('Error: '+e.message,'err');}
};

async function loadPedidosTienda(){
  try{
    const r=await fetch('api/admin/pedidos_tienda.php',{credentials:'same-origin'});
    const j=await r.json();
    if(!j.ok) throw new Error(j.error);
    renderTablaPedidosTienda(j.data);
  }catch(e){toast('Error pedidos: '+e.message,'err');}
}

function renderTablaPedidosTienda(list){
  const tb=qs('#tbody-pedidos-tienda');
  const activos=list.filter(p=>Number(p.activo)===1);
  if(!activos.length){
    tb.innerHTML='<tr><td colspan="9" style="text-align:center;color:var(--li2);padding:16px">Sin pedidos de la tiendita aún </td></tr>';
    return;
  }
  tb.innerHTML=activos.map(p=>{
    const items=Array.isArray(p.detalle)?p.detalle:[];
    const resumen=items.map(item=>`${esc(item.cantidad)} × ${esc(item.nombre)}`).join('<br>')||'—';
    return `<tr>
      <td style="font-family:var(--pf);font-size:7px;color:var(--pk2)">${esc(p.folio||'')}</td>
      <td><strong>${esc(p.nombre||'')}</strong></td>
      <td style="font-size:12px;overflow-wrap:anywhere">${esc(p.email||'No registrado')}</td>
      <td style="font-size:11px;line-height:1.6;max-width:260px;overflow-wrap:anywhere">
        <strong>Dirección:</strong> ${esc(p.direccion_envio||'No registrada')}<br>
        <strong>Notas:</strong> ${esc(p.especificaciones||'Sin especificaciones.')}
      </td>
      <td style="font-size:11px;line-height:1.7">${resumen}</td>
      <td>♡ ${esc(Number(p.total).toFixed(2))}</td>
      <td style="font-size:11px;max-width:220px">
        <strong>${p.correo_estado==='enviado'?'Enviado':'Pendiente'}</strong><br>
        ${esc(p.correo_mensaje||'')}
      </td>
      <td style="font-size:12px">${esc(p.creado_en||'—')}</td>
      <td><button class="btn btn-danger btn-sm" type="button" onclick="eliminarPedidoTienda(${p.id})" aria-label="Ocultar pedido">Ocultar</button></td>
    </tr>`;
  }).join('');
}

window.eliminarPedidoTienda=async function(id){
  if(!confirm('¿Ocultar este pedido del panel? '))return;
  const fd=new FormData(); fd.append('_method','DELETE'); fd.append('id',id);
  try{
    const r=await fetch('api/admin/pedidos_tienda.php',{method:'POST',body:fd,credentials:'same-origin'});
    const j=await r.json();
    toast(j.ok?'Pedido oculto':j.error,j.ok?'ok':'err');
    if(j.ok)await loadPedidosTienda();
  }catch(e){toast('Error: '+e.message,'err');}
};

/* ══════════════════════════════════════════════════════════
   TABLÓN DE ANUNCIOS
══════════════════════════════════════════════════════════ */
let anunciosData=[];

function resetAnuncio(){
  const form=qs('#form-anuncio'); form.reset();
  qs('#anuncio-id').value='';
  qs('#anuncio-form-title').textContent='Nuevo anuncio';
  qs('#btn-anuncio-submit').textContent='Publicar anuncio';
  qs('#btn-anuncio-cancel').hidden=true;
  const ahora=new Date();
  ahora.setMinutes(ahora.getMinutes()-ahora.getTimezoneOffset());
  qs('#anuncio-fecha').value=ahora.toISOString().slice(0,16);
}

async function loadAnuncios(){
  try{
    const r=await fetch('api/admin/anuncios.php',{credentials:'same-origin'});
    const j=await r.json();
    if(!j.ok)throw new Error(j.error);
    anunciosData=j.data||[];
    renderAnunciosAdmin();
  }catch(e){toast('Error anuncios: '+e.message,'err');}
}

function renderAnunciosAdmin(){
  const tb=qs('#tbody-anuncios');
  const activos=anunciosData.filter(a=>Number(a.activo)===1);
  if(!activos.length){
    tb.innerHTML='<tr><td colspan="5" style="text-align:center;color:var(--li2);padding:16px">Sin anuncios activos.</td></tr>';
    return;
  }
  tb.innerHTML=activos.map(a=>`<tr>
    <td><span class="anuncio-categoria-admin">${esc(a.categoria)}</span></td>
    <td><strong>${esc(a.titulo)}</strong></td>
    <td style="max-width:360px;white-space:pre-line">${esc(a.contenido)}</td>
    <td style="font-size:12px;white-space:nowrap">${esc(a.fecha_publicacion)}</td>
    <td>
      <button class="btn btn-secondary btn-sm" type="button" onclick="editarAnuncio(${a.id})">Editar</button>
      <button class="btn btn-danger btn-sm" type="button" onclick="eliminarAnuncio(${a.id})">Eliminar</button>
    </td>
  </tr>`).join('');
}

window.editarAnuncio=function(id){
  const a=anunciosData.find(item=>Number(item.id)===Number(id));
  if(!a)return;
  qs('#anuncio-id').value=a.id;
  qs('#anuncio-categoria').value=a.categoria;
  qs('#anuncio-titulo').value=a.titulo;
  qs('#anuncio-contenido').value=a.contenido;
  qs('#anuncio-fecha').value=String(a.fecha_publicacion||'').replace(' ','T').slice(0,16);
  qs('#anuncio-form-title').textContent='Editar anuncio';
  qs('#btn-anuncio-submit').textContent='Guardar cambios';
  qs('#btn-anuncio-cancel').hidden=false;
  qs('#anuncio-titulo').focus();
};

window.eliminarAnuncio=async function(id){
  const a=anunciosData.find(item=>Number(item.id)===Number(id));
  if(!confirm(`¿Eliminar "${a?.titulo||'este anuncio'}"?`))return;
  const fd=new FormData(); fd.append('_method','DELETE'); fd.append('id',id);
  try{
    const r=await fetch('api/admin/anuncios.php',{method:'POST',body:fd,credentials:'same-origin'});
    const j=await r.json();
    toast(j.ok?'Anuncio eliminado':j.error,j.ok?'ok':'err');
    if(j.ok){resetAnuncio();await loadAnuncios();}
  }catch(e){toast('Error: '+e.message,'err');}
};

qs('#form-anuncio').addEventListener('submit',async e=>{
  e.preventDefault();
  const btn=qs('#btn-anuncio-submit'); btnLoad(btn,true);
  const fd=new FormData(e.target);
  if(qs('#anuncio-id').value)fd.append('_method','PUT');
  try{
    const r=await fetch('api/admin/anuncios.php',{method:'POST',body:fd,credentials:'same-origin'});
    const j=await r.json();
    toast(j.ok?j.mensaje:j.error,j.ok?'ok':'err');
    if(j.ok){resetAnuncio();await loadAnuncios();}
  }catch(err){toast('Error de red: '+err.message,'err');}
  finally{btnLoad(btn,false);}
});

qs('#btn-anuncio-cancel').addEventListener('click',resetAnuncio);
resetAnuncio();

/* ── Carga inicial ───────────────────────────────────────── */
loadPerfil();
loadConfiguracion();
loadProyectos();
loadLugares();
loadProductos();
loadPedidosTienda();

})();
</script>
</body>
</html>
