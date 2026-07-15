<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Super Admin') · DeliveryOS</title>
<script>
  (function() {
    try {
      var saved = localStorage.getItem('deliveryos-superadmin-theme');
      if (saved === 'dark' || saved === 'light') {
        document.documentElement.setAttribute('data-theme', saved);
      }
    } catch (e) {}
  })();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
:root {
  --bg:        #FAFAF8;
  --sidebar:   #FFFFFF;
  --card:      #FFFFFF;
  --card2:     #F3F4F6;
  --border:    rgba(15,23,42,0.08);
  --border2:   rgba(15,23,42,0.14);
  --orange:    #FF5500;
  --orange-2:  #FF7A2E;
  --orange-d:  rgba(255,85,0,0.10);
  --green:     #059669;
  --green-d:   rgba(5,150,105,0.10);
  --blue:      #2563EB;
  --blue-d:    rgba(37,99,235,0.10);
  --purple:    #7C3AED;
  --purple-d:  rgba(124,58,237,0.10);
  --red:       #DC2626;
  --red-d:     rgba(220,38,38,0.10);
  --yellow:    #B45309;
  --yellow-d:  rgba(180,83,9,0.10);
  --t1:        #0F172A;
  --t2:        #334155;
  --t3:        #64748B;
  --shadow-sm: 0 1px 2px rgba(15,23,42,0.06);
  --shadow-md: 0 8px 24px rgba(15,23,42,0.08);
  --shadow-lg: 0 24px 60px rgba(15,23,42,0.10);
  --shadow-orange: 0 12px 32px rgba(255,85,0,0.24);
  --sidebar-w: 240px;
  --font-body: 'Plus Jakarta Sans', sans-serif;
  --font-display: 'Bricolage Grotesque', sans-serif;
}
[data-theme="dark"] {
  --bg:        #0B0B0F;
  --sidebar:   #12121A;
  --card:      #1A1A24;
  --card2:     #22222E;
  --border:    rgba(255,255,255,0.07);
  --border2:   rgba(255,255,255,0.12);
  --orange-d:  rgba(255,85,0,0.15);
  --green:     #00C896;
  --green-d:   rgba(0,200,150,0.12);
  --blue:      #4D9FFF;
  --blue-d:    rgba(77,159,255,0.12);
  --purple:    #A855F7;
  --purple-d:  rgba(168,85,247,0.12);
  --red:       #FF4560;
  --red-d:     rgba(255,69,96,0.12);
  --yellow:    #FFB800;
  --yellow-d:  rgba(255,184,0,0.12);
  --t1:        rgba(255,255,255,0.90);
  --t2:        rgba(255,255,255,0.55);
  --t3:        rgba(255,255,255,0.32);
  --shadow-sm: 0 1px 2px rgba(0,0,0,0.4);
  --shadow-md: 0 12px 32px rgba(0,0,0,0.4);
  --shadow-lg: 0 24px 60px rgba(0,0,0,0.5);
}
html, body { height: 100%; }
body {
  font-family: var(--font-body);
  background: var(--bg);
  color: var(--t1);
  font-size: 14px;
  -webkit-font-smoothing: antialiased;
  min-height: 100vh;
  display: flex;
}
a { color: inherit; text-decoration: none; }
button { font-family: inherit; cursor: pointer; }
input, select, textarea { font-family: inherit; }

