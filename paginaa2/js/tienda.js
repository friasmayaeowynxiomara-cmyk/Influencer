(function () {
  'use strict';

  const qs = (selector, context = document) => context.querySelector(selector);
  const money = new Intl.NumberFormat('es-MX', {
    style: 'currency',
    currency: 'MXN',
    minimumFractionDigits: 2,
  });

  let productos = [];
  let carrito = new Map();
  let ultimoPedido = null;

  function sinEmoji(value) {
    return String(value ?? '')
      .replace(/[\p{Extended_Pictographic}\u{1F1E6}-\u{1F1FF}]/gu, '')
      .replace(/[\uFE0E\uFE0F\u200D\u20E3]/g, '')
      .replace(/[ \t]{2,}/g, ' ')
      .trim();
  }

  function esc(value) {
    return sinEmoji(value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function safeImageUrl(value) {
    const url = String(value || '').trim();
    return /^(https?:\/\/|\/|uploads\/|imagenes\/|imagenes random\/)/i.test(url) ? url : '';
  }

  function totalCarrito() {
    return Math.round([...carrito.values()].reduce((sum, item) => {
      return sum + Number(item.producto.precio) * item.cantidad;
    }, 0) * 100) / 100;
  }

  function setFeedback(message, type = '') {
    const feedback = qs('#tienda-feedback');
    if (!feedback) return;
    feedback.textContent = sinEmoji(message);
    feedback.className = `tienda-feedback${type ? ` is-${type}` : ''}`;
  }

  function setCartFeedback(message, type = '') {
    const feedback = qs('#carrito-feedback');
    if (!feedback) return;
    feedback.textContent = sinEmoji(message);
    feedback.className = `cart-feedback${type ? ` is-${type}` : ''}`;
  }

  function renderProductos(list) {
    const grid = qs('#tienda-grid');
    if (!grid) return;

    productos = (Array.isArray(list) ? list : []).map(product => ({
      ...product,
      id: Number(product.id),
      precio: Number(product.precio) || 0,
      agotado: Number(product.agotado) === 1,
    }));

    const disponibles = new Set(productos.map(product => product.id));
    [...carrito.keys()].forEach(id => {
      if (!disponibles.has(id)) carrito.delete(id);
    });

    if (!productos.length) {
      grid.innerHTML = '<p class="tienda-loading">No hay cositas disponibles por ahora. Vuelve pronto ♡</p>';
      renderCarrito();
      return;
    }

    grid.innerHTML = productos.map(product => {
      const image = safeImageUrl(product.imagen_url);
      const badge = esc(product.etiqueta_badge || 'EXCLUSIVE!');
      const nombre = esc(product.nombre);
      const subtitulo = esc(product.subtitulo || 'DREAMY FIND');
      return `
        <article class="tienda-product${product.agotado ? ' is-sold' : ''}">
          <div class="tienda-badge">${badge}</div>
          <div class="tienda-product-media">
            <div class="tienda-image-fallback" aria-hidden="true">SIN FOTO</div>
            ${image ? `<img src="${esc(image)}" alt="${nombre}" loading="lazy"/>` : ''}
            ${product.agotado ? '<div class="tienda-sold-out">SOLD OUT!</div>' : ''}
            <span class="tienda-price">${money.format(product.precio)}</span>
          </div>
          <div class="tienda-product-copy">
            <h3>${nombre}</h3>
            <p>${subtitulo}</p>
            ${product.descripcion ? `<p class="tienda-product-desc">${esc(product.descripcion)}</p>` : ''}
          </div>
          <button class="tienda-add-btn" type="button" data-add="${product.id}"
                  ${product.agotado ? 'disabled' : ''}>
            ${product.agotado ? 'Agotado ♡' : '+ Agregar'}
          </button>
        </article>`;
    }).join('');

    grid.querySelectorAll('.tienda-product-media img').forEach(img => {
      img.addEventListener('error', () => {
        img.closest('.tienda-product-media')?.classList.add('has-error');
      }, { once: true });
    });

    renderCarrito();
  }

  function animarCarrito() {
    const pill = document.createElement('div');
    pill.className = 'tienda-added-pill';
    pill.setAttribute('role', 'status');
    pill.setAttribute('aria-live', 'polite');
    pill.textContent = 'Guardado en Mi Carrito';
    document.body.appendChild(pill);
    requestAnimationFrame(() => pill.classList.add('is-visible'));
    setTimeout(() => pill.classList.remove('is-visible'), 1400);
    setTimeout(() => pill.remove(), 1800);

    ['#cart-counter', '#btn-abrir-carrito'].forEach(selector => {
      const button = qs(selector);
      if (!button) return;
      button.classList.remove('is-cart-pulse');
      void button.offsetWidth;
      button.classList.add('is-cart-pulse');
      setTimeout(() => button.classList.remove('is-cart-pulse'), 700);
    });
  }

  function agregarProducto(id) {
    const product = productos.find(item => item.id === Number(id));
    if (!product || product.agotado) return;

    const current = carrito.get(product.id) || { producto: product, cantidad: 0 };
    current.cantidad = Math.min(99, current.cantidad + 1);
    carrito.set(product.id, current);
    ultimoPedido = null;
    renderCarrito();
    animarCarrito();
    setFeedback(`${product.nombre} se agregó a Mi Carrito ♡`, 'ok');
  }

  function cambiarCantidad(id, delta) {
    const key = Number(id);
    const item = carrito.get(key);
    if (!item) return;

    item.cantidad += delta;
    if (item.cantidad <= 0) carrito.delete(key);
    else carrito.set(key, { ...item, cantidad: Math.min(99, item.cantidad) });
    renderCarrito();
  }

  function eliminarProducto(id) {
    carrito.delete(Number(id));
    renderCarrito();
  }

  function renderCarrito() {
    const list = qs('#carrito-list');
    const items = [...carrito.values()];
    const count = items.reduce((sum, item) => sum + item.cantidad, 0);
    const total = totalCarrito();

    if (list) {
      list.innerHTML = items.length ? items.map(item => {
        const product = item.producto;
        const image = safeImageUrl(product.imagen_url);
        const subtotal = Number(product.precio) * item.cantidad;
        return `
          <li class="carrito-item" data-id="${product.id}">
            <div class="carrito-item-info">
              ${image ? `<img src="${esc(image)}" alt=""/>` : '<span class="carrito-item-emoji">SIN FOTO</span>'}
              <div>
                <strong>${esc(product.nombre)}</strong>
                <small>${money.format(Number(product.precio))} c/u</small>
              </div>
            </div>
            <div class="carrito-item-actions">
              <div class="carrito-qty" aria-label="Cantidad de ${esc(product.nombre)}">
                <button type="button" data-action="restar" data-id="${product.id}" aria-label="Restar uno">−</button>
                <span>${item.cantidad}</span>
                <button type="button" data-action="sumar" data-id="${product.id}" aria-label="Sumar uno">+</button>
              </div>
              <span class="carrito-line-total">${money.format(subtotal)}</span>
              <button class="carrito-remove" type="button" data-action="eliminar" data-id="${product.id}" aria-label="Eliminar ${esc(product.nombre)}">✕</button>
            </div>
          </li>`;
      }).join('') : '<li class="carrito-empty">Tu carrito está vacío.<br><span>Encuentra tu próxima cosita favorita.</span></li>';
    }

    qs('#cart-count')?.replaceChildren(document.createTextNode(String(count)));
    qs('#tienda-cart-count')?.replaceChildren(document.createTextNode(String(count)));
    qs('#carrito-count-title')?.replaceChildren(document.createTextNode(`(${count})`));
    qs('#carrito-subtotal')?.replaceChildren(document.createTextNode(money.format(total)));
    qs('#carrito-total')?.replaceChildren(document.createTextNode(money.format(total)));

    const clearBtn = qs('#btn-vaciar-carrito');
    const submitBtn = qs('#btn-confirmar-compra');
    if (clearBtn) clearBtn.disabled = items.length === 0;
    if (submitBtn) {
      submitBtn.disabled = items.length === 0;
      submitBtn.textContent = 'Confirmar pedido';
    }
  }

  function showCartContent() {
    const content = qs('#carrito-content');
    const ticket = qs('#ticket-view');
    if (content) content.hidden = false;
    if (ticket) ticket.hidden = true;
    setCartFeedback('');
    renderCarrito();
  }

  function openCart() {
    const modal = qs('#carrito-modal');
    if (!modal) return;
    modal.removeAttribute('hidden');
    if (ultimoPedido && carrito.size === 0) showTicket(ultimoPedido);
    else showCartContent();
    setTimeout(() => qs('#checkout-nombre')?.focus(), 50);
  }

  function closeCart() {
    qs('#carrito-modal')?.setAttribute('hidden', '');
  }

  function formatDate(value) {
    if (!value) return '';
    const date = new Date(String(value).replace(' ', 'T'));
    if (Number.isNaN(date.getTime())) return String(value);
    return date.toLocaleString('es-MX', {
      day: '2-digit',
      month: '2-digit',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    });
  }

  function showTicket(pedido) {
    const content = qs('#carrito-content');
    const ticket = qs('#ticket-view');
    const items = Array.isArray(pedido.detalle) ? pedido.detalle : [];

    if (content) content.hidden = true;
    if (ticket) ticket.hidden = false;

    qs('#ticket-folio')?.replaceChildren(document.createTextNode(sinEmoji(pedido.folio || '')));
    qs('#ticket-cliente')?.replaceChildren(document.createTextNode(sinEmoji(pedido.nombre || '')));
    qs('#ticket-telefono')?.replaceChildren(document.createTextNode(sinEmoji(pedido.telefono || '')));
    qs('#ticket-notas')?.replaceChildren(document.createTextNode(sinEmoji(pedido.notas || '')));
    const notesRow = qs('#ticket-notas-row');
    if (notesRow) notesRow.hidden = !pedido.notas;
    qs('#ticket-subtotal')?.replaceChildren(document.createTextNode(money.format(Number(pedido.subtotal))));
    qs('#ticket-total')?.replaceChildren(document.createTextNode(money.format(Number(pedido.total))));
    qs('#ticket-date')?.replaceChildren(document.createTextNode(formatDate(pedido.creado_en)));

    const tbody = qs('#ticket-tbody');
    if (tbody) {
      tbody.innerHTML = items.map(item => `
        <tr>
          <td>${esc(item.nombre)}</td>
          <td>${Number(item.cantidad)}</td>
          <td>${money.format(Number(item.subtotal))}</td>
        </tr>`).join('');
    }

    const estado = qs('#ticket-envio-estado');
    if (estado) {
      estado.textContent = pedido.envio_ok
        ? 'Recibo enviado correctamente.'
        : (sinEmoji(pedido.envio_mensaje || 'Recibo guardado. El envío automático quedó pendiente.'));
      estado.className = `ticket-delivery${pedido.envio_ok ? ' is-ok' : ' is-pending'}`;
    }

    setCartFeedback(pedido.envio_ok
      ? `Pedido ${pedido.folio} guardado. Recibo enviado correctamente.`
      : `Pedido ${pedido.folio} guardado. ${pedido.envio_mensaje || 'El envío automático quedó pendiente.'}`,
    pedido.envio_ok ? 'ok' : 'warn');
  }

  async function enviarRecibo(metodo) {
    if (!ultimoPedido || !ultimoPedido.id || !ultimoPedido.envio_token) return;
    const botones = [qs('#btn-whatsapp'), qs('#btn-sms')];
    botones.forEach(button => { if (button) button.disabled = true; });
    setCartFeedback('Enviando recibo...');

    try {
      const response = await fetch('api/enviar_recibo.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json; charset=utf-8' },
        body: JSON.stringify({
          pedido_id: ultimoPedido.id,
          envio_token: ultimoPedido.envio_token,
          metodo_envio: metodo,
        }),
      });
      const result = await response.json().catch(() => ({}));
      if (!response.ok || !result.ok || !result.pedido) {
        setCartFeedback(result.error || 'No se pudo enviar el recibo. Intenta de nuevo.', 'err');
        return;
      }
      ultimoPedido = result.pedido;
      showTicket(ultimoPedido);
    } catch {
      setCartFeedback('Sin conexión con el servidor. El recibo sigue pendiente.', 'err');
    } finally {
      botones.forEach(button => { if (button) button.disabled = false; });
    }
  }

  async function confirmarPedido(event) {
    event.preventDefault();
    const form = qs('#checkout-form');
    const button = qs('#btn-confirmar-compra');
    if (!form || !carrito.size) return;
    if (!form.reportValidity()) return;

    const telefono = String(form.elements.telefono.value || '').trim();
    if (telefono.replace(/\D/g, '').length < 7) {
      setCartFeedback('Escribe un teléfono o WhatsApp válido.', 'err');
      form.elements.telefono.focus();
      return;
    }

    const payload = {
      nombre: String(form.elements.nombre.value || '').trim(),
      telefono,
      notas: String(form.elements.notas.value || '').trim(),
      metodo_envio: String(form.elements.metodo_envio?.value || 'whatsapp'),
      items: [...carrito.values()].map(item => ({
        id: item.producto.id,
        cantidad: item.cantidad,
      })),
    };

    if (button) {
      button.disabled = true;
      button.textContent = 'Guardando pedido...';
    }
    setCartFeedback('');

    try {
      const response = await fetch('api/enviar_recibo.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json; charset=utf-8' },
        body: JSON.stringify(payload),
      });
      const result = await response.json().catch(() => ({}));
      if (!response.ok || !result.ok || !result.pedido) {
        setCartFeedback(result.error || 'No se pudo guardar el pedido. Intenta de nuevo.', 'err');
        return;
      }

      ultimoPedido = result.pedido;
      carrito.clear();
      renderCarrito();
      form.reset();
      showTicket(ultimoPedido);
    } catch {
      setCartFeedback('Sin conexión con el servidor. Tu carrito sigue guardado en esta pantalla.', 'err');
    } finally {
      if (button) {
        button.disabled = carrito.size === 0;
        button.textContent = 'Confirmar pedido';
      }
    }
  }

  function initTienda() {
    const grid = qs('#tienda-grid');
    const modal = qs('#carrito-modal');
    if (!grid || !modal) return;

    grid.addEventListener('click', event => {
      const button = event.target.closest('[data-add]');
      if (button) agregarProducto(button.dataset.add);
    });

    qs('#carrito-list')?.addEventListener('click', event => {
      const button = event.target.closest('[data-action]');
      if (!button) return;
      if (button.dataset.action === 'sumar') cambiarCantidad(button.dataset.id, 1);
      if (button.dataset.action === 'restar') cambiarCantidad(button.dataset.id, -1);
      if (button.dataset.action === 'eliminar') eliminarProducto(button.dataset.id);
    });

    qs('#btn-abrir-carrito')?.addEventListener('click', openCart);
    qs('#cart-counter')?.addEventListener('click', openCart);
    qs('#carrito-close')?.addEventListener('click', closeCart);
    qs('#carrito-close')?.addEventListener('keydown', event => {
      if (event.key === 'Enter') closeCart();
    });

    qs('#btn-vaciar-carrito')?.addEventListener('click', () => {
      if (!carrito.size) return;
      if (confirm('¿Vaciar todo el carrito? ♡')) {
        carrito.clear();
        renderCarrito();
      }
    });

    qs('#checkout-form')?.addEventListener('submit', confirmarPedido);
    qs('#btn-whatsapp')?.addEventListener('click', () => enviarRecibo('whatsapp'));
    qs('#btn-sms')?.addEventListener('click', () => enviarRecibo('sms'));
    qs('#btn-imprimir-ticket')?.addEventListener('click', () => window.print());
    qs('#btn-seguir-comprando')?.addEventListener('click', () => {
      ultimoPedido = null;
      closeCart();
      document.querySelector('.jp-nav-btn[data-view="tienda"]')?.click();
    });

    modal.addEventListener('click', event => {
      if (event.target === modal) closeCart();
    });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && !modal.hasAttribute('hidden')) closeCart();
    });

    const date = qs('#tienda-date');
    if (date) {
      date.textContent = `EDICIÓN ${new Date().toLocaleDateString('es-MX', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
      }).toUpperCase()}`;
    }

    renderCarrito();
  }

  window.initTienda = initTienda;
  window.renderTienda = renderProductos;
})();
