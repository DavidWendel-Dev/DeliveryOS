<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#0f172a">
  <title>Acompanhe seu pedido #{{ $orderNumber }} — {{ $restaurantName }}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg: #0b1220;
      --bg2: #0f172a;
      --card: #111a2e;
      --card-2: #16223a;
      --border: rgba(148, 163, 184, 0.14);
      --text: #e2e8f0;
      --text-muted: #94a3b8;
      --text-soft: #cbd5e1;
      --brand: #f97316;
      --brand-2: #fb923c;
      --success: #22c55e;
      --success-2: #16a34a;
      --info: #38bdf8;
      --shadow: 0 10px 30px rgba(2, 6, 23, 0.5);
    }
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; }
    body {
      font-family: 'Inter', system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
      background: radial-gradient(1200px 500px at 50% -200px, rgba(249,115,22,.12), transparent 70%), var(--bg);
      color: var(--text);
      min-height: 100vh;
      -webkit-font-smoothing: antialiased;
      padding-bottom: 40px;
    }
    a { color: var(--brand-2); text-decoration: none; }

    .header {
      max-width: 960px;
      margin: 0 auto;
      padding: 22px 20px 12px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
    }
    .brand {
      display: flex;
      align-items: center;
      gap: 12px;
      min-width: 0;
    }
    .brand-badge {
      width: 44px; height: 44px;
      border-radius: 12px;
      background: linear-gradient(135deg, var(--brand), var(--brand-2));
      display: grid; place-items: center;
      color: #fff; font-weight: 800; font-size: 20px;
      box-shadow: 0 6px 18px rgba(249,115,22,.35);
      flex-shrink: 0;
    }
    .brand-name {
      font-weight: 700;
      font-size: 16px;
      line-height: 1.1;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
    .brand-sub {
      font-size: 12px;
      color: var(--text-muted);
      margin-top: 2px;
    }
    .order-pill {
      background: rgba(249,115,22,.14);
      border: 1px solid rgba(249,115,22,.35);
      color: var(--brand-2);
      font-weight: 700;
      font-size: 13px;
      padding: 8px 14px;
      border-radius: 999px;
      white-space: nowrap;
    }

    .wrap {
      max-width: 960px;
      margin: 0 auto;
      padding: 0 20px;
    }

    .hero {
      background: linear-gradient(180deg, var(--card), var(--card-2));
      border: 1px solid var(--border);
      border-radius: 20px;
      padding: 22px;
      box-shadow: var(--shadow);
      margin-bottom: 16px;
    }
    .hero-top {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      margin-bottom: 18px;
      flex-wrap: wrap;
    }
    .hero-title {
      display: flex;
      align-items: center;
      gap: 12px;
      font-size: 15px;
      font-weight: 600;
      color: var(--text-soft);
    }
    .live-dot {
      width: 10px; height: 10px;
      background: var(--success);
      border-radius: 50%;
      position: relative;
    }
    .live-dot::after {
      content: '';
      position: absolute; inset: -4px;
      border-radius: 50%;
      background: var(--success);
      opacity: .3;
      animation: pulse 1.8s ease-out infinite;
    }
    @keyframes pulse {
      0% { transform: scale(0.6); opacity: .5; }
      100% { transform: scale(2.2); opacity: 0; }
    }
    #statusText {
      font-size: 22px;
      font-weight: 700;
      color: #fff;
      letter-spacing: -0.01em;
    }
    #etaText {
      font-size: 14px;
      color: var(--text-muted);
      margin-top: 6px;
      line-height: 1.5;
    }

    /* Timeline de status */
    .timeline {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 8px;
      margin-top: 20px;
      position: relative;
    }
    .step {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 8px;
      position: relative;
    }
    .step::before {
      content: '';
      position: absolute;
      top: 15px;
      left: 50%;
      right: -50%;
      height: 2px;
      background: rgba(148,163,184,.18);
      z-index: 0;
    }
    .step:last-child::before { display: none; }
    .step.done::before { background: var(--success); }
    .step-dot {
      position: relative;
      z-index: 1;
      width: 32px; height: 32px;
      border-radius: 50%;
      background: var(--card-2);
      border: 2px solid rgba(148,163,184,.24);
      display: grid; place-items: center;
      color: var(--text-muted);
      font-weight: 700;
      font-size: 14px;
      transition: all .3s ease;
    }
    .step.done .step-dot {
      background: var(--success);
      border-color: var(--success);
      color: #fff;
    }
    .step.current .step-dot {
      background: var(--brand);
      border-color: var(--brand);
      color: #fff;
      box-shadow: 0 0 0 6px rgba(249,115,22,.18);
      animation: bump 1.4s ease-in-out infinite;
    }
    @keyframes bump {
      0%, 100% { transform: scale(1); }
      50% { transform: scale(1.08); }
    }
    .step-label {
      font-size: 11px;
      font-weight: 600;
      color: var(--text-muted);
      text-align: center;
      line-height: 1.2;
    }
    .step.done .step-label,
    .step.current .step-label { color: var(--text); }

    /* Card motoboy */
    .driver-card {
      display: none;
      background: linear-gradient(135deg, rgba(34,197,94,.08), rgba(34,197,94,.02));
      border: 1px solid rgba(34,197,94,.24);
      border-radius: 16px;
      padding: 16px;
      margin-bottom: 16px;
      align-items: center;
      gap: 14px;
    }
    .driver-card.on { display: flex; }
    .driver-avatar {
      width: 52px; height: 52px;
      border-radius: 50%;
      background: linear-gradient(135deg, var(--success-2), var(--success));
      display: grid; place-items: center;
      color: #fff; font-weight: 800; font-size: 20px;
      flex-shrink: 0;
    }
    .driver-info { flex: 1; min-width: 0; }
    .driver-title { font-size: 12px; color: var(--text-muted); font-weight: 500; }
    .driver-name { font-size: 16px; color: var(--text); font-weight: 700; }
    .driver-meta { font-size: 12px; color: var(--text-muted); margin-top: 2px; }
    .driver-badge {
      background: var(--success);
      color: #0b1220;
      font-weight: 700;
      font-size: 11px;
      padding: 6px 10px;
      border-radius: 999px;
      letter-spacing: 0.03em;
      text-transform: uppercase;
    }

    /* Mapa */
    .map-card {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: 20px;
      overflow: hidden;
      box-shadow: var(--shadow);
      position: relative;
    }
    #map {
      height: 460px;
      background: #0d131a;
    }
    .map-legend {
      position: absolute;
      bottom: 14px;
      left: 14px;
      display: flex;
      flex-direction: column;
      gap: 6px;
      background: rgba(15,23,42,.85);
      backdrop-filter: blur(6px);
      -webkit-backdrop-filter: blur(6px);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 10px 12px;
      font-size: 12px;
      color: var(--text);
      pointer-events: none;
    }
    .legend-row { display: flex; align-items: center; gap: 8px; }
    .legend-pin {
      width: 10px; height: 10px;
      border-radius: 50%;
      border: 2px solid #fff;
    }

    /* Footer / rodapé */
    .footer {
      max-width: 960px;
      margin: 22px auto 0;
      padding: 0 20px;
      color: var(--text-muted);
      font-size: 12px;
      text-align: center;
      line-height: 1.6;
    }
    .footer a { color: var(--text-soft); }

    /* Responsivo */
    @media (max-width: 640px) {
      .header { padding: 16px 16px 8px; }
      .wrap { padding: 0 16px; }
      .brand-name { font-size: 14px; }
      #statusText { font-size: 18px; }
      .hero { padding: 18px; border-radius: 16px; }
      #map { height: 380px; }
      .step-label { font-size: 10px; }
      .step-dot { width: 28px; height: 28px; font-size: 12px; }
    }
    @media (max-width: 380px) {
      #map { height: 320px; }
      .brand-badge { width: 38px; height: 38px; font-size: 17px; }
    }
  </style>
  @if(!empty($mapboxToken))
    <link href="https://api.mapbox.com/mapbox-gl-js/v3.6.0/mapbox-gl.css" rel="stylesheet">
    <script src="https://api.mapbox.com/mapbox-gl-js/v3.6.0/mapbox-gl.js"></script>
  @endif