/* ═══ SIDEBAR ═══ */
.sidebar {
  width: var(--sidebar-w);
  flex-shrink: 0;
  background: var(--sidebar);
  border-right: 1px solid var(--border);
  display: flex;
  flex-direction: column;
  height: 100vh;
  position: sticky;
  top: 0;
}
.sb-brand {
  padding: 20px 20px 16px;
  border-bottom: 1px solid var(--border);
}
.sb-brand h1 {
  font-family: var(--font-display);
  font-size: 22px;
  letter-spacing: -0.03em;
  color: var(--t1);
  display: flex;
  align-items: center;
  gap: 8px;
}
.sb-brand h1 em { color: var(--orange); font-style: normal; }
.sb-brand .sb-tag {
  display: inline-flex;
  margin-top: 6px;
  padding: 3px 8px;
  border-radius: 999px;
  background: var(--orange-d);
  color: var(--orange);
  font-size: 10px;
  font-weight: 700;
  letter-spacing: .08em;
  text-transform: uppercase;
}
.sb-nav {
  flex: 1;
  padding: 12px 8px;
  overflow-y: auto;
}
.sb-section {
  font-size: 10px;
  color: var(--t3);
  text-transform: uppercase;
  letter-spacing: .1em;
  padding: 12px 12px 6px;
  font-weight: 700;
}
.sb-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 12px;
  border-radius: 10px;
  color: var(--t2);
  font-weight: 500;
  font-size: 14px;
  transition: all .15s;
  margin-bottom: 2px;
}
.sb-item:hover { background: var(--card2); color: var(--t1); }
.sb-item.active {
  background: var(--orange-d);
  color: var(--orange);
  font-weight: 600;
}
.sb-item span.icon { font-size: 17px; width: 20px; text-align: center; }
.sb-profile {
  padding: 12px 8px;
  border-top: 1px solid var(--border);
}
.sb-profile-inner {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 8px 10px;
  border-radius: 10px;
}
.sb-profile-inner:hover { background: var(--card2); }
.sb-avatar {
  width: 34px; height: 34px;
  border-radius: 50%;
  background: linear-gradient(135deg, var(--orange), var(--orange-2));
  color: #fff;
  display: flex; align-items: center; justify-content: center;
  font-weight: 700;
  font-size: 13px;
}
.sb-profile-info { flex: 1; min-width: 0; }
.sb-profile-info .name { font-size: 13px; font-weight: 600; color: var(--t1); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.sb-profile-info .email { font-size: 11px; color: var(--t3); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

/* ═══ MAIN ═══ */
.main {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
}
.topbar {
  background: var(--bg);
  padding: 14px 22px;
  border-bottom: 1px solid var(--border);
  display: flex;
  align-items: center;
  gap: 12px;
  position: sticky;
  top: 0;
  z-index: 40;
}
.mobile-menu-btn {
  display: none;
  width: 40px; height: 40px;
  border-radius: 10px;
  background: var(--card);
  border: 1px solid var(--border);
  color: var(--t1);
  font-size: 20px;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.mobile-menu-btn:hover { background: var(--card2); }
.tb-title { flex: 1; }
.tb-title h2 {
  font-family: var(--font-display);
  font-size: 18px;
  letter-spacing: -.02em;
  color: var(--t1);
}
.tb-title p { font-size: 12px; color: var(--t3); }
.tb-actions { display: flex; align-items: center; gap: 10px; }
.theme-toggle-btn {
  width: 36px; height: 36px;
  border-radius: 10px;
  background: var(--card);
  border: 1px solid var(--border);
  display: inline-flex; align-items: center; justify-content: center;
  color: var(--t1);
  transition: all .15s;
}
.theme-toggle-btn:hover { background: var(--card2); border-color: var(--border2); }
.theme-toggle-btn .icon-dark { display: none; }
[data-theme="dark"] .theme-toggle-btn .icon-light { display: none; }
[data-theme="dark"] .theme-toggle-btn .icon-dark { display: inline; }

.content {
  padding: 24px;
  flex: 1;
}

/* ═══ CARDS / KPIs ═══ */
.card {
  background: var(--card);
  border: 1px solid var(--border);
  border-radius: 14px;
  box-shadow: var(--shadow-sm);
}
.card-h {
  padding: 16px 20px;
  border-bottom: 1px solid var(--border);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}
.card-h h3 {
  font-family: var(--font-display);
  font-size: 15px;
  letter-spacing: -.01em;
  color: var(--t1);
}
.card-h .card-sub { font-size: 12px; color: var(--t3); }
.card-b { padding: 20px; }

.kpi-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 14px;
  margin-bottom: 20px;
}
.kpi {
  background: var(--card);
  border: 1px solid var(--border);
  border-radius: 14px;
  padding: 18px;
  box-shadow: var(--shadow-sm);
}
.kpi-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; }
.kpi-icon {
  width: 40px; height: 40px;
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  font-size: 18px;
}
.kpi-val {
  font-family: var(--font-display);
  font-size: 26px;
  color: var(--t1);
  letter-spacing: -.02em;
  line-height: 1.1;
}
.kpi-label { font-size: 12px; color: var(--t3); margin-top: 4px; }

/* ═══ BUTTONS ═══ */
.btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 9px 16px;
  border-radius: 10px;
  font-weight: 600;
  font-size: 13px;
  border: 1px solid transparent;
  background: transparent;
  color: var(--t1);
  transition: all .15s;
  text-decoration: none;
}
.btn-primary {
  background: var(--orange);
  color: #fff;
  box-shadow: var(--shadow-orange);
}
.btn-primary:hover { background: var(--orange-2); }
.btn-ghost {
  background: var(--card);
  border-color: var(--border);
  color: var(--t1);
}
.btn-ghost:hover { background: var(--card2); border-color: var(--border2); }
.btn-danger {
  background: var(--red);
  color: #fff;
}
.btn-danger:hover { filter: brightness(1.05); }
.btn-sm { padding: 6px 12px; font-size: 12px; }

