<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#0b1220">
  <title>PDV — {{ $restaurantName }}</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg: #0b1220; --surface: #161c2a; --surface2: #1e2536; --surface3: #2a3244;
      --border: rgba(148,163,184,.16); --text: #e2e8f0; --muted: #94a3b8;
      --brand: #f97316; --brand-2: #ea580c; --green: #22c55e; --green-2:#16a34a;
      --red: #ef4444; --yellow: #eab308; --blue: #38bdf8;
    }
    * { box-sizing: border-box; }
    body { margin:0; font-family:'Inter',system-ui,sans-serif; background:var(--bg); color:var(--text); min-height:100vh; }
    button { font-family:inherit; }

    /* Header */
    .header { position:sticky; top:0; z-index:20; background:linear-gradient(180deg,#0b1220 70%,rgba(11,18,32,.85)); border-bottom:1px solid var(--border); padding:12px 20px; display:flex; align-items:center; gap:14px; flex-wrap:wrap; }
    .brand { display:flex; align-items:center; gap:10px; }
    .logo { width:36px; height:36px; border-radius:10px; background:linear-gradient(135deg,var(--brand),var(--brand-2)); display:grid; place-items:center; color:#fff; font-weight:800; font-size:16px; }
    .brand-name { font-size:13px; font-weight:700; }
    .brand-sub { font-size:11px; color:var(--muted); font-weight:600; }
    .kpi { background:var(--surface); border:1px solid var(--border); border-radius:10px; padding:6px 12px; font-size:11px; }
    .kpi-value { font-size:14px; font-weight:800; color:var(--green); }
    .kpi-label { color:var(--muted); font-size:10px; text-transform:uppercase; letter-spacing:.05em; font-weight:600; }
    .out-btn { background:transparent; border:1px solid var(--border); border-radius:8px; padding:7px 12px; color:var(--muted); font-weight:700; font-size:12px; cursor:pointer; margin-left:auto; }
    .out-btn:hover { color:#fff; border-color:var(--red); }

    /* Nav tabs */
    .tabs { padding:0 20px; display:flex; gap:2px; overflow-x:auto; border-bottom:1px solid var(--border); background:var(--bg); position:sticky; top:64px; z-index:15; }
    .tab { padding:12px 20px; background:transparent; border:0; color:var(--muted); font-weight:700; font-size:14px; cursor:pointer; border-bottom:3px solid transparent; white-space:nowrap; }
    .tab.active { color:var(--brand); border-bottom-color:var(--brand); }
    .tab:hover:not(.active) { color:var(--text); }

    /* Page */
    .page { padding:20px; max-width:1400px; margin:0 auto; }
    .page-hidden { display:none; }

    /* Cards genéricos */
    .card { background:var(--surface); border:1px solid var(--border); border-radius:14px; padding:18px; }
    .card + .card { margin-top:14px; }
    .card h3 { margin:0 0 12px; font-size:16px; }

    /* Botões */
    .btn { padding:10px 16px; border-radius:10px; font-weight:700; cursor:pointer; border:0; font-size:14px; }
    .btn-primary { background:linear-gradient(180deg,var(--green),var(--green-2)); color:#052e16; }
    .btn-orange { background:linear-gradient(180deg,var(--brand),var(--brand-2)); color:#fff; }
    .btn-secondary { background:var(--surface2); color:var(--text); border:1px solid var(--border); }
    .btn-danger { background:var(--red); color:#fff; }
    .btn-ghost { background:transparent; color:var(--muted); border:1px solid var(--border); }
    .btn-block { width:100%; }
    .btn:disabled { opacity:.5; cursor:not-allowed; }

    /* Inputs */
    input, select, textarea {
      width:100%; padding:11px 13px; border-radius:10px;
      background:var(--surface2); border:1px solid var(--border); color:var(--text); font-size:14px; font-family:inherit;
    }
    input:focus, select:focus, textarea:focus { outline:0; border-color:var(--brand); box-shadow:0 0 0 3px rgba(249,115,22,.15); }
    label { display:block; font-size:11px; text-transform:uppercase; letter-spacing:.05em; font-weight:600; color:var(--muted); margin-bottom:4px; }

    /* Grid genérico */
    .grid { display:grid; gap:12px; }
    .grid-2 { grid-template-columns:1fr 1fr; }
    .grid-3 { grid-template-columns:repeat(3,1fr); }
    .grid-4 { grid-template-columns:repeat(4,1fr); }
    @media (max-width:768px) { .grid-2,.grid-3,.grid-4 { grid-template-columns:1fr; } }

    /* Mesas */
    .tables-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(180px,1fr)); gap:14px; }
    .table-card { background:var(--surface); border:2px solid var(--border); border-radius:14px; padding:14px; cursor:pointer; text-align:center; min-height:130px; display:flex; flex-direction:column; justify-content:space-between; position:relative; transition:transform .12s; }
    .table-card:hover { transform:translateY(-2px); }
    .table-card.free { border-color:rgba(34,197,94,.35); }
    .table-card.occupied { border-color:rgba(249,115,22,.5); background:linear-gradient(180deg,rgba(249,115,22,.08),var(--surface)); }
    .table-card.calling { border-color:var(--red); animation:pulse 1.2s infinite; }
    .table-card.calling::after { content:'🔔'; position:absolute; top:-8px; right:-8px; background:var(--red); color:#fff; width:26px; height:26px; border-radius:50%; display:grid; place-items:center; font-size:14px; }
    .tc-label { font-size:20px; font-weight:800; }
    .tc-status { font-size:10px; text-transform:uppercase; letter-spacing:.06em; font-weight:700; margin-top:4px; }
    .tc-total { font-size:22px; font-weight:800; margin-top:8px; }
    @keyframes pulse { 0%,100% { box-shadow:0 0 0 0 rgba(239,68,68,.5); } 50% { box-shadow:0 0 0 10px rgba(239,68,68,0); } }

    /* Layout PDV: catálogo + carrinho */
    .pos-layout { display:grid; grid-template-columns:1fr 380px; gap:16px; align-items:start; }
    @media (max-width:1024px) { .pos-layout { grid-template-columns:1fr; } }
    .catalog { background:var(--surface); border:1px solid var(--border); border-radius:14px; padding:16px; }
    .cat-search { margin-bottom:12px; }
    .cat-categories { display:flex; gap:6px; overflow-x:auto; padding-bottom:8px; margin-bottom:12px; }
    .cat-chip { padding:6px 12px; background:var(--surface2); border:1px solid var(--border); border-radius:999px; font-size:12px; color:var(--muted); cursor:pointer; white-space:nowrap; }
    .cat-chip.active { background:var(--brand); color:#fff; border-color:var(--brand); }
    .prods-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(150px, 1fr)); gap:8px; max-height:calc(100vh - 320px); overflow-y:auto; }
    .prod-tile { background:var(--surface2); border:1px solid var(--border); border-radius:10px; padding:10px; cursor:pointer; text-align:left; transition:transform .1s; }
    .prod-tile:hover { transform:translateY(-2px); border-color:var(--brand); }
    .prod-tile-name { font-size:13px; font-weight:700; line-height:1.2; margin-bottom:4px; height:32px; overflow:hidden; }
    .prod-tile-cat { font-size:10px; color:var(--muted); text-transform:uppercase; letter-spacing:.05em; font-weight:600; }
    .prod-tile-price { font-size:15px; font-weight:800; color:var(--green); margin-top:6px; }

    /* Carrinho */
    .cart { background:var(--surface); border:1px solid var(--border); border-radius:14px; padding:16px; position:sticky; top:130px; }
    .cart-items { max-height:calc(100vh - 500px); overflow-y:auto; margin-bottom:12px; }
    .cart-item { display:grid; grid-template-columns:1fr auto auto; gap:8px; align-items:center; padding:8px 0; border-bottom:1px solid var(--border); }
    .cart-item-name { font-size:13px; font-weight:600; }
    .cart-item-price { font-size:11px; color:var(--muted); }
    .cart-qty { display:flex; align-items:center; gap:4px; }
    .qbtn { width:24px; height:24px; border-radius:6px; background:var(--surface2); border:1px solid var(--border); color:var(--text); cursor:pointer; font-weight:700; }
    .qbtn:hover { background:var(--surface3); }
    .cart-row-val { font-weight:700; text-align:right; min-width:60px; font-variant-numeric:tabular-nums; }
    .cart-item-remove { background:transparent; border:0; color:var(--red); cursor:pointer; font-size:16px; margin-left:4px; }
    .cart-total-row { display:flex; justify-content:space-between; align-items:center; padding:6px 0; font-size:13px; }
    .cart-total-row.grand { border-top:2px solid var(--border); padding-top:10px; margin-top:8px; font-size:22px; font-weight:800; color:var(--green); }

    /* Modais */
    .modal { position:fixed; inset:0; z-index:100; background:rgba(0,0,0,.65); display:none; align-items:center; justify-content:center; padding:20px; }
    .modal.open { display:flex; }
    .modal-card { background:var(--surface); border:1px solid var(--border); border-radius:16px; max-width:600px; width:100%; max-height:90vh; display:flex; flex-direction:column; }
    .modal-header { padding:16px 20px; border-bottom:1px solid var(--border); display:flex; justify-content:space-between; align-items:center; }
    .modal-title { font-size:18px; font-weight:800; margin:0; }
    .modal-close { background:transparent; border:0; color:var(--muted); font-size:22px; cursor:pointer; }
    .modal-body { padding:20px; overflow-y:auto; flex:1; }

    /* Toast */
    .toast { position:fixed; top:80px; left:50%; transform:translateX(-50%); background:var(--surface); border:1px solid var(--border); border-radius:10px; padding:12px 18px; z-index:200; box-shadow:0 12px 30px rgba(0,0,0,.5); font-weight:600; display:none; }
    .toast.show { display:block; }

    /* Cash / caixa */
    .cash-stat { padding:14px; background:var(--surface2); border:1px solid var(--border); border-radius:10px; }
    .cash-stat-label { font-size:11px; color:var(--muted); text-transform:uppercase; letter-spacing:.05em; font-weight:700; }
    .cash-stat-val { font-size:22px; font-weight:800; margin-top:4px; font-variant-numeric:tabular-nums; }

    /* Estado vazio */
    .empty { padding:60px 20px; text-align:center; color:var(--muted); background:var(--surface); border:1px dashed var(--border); border-radius:14px; }
    .empty h3 { color:var(--text); margin:0 0 8px; }

    /* Impressão */
    @media print {
      body * { visibility:hidden; }
      #printArea, #printArea * { visibility:visible; }
      #printArea { position:absolute; left:0; top:0; width:80mm; padding:5mm; font-family:'Courier New',monospace; font-size:11pt; color:#000; background:#fff; }
      #printArea .tp-title { font-size:14pt; font-weight:800; text-align:center; }
      #printArea hr { border:0; border-top:1px dashed #000; }
      #printArea .tp-item { display:flex; justify-content:space-between; }
      #printArea .tp-total { font-size:15pt; font-weight:800; text-align:right; margin-top:6mm; }
    }
    #printArea { display:none; }
  </style>
</head>
<body>
  <header class="header">
    <div class="brand">
      <div class="logo">{{ strtoupper(mb_substr($restaurantName, 0, 1)) }}</div>
      <div>
        <div class="brand-name">{{ $restaurantName }}</div>
        <div class="brand-sub">PDV · <span id="waiterName">—</span></div>
      </div>
    </div>
    <div class="kpi"><div class="kpi-label">Caixa</div><div class="kpi-value" id="kpiCash">—</div></div>
    <div class="kpi"><div class="kpi-label">Vendas hoje</div><div class="kpi-value" id="kpiSales">R$ 0,00</div></div>
    <button class="out-btn" id="logoutBtn">Sair</button>
  </header>

  <nav class="tabs">
    <button class="tab active" data-tab="pos">🛒 Vender</button>
    <button class="tab" data-tab="tables">🍽️ Mesas</button>
    <button class="tab" data-tab="cash">💰 Caixa</button>
    <button class="tab" data-tab="orders">📋 Vendas</button>
  </nav>

  <!-- Aba VENDER (balcão / delivery / retirada / comanda numerada) -->
  <main class="page" id="page-pos">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;flex-wrap:wrap;gap:10px">
      <div style="display:flex;gap:6px;flex-wrap:wrap">
        <button class="btn mode-btn active" data-mode="balcao" style="background:var(--brand);color:#fff">🛒 Balcão</button>
        <button class="btn mode-btn btn-secondary" data-mode="retirada">📦 Retirada</button>
        <button class="btn mode-btn btn-secondary" data-mode="delivery">🛵 Delivery</button>
        <button class="btn mode-btn btn-secondary" data-mode="comanda_numerada">🎫 Comanda</button>
      </div>
      <button class="btn btn-ghost" id="btnClearCart">🗑 Limpar</button>
    </div>

    <div class="pos-layout">
      <div class="catalog">
        <input class="cat-search" id="catSearch" type="search" placeholder="🔍 Buscar produto...">
        <div class="cat-categories" id="catCategories"></div>
        <div class="prods-grid" id="prodsGrid">Carregando produtos...</div>
      </div>

      <div class="cart">
        <h3 style="margin:0 0 12px;font-size:16px">🛒 Carrinho <span id="cartCount" style="font-size:12px;color:var(--muted);font-weight:500"></span></h3>
        <div id="cartMode" style="display:none;padding:10px;background:var(--surface2);border:1px solid var(--border);border-radius:8px;margin-bottom:10px;font-size:12px"></div>
        <div class="cart-items" id="cartItems"><div style="color:var(--muted);text-align:center;padding:20px 0">Nenhum item no carrinho</div></div>
        <div class="cart-total-row"><span>Subtotal</span><span id="cartSubtotal">R$ 0,00</span></div>
        <div class="cart-total-row" id="rowCoupon" style="display:none;color:var(--blue)"><span>Cupom</span><span id="cartCoupon">-R$ 0,00</span></div>
        <div class="cart-total-row" id="rowDiscount" style="display:none;color:var(--yellow)"><span>Desconto</span><span id="cartDiscount">-R$ 0,00</span></div>
        <div class="cart-total-row" id="rowFee" style="display:none"><span>Taxa entrega</span><span id="cartFee">R$ 0,00</span></div>
        <div class="cart-total-row grand"><span>TOTAL</span><span id="cartTotal">R$ 0,00</span></div>
        <div style="display:flex;flex-direction:column;gap:6px;margin-top:10px">
          <button class="btn btn-secondary" id="btnAddDiscount" style="font-size:12px;padding:8px" data-role="owner">💸 Desconto/Cupom</button>
          <button class="btn btn-orange btn-block" id="btnFinalize">💰 FINALIZAR VENDA</button>
        </div>
      </div>
    </div>
  </main>

  <!-- Aba MESAS -->
  <main class="page page-hidden" id="page-tables">
    <div id="tablesGrid" class="tables-grid"><div class="empty"><h3>Carregando mesas...</h3></div></div>
  </main>

  <!-- Aba CAIXA -->
  <main class="page page-hidden" id="page-cash">
    <div id="cashContent">Carregando...</div>
  </main>

  <!-- Aba VENDAS -->
  <main class="page page-hidden" id="page-orders">
    <div id="ordersContent">Carregando vendas...</div>
  </main>

  <!-- Modais -->
  <div class="modal" id="finalizeModal">
    <div class="modal-card">
      <div class="modal-header"><h2 class="modal-title" id="finTitle">Finalizar venda</h2><button class="modal-close" data-close="finalizeModal">✕</button></div>
      <div class="modal-body">
        <div id="finFieldsBox"></div>
        <label>Forma de pagamento</label>
        <div class="grid grid-2" style="margin-bottom:14px">
          <button type="button" class="btn btn-secondary pm-choice active" data-pm="dinheiro">💵 Dinheiro</button>
          <button type="button" class="btn btn-secondary pm-choice" data-pm="cartao_maquineta">💳 Cartão (maquineta)</button>
          <button type="button" class="btn btn-secondary pm-choice" data-pm="pix">📱 PIX</button>
          <button type="button" class="btn btn-secondary pm-choice" data-pm="pendente">⏳ Deixar em aberto</button>
        </div>
        <div id="finTroco" style="display:none;margin-bottom:12px">
          <label>Valor recebido em dinheiro</label>
          <input id="finReceived" type="number" min="0" step="0.01" placeholder="0,00">
          <div id="finChangeVal" style="margin-top:6px;color:var(--green);font-weight:700"></div>
        </div>
        <div class="cart-total-row grand" style="border:0;margin:0"><span>TOTAL</span><span id="finTotal">R$ 0,00</span></div>
        <button class="btn btn-primary btn-block" id="btnConfirmSale" style="margin-top:14px">✅ Confirmar venda</button>
      </div>
    </div>
  </div>

  <div class="modal" id="discountModal">
    <div class="modal-card" style="max-width:420px">
      <div class="modal-header"><h2 class="modal-title">💸 Desconto ou Cupom</h2><button class="modal-close" data-close="discountModal">✕</button></div>
      <div class="modal-body">
        <label>Cupom (código)</label>
        <input id="couponInput" placeholder="Ex: DESC10" style="margin-bottom:12px">
        <div style="text-align:center;color:var(--muted);font-size:11px;margin:8px 0">OU (só dono)</div>
        <label>Desconto manual (R$)</label>
        <input id="discountInput" type="number" min="0" step="0.01" placeholder="0,00" data-owner-only="true" style="margin-bottom:8px">
        <label>Motivo</label>
        <input id="discountReason" placeholder="Ex: Cliente fidelizado" data-owner-only="true" style="margin-bottom:14px">
        <button class="btn btn-primary btn-block" id="btnApplyDiscount">Aplicar</button>
      </div>
    </div>
  </div>

  <!-- Modal Caixa Abrir -->
  <div class="modal" id="cashOpenModal">
    <div class="modal-card" style="max-width:420px">
      <div class="modal-header"><h2 class="modal-title">🏦 Abrir caixa</h2><button class="modal-close" data-close="cashOpenModal">✕</button></div>
      <div class="modal-body">
        <label>Fundo de troco (R$)</label>
        <input id="cashOpenAmount" type="number" min="0" step="0.01" placeholder="Ex: 200,00" style="margin-bottom:14px">
        <label>Observação (opcional)</label>
        <textarea id="cashOpenNotes" rows="2"></textarea>
        <button class="btn btn-primary btn-block" id="btnCashOpenConfirm" style="margin-top:14px">Abrir caixa</button>
      </div>
    </div>
  </div>

  <!-- Modal Sangria/Reforço -->
  <div class="modal" id="cashMovementModal">
    <div class="modal-card" style="max-width:420px">
      <div class="modal-header"><h2 class="modal-title" id="cashMovTitle">Sangria</h2><button class="modal-close" data-close="cashMovementModal">✕</button></div>
      <div class="modal-body">
        <input id="cashMovType" type="hidden">
        <label>Valor (R$)</label>
        <input id="cashMovAmount" type="number" min="0.01" step="0.01" placeholder="0,00" style="margin-bottom:14px">
        <label>Motivo</label>
        <textarea id="cashMovReason" rows="2" placeholder="Ex: Pagamento fornecedor"></textarea>
        <button class="btn btn-primary btn-block" id="btnCashMovConfirm" style="margin-top:14px">Confirmar</button>
      </div>
    </div>
  </div>

  <!-- Modal Fechar Caixa -->
  <div class="modal" id="cashCloseModal">
    <div class="modal-card" style="max-width:480px">
      <div class="modal-header"><h2 class="modal-title">🔒 Fechar caixa</h2><button class="modal-close" data-close="cashCloseModal">✕</button></div>
      <div class="modal-body">
        <div id="cashCloseExpected" class="cash-stat" style="margin-bottom:14px"></div>
        <label>Valor conferido em dinheiro (R$)</label>
        <input id="cashCloseReceived" type="number" min="0" step="0.01" placeholder="0,00" style="margin-bottom:12px">
        <div id="cashCloseDiff" style="padding:10px;border-radius:8px;display:none;margin-bottom:12px;font-weight:700"></div>
        <label>Observação</label>
        <textarea id="cashCloseNotes" rows="2"></textarea>
        <button class="btn btn-danger btn-block" id="btnCashCloseConfirm" style="margin-top:14px">Fechar caixa</button>
      </div>
    </div>
  </div>

  <div id="printArea"></div>
  <div class="toast" id="toast"></div>

<script>
const slug = @json($restaurantSlug);
const restaurantName = @json($restaurantName);
const R = {
  me: @json(route('pdv.api.me', ['slug' => $restaurantSlug])),
  logout: @json(route('pdv.api.logout', ['slug' => $restaurantSlug])),
  tables: @json(route('pdv.api.tables', ['slug' => $restaurantSlug])),
  products: @json(route('pdv.api.products', ['slug' => $restaurantSlug])),
  sales: @json(route('pdv.api.sales.create', ['slug' => $restaurantSlug])),
  cashCurrent: @json(route('pdv.api.cash.current', ['slug' => $restaurantSlug])),
  cashOpen: @json(route('pdv.api.cash.open', ['slug' => $restaurantSlug])),
  cashClose: @json(route('pdv.api.cash.close', ['slug' => $restaurantSlug])),
  cashMovement: @json(route('pdv.api.cash.movement', ['slug' => $restaurantSlug])),
  cashSummary: @json(route('pdv.api.cash.summary', ['slug' => $restaurantSlug])),
  cashOrders: @json(route('pdv.api.cash.orders', ['slug' => $restaurantSlug])),
  cancelOrder: (id) => @json(url('/pdv/'.$restaurantSlug.'/api/orders/')) + '/' + id + '/cancel',
  bill: (id) => @json(url('/pdv/'.$restaurantSlug.'/api/tables')) + '/' + id + '/bill',
  addItems: (id) => @json(url('/pdv/'.$restaurantSlug.'/api/tables')) + '/' + id + '/add-items',
  closeBill: (id) => @json(url('/pdv/'.$restaurantSlug.'/api/tables')) + '/' + id + '/close-bill',
  loginPage: @json(route('pdv.login', ['slug' => $restaurantSlug])),
  adminPage: @json(url('/admin/'.$restaurantSlug)),
};
const key = 'pdv_token_' + slug;
const ownerToken = @json($ownerToken ?? null);
const ownerName = @json($ownerName ?? null);
const token = ownerToken || localStorage.getItem(key);
const isOwner = !!ownerToken;
if (!token) { window.location.href = R.loginPage; }
const opName = ownerName || localStorage.getItem(key + '_name') || 'Garçom';
document.getElementById('waiterName').textContent = isOwner ? (opName + ' (Dono)') : opName;
if (isOwner) document.getElementById('logoutBtn').textContent = '← Painel';

const money = (n) => 'R$ ' + Number(n || 0).toFixed(2).replace('.', ',');
const escapeHtml = (s) => String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');

async function api(url, opts = {}) {
  const headers = { 'Accept':'application/json', 'Authorization':'Bearer '+token, 'X-Waiter-Token':token, ...(opts.headers||{}) };
  if (opts.body && typeof opts.body === 'object' && !(opts.body instanceof FormData)) {
    headers['Content-Type'] = 'application/json';
    opts.body = JSON.stringify(opts.body);
  }
  const res = await fetch(url, { credentials:'same-origin', ...opts, headers });
  if (res.status === 401) { localStorage.removeItem(key); window.location.href = R.loginPage; return; }
  const data = await res.json().catch(() => ({}));
  if (!res.ok) throw new Error(data.message || ('HTTP '+res.status));
  return data;
}

function toast(msg) {
  const t = document.getElementById('toast');
  t.textContent = msg; t.classList.add('show');
  setTimeout(()=>t.classList.remove('show'), 2500);
}

// Esconde botões de dono para garçom
if (!isOwner) {
  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-role="owner"]').forEach((el) => { el.style.display = 'none'; });
    document.querySelectorAll('[data-owner-only]').forEach((el) => { el.disabled = true; el.style.opacity = '.5'; });
  });
}

// ============ Tabs ============
document.querySelectorAll('.tab').forEach((btn) => {
  btn.addEventListener('click', () => switchTab(btn.dataset.tab));
});
function switchTab(tab) {
  document.querySelectorAll('.tab').forEach((b) => b.classList.toggle('active', b.dataset.tab === tab));
  document.querySelectorAll('.page').forEach((p) => p.classList.add('page-hidden'));
  document.getElementById('page-' + tab).classList.remove('page-hidden');
  if (tab === 'tables') loadTables();
  if (tab === 'cash') loadCash();
  if (tab === 'orders') loadOrders();
}

document.querySelectorAll('[data-close]').forEach((b) => b.addEventListener('click', () => document.getElementById(b.dataset.close).classList.remove('open')));

// ============ Modo Venda (balcão/delivery/retirada/comanda) ============
let currentMode = 'balcao';
let cart = [];        // [{ product_id, name, price, qty, notes }]
let cartDiscount = 0;
let cartDiscountReason = '';
let cartCoupon = '';
let cartDeliveryFee = 0;
let allProducts = [];

document.querySelectorAll('.mode-btn').forEach((b) => b.addEventListener('click', () => setMode(b.dataset.mode)));
function setMode(mode) {
  currentMode = mode;
  document.querySelectorAll('.mode-btn').forEach((b) => {
    const active = b.dataset.mode === mode;
    b.classList.toggle('active', active);
    b.style.background = active ? 'var(--brand)' : '';
    b.style.color = active ? '#fff' : '';
    if (!active) b.classList.add('btn-secondary'); else b.classList.remove('btn-secondary');
  });
  const modeEl = document.getElementById('cartMode');
  const labels = { balcao:'🛒 Venda no Balcão', retirada:'📦 Retirada', delivery:'🛵 Delivery', comanda_numerada:'🎫 Comanda Numerada' };
  modeEl.textContent = labels[mode] || mode;
  modeEl.style.display = 'block';
  renderCart();
}

async function loadProducts() {
  try {
    const data = await api(R.products);
    allProducts = data.products || [];
    renderCategories();
    renderProducts(allProducts);
  } catch (e) {
    document.getElementById('prodsGrid').innerHTML = '<div class="empty"><h3>'+escapeHtml(e.message)+'</h3></div>';
  }
}

let selectedCat = '';
function renderCategories() {
  const cats = [...new Set(allProducts.map((p) => p.category).filter(Boolean))];
  const html = ['<span class="cat-chip'+(selectedCat===''?' active':'')+'" data-cat="">Todos</span>']
    .concat(cats.map((c) => '<span class="cat-chip'+(selectedCat===c?' active':'')+'" data-cat="'+escapeHtml(c)+'">'+escapeHtml(c)+'</span>')).join('');
  document.getElementById('catCategories').innerHTML = html;
  document.querySelectorAll('.cat-chip').forEach((c) => c.addEventListener('click', () => { selectedCat = c.dataset.cat; renderCategories(); applyFilter(); }));
}

function applyFilter() {
  const q = (document.getElementById('catSearch').value || '').toLowerCase();
  const filtered = allProducts.filter((p) => {
    if (selectedCat && p.category !== selectedCat) return false;
    if (q && !(p.name.toLowerCase().includes(q) || (p.category||'').toLowerCase().includes(q))) return false;
    return true;
  });
  renderProducts(filtered);
}

function renderProducts(list) {
  const grid = document.getElementById('prodsGrid');
  if (!list.length) { grid.innerHTML = '<div class="empty"><h3>Nenhum produto</h3></div>'; return; }
  grid.innerHTML = list.map((p) => `
    <div class="prod-tile" data-pid="${p.id}">
      <div class="prod-tile-cat">${escapeHtml(p.category || '')}</div>
      <div class="prod-tile-name">${escapeHtml(p.name)}</div>
      <div class="prod-tile-price">${money(p.price)}</div>
    </div>
  `).join('');
  grid.querySelectorAll('.prod-tile').forEach((t) => t.addEventListener('click', () => addToCart(Number(t.dataset.pid))));
}

document.getElementById('catSearch').addEventListener('input', () => { clearTimeout(window.__s); window.__s = setTimeout(applyFilter, 200); });

function addToCart(pid) {
  const p = allProducts.find((x) => x.id === pid);
  if (!p) return;
  const existing = cart.find((c) => c.product_id === pid);
  if (existing) existing.qty += 1;
  else cart.push({ product_id: pid, name: p.name, price: p.price, qty: 1, notes: '' });
  renderCart();
}

function updateQty(pid, delta) {
  const it = cart.find((c) => c.product_id === pid);
  if (!it) return;
  it.qty += delta;
  if (it.qty <= 0) cart = cart.filter((c) => c.product_id !== pid);
  renderCart();
}
function removeItem(pid) { cart = cart.filter((c) => c.product_id !== pid); renderCart(); }

document.getElementById('btnClearCart').addEventListener('click', () => {
  if (cart.length && !confirm('Limpar carrinho?')) return;
  cart = []; cartDiscount = 0; cartCoupon = ''; renderCart();
});

function computeTotals() {
  const subtotal = cart.reduce((s, i) => s + i.price * i.qty, 0);
  const total = Math.max(0, subtotal - cartDiscount + cartDeliveryFee);
  return { subtotal, total };
}

function renderCart() {
  const box = document.getElementById('cartItems');
  document.getElementById('cartCount').textContent = cart.length ? `(${cart.reduce((s,i)=>s+i.qty,0)} itens)` : '';
  if (!cart.length) { box.innerHTML = '<div style="color:var(--muted);text-align:center;padding:20px 0">Nenhum item</div>'; }
  else {
    box.innerHTML = cart.map((it) => `
      <div class="cart-item">
        <div>
          <div class="cart-item-name">${escapeHtml(it.name)}</div>
          <div class="cart-item-price">${money(it.price)}</div>
        </div>
        <div class="cart-qty">
          <button class="qbtn" data-minus="${it.product_id}">-</button>
          <span style="min-width:20px;text-align:center;font-weight:700">${it.qty}</span>
          <button class="qbtn" data-plus="${it.product_id}">+</button>
        </div>
        <div class="cart-row-val">${money(it.price * it.qty)} <button class="cart-item-remove" data-rm="${it.product_id}">×</button></div>
      </div>
    `).join('');
    box.querySelectorAll('[data-minus]').forEach((b) => b.addEventListener('click', () => updateQty(Number(b.dataset.minus), -1)));
    box.querySelectorAll('[data-plus]').forEach((b) => b.addEventListener('click', () => updateQty(Number(b.dataset.plus), +1)));
    box.querySelectorAll('[data-rm]').forEach((b) => b.addEventListener('click', () => removeItem(Number(b.dataset.rm))));
  }
  const t = computeTotals();
  document.getElementById('cartSubtotal').textContent = money(t.subtotal);
  document.getElementById('cartTotal').textContent = money(t.total);
  document.getElementById('rowDiscount').style.display = cartDiscount > 0 ? 'flex' : 'none';
  document.getElementById('cartDiscount').textContent = '-' + money(cartDiscount);
  document.getElementById('rowFee').style.display = (currentMode === 'delivery' && cartDeliveryFee > 0) ? 'flex' : 'none';
  document.getElementById('cartFee').textContent = money(cartDeliveryFee);
}

// Desconto/cupom modal
document.getElementById('btnAddDiscount').addEventListener('click', () => document.getElementById('discountModal').classList.add('open'));
document.getElementById('btnApplyDiscount').addEventListener('click', () => {
  cartCoupon = document.getElementById('couponInput').value.trim();
  if (isOwner) {
    cartDiscount = Number(document.getElementById('discountInput').value) || 0;
    cartDiscountReason = document.getElementById('discountReason').value.trim();
  }
  document.getElementById('discountModal').classList.remove('open');
  renderCart();
  toast('Aplicado');
});

// Finalizar venda
let selectedPm = 'dinheiro';
document.querySelectorAll('.pm-choice').forEach((b) => b.addEventListener('click', () => {
  selectedPm = b.dataset.pm;
  document.querySelectorAll('.pm-choice').forEach((x) => x.classList.toggle('active', x === b));
  document.querySelectorAll('.pm-choice').forEach((x) => {
    if (x === b) { x.style.background = 'var(--green)'; x.style.color = '#052e16'; }
    else { x.style.background = ''; x.style.color = ''; }
  });
  document.getElementById('finTroco').style.display = selectedPm === 'dinheiro' ? '' : 'none';
}));
document.getElementById('finReceived').addEventListener('input', () => {
  const t = computeTotals().total;
  const rec = Number(document.getElementById('finReceived').value) || 0;
  const change = rec - t;
  const el = document.getElementById('finChangeVal');
  el.textContent = change >= 0 ? ('💵 Troco: ' + money(change)) : '';
});

document.getElementById('btnFinalize').addEventListener('click', () => {
  if (!cart.length) { toast('Carrinho vazio'); return; }
  const t = computeTotals();
  document.getElementById('finTotal').textContent = money(t.total);
  document.getElementById('finTitle').textContent = 'Finalizar ' + ({balcao:'venda no balcão',retirada:'retirada',delivery:'delivery',comanda_numerada:'comanda numerada'}[currentMode]);
  let extra = '';
  if (currentMode === 'delivery') {
    extra = `<label>Endereço</label><input id="finAddress" placeholder="Rua, número, bairro" style="margin-bottom:10px">
      <label>Nome do cliente</label><input id="finCustomer" placeholder="Nome" style="margin-bottom:10px">
      <label>Telefone (WhatsApp)</label><input id="finPhone" placeholder="(11) 99999-9999" style="margin-bottom:10px">
      <label>Taxa de entrega (R$)</label><input id="finFee" type="number" min="0" step="0.01" style="margin-bottom:10px" value="${cartDeliveryFee}">`;
  } else if (currentMode === 'retirada') {
    extra = `<label>Nome do cliente</label><input id="finCustomer" placeholder="Para chamar na retirada" style="margin-bottom:10px">
      <label>Telefone</label><input id="finPhone" placeholder="Opcional" style="margin-bottom:10px">`;
  } else if (currentMode === 'comanda_numerada') {
    extra = `<label>Número da comanda</label><input id="finBillNumber" placeholder="Ex: 12" required style="margin-bottom:10px">`;
  }
  document.getElementById('finFieldsBox').innerHTML = extra;
  document.getElementById('finalizeModal').classList.add('open');
});

document.getElementById('btnConfirmSale').addEventListener('click', async () => {
  if (!cart.length) return;
  const t = computeTotals();
  const payload = {
    mode: currentMode,
    items: cart.map((i) => ({ product_id: i.product_id, qty: i.qty, notes: i.notes || '' })),
    payment_method: selectedPm,
    manual_discount: cartDiscount,
    manual_discount_reason: cartDiscountReason,
    coupon_code: cartCoupon || null,
  };
  if (currentMode === 'delivery') {
    payload.delivery_address = document.getElementById('finAddress')?.value || '';
    payload.customer_name = document.getElementById('finCustomer')?.value || '';
    payload.customer_phone = document.getElementById('finPhone')?.value || '';
    payload.delivery_fee = Number(document.getElementById('finFee')?.value) || 0;
  } else if (currentMode === 'retirada') {
    payload.customer_name = document.getElementById('finCustomer')?.value || '';
    payload.customer_phone = document.getElementById('finPhone')?.value || '';
  } else if (currentMode === 'comanda_numerada') {
    payload.bill_number = document.getElementById('finBillNumber')?.value || '';
    if (!payload.bill_number) { toast('Informe o número da comanda'); return; }
  }
  try {
    const r = await api(R.sales, { method:'POST', body: payload });
    toast(`✅ Venda #${r.order_number} — ${money(r.total)}`);
    // Reset
    cart = []; cartDiscount = 0; cartCoupon = ''; cartDeliveryFee = 0;
    renderCart();
    document.getElementById('finalizeModal').classList.remove('open');
    await loadCashKpi();
  } catch (e) { alert(e.message); }
});

// ============ Aba MESAS (reaproveitando lógica anterior) ============
let seenCalls = new Set();
async function loadTables() {
  try {
    const data = await api(R.tables);
    const tables = data.tables || [];
    const grid = document.getElementById('tablesGrid');
    if (!tables.length) { grid.innerHTML = '<div class="empty"><h3>Nenhuma mesa cadastrada</h3><p>Peça ao dono cadastrar em ⚙️ Mesas &amp; Garçons no painel admin.</p></div>'; return; }
    grid.innerHTML = tables.map((t) => {
      const cls = !t.is_active ? '' : (t.status === 'calling' ? 'calling' : (t.status === 'occupied' ? 'occupied' : 'free'));
      const label = t.status === 'calling' ? 'Chamando' : (t.status === 'occupied' ? 'Ocupada' : 'Livre');
      const total = t.orders_count > 0 ? `<div class="tc-total">${money(t.total)}</div><div style="font-size:11px;color:var(--muted)">${t.orders_count} pedidos</div>` : `<div class="tc-total" style="color:var(--muted)">—</div>`;
      return `<div class="table-card ${cls}" data-tid="${t.id}"><div><div class="tc-label">${escapeHtml(t.label)}</div><div class="tc-status">${label}</div></div>${total}</div>`;
    }).join('');
    grid.querySelectorAll('.table-card').forEach((el) => el.addEventListener('click', () => toast('Clique em uma mesa: em breve abre comanda da mesa aqui.')));
    // KPIs do header
    if (data.summary) {
      document.getElementById('kpiSales').textContent = money(data.summary.total_hall_today || 0);
    }
  } catch (e) { document.getElementById('tablesGrid').innerHTML = '<div class="empty"><h3>'+escapeHtml(e.message)+'</h3></div>'; }
}

// ============ Aba CAIXA ============
async function loadCash() {
  const box = document.getElementById('cashContent');
  try {
    const cur = await api(R.cashCurrent);
    if (!cur.session) {
      box.innerHTML = `<div class="card"><h3>💰 Caixa fechado</h3>
        <p style="color:var(--muted);margin-bottom:14px">Nenhuma sessão de caixa aberta. Abra o caixa para começar a registrar vendas.</p>
        ${isOwner ? '<button class="btn btn-primary" id="btnCashOpen">🏦 Abrir caixa</button>' : '<div style="color:var(--yellow);font-size:13px">Apenas o dono pode abrir o caixa.</div>'}
      </div>`;
      if (isOwner) document.getElementById('btnCashOpen').addEventListener('click', () => document.getElementById('cashOpenModal').classList.add('open'));
      document.getElementById('kpiCash').textContent = 'Fechado';
      document.getElementById('kpiCash').style.color = 'var(--red)';
      return;
    }
    // Caixa aberto — carrega summary
    const s = await api(R.cashSummary);
    const ss = s.session;
    box.innerHTML = `
      <div class="grid grid-4" style="margin-bottom:14px">
        <div class="cash-stat"><div class="cash-stat-label">Fundo</div><div class="cash-stat-val">${money(ss.initial_amount)}</div></div>
        <div class="cash-stat"><div class="cash-stat-label">Vendas hoje</div><div class="cash-stat-val" style="color:var(--green)">${money(ss.total_sales)}</div></div>
        <div class="cash-stat"><div class="cash-stat-label">Esperado no caixa</div><div class="cash-stat-val">${money(ss.expected)}</div></div>
        <div class="cash-stat"><div class="cash-stat-label">Movimentos</div><div class="cash-stat-val">${s.movements.length}</div></div>
      </div>
      <div class="grid grid-3" style="margin-bottom:14px">
        <div class="cash-stat"><div class="cash-stat-label">💵 Dinheiro</div><div class="cash-stat-val">${money(ss.total_cash)}</div></div>
        <div class="cash-stat"><div class="cash-stat-label">💳 Cartão</div><div class="cash-stat-val">${money(ss.total_card)}</div></div>
        <div class="cash-stat"><div class="cash-stat-label">📱 PIX</div><div class="cash-stat-val">${money(ss.total_pix)}</div></div>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px">
        <button class="btn btn-secondary" id="btnReforco">➕ Reforço</button>
        ${isOwner ? '<button class="btn btn-secondary" id="btnSangria" style="border-color:var(--yellow);color:var(--yellow)">➖ Sangria</button><button class="btn btn-danger" id="btnCashClose">🔒 Fechar caixa</button>' : ''}
      </div>
      <div class="card"><h3>Movimentações</h3>
        <div style="display:grid;gap:6px;max-height:400px;overflow-y:auto">
          ${s.movements.length === 0 ? '<div style="color:var(--muted);text-align:center;padding:20px">Sem movimentações ainda</div>' : s.movements.map((m) => {
            const icon = m.type === 'venda' ? '💰' : (m.type === 'sangria' ? '📤' : (m.type === 'reforco' ? '📥' : '🔄'));
            const color = m.type === 'sangria' ? 'var(--red)' : (m.type === 'reforco' ? 'var(--blue)' : 'var(--green)');
            return `<div style="display:flex;justify-content:space-between;padding:8px 10px;background:var(--surface2);border-radius:8px;font-size:13px">
              <div>${icon} <strong>${m.type}</strong> · ${escapeHtml(m.actor_name)} · <span style="color:var(--muted);font-size:11px">${new Date(m.created_at).toLocaleTimeString('pt-BR')}</span></div>
              <div style="color:${color};font-weight:800">${money(m.amount)}</div>
            </div>`;
          }).join('')}
        </div>
      </div>
    `;
    document.getElementById('kpiCash').textContent = 'Aberto';
    document.getElementById('kpiCash').style.color = 'var(--green)';
    document.getElementById('kpiSales').textContent = money(ss.total_sales);
    document.getElementById('btnReforco')?.addEventListener('click', () => openCashMov('reforco'));
    document.getElementById('btnSangria')?.addEventListener('click', () => openCashMov('sangria'));
    document.getElementById('btnCashClose')?.addEventListener('click', () => openCashCloseModal(ss));
  } catch (e) {
    box.innerHTML = '<div class="empty"><h3>'+escapeHtml(e.message)+'</h3></div>';
  }
}

async function loadCashKpi() {
  try {
    const cur = await api(R.cashCurrent);
    if (cur.session) {
      const s = await api(R.cashSummary);
      document.getElementById('kpiCash').textContent = 'Aberto';
      document.getElementById('kpiCash').style.color = 'var(--green)';
      document.getElementById('kpiSales').textContent = money(s.session.total_sales);
    } else {
      document.getElementById('kpiCash').textContent = 'Fechado';
      document.getElementById('kpiCash').style.color = 'var(--red)';
    }
  } catch(_e){}
}

document.getElementById('btnCashOpenConfirm').addEventListener('click', async () => {
  const amount = Number(document.getElementById('cashOpenAmount').value) || 0;
  const notes = document.getElementById('cashOpenNotes').value || '';
  try {
    await api(R.cashOpen, { method:'POST', body:{ initial_amount: amount, notes } });
    document.getElementById('cashOpenModal').classList.remove('open');
    toast('Caixa aberto!'); await loadCash();
  } catch (e) { alert(e.message); }
});
function openCashMov(type) {
  document.getElementById('cashMovType').value = type;
  document.getElementById('cashMovTitle').textContent = type === 'sangria' ? '📤 Sangria' : '📥 Reforço';
  document.getElementById('cashMovementModal').classList.add('open');
}
document.getElementById('btnCashMovConfirm').addEventListener('click', async () => {
  const type = document.getElementById('cashMovType').value;
  const amount = Number(document.getElementById('cashMovAmount').value) || 0;
  const reason = document.getElementById('cashMovReason').value || '';
  if (amount <= 0) { toast('Valor inválido'); return; }
  try {
    await api(R.cashMovement, { method:'POST', body:{ type, amount, reason } });
    document.getElementById('cashMovementModal').classList.remove('open');
    document.getElementById('cashMovAmount').value = ''; document.getElementById('cashMovReason').value = '';
    toast('Movimentação registrada'); await loadCash();
  } catch(e){ alert(e.message); }
});
function openCashCloseModal(ss) {
  document.getElementById('cashCloseExpected').innerHTML = `<div class="cash-stat-label">Valor esperado no caixa</div><div class="cash-stat-val" style="color:var(--green)">${money(ss.expected)}</div><div style="font-size:11px;color:var(--muted);margin-top:4px">Fundo + Vendas dinheiro − Sangrias + Reforços</div>`;
  document.getElementById('cashCloseReceived').value = ss.expected.toFixed(2);
  document.getElementById('cashCloseModal').classList.add('open');
  const check = () => {
    const rec = Number(document.getElementById('cashCloseReceived').value) || 0;
    const diff = rec - ss.expected;
    const el = document.getElementById('cashCloseDiff');
    if (Math.abs(diff) < 0.01) { el.style.display=''; el.style.background='rgba(34,197,94,.12)'; el.style.color='var(--green)'; el.textContent='✓ Bateu certinho'; }
    else if (diff > 0) { el.style.display=''; el.style.background='rgba(56,189,248,.12)'; el.style.color='var(--blue)'; el.textContent='+ Sobra: '+money(diff); }
    else { el.style.display=''; el.style.background='rgba(239,68,68,.12)'; el.style.color='var(--red)'; el.textContent='− Falta: '+money(-diff); }
  };
  document.getElementById('cashCloseReceived').oninput = check;
  check();
}
document.getElementById('btnCashCloseConfirm').addEventListener('click', async () => {
  const rec = Number(document.getElementById('cashCloseReceived').value) || 0;
  const notes = document.getElementById('cashCloseNotes').value || '';
  if (!confirm('Fechar o caixa? Isso encerra a sessão atual.')) return;
  try {
    const r = await api(R.cashClose, { method:'POST', body:{ received_amount: rec, notes } });
    document.getElementById('cashCloseModal').classList.remove('open');
    toast(`Caixa fechado. Diferença: ${money(r.difference)}`);
    await loadCash();
  } catch(e){ alert(e.message); }
});

// ============ Aba VENDAS (lista detalhada + agregados + cancelar) ============
async function loadOrders() {
  const box = document.getElementById('ordersContent');
  try {
    const [s, ord] = await Promise.all([
      api(R.cashSummary).catch(() => null),
      api(R.cashOrders),
    ]);
    if (!s) { box.innerHTML = '<div class="empty"><h3>Abra o caixa para ver vendas do turno</h3></div>'; return; }
    const orders = ord.orders || [];

    const channelLabel = (ch, tl, bill) => {
      const l = { balcao:'🛒 Balcão', retirada:'📦 Retirada', delivery:'🛵 Delivery', comanda_numerada:'🎫 Comanda '+bill, qr_mesa:'📱 QR '+tl, mesa:'🍽️ '+tl }[ch] || ch;
      return l;
    };
    const statusColor = (st) => ({ novo:'var(--yellow)', preparo:'var(--blue)', aguardando_pagamento:'var(--orange)', entregue:'var(--green)', cancelado:'var(--red)' }[st] || 'var(--muted)');
    const pmLabel = (pm) => ({ dinheiro:'💵 Dinheiro', cartao_maquineta:'💳 Cartão', pix:'📱 PIX', pendente:'⏳ Pendente' }[pm] || pm);

    const rowsHtml = orders.length === 0
      ? '<tr><td colspan="8" style="color:var(--muted);text-align:center;padding:30px">Sem vendas nesta sessão</td></tr>'
      : orders.map((o) => {
          const cancelBtn = (isOwner && o.can_cancel)
            ? `<button class="btn-cancel-order" data-id="${o.id}" data-num="${o.order_number}" data-total="${o.total}" style="background:#fee2e2;color:#b91c1c;border:0;padding:4px 8px;border-radius:6px;font-weight:700;font-size:11px;cursor:pointer">🗑 Cancelar</button>`
            : (o.status === 'cancelado' ? '<span style="color:var(--red);font-size:10px;text-transform:uppercase;font-weight:700">Cancelado</span>' : '');
          const time = new Date(o.created_at).toLocaleTimeString('pt-BR', { hour:'2-digit', minute:'2-digit' });
          return `<tr>
            <td style="font-weight:700">#${o.order_number}</td>
            <td style="font-size:12px;color:var(--muted)">${time}</td>
            <td>${channelLabel(o.receipt_channel, o.table_label, o.bill_number)}</td>
            <td style="font-size:12px">${escapeHtml(o.sold_by_name)}</td>
            <td>${pmLabel(o.payment_method)}</td>
            <td><span style="color:${statusColor(o.status)};font-size:11px;text-transform:uppercase;font-weight:700">${o.status}</span></td>
            <td style="text-align:right;font-weight:800;color:${o.status==='cancelado'?'var(--red)':'var(--green)'}">${money(o.total)}</td>
            <td style="text-align:right">${cancelBtn}</td>
          </tr>`;
        }).join('');

    const opRows = s.sales_by_operator.map((o) => `<tr><td>${escapeHtml(o.sold_by_name || '—')}</td><td style="text-align:center">${o.n}</td><td style="text-align:right;font-weight:700;color:var(--green)">${money(o.total)}</td></tr>`).join('');
    const pmRows = s.sales_by_method.map((p) => `<tr><td>${pmLabel(p.payment_method || '—')}</td><td style="text-align:center">${p.n}</td><td style="text-align:right;font-weight:700">${money(p.total)}</td></tr>`).join('');

    box.innerHTML = `
      <div class="card" style="margin-bottom:14px">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
          <h3 style="margin:0">📋 Vendas do turno</h3>
          <button class="btn btn-ghost" id="btnRefreshOrders" style="font-size:12px;padding:6px 12px">🔄 Atualizar</button>
        </div>
        <div style="overflow-x:auto">
        <table style="width:100%;font-size:13px;border-collapse:collapse">
          <thead><tr style="color:var(--muted);text-align:left;border-bottom:1px solid var(--border)">
            <th style="padding:8px 6px">Nº</th><th style="padding:8px 6px">Hora</th><th style="padding:8px 6px">Modo</th>
            <th style="padding:8px 6px">Vendedor</th><th style="padding:8px 6px">Pgto</th><th style="padding:8px 6px">Status</th>
            <th style="padding:8px 6px;text-align:right">Total</th><th style="padding:8px 6px;text-align:right">Ação</th>
          </tr></thead>
          <tbody>${rowsHtml}</tbody>
        </table>
        </div>
        ${!isOwner ? '<div style="font-size:11px;color:var(--yellow);margin-top:8px">⚠️ Apenas o dono pode cancelar vendas.</div>' : ''}
      </div>

      <div class="grid grid-2">
        <div class="card"><h3>Vendas por operador</h3>
          <table style="width:100%;font-size:13px"><thead><tr style="color:var(--muted);text-align:left"><th>Operador</th><th style="text-align:center">Nº</th><th style="text-align:right">Total</th></tr></thead>
          <tbody>${opRows || '<tr><td colspan=3 style="color:var(--muted);text-align:center;padding:20px">Sem vendas</td></tr>'}</tbody></table>
        </div>
        <div class="card"><h3>Vendas por forma de pagamento</h3>
          <table style="width:100%;font-size:13px"><thead><tr style="color:var(--muted);text-align:left"><th>Forma</th><th style="text-align:center">Nº</th><th style="text-align:right">Total</th></tr></thead>
          <tbody>${pmRows || '<tr><td colspan=3 style="color:var(--muted);text-align:center;padding:20px">Sem vendas</td></tr>'}</tbody></table>
        </div>
      </div>
    `;

    document.getElementById('btnRefreshOrders')?.addEventListener('click', loadOrders);
    box.querySelectorAll('.btn-cancel-order').forEach((btn) => {
      btn.addEventListener('click', async (ev) => {
        const id = ev.currentTarget.dataset.id;
        const num = ev.currentTarget.dataset.num;
        const total = Number(ev.currentTarget.dataset.total) || 0;
        const reason = prompt(`Motivo do cancelamento da venda #${num} (${money(total)}):`, 'Cancelado pelo dono');
        if (reason === null) return;
        try {
          const r = await api(R.cancelOrder(id), { method:'POST', body:{ cancel_reason: reason || '' } });
          if (r.refunded) toast(`Venda #${num} cancelada — estorno registrado no caixa`);
          else toast(`Venda #${num} cancelada`);
          await loadOrders();
          await loadCashKpi();
        } catch (e) { alert(e.message); }
      });
    });
  } catch (e) { box.innerHTML = '<div class="empty"><h3>'+escapeHtml(e.message)+'</h3></div>'; }
}

// Logout
document.getElementById('logoutBtn').addEventListener('click', async () => {
  if (isOwner) { window.location.href = R.adminPage; return; }
  if (!confirm('Sair do PDV?')) return;
  try { await api(R.logout, { method:'POST' }); } catch(_e){}
  localStorage.removeItem(key);
  window.location.href = R.loginPage;
});

// Boot
loadProducts();
loadCashKpi();
</script>
</body>
</html>
