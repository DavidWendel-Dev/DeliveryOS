<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#f97316">
  <title>PDV — {{ $restaurantName }}</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: 'Inter', system-ui, sans-serif;
      background: radial-gradient(800px 400px at 50% -100px, rgba(249,115,22,.18), transparent 70%), #0b1220;
      color: #e2e8f0;
      min-height: 100vh;
      display: grid;
      place-items: center;
      padding: 20px;
    }
    .card {
      background: linear-gradient(180deg, #161c2a, #1a1e28);
      border: 1px solid rgba(148,163,184,.16);
      border-radius: 20px;
      padding: 28px;
      width: min(420px, 100%);
      box-shadow: 0 20px 60px rgba(0,0,0,.6);
    }
    .brand { display:flex; align-items:center; gap:12px; padding-bottom:16px; border-bottom:1px solid rgba(148,163,184,.09); margin-bottom:14px; }
    .logo { width:52px; height:52px; border-radius:14px; background:linear-gradient(135deg,#f97316,#ea580c); display:grid; place-items:center; color:#fff; font-weight:800; font-size:22px; box-shadow:0 6px 18px rgba(249,115,22,.4); }
    .brand-name { font-size:16px; font-weight:800; color:#fff; }
    .brand-sub { font-size:11px; color:#94a3b8; margin-top:3px; text-transform:uppercase; letter-spacing:.08em; font-weight:600; }
    h1 { font-size:22px; font-weight:800; margin:0 0 6px; color:#fff; }
    .lead { color:#94a3b8; font-size:13px; margin-bottom:16px; line-height:1.5; }
    label { font-size:11px; text-transform:uppercase; letter-spacing:.06em; font-weight:600; color:#94a3b8; margin-bottom:6px; display:block; }
    input { width:100%; padding:12px 14px; border-radius:12px; background:#1e2536; border:1px solid rgba(148,163,184,.16); color:#e2e8f0; font-size:14px; margin-bottom:14px; transition:border-color .15s,box-shadow .15s; }
    input:focus { outline:0; border-color:#f97316; box-shadow:0 0 0 3px rgba(249,115,22,.15); }
    button { width:100%; padding:14px; border-radius:12px; background:linear-gradient(180deg,#22c55e,#16a34a); color:#052e16; font-weight:800; font-size:15px; border:0; cursor:pointer; box-shadow:0 8px 24px rgba(34,197,94,.35); }
    button:hover { box-shadow:0 12px 32px rgba(34,197,94,.5); }
    .msg { font-size:12px; color:#94a3b8; text-align:center; margin-top:14px; }
    .err { color:#f87171; }
  </style>
</head>
<body>
  <div class="card">
    <div class="brand">
      <div class="logo">{{ strtoupper(mb_substr($restaurantName ?? 'R', 0, 1)) }}</div>
      <div>
        <div class="brand-name">{{ $restaurantName }}</div>
        <div class="brand-sub">PDV · Área do garçom</div>
      </div>
    </div>
    <h1>Entrar no PDV 👋</h1>
    <p class="lead">Use o telefone e a senha cadastrados pelo restaurante.</p>
    <form id="loginForm">
      <label>Telefone</label>
      <input type="tel" id="phone" placeholder="(11) 99999-9999" required autocomplete="username">
      <label>Senha</label>
      <input type="password" id="password" placeholder="Sua senha" required autocomplete="current-password">
      <button type="submit">Entrar</button>
      <div class="msg" id="msg">Apenas garçons cadastrados podem acessar.</div>
    </form>
  </div>
  <script>
    const slug = @json($restaurantSlug);
    const loginUrl = @json(route('pdv.api.login', ['slug' => $restaurantSlug]));
    const appUrl = @json(route('pdv.app', ['slug' => $restaurantSlug]));
    const key = 'pdv_token_' + slug;
    document.getElementById('loginForm').addEventListener('submit', async (ev) => {
      ev.preventDefault();
      const msg = document.getElementById('msg');
      msg.className = 'msg';
      msg.textContent = 'Entrando...';
      try {
        const res = await fetch(loginUrl, {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'X-Requested-With': 'XMLHttpRequest' },
          body: JSON.stringify({ phone: document.getElementById('phone').value, password: document.getElementById('password').value }),
        });
        const body = await res.json().catch(() => ({}));
        if (!res.ok) { msg.className = 'msg err'; msg.textContent = body.message || 'Erro'; return; }
        localStorage.setItem(key, body.token);
        localStorage.setItem(key + '_name', body.waiter?.name || '');
        window.location.href = appUrl;
      } catch (_e) {
        msg.className = 'msg err';
        msg.textContent = 'Erro de conexão.';
      }
    });
  </script>
</body>
</html>