/* ═══ INPUTS ═══ */
.input, select, textarea {
  width: 100%;
  padding: 11px 14px;
  border-radius: 10px;
  background: var(--card);
  border: 1px solid var(--border2);
  color: var(--t1);
  font-size: 14px;
  transition: border-color .15s, box-shadow .15s;
}
.input:focus, select:focus, textarea:focus {
  outline: none;
  border-color: var(--orange);
  box-shadow: 0 0 0 4px rgba(255,85,0,.12);
}
label { display: block; font-size: 12px; color: var(--t2); margin-bottom: 6px; font-weight: 600; }

/* ═══ TABLE ═══ */
.tbl-wrap {
  overflow-x: auto;
  border-radius: 14px;
  border: 1px solid var(--border);
  background: var(--card);
}
table {
  width: 100%;
  border-collapse: collapse;
}
th, td {
  padding: 12px 16px;
  text-align: left;
  border-bottom: 1px solid var(--border);
  font-size: 13px;
}
th {
  background: var(--card2);
  color: var(--t2);
  font-weight: 700;
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: .06em;
  white-space: nowrap;
}
tr:last-child td { border-bottom: 0; }
tr:hover td { background: var(--card2); }
.pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 3px 10px;
  border-radius: 999px;
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: .04em;
}
.pill-green { background: var(--green-d); color: var(--green); }
.pill-red { background: var(--red-d); color: var(--red); }
.pill-yellow { background: var(--yellow-d); color: var(--yellow); }
.pill-blue { background: var(--blue-d); color: var(--blue); }
.pill-orange { background: var(--orange-d); color: var(--orange); }
.pill-purple { background: var(--purple-d); color: var(--purple); }
.pill-neutral { background: var(--card2); color: var(--t2); }

/* ═══ ALERTS ═══ */
.alert {
  padding: 12px 16px;
  border-radius: 10px;
  margin-bottom: 16px;
  font-size: 13px;
  border: 1px solid;
}
.alert-success { background: var(--green-d); color: var(--green); border-color: rgba(5,150,105,.24); }
.alert-error { background: var(--red-d); color: var(--red); border-color: rgba(220,38,38,.24); }
.alert-warning { background: var(--yellow-d); color: var(--yellow); border-color: rgba(180,83,9,.24); }

/* ═══ MOBILE ═══ */
.sidebar-backdrop {
  display: none;
  position: fixed; inset: 0; z-index: 90;
  background: rgba(15,23,42,.5);
  backdrop-filter: blur(2px);
}
.sidebar-backdrop.open { display: block; }