</head>
<body>
  <header class="header">
    <div class="brand">
      <div class="brand-badge" aria-hidden="true">{{ strtoupper(mb_substr($restaurantName ?? 'R', 0, 1)) }}</div>
      <div style="min-width:0">
        <div class="brand-name">{{ $restaurantName }}</div>
        <div class="brand-sub">Acompanhamento em tempo real</div>
      </div>
    </div>
    <div class="order-pill">Pedido #{{ $orderNumber }}</div>
  </header>

  <main class="wrap">
    <section class="hero">
      <div class="hero-top">
        <div>
          <div class="hero-title">
            <span class="live-dot" aria-hidden="true"></span>
            <span>Atualizando ao vivo</span>
          </div>
          <div id="statusText" style="margin-top:8px">Carregando acompanhamento...</div>
          <div id="etaText">Aguarde...</div>
        </div>
      </div>

      <div class="timeline" role="list" aria-label="Progresso do pedido">
        <div class="step" id="step-novo" role="listitem">
          <div class="step-dot">1</div>
          <div class="step-label">Recebido</div>
        </div>
        <div class="step" id="step-preparo" role="listitem">
          <div class="step-dot">2</div>
          <div class="step-label">Em preparo</div>
        </div>
        <div class="step" id="step-saiu" role="listitem">
          <div class="step-dot">3</div>
          <div class="step-label">A caminho</div>
        </div>
        <div class="step" id="step-entregue" role="listitem">
          <div class="step-dot">✓</div>
          <div class="step-label">Entregue</div>
        </div>
      </div>
    </section>

    <section class="driver-card" id="driverCard" aria-live="polite">
      <div class="driver-avatar" id="driverAvatar" aria-hidden="true">M</div>
      <div class="driver-info">
        <div class="driver-title">Seu entregador</div>
        <div class="driver-name" id="driverNameEl">—</div>
        <div class="driver-meta" id="driverMetaEl">A caminho do seu endereço</div>
      </div>
      <div class="driver-badge">A caminho</div>
    </section>

    <section class="map-card">
      <div id="map" role="application" aria-label="Mapa de acompanhamento da entrega"></div>
      <div class="map-legend" aria-hidden="true">
        <div class="legend-row"><span class="legend-pin" style="background:#22c55e"></span> Motoboy</div>
        <div class="legend-row"><span class="legend-pin" style="background:#f97316"></span> Você</div>
      </div>
    </section>
  </main>

  <div class="footer">
    Este link é privado e expira após a entrega. Em caso de dúvida, fale direto com o restaurante.
  </div>

