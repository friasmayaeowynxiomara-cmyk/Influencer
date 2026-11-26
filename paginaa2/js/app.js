/**
 * app.js  —  JP2000s retro browser layout
 *
 * Sections:
 *  A. Splash → App transition  (EXACT copy from original)
 *  B. API helpers
 *  C. initApp()
 *  D. initJPNav()
 *  E. initClock()
 *  F. renderPerfil()
 *  G. renderPortfolio() + filter + initPortModal()
 *  H. renderRedes()
 *  I. initMap()
 *  J. initCollabModal()
 */

(function () {
  'use strict';

  /* ═══════════════════════════════════════════════════════════
     A. SPLASH → APP TRANSITION
  ═══════════════════════════════════════════════════════════ */
  function afterTransition(el) {
    return new Promise((resolve) => {
      function onEnd(e) {
        if (e.target !== el) return;
        el.removeEventListener('transitionend', onEnd);
        resolve();
      }
      el.addEventListener('transitionend', onEnd);
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    const splash   = document.getElementById('splash');
    const appView  = document.getElementById('app-collage');
    const startBtn = document.getElementById('start-btn');

    if (!startBtn) return;

    startBtn.addEventListener('click', () => {
      startBtn.disabled = true;
      startBtn.setAttribute('aria-busy', 'true');
      splash.classList.add('is-leaving');
      appView.classList.add('is-visible');

      afterTransition(splash).then(() => {
        splash.style.display = 'none';
        const vid = splash.querySelector('video');
        if (vid) { vid.pause(); vid.src = ''; vid.load(); }
        initApp();
      });
    });
  });

  /* ═══════════════════════════════════════════════════════════
     APP BOOT
  ═══════════════════════════════════════════════════════════ */
  async function initApp() {
    // Synchronous inits first
    initJPNav();
    initClock();
    initCollabModal();
    initAestheticRoom();   // Minijuego 1 — collage de stickers
    initStarCatcher();     // Minijuego 2 — caza de estrellitas
    initTienda();          // Catálogo, carrito y pedidos

    // Load all data from API
    await refreshData();
    setToday();

    // Refresh de datos cuando el usuario regresa a la pestaña
    // (admin.php guarda cambios desde otra ventana — el sitio se actualiza)
    window.addEventListener('focus', () => {
      const app = document.getElementById('app-collage');
      if (app && app.classList.contains('is-visible')) refreshData();
    });
  }

  /* ═══════════════════════════════════════════════════════════
       DATA REFRESH — actualiza perfil, proyectos, redes y lugares
       desde api/get_data.php. Usado al iniciar y en cada pestaña.
   ═══════════════════════════════════════════════════════════ */
  async function refreshData() {
    const data = await fetchAllData();

    // Store globally for map lazy init
    window._redesData     = data.redes      || [];
    window._lugaresData   = data.lugares    || [];
    window._perfilData    = data.perfil     || null;
    window._proyectosData = data.proyectos  || [];

    // Render views
    renderPerfil(data.perfil);
    renderPortfolio(data.proyectos);
    renderRedes(data.redes);
    initTV(data.perfil, data.proyectos);
    if (typeof window.renderTienda === 'function') {
      window.renderTienda(data.productos || []);
    }

    // If mapa view is active
    if (document.getElementById('jp-view-mapa')?.classList.contains('active')) {
      ensureMapInit();
    }
  }

  /* ═══════════════════════════════════════════════════════════
       TV RETRO — muestra el último proyecto de tipo video
   ═══════════════════════════════════════════════════════════ */
  function youtubeData(url) {
    try {
      const parsed = new URL(String(url || ''), window.location.href);
      const host = parsed.hostname.toLowerCase();
      if (!['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be'].includes(host)) return null;
      let id = '';
      if (host === 'youtu.be') id = parsed.pathname.split('/').filter(Boolean)[0] || '';
      else if (parsed.pathname.startsWith('/shorts/')) id = parsed.pathname.split('/')[2] || '';
      else if (parsed.pathname.startsWith('/embed/')) id = parsed.pathname.split('/')[2] || '';
      else id = parsed.searchParams.get('v') || '';
      if (!/^[a-zA-Z0-9_-]{11}$/.test(id)) return null;
      return { id, embed: `https://www.youtube-nocookie.com/embed/${id}?autoplay=1&mute=1&loop=1&playlist=${id}` };
    } catch {
      return null;
    }
  }

  function initTV(perfil, proyectos) {
    const tvScreen = document.querySelector('.tv-screen');
    const thumb = document.querySelector('#cute-tv-media');
    if (!tvScreen) return;

    const tipo = String(perfil?.tv_canal_tipo || '').toLowerCase();
    const media = String(perfil?.tv_canal_media || '').trim();
    let contenido = '';
    let miniatura = '';

    if (tipo === 'youtube') {
      const video = youtubeData(media);
      if (video) {
        contenido = `<iframe src="${esc(video.embed)}" title="TV Channel" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>`;
        miniatura = `<img src="https://i.ytimg.com/vi/${video.id}/hqdefault.jpg" alt="Vista previa de TV Channel" loading="lazy"/>`;
      }
    } else if (tipo === 'video' && media) {
      const type = /\.webm(?:$|[?#])/i.test(media) ? 'video/webm' : 'video/mp4';
      contenido = `<video autoplay muted loop playsinline><source src="${esc(media)}" type="${type}"/></video>`;
      miniatura = contenido;
    } else if (tipo === 'imagen' && media) {
      contenido = `<img src="${esc(media)}" alt="TV Channel"/>`;
      miniatura = contenido;
    }

    if (!contenido) {
      const list = proyectos || [];
      const video = list.find(p => p.tipo_media === 'video' && p.media_url);
      if (video) {
        contenido = `<video autoplay muted loop playsinline><source src="${esc(video.media_url)}" type="video/mp4"/></video>`;
      } else {
        const any = list.find(p => p.media_url);
        if (any) contenido = `<img src="${esc(any.media_url)}" alt="${esc(any.titulo || '')}"/>`;
      }
      miniatura = contenido;
    }

    tvScreen.innerHTML = contenido;
    if (thumb) thumb.innerHTML = miniatura;
  }

  function setToday() {
    const todayEl = document.getElementById('jp-today');
    if (!todayEl) return;
    const d = new Date();
    todayEl.textContent = d.toLocaleDateString('es-MX', { year: 'numeric', month: 'short', day: 'numeric' });
  }

  // Triggered when user clicks any nav (data may have changed in admin.php)
  window.refreshPortafolio = refreshData;

  /* ═══════════════════════════════════════════════════════════
     B. API HELPERS
  ═══════════════════════════════════════════════════════════ */
  const API_BASE = 'api/get_data.php';

  async function fetchAllData() {
    try {
      const res  = await fetch(API_BASE, { cache: 'no-store' });
      const json = await res.json();
      if (!json.ok) throw new Error(json.error || 'Error desconocido');
      return json.data;
    } catch (err) {
      console.warn('[API] No se pudo cargar datos de BD:', err.message,
        '— se muestra contenido de respaldo estático.');
      return { perfil: null, proyectos: [], redes: [], lugares: [], productos: [] };
    }
  }

  async function postJSON(url, payload) {
    const res = await fetch(url, {
      method:  'POST',
      headers: { 'Content-Type': 'application/json; charset=utf-8' },
      body:    JSON.stringify(payload),
    });
    return res.json();
  }

  function sinEmoji(value) {
    return String(value ?? '')
      .replace(/[\p{Extended_Pictographic}\u{1F1E6}-\u{1F1FF}]/gu, '')
      .replace(/[\uFE0E\uFE0F\u200D\u20E3]/g, '')
      .replace(/[ \t]{2,}/g, ' ')
      .trim();
  }

  /** HTML-escape a value to prevent XSS */
  function esc(str) {
    return sinEmoji(str)
      .replace(/&/g,  '&amp;')
      .replace(/</g,  '&lt;')
      .replace(/>/g,  '&gt;')
      .replace(/"/g,  '&quot;')
      .replace(/'/g,  '&#39;');
  }

  /* ═══════════════════════════════════════════════════════════
     D. JP NAV  (view switcher + background swap)
  ═══════════════════════════════════════════════════════════ */
  function initJPNav() {
    const browserWin = document.getElementById('jp-browser-window');
    const views      = document.querySelectorAll('.jp-view');
    const navBtns    = document.querySelectorAll('.jp-nav-btn[data-view]');
    const collabBtns = document.querySelectorAll('.jp-nav-btn[data-collab]');

    function switchView(viewId, bgPath) {
      // Deactivate all views
      views.forEach(v => v.classList.remove('active'));

      // Deactivate all nav buttons
      navBtns.forEach(b => b.classList.remove('active'));

      // Activate target view
      const target = document.getElementById('jp-view-' + viewId);
      if (target) target.classList.add('active');

      // Activate matching nav button
      const matchBtn = document.querySelector(`.jp-nav-btn[data-view="${viewId}"]`);
      if (matchBtn) matchBtn.classList.add('active');

      // Swap background image
      if (browserWin && bgPath) {
        browserWin.style.backgroundImage = `url('${bgPath}')`;
      }

      // Lazy map init
      if (viewId === 'mapa') ensureMapInit();

      // Refrescar datos al cambiar de vista (tiempo real)
      refreshData();
    }

    // Attach nav button handlers
    navBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        const viewId = btn.dataset.view;
        const bgPath = btn.dataset.bg || '';
        switchView(viewId, bgPath);
      });
    });

    // Collab button opens modal
    collabBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        const modal = document.getElementById('collab-modal');
        if (modal) {
          modal.removeAttribute('hidden');
          const closeBtn = document.getElementById('collab-close');
          if (closeBtn) closeBtn.focus();
        }
      });
    });

    // Set initial background from active nav button
    const activeBtnInitial = document.querySelector('.jp-nav-btn[data-view].active');
    if (activeBtnInitial && browserWin) {
      const initBg = activeBtnInitial.dataset.bg || '';
      if (initBg) browserWin.style.backgroundImage = `url('${initBg}')`;
    }
  }

  /* ═══════════════════════════════════════════════════════════
     E. CLOCK
  ═══════════════════════════════════════════════════════════ */
  function initClock() {
    const el = document.getElementById('jp-clock');
    if (!el) return;

    function tick() {
      const d  = new Date();
      const hh = String(d.getHours()).padStart(2, '0');
      const mm = String(d.getMinutes()).padStart(2, '0');
      el.textContent = `${hh}:${mm}`;
    }

    tick();
    setInterval(tick, 60000);
  }

  /* ═══════════════════════════════════════════════════════════
     F. RENDER PERFIL
  ═══════════════════════════════════════════════════════════ */
  function renderPerfil(perfil) {
    if (!perfil) return; // keep static fallback

    // Fav quote en el footer
    if (perfil.fav_quote) {
      const quoteEl = document.querySelector('.jp-footer-quote');
      if (quoteEl) quoteEl.textContent = sinEmoji(perfil.fav_quote);
    }

    // Name
    document.querySelectorAll('.perfil-name').forEach(el => {
      el.textContent = `✦ ${sinEmoji(perfil.nombre)} ✦`;
    });
    document.querySelectorAll('.perfil-name-r').forEach(el => {
      el.textContent = sinEmoji(perfil.nombre || 'Your Name');
    });

    // Handle
    const handleEl = document.querySelector('.perfil-handle');
    if (handleEl) handleEl.textContent = sinEmoji(perfil.handle || '');

    // Bio
    const bioEl = document.querySelector('.perfil-bio');
    if (bioEl && perfil.bio) {
      bioEl.innerHTML = esc(perfil.bio).replace(/\n/g, '<br>');
    }

    // Profile photo  — center column
    if (perfil.foto_url) {
      const wrap = document.getElementById('perfil-foto-wrap');
      if (wrap) {
        wrap.innerHTML = `<img src="${esc(perfil.foto_url)}" alt="Foto de perfil de ${esc(perfil.nombre)}" style="width:100%;height:130px;object-fit:cover"/>`;
      }
      // Right column photo
      const rightPhoto = document.getElementById('jp-right-photo');
      if (rightPhoto) {
        const existing = rightPhoto.querySelector('img');
        if (!existing) {
          const img = document.createElement('img');
          img.src = sinEmoji(perfil.foto_url);
          img.alt = sinEmoji(perfil.nombre || 'Perfil');
          rightPhoto.innerHTML = '';
          rightPhoto.appendChild(img);
        }
      }
    }

    // Etiquetas
    if (Array.isArray(perfil.tags) && perfil.tags.length) {
      const badgesEl = document.getElementById('kawaii-widgets');
      if (badgesEl) {
        badgesEl.innerHTML = perfil.tags.map(t => {
          return `<span class="kw-badge">✦ ${esc(t)}</span>`;
        }).join('');
      }
    }

    // Stats
    const statsEl = document.getElementById('perfil-stats');
    if (statsEl) {
      const statBoxes = statsEl.querySelectorAll('.stat-n');
      const vals = [perfil.stat_posts, perfil.stat_seguidores, perfil.stat_siguiendo];
      statBoxes.forEach((el, i) => {
        if (vals[i] != null) el.textContent = sinEmoji(vals[i]);
      });
    }
  }

  /* ═══════════════════════════════════════════════════════════
     G. RENDER PORTFOLIO + FILTERS + PORT MODAL
  ═══════════════════════════════════════════════════════════ */
  const CAT_LABEL  = { video: 'Video', foto: 'Foto', ilus: 'Ilustración' };
  const CAT_FILTER = { video: 'video', foto: 'foto',  ilus: 'ilus' };

  const PLATFORM_LABEL = {
    youtube: 'YouTube', instagram: 'Instagram', tiktok: 'TikTok',
    pinterest: 'Pinterest', web: 'Web', local: 'Archivo local'
  };

  function plataformaProyecto(p) {
    const declarada = String(p.plataforma || '').toLowerCase();
    const url = String(p.url_externa || p.media_url || '');
    if (declarada && declarada !== 'local') return declarada;
    if (youtubeData(url)) return 'youtube';
    try {
      const host = new URL(url, window.location.href).hostname.toLowerCase();
      if (host.includes('instagram.com')) return 'instagram';
      if (host.includes('tiktok.com')) return 'tiktok';
      if (host.includes('pinterest.')) return 'pinterest';
      if (/^(?:https?:)?\/\//i.test(url)) return 'web';
    } catch {}
    return declarada || 'local';
  }

  function etiquetaPlataforma(plataforma, tipo) {
    if (plataforma === 'local' && tipo === 'video') return 'Video local';
    return PLATFORM_LABEL[plataforma] || 'Publicación';
  }

  function urlExternaValida(url) {
    try {
      const parsed = new URL(String(url || ''), window.location.href);
      return parsed.protocol === 'http:' || parsed.protocol === 'https:';
    } catch {
      return false;
    }
  }

  function renderPortfolio(proyectos) {
    const grid = document.getElementById('port-grid');
    if (!grid || !proyectos || !proyectos.length) {
      initPortfolioFilters();
      initPortModal();
      return;
    }

    grid.innerHTML = proyectos.map(p => {
      const slug = p.categoria_slug || 'foto';
      const label = CAT_LABEL[slug] || (p.categoria_nombre || slug);
      const plataforma = plataformaProyecto(p);
      const externa = plataforma !== 'local';
      const urlExterna = String(p.url_externa || (externa ? p.media_url : '') || '');
      const thumb = String(p.portada_url || (!externa && p.tipo_media !== 'video' ? p.media_url : '') || '');
      const title = esc(p.titulo || '');
      const desc = esc(p.descripcion || '');
      const media = esc(p.media_url || '');
      const tipo = p.tipo_media || 'imagen';
      const filter = CAT_FILTER[slug] || slug;
      const fallback = `<div class="pc-fallback" hidden><span>${esc(etiquetaPlataforma(plataforma, tipo))}</span><strong>${title}</strong></div>`;
      const imagen = thumb
        ? `<img src="${esc(thumb)}" alt="Vista previa: ${title}" loading="lazy" referrerpolicy="no-referrer" onerror="this.onerror=null;this.hidden=true;const f=this.nextElementSibling;if(f)f.hidden=false;"/>${fallback}`
        : fallback;

      return `
        <div class="port-card"
             data-cat="${filter}"
             data-title="${title}"
             data-desc="${desc}"
             data-media="${media}"
             data-tipo="${tipo}"
             data-img="${esc(thumb)}"
             data-plataforma="${esc(plataforma)}"
             data-url="${esc(urlExterna)}"
             tabindex="0" role="button">
          <div class="pc-thumb">
            ${imagen}
            <span class="pc-tag">${esc(label)}</span>
          </div>
          <p class="pc-name">${title}</p>
        </div>`;
    }).join('');

    initPortfolioFilters();
    initPortModal();
  }

  function initPortfolioFilters() {
    document.querySelectorAll('.pf-btn').forEach(btn => {
      if (btn.dataset.filterReady === '1') return;
      btn.dataset.filterReady = '1';
      btn.addEventListener('click', () => {
        document.querySelectorAll('.pf-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const filter = btn.dataset.filter;
        document.querySelectorAll('.port-card').forEach(card => {
          const match = filter === 'all' || card.dataset.cat === filter;
          card.classList.toggle('hidden', !match);
        });
      });
    });
  }

  function initPortModal() {
    const modal = document.getElementById('port-modal');
    const pmBody = document.getElementById('pm-body');
    const titleEl = document.getElementById('pm-title');
    const descEl = document.getElementById('pm-desc');
    const imgEl = document.getElementById('pm-img');
    const fallbackEl = document.getElementById('pm-fallback');
    const originalWrap = document.getElementById('pm-original-wrap');
    const originalLink = document.getElementById('pm-original');
    if (!modal || !pmBody) return;

    function limpiarMedia() {
      pmBody.querySelectorAll('.pm-media').forEach(el => {
        if (el.tagName === 'VIDEO') el.pause();
        el.remove();
      });
      if (imgEl) {
        imgEl.hidden = true;
        imgEl.removeAttribute('src');
      }
      if (fallbackEl) fallbackEl.hidden = true;
      if (originalWrap) originalWrap.hidden = true;
      if (originalLink) originalLink.removeAttribute('href');
    }

    function mostrarFallback(plataforma, tipo, title) {
      if (imgEl) imgEl.hidden = true;
      if (!fallbackEl) return;
      fallbackEl.querySelector('span').textContent = etiquetaPlataforma(plataforma, tipo);
      fallbackEl.querySelector('strong').textContent = title;
      fallbackEl.hidden = false;
    }

    function openModal(card) {
      const title = card.dataset.title || '';
      const desc = card.dataset.desc || '';
      const tipo = card.dataset.tipo || 'imagen';
      const media = card.dataset.media || card.dataset.img || '';
      const plataforma = card.dataset.plataforma || 'local';
      const urlExterna = card.dataset.url || '';
      const portada = card.dataset.img || '';
      limpiarMedia();

      if (titleEl) titleEl.textContent = title;
      if (descEl) descEl.textContent = desc;

      const yt = plataforma === 'youtube' ? youtubeData(urlExterna || media) : null;
      if (yt) {
        const frame = document.createElement('iframe');
        frame.className = 'pm-img pm-media pm-youtube';
        frame.src = yt.embed;
        frame.title = title || 'Video de YouTube';
        frame.allow = 'autoplay; encrypted-media; picture-in-picture';
        frame.allowFullscreen = true;
        frame.referrerPolicy = 'no-referrer';
        pmBody.insertBefore(frame, pmBody.firstChild);
      } else if (plataforma === 'local' && tipo === 'video') {
        const vid = document.createElement('video');
        vid.className = 'pm-img pm-media';
        vid.controls = true;
        vid.playsInline = true;
        const src = document.createElement('source');
        src.src = media;
        src.type = /\.webm(?:$|[?#])/i.test(media) ? 'video/webm' : 'video/mp4';
        vid.appendChild(src);
        pmBody.insertBefore(vid, pmBody.firstChild);
      } else if (portada || (plataforma === 'local' && tipo !== 'video' && media)) {
        if (fallbackEl) {
          fallbackEl.querySelector('span').textContent = etiquetaPlataforma(plataforma, tipo);
          fallbackEl.querySelector('strong').textContent = title;
        }
        if (imgEl) {
          imgEl.hidden = false;
          imgEl.alt = title;
          imgEl.src = portada || media;
        }
      } else {
        mostrarFallback(plataforma, tipo, title);
      }

      if (plataforma !== 'local' && urlExternaValida(urlExterna) && originalWrap && originalLink) {
        originalLink.href = urlExterna;
        originalLink.textContent = 'Ver publicación original ↗';
        originalWrap.hidden = false;
      }

      modal.removeAttribute('hidden');
      const closeBtn = document.getElementById('pm-close');
      if (closeBtn) closeBtn.focus();
    }

    function closeModal() {
      limpiarMedia();
      modal.setAttribute('hidden', '');
    }

    document.querySelectorAll('.port-card').forEach(card => {
      if (card.dataset.modalReady === '1') return;
      card.dataset.modalReady = '1';
      card.addEventListener('click', () => openModal(card));
      card.addEventListener('keydown', e => {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openModal(card); }
      });
    });

    if (modal.dataset.modalReady !== '1') {
      modal.dataset.modalReady = '1';
      const closeBtn = document.getElementById('pm-close');
      if (closeBtn) {
        closeBtn.addEventListener('click', closeModal);
        closeBtn.addEventListener('keydown', e => { if (e.key === 'Enter') closeModal(); });
      }
      modal.addEventListener('click', e => { if (e.target === modal) closeModal(); });
      document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && !modal.hasAttribute('hidden')) closeModal();
      });
    }
  }

  /* ═══════════════════════════════════════════════════════════
     H. RENDER REDES
  ═══════════════════════════════════════════════════════════ */
  function renderRedes(redes) {
    const list = document.getElementById('socials-list');
    if (!list || !redes || !redes.length) return;

    const activas = redes.filter(r => {
      const slug = String(r.data_red || r.slug || '').toLowerCase();
      return ['ig', 'instagram', 'tt', 'tiktok'].includes(slug);
    });
    if (!activas.length) return;

    list.innerHTML = activas.map(r => {
      const slug = String(r.data_red || r.slug || '').toLowerCase();
      return `<a class="jp-social-link"
                 href="${esc(r.url)}"
                 target="_blank"
                 rel="noopener noreferrer"
                 data-red="${esc(slug)}">
                <span>✦</span> ${esc(r.nombre)} — ${esc(r.handle)}
              </a>`;
    }).join('');
  }

  /* ═══════════════════════════════════════════════════════════
     I. MAP (lazy, only inits when mapa view activates)
  ═══════════════════════════════════════════════════════════ */
  let mapInstance   = null;
  let mapDataLoaded = false;

  function ensureMapInit() {
    if (typeof L === 'undefined') return;

    if (!mapInstance) {
      mapInstance = L.map('map', { center: [20, 0], zoom: 2 });

      /* ── Esri Dark Gray Base (gratuito, sin API key) ── */
      L.tileLayer(
        'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Base/MapServer/tile/{z}/{y}/{x}',
        { maxZoom: 16, attribution: 'Tiles &copy; Esri &mdash; Esri, DeLorme, NAVTEQ' }
      ).addTo(mapInstance);

      /* ── Capa de etiquetas/referencias encima ── */
      L.tileLayer(
        'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Reference/MapServer/tile/{z}/{y}/{x}',
        { maxZoom: 16, attribution: '', opacity: 0.9 }
      ).addTo(mapInstance);
    }

    if (!mapDataLoaded) {
      mapDataLoaded = true;
      addMapMarkers(window._lugaresData || []);
    }

    setTimeout(() => mapInstance.invalidateSize(), 100);
    setTimeout(() => mapInstance.invalidateSize(), 500);
  }

  function addMapMarkers(lugares) {
    if (!mapInstance || !lugares.length) return;

    /* Pin rosa pastel que resalta sobre el fondo oscuro (animación pulse) */
    const pinkIcon = L.divIcon({
      className: 'map-pin-anim',
      html: `<div style="
        width:26px;height:32px;
        background:linear-gradient(135deg,#ff4d8f,#e040fb);
        border:2.5px solid #ff99cc;
        border-radius:50% 50% 50% 0;
        transform:rotate(-45deg);
        box-shadow:0 0 8px rgba(255,77,143,0.8), 0 0 16px rgba(224,64,251,0.5);
        display:flex;align-items:center;justify-content:center;">
        <span style="transform:rotate(45deg);font-size:11px;color:#fff;line-height:1;text-shadow:0 0 4px #fff">✦</span>
      </div>`,
      iconSize:    [26, 32],
      iconAnchor:  [13, 32],
      popupAnchor: [0, -34],
    });

    lugares.forEach(p => {
      const lat = parseFloat(p.latitud);
      const lng = parseFloat(p.longitud);
      if (isNaN(lat) || isNaN(lng)) return;

      const imgHtml   = p.foto_url
        ? `<img class="map-popup-img" src="${esc(p.foto_url)}" alt="${esc(p.nombre)}"/>`
        : '';
      const fechaHtml = p.fecha_visita
        ? `<p style="font-size:10px;color:#cc99e0;margin:4px 0 0">✦ ${esc(p.fecha_visita)}</p>`
        : '';

      L.marker([lat, lng], { icon: pinkIcon })
        .addTo(mapInstance)
        .bindPopup(`
          <p class="map-popup-title">${esc(p.nombre)}</p>
          ${imgHtml}
          <p class="map-popup-review">${esc(p.resena || '')}</p>
          ${fechaHtml}
        `);
    });
  }

  /* ═══════════════════════════════════════════════════════════
     J. COLLAB MODAL
  ═══════════════════════════════════════════════════════════ */
  function initCollabModal() {
    const modal    = document.getElementById('collab-modal');
    const closeBtn = document.getElementById('collab-close');
    const form     = document.getElementById('collab-form');
    const feedback = document.getElementById('collab-feedback');
    if (!modal) return;

    function openCollab() {
      modal.removeAttribute('hidden');
      if (closeBtn) closeBtn.focus();
    }

    function closeCollab() {
      modal.setAttribute('hidden', '');
      if (form) form.reset();
      setFeedback('');
      const submitBtn = form ? form.querySelector('.cf-submit') : null;
      if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Enviar'; }
    }

    function setFeedback(msg, type, fallbackUrl) {
      if (!feedback) return;
      feedback.replaceChildren();
      feedback.className = type ? `is-${type}` : '';
      if (!msg) return;

      const text = document.createElement('span');
      text.textContent = sinEmoji(msg);
      feedback.appendChild(text);

      if (fallbackUrl) {
        const link = document.createElement('a');
        link.className = 'cf-mailto';
        link.href = fallbackUrl;
        link.textContent = 'Abrir mi aplicación de correo';
        feedback.appendChild(link);
      }
    }

    if (form) {
      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const submitBtn = form.querySelector('.cf-submit');
        if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Enviando...'; }
        setFeedback('');

        const payload = {
          nombre:  (form.querySelector('input[name="nombre"]')?.value  || '').trim(),
          correo:  (form.querySelector('input[name="correo"]')?.value  || '').trim(),
          marca:   (form.querySelector('input[name="marca"]')?.value   || '').trim(),
          mensaje: (form.querySelector('textarea[name="mensaje"]')?.value || '').trim(),
        };

        try {
          const res = await postJSON('api/enviar_colaboracion.php', payload);
          if (!res.ok) {
            setFeedback(res.error || 'No se pudo guardar el mensaje. Intenta de nuevo.', 'err');
            return;
          }

          const mailto = res.mailto || '';
          if (!res.correo_listo) {
            setFeedback('Mensaje guardado en MySQL. Configura el correo de destino en el panel de administración.', 'warn');
            return;
          }

          if (res.correo_enviado) {
            setFeedback('Mensaje guardado y correo enviado. Gracias.', 'ok');
            form.reset();
            setTimeout(closeCollab, 2500);
          } else {
            setFeedback('Mensaje guardado. El correo automático no respondió; puedes usar el respaldo de correo.', 'warn', mailto);
          }

        } catch {
          setFeedback('Sin conexión con el servidor. El mensaje no pudo guardarse.', 'err');
        } finally {
          if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Enviar'; }
        }
      });
    }

    if (closeBtn) {
      closeBtn.addEventListener('click',   closeCollab);
      closeBtn.addEventListener('keydown', e => { if (e.key === 'Enter') closeCollab(); });
    }

    modal.addEventListener('click', e => { if (e.target === modal) closeCollab(); });

    document.addEventListener('keydown', e => {
      if (e.key === 'Escape' && !modal.hasAttribute('hidden')) closeCollab();
    });

    // Expose opener so initJPNav can call it too
    window._openCollabModal = openCollab;
  }

  /* ═══════════════════════════════════════════════════════════
     K. MINIJUEGO 1 — AESTHETIC ROOM / COLLAGE DECOR
     Sticker tray → lienzo rosa pastel de arrastrar y soltar
  ═══════════════════════════════════════════════════════════ */
  function initAestheticRoom() {
    const canvas  = document.getElementById('ar-canvas');
    const tray    = document.getElementById('ar-tray');
    const clearBtn= document.getElementById('ar-clear');
    if (!canvas || !tray) return;

    /* ── Listado de stickers de la carpeta Aesthetic Room ──
       Prioridad: endpoint PHP (scandir automático) → fallback estático   */
    const ENDPOINT = 'minijuegos/lista_aesthetic.php';

    /* URL segura: espacios, paréntesis, ñ, puntos → %XX */
    const stickerUrl = (name) => 'minijuegos/Aesthetic Room/' + encodeURIComponent(name);

    /* Lista estática completa (fallback si el endpoint no responde) */
    const STATIC_STICKERS = [
      ';3.png',
      'Cinnamoroll.png',
      'Theme divider.png',
      '__.png',
      'astetic.png',
      'bleeeh.png',
      'coasa.png',
      'coso.png',
      'coso2.png',
      'cosorosa.png',
      'descarga (2).png',
      'descarga (3).png',
      'descarga (4).png',
      'descarga (5).png',
      'descarga (6).png',
      'descarga (7).jpg',
      'encaje.png',
      'estrellaR.png',
      'fedep.png',
      'flan.png',
      'flores.png',
      'flores2.png',
      'For edit.png',
      'gatoN.png',
      'gatoNa.png',
      'Mimimimi.png',
      'momonga.png',
      'mo\u00f1oB.png',
      'mo\u00f1on.png',
      'Mymelody es tan bonitaaa.png',
      'not mine.png',
      'pan.png',
      'poronga.png',
    ];

    /* ── Poblar la bandeja ── */
    function addStickerTrayItem(name) {
      if (!name) return;
      const btn = document.createElement('button');
      btn.className = 'ar-tray-item';
      btn.title     = name;
      btn.setAttribute('draggable', 'true');

      const img = document.createElement('img');
      img.src    = stickerUrl(name);
      img.alt    = name;
      img.loading = 'lazy';
      btn.appendChild(img);

      /* Clic: coloca en posición aleatoria dentro del lienzo */
      btn.addEventListener('click', () => {
        const x = 20 + Math.random() * (canvas.clientWidth  - 90);
        const y = 20 + Math.random() * (canvas.clientHeight - 90);
        placeSticker(stickerUrl(name), x, y);
      });

      /* Drag start: guarda la URL */
      btn.addEventListener('dragstart', e => {
        e.dataTransfer.setData('text/plain', stickerUrl(name));
        e.dataTransfer.effectAllowed = 'copy';
      });

      tray.appendChild(btn);
    }

    /* Listado dinámico desde endpoint PHP; fallback estático */
    fetch(ENDPOINT, { cache: 'no-store' })
      .then(res => (res.ok ? res.json() : Promise.reject(new Error('HTTP ' + res.status))))
      .then(names => { names.filter(n => typeof n === 'string' && n.trim()).forEach(addStickerTrayItem); })
      .catch(() => STATIC_STICKERS.forEach(addStickerTrayItem));

    /* ── Drop en el lienzo ── */
    canvas.addEventListener('dragover', e => { e.preventDefault(); e.dataTransfer.dropEffect = 'copy'; });
    canvas.addEventListener('drop', e => {
      e.preventDefault();
      const src  = e.dataTransfer.getData('text/plain');
      const rect = canvas.getBoundingClientRect();
      placeSticker(src, e.clientX - rect.left - 40, e.clientY - rect.top - 40);
    });

    /* ── Colocar sticker en el lienzo ── */
    function placeSticker(src, x, y) {
      const el = document.createElement('img');
      el.src       = src;
      el.className = 'ar-placed';
      el.style.left = Math.max(0, x) + 'px';
      el.style.top  = Math.max(0, y) + 'px';
      el.style.width = '72px';

      /* Mover con mouse */
      let dragging = false, ox = 0, oy = 0;

      el.addEventListener('mousedown', e => {
        e.stopPropagation();
        dragging = true;
        ox = e.clientX - el.offsetLeft;
        oy = e.clientY - el.offsetTop;
        el.style.zIndex = ++canvas._z;
        document.addEventListener('mousemove', onMove);
        document.addEventListener('mouseup',   onUp);
      });

      /* Doble clic: cambiar tamaño cíclico 56→72→96→120→56 */
      const sizes = [56, 72, 96, 120];
      let si = 1;
      el.addEventListener('dblclick', e => {
        e.stopPropagation();
        si = (si + 1) % sizes.length;
        el.style.width = sizes[si] + 'px';
      });

      function onMove(e) {
        if (!dragging) return;
        el.style.left = (e.clientX - ox) + 'px';
        el.style.top  = (e.clientY - oy) + 'px';
      }
      function onUp() {
        dragging = false;
        document.removeEventListener('mousemove', onMove);
        document.removeEventListener('mouseup',   onUp);
      }

      canvas.appendChild(el);
      if (!canvas._z) canvas._z = 1;
    }

    /* ── Limpiar lienzo ── */
    if (clearBtn) {
      clearBtn.addEventListener('click', () => {
        canvas.querySelectorAll('.ar-placed').forEach(el => el.remove());
      });
    }
  }

  /* ═══════════════════════════════════════════════════════════
     L. MINIJUEGO 2 — CAZA DE ESTRELLITAS
     Banner derecho → ventana retro Y2K con juego de caída
  ═══════════════════════════════════════════════════════════ */
  function initStarCatcher() {
    const bannerBtn = document.getElementById('star-banner-btn');
    const modal     = document.getElementById('star-modal');
    const closeBtn  = document.getElementById('star-modal-close');
    const gameArea  = document.getElementById('star-game-area');
    const scoreEl   = document.getElementById('star-score');
    const timerEl   = document.getElementById('star-timer');
    const overlay   = document.getElementById('star-overlay');
    const finalScore= document.getElementById('star-final-score');
    const replayBtn = document.getElementById('star-replay');
    const player    = document.getElementById('star-player');
    if (!bannerBtn || !modal || !gameArea || !player) return;

    const BASE = 'minijuegos/casa de estellitas/';
    const OBJECTS = [
      { src: BASE + 'descarga (2).png', pts: +10, label: '✦ +10' },
      { src: BASE + 'descarga (4).png', pts: +20, label: '★ +20' },
      { src: BASE + 'descarga (5).png', pts: +15, label: '♡ +15' },
      { src: BASE + 'For edit.png',     pts: -15, label: '−15' },
    ];
    const PLAYER_SRC = BASE + 'descarga (3).png';

    let score = 0, timeLeft = 30, running = false;
    let playerX = 0, speed = 14;
    let dropInterval = null, timerInterval = null, animFrame = null;
    let falling = [];

    /* Abrir modal */
    bannerBtn.addEventListener('click', () => {
      modal.removeAttribute('hidden');
      // Asegurar estado inicial limpio
      const finalRow = overlay ? overlay.querySelector('#star-final-row') : null;
      const startBtn = overlay ? overlay.querySelector('#star-start')     : null;
      if (finalRow) finalRow.style.display = 'none';
      if (startBtn) startBtn.style.display = '';
      showOverlay(true);
      resetGame();
    });

    /* Cerrar */
    function closeModal() {
      modal.setAttribute('hidden', '');
      stopGame();
    }
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', e => { if (e.target === modal) closeModal(); });
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape' && !modal.hasAttribute('hidden')) closeModal();
    });

    /* Replay */
    if (replayBtn) replayBtn.addEventListener('click', () => { showOverlay(false); resetGame(); startGame(); });

    /* ── Layout del área de juego ── */
    function gameW() { return gameArea.clientWidth; }
    function gameH() { return gameArea.clientHeight; }

    /* ── Jugador (cursor cromado) ── */
    player.src = PLAYER_SRC;
    function setPlayerX(x) {
      playerX = Math.max(0, Math.min(gameW() - 60, x));
      player.style.left = playerX + 'px';
    }

    /* Mover con mouse */
    gameArea.addEventListener('mousemove', e => {
      if (!running) return;
      const rect = gameArea.getBoundingClientRect();
      setPlayerX(e.clientX - rect.left - 30);
    });

    /* Mover con teclado */
    document.addEventListener('keydown', e => {
      if (!running || modal.hasAttribute('hidden')) return;
      if (e.key === 'ArrowLeft')  setPlayerX(playerX - speed * 3);
      if (e.key === 'ArrowRight') setPlayerX(playerX + speed * 3);
    });

    /* ── Objetos que caen ── */
    function spawnObject() {
      if (!running) return;
      const def  = OBJECTS[Math.floor(Math.random() * OBJECTS.length)];
      const img  = document.createElement('img');
      img.src    = def.src;
      img.className = 'star-falling';
      img.style.left = (Math.random() * (gameW() - 50)) + 'px';
      img.style.top  = '-55px';
      img.style.width = def.pts > 0 ? '48px' : '44px';

      const obj = {
        el:  img,
        pts: def.pts,
        label: def.label,
        y: -55,
        spd: 2.2 + Math.random() * 2,
      };
      falling.push(obj);
      gameArea.appendChild(img);
    }

    /* ── Loop de animación ── */
    function gameLoop() {
      if (!running) return;
      const ph = player.clientHeight || 48;
      const pw = player.clientWidth  || 60;
      const py = gameH() - ph - 4;
      player.style.top = py + 'px';

      for (let i = falling.length - 1; i >= 0; i--) {
        const obj = falling[i];
        obj.y += obj.spd;
        obj.el.style.top = obj.y + 'px';

        const ow = obj.el.clientWidth  || 48;
        const oh = obj.el.clientHeight || 48;
        const ox = parseFloat(obj.el.style.left);

        /* Colisión */
        if (
          obj.y + oh >= py &&
          obj.y      <= py + ph &&
          ox + ow    >= playerX &&
          ox         <= playerX + pw
        ) {
          score += obj.pts;
          if (score < 0) score = 0;
          scoreEl.textContent = score;
          showFloatLabel(obj.label, ox, py);
          obj.el.remove();
          falling.splice(i, 1);
          continue;
        }

        /* Salió por abajo */
        if (obj.y > gameH()) {
          obj.el.remove();
          falling.splice(i, 1);
        }
      }

      animFrame = requestAnimationFrame(gameLoop);
    }

    function showFloatLabel(text, x, y) {
      const lbl = document.createElement('span');
      lbl.className   = 'star-float-label';
      lbl.textContent = text;
      lbl.style.left  = x + 'px';
      lbl.style.top   = (y - 20) + 'px';
      gameArea.appendChild(lbl);
      setTimeout(() => lbl.remove(), 900);
    }

    /* ── Temporizador ── */
    function startTimer() {
      timerInterval = setInterval(() => {
        timeLeft--;
        timerEl.textContent = timeLeft;
        if (timeLeft <= 0) endGame();
      }, 1000);
    }

    /* ── Iniciar juego ── */
    function startGame() {
      running    = true;
      score      = 0;
      timeLeft   = 30;
      scoreEl.textContent = '0';
      timerEl.textContent = '30';
      falling    = [];
      setPlayerX(gameW() / 2 - 30);
      dropInterval  = setInterval(spawnObject, 900);
      startTimer();
      animFrame     = requestAnimationFrame(gameLoop);
    }

    function resetGame() {
      stopGame();
      falling.forEach(o => o.el.remove());
      falling    = [];
      score      = 0;
      timeLeft   = 30;
      if (scoreEl) scoreEl.textContent = '0';
      if (timerEl) timerEl.textContent = '30';
      setPlayerX((gameW() / 2) - 30);
    }

    function stopGame() {
      running = false;
      clearInterval(dropInterval);
      clearInterval(timerInterval);
      cancelAnimationFrame(animFrame);
    }

    function endGame() {
      stopGame();
      falling.forEach(o => o.el.remove());
      falling = [];
      if (finalScore) finalScore.textContent = score;
      showOverlay(true);
      // Mostrar fila de puntuación final y ocultar botón de inicio
      const finalRow = overlay.querySelector('#star-final-row');
      const startBtn = overlay.querySelector('#star-start');
      const replayB  = overlay.querySelector('#star-replay');
      if (finalRow) finalRow.style.display = 'flex';
      if (startBtn) startBtn.style.display = 'none';
      if (replayB)  replayB.style.display  = 'inline-flex';
    }

    function showOverlay(show) {
      if (!overlay) return;
      overlay.style.display = show ? 'flex' : 'none';
      /* Botón play inicial */
      const startBtn = overlay.querySelector('#star-start');
      if (startBtn && !startBtn._wired) {
        startBtn._wired = true;
        startBtn.addEventListener('click', () => {
          const finalRow = overlay.querySelector('#star-final-row');
          if (finalRow) finalRow.style.display = 'none';
          startBtn.style.display = '';
          showOverlay(false);
          startGame();
        });
      }
    }

    /* Mostrar pantalla inicial */
    showOverlay(true);
  }

})();