@media (max-width: 960px) {
  .sidebar {
    position: fixed;
    left: 0; top: 0; bottom: 0;
    height: 100vh;
    transform: translateX(-100%);
    transition: transform .25s ease;
    z-index: 100;
    box-shadow: var(--shadow-lg);
    width: 260px;
  }
  .sidebar.open { transform: translateX(0); }
  .mobile-menu-btn { display: inline-flex; }
  .content { padding: 16px; }
  .kpi-grid { grid-template-columns: 1fr 1fr; gap: 10px; }
  .kpi { padding: 14px; }
  .kpi-val { font-size: 22px; }
  .topbar { padding: 12px 14px; }
  .tb-title h2 { font-size: 16px; }
  .tb-title p { display: none; }
}

@media (max-width: 540px) {
  .kpi-grid { grid-template-columns: 1fr 1fr; }
  .content { padding: 12px; }
  .card-b { padding: 14px; }
  .card-h { padding: 12px 14px; }
  th, td { padding: 10px 12px; font-size: 12px; }
}

/* Utilitários */
.row { display: flex; gap: 14px; flex-wrap: wrap; }
.row > * { flex: 1; min-width: 0; }
.stack { display: flex; flex-direction: column; gap: 14px; }
.muted { color: var(--t3); }
.mb-1 { margin-bottom: 8px; }
.mb-2 { margin-bottom: 16px; }
.mb-3 { margin-bottom: 24px; }
.mt-2 { margin-top: 16px; }
.mono { font-family: 'SFMono-Regular', ui-monospace, monospace; font-size: 12px; }
.grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.grid-3 { display: grid; grid-template-columns: repeat(3,1fr); gap: 14px; }
@media (max-width: 900px) { .grid-2, .grid-3 { grid-template-columns: 1fr; } }
.flex-between { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
.flex-gap { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }

/* Paginação */
.pagination {
  display: flex;
  gap: 4px;
  justify-content: center;
  flex-wrap: wrap;
  margin-top: 20px;
}
.pagination a, .pagination span {
  padding: 8px 12px;
  border-radius: 8px;
  background: var(--card);
  border: 1px solid var(--border);
  color: var(--t2);
  font-size: 13px;
  min-width: 36px;
  text-align: center;
}
.pagination a:hover { background: var(--card2); color: var(--t1); }
.pagination .active span { background: var(--orange); color: #fff; border-color: var(--orange); }
.pagination .disabled span { opacity: .5; }
</style>
@stack('head')
</head>
<body>
<div class="sidebar-backdrop" onclick="closeSidebar()"></div>
<aside class="sidebar" id="sidebar">
  <div class="sb-brand">
    <h1>Delivery<em>OS</em></h1>
    <span class="sb-tag">Super Admin</span>
  </div>
  <nav class="sb-nav">
    <div class="sb-section">Geral</div>
    <a href="{{ route('superadmin.dashboard') }}" class="sb-item @if(request()->routeIs('superadmin.dashboard')) active @endif">
      <span class="icon">📊</span> Dashboard
    </a>
    <div class="sb-section">Plataforma</div>
    <a href="{{ route('superadmin.restaurantes.index') }}" class="sb-item @if(request()->routeIs('superadmin.restaurantes.*')) active @endif">
      <span class="icon">🍔</span> Restaurantes
    </a>
    <a href="{{ route('superadmin.usuarios.index') }}" class="sb-item @if(request()->routeIs('superadmin.usuarios.*')) active @endif">
      <span class="icon">👥</span> Usuários
    </a>
    <a href="{{ route('superadmin.logs.index') }}" class="sb-item @if(request()->routeIs('superadmin.logs.*')) active @endif">
      <span class="icon">🕘</span> Auditoria
    </a>
    <div class="sb-section">Financeiro</div>
    <a href="{{ route('superadmin.billing.index') }}" class="sb-item @if(request()->routeIs('superadmin.billing.*')) active @endif">
      <span class="icon">💰</span> Faturamento
    </a>
    <div class="sb-section">Comunicação</div>
    <a href="{{ route('superadmin.emails.config') }}" class="sb-item @if(request()->routeIs('superadmin.emails.config*')) active @endif">
      <span class="icon">📡</span> SMTP
    </a>
    <a href="{{ route('superadmin.emails.templates') }}" class="sb-item @if(request()->routeIs('superadmin.emails.templates*')) active @endif">
      <span class="icon">✉️</span> Templates
    </a>
    <a href="{{ route('superadmin.emails.logs') }}" class="sb-item @if(request()->routeIs('superadmin.emails.logs*')) active @endif">
      <span class="icon">📜</span> Log de e-mails
    </a>
    @php
      $unreadTickets = \Illuminate\Support\Facades\DB::table('support_tickets')->where('unread_by_admin', '>', 0)->count();
    @endphp
    <a href="{{ route('superadmin.tickets.index') }}" class="sb-item @if(request()->routeIs('superadmin.tickets.*')) active @endif" style="position:relative;">
      <span class="icon">🎫</span> Tickets
      @if($unreadTickets > 0)
        <span style="position:absolute;right:14px;top:50%;transform:translateY(-50%);background:#DC2626;color:#fff;font-size:10px;font-weight:700;padding:2px 7px;border-radius:999px;">{{ $unreadTickets }}</span>
      @endif
    </a>
    <div class="sb-section">Conta</div>
    <a href="{{ route('superadmin.config.index') }}" class="sb-item @if(request()->routeIs('superadmin.config.*')) active @endif">
      <span class="icon">⚙️</span> Configurações
    </a>
    <form method="POST" action="{{ route('superadmin.logout') }}" style="margin:0;">
      @csrf
      <button type="submit" class="sb-item" style="width:100%;border:0;background:transparent;text-align:left;">
        <span class="icon">🚪</span> Sair
      </button>
    </form>
  </nav>
  <div class="sb-profile">
    <div class="sb-profile-inner">
      <div class="sb-avatar">{{ strtoupper(substr($superAdminUser->name ?? 'S', 0, 1)) }}</div>
      <div class="sb-profile-info">
        <div class="name">{{ $superAdminUser->name ?? 'Super Admin' }}</div>
        <div class="email">{{ $superAdminUser->email ?? '' }}</div>
      </div>
    </div>
  </div>
</aside>

<div class="main">
  <div class="topbar">
    <button class="mobile-menu-btn" onclick="openSidebar()" aria-label="Abrir menu">☰</button>
    <div class="tb-title">
      <h2>@yield('page-title', 'Painel')</h2>
      <p>@yield('page-sub', '')</p>
    </div>
    <div class="tb-actions">
      @yield('actions')
      <button class="theme-toggle-btn" onclick="toggleTheme()" aria-label="Alternar tema" title="Alternar tema">
        <span class="icon-light">🌙</span><span class="icon-dark">☀️</span>
      </button>
    </div>
  </div>

  <div class="content">
    @if (session('success'))
      <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
      <div class="alert alert-error">{{ session('error') }}</div>
    @endif

    @yield('content')
  </div>
</div>

<script>
function toggleTheme() {
  const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
  const next = current === 'dark' ? 'light' : 'dark';
  if (next === 'dark') document.documentElement.setAttribute('data-theme', 'dark');
  else document.documentElement.removeAttribute('data-theme');
  try { localStorage.setItem('deliveryos-superadmin-theme', next); } catch (e) {}
}
function openSidebar() {
  document.getElementById('sidebar').classList.add('open');
  document.querySelector('.sidebar-backdrop').classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeSidebar() {
  document.getElementById('sidebar').classList.remove('open');
  document.querySelector('.sidebar-backdrop').classList.remove('open');
  document.body.style.overflow = '';
}
window.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeSidebar(); });
</script>
@stack('scripts')
</body>
</html>