<script>
(() => {
  const liveUrlFromServer = @json($liveUrl);
  const mapboxToken = @json($mapboxToken);
  const statusText = document.getElementById('statusText');
  const etaText = document.getElementById('etaText');
  const driverCard = document.getElementById('driverCard');
  const driverAvatar = document.getElementById('driverAvatar');
  const driverNameEl = document.getElementById('driverNameEl');
  const driverMetaEl = document.getElementById('driverMetaEl');

  const buildLiveUrl = () => {
    const pagePath = String(window.location.pathname || '').replace(/\/+$/, '');
    if (pagePath) {
      return `${window.location.origin}${pagePath}/live`;
    }
    return String(liveUrlFromServer || '').trim();
  };

  const liveUrl = buildLiveUrl();

  let map = null;
  let driverMarker = null;
  let customerMarker = null;
  let hasFitted = false;

  if (mapboxToken && window.mapboxgl) {
    mapboxgl.accessToken = mapboxToken;
    map = new mapboxgl.Map({
      container: 'map',
      style: 'mapbox://styles/mapbox/dark-v11',
      center: [-49.27, -25.43],
      zoom: 12,
      attributionControl: false,
    });
    map.addControl(new mapboxgl.NavigationControl({ showCompass: false }), 'top-right');
  }

  // Cria um marcador visual customizado (círculo com anel)
  const buildMarkerEl = (color, iconSvg) => {
    const el = document.createElement('div');
    el.style.cssText = `
      width:36px;height:36px;border-radius:50%;
      background:${color};border:3px solid #fff;
      box-shadow:0 4px 12px rgba(0,0,0,.4), 0 0 0 6px ${color}33;
      display:grid;place-items:center;color:#fff;font-weight:800;
    `;
    el.innerHTML = iconSvg;
    return el;
  };

  const setMarkers = (driver, customer) => {
    if (!map) return;
    const hasCustomer = customer && Number.isFinite(customer.latitude) && Number.isFinite(customer.longitude);
    const hasDriver = driver && Number.isFinite(driver.latitude) && Number.isFinite(driver.longitude);

    try {
      if (hasCustomer) {
        if (!customerMarker) {
          const el = buildMarkerEl('#f97316', '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5V21h18V10.5"/><path d="M2 10.5 12 3l10 7.5"/><path d="M9 21v-6h6v6"/></svg>');
          customerMarker = new mapboxgl.Marker({ element: el, anchor: 'center' })
            .setLngLat([customer.longitude, customer.latitude])
            .addTo(map);
        } else {
          customerMarker.setLngLat([customer.longitude, customer.latitude]);
        }
      }
      if (hasDriver) {
        if (!driverMarker) {
          const el = buildMarkerEl('#22c55e', '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="5" cy="17" r="3"/><circle cx="18" cy="17" r="3"/><path d="M8 17h5l3-6h4"/><path d="M12 6h4l2 5"/></svg>');
          driverMarker = new mapboxgl.Marker({ element: el, anchor: 'center' })
            .setLngLat([driver.longitude, driver.latitude])
            .addTo(map);
        } else {
          driverMarker.setLngLat([driver.longitude, driver.latitude]);
        }
      }
      if (hasDriver && hasCustomer) {
        const bounds = new mapboxgl.LngLatBounds();
        bounds.extend([driver.longitude, driver.latitude]);
        bounds.extend([customer.longitude, customer.latitude]);
        map.fitBounds(bounds, { padding: 70, maxZoom: 15, duration: hasFitted ? 800 : 0 });
        hasFitted = true;
      } else if (hasCustomer && !hasFitted) {
        map.easeTo({ center: [customer.longitude, customer.latitude], zoom: 14, duration: 500 });
      }
    } catch (_e) {}
  };

  const statusLabel = (status) => {
    const map = { novo: 'Recebido', preparo: 'Em preparo', saiu: 'Saiu para entrega', entregue: 'Entregue' };
    return map[String(status || '').toLowerCase()] || 'Em andamento';
  };

  const STEP_ORDER = ['novo', 'preparo', 'saiu', 'entregue'];
  const updateTimeline = (orderStatus) => {
    const idx = STEP_ORDER.indexOf(String(orderStatus || '').toLowerCase());
    STEP_ORDER.forEach((key, i) => {
      const el = document.getElementById('step-' + key);
      if (!el) return;
      el.classList.remove('done', 'current');
      if (idx === -1) return;
      if (i < idx) el.classList.add('done');
      else if (i === idx) el.classList.add(idx === STEP_ORDER.length - 1 ? 'done' : 'current');
    });
  };

  const updateDriverCard = (body) => {
    const name = String(body.driver_name || '').trim();
    if (!name) {
      driverCard.classList.remove('on');
      return;
    }
    driverCard.classList.add('on');
    driverNameEl.textContent = name;
    driverAvatar.textContent = name.charAt(0).toUpperCase();
    const bits = [];
    if (body.distance_km != null) bits.push(`${body.distance_km} km`);
    if (body.eta_minutes != null) bits.push(`chega em ~${body.eta_minutes} min`);
    driverMetaEl.textContent = bits.length ? bits.join(' • ') : (body.run_status === 'in_transit' ? 'Motoboy a caminho' : 'Preparando para sair');
  };

  const poll = async () => {
    try {
      if (!liveUrl) {
        statusText.textContent = 'URL de rastreamento invalida.';
        return;
      }
      const response = await fetch(liveUrl, { headers: { 'Accept': 'application/json' } });
      const body = await response.json().catch(() => ({}));
      if (!response.ok) {
        statusText.textContent = body.message || 'Falha ao atualizar rastreamento.';
        return;
      }

      const orderStatus = statusLabel(body.order_status);
      statusText.textContent = orderStatus;

      if (body.order_status === 'entregue') {
        etaText.textContent = 'Pedido entregue. Bom apetite! 🎉';
      } else if (body.eta_minutes != null) {
        etaText.textContent = `Previsão de chegada: ~${body.eta_minutes} min${body.distance_km != null ? ' • ' + body.distance_km + ' km' : ''}`;
      } else if (body.run_status === 'in_transit') {
        etaText.textContent = 'Motoboy a caminho. Calculando melhor rota...';
      } else if (body.run_status === 'accepted') {
        etaText.textContent = 'Motoboy aceitou a corrida e está indo ao restaurante.';
      } else if (String(body.order_status || '').toLowerCase() === 'preparo') {
        etaText.textContent = 'Seu pedido está sendo preparado agora mesmo. 🍳';
      } else {
        etaText.textContent = 'Aguardando atualização de localização do motoboy...';
      }

      updateTimeline(body.order_status);
      updateDriverCard(body);
      setMarkers(body.driver_location, body.customer_location);
    } catch (_e) {
      statusText.textContent = 'Erro de conexão. Tentando novamente...';
    }
  };

  poll();
  setInterval(poll, 7000);
})();
</script>
</body>
</html>
