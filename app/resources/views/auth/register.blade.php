<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Criar Conta | DeliveryOS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
:root {
  --bg: #FAFAF8;
  --surface: #FFFFFF;
  --ink: #0F172A;
  --ink-2: #334155;
  --ink-3: #64748B;
  --orange: #FF5500;
  --orange-2: #FF7A2E;
  --orange-dim: rgba(255, 85, 0, 0.10);
  --line: rgba(15,23,42,0.08);
  --line-2: rgba(15,23,42,0.14);
  --shadow-sm: 0 1px 2px rgba(15,23,42,0.06);
  --shadow-md: 0 8px 24px rgba(15,23,42,0.08);
  --shadow-lg: 0 24px 60px rgba(15,23,42,0.10);
  --shadow-orange: 0 12px 32px rgba(255,85,0,0.24);
  --font-body: 'Plus Jakarta Sans', sans-serif;
  --font-display: 'Bricolage Grotesque', sans-serif;
}
html { scroll-behavior: smooth; }
body {
  font-family: var(--font-body);
  min-height: 100vh;
  background: var(--bg);
  color: var(--ink);
  display: grid;
  place-items: center;
  padding: 24px;
  overflow-x: hidden;
}
body::before {
  content: '';
  position: fixed; inset: 0; z-index: 0;
  pointer-events: none;
  background:
    radial-gradient(circle at 12% 18%, rgba(255, 85, 0, 0.10), transparent 42%),
    radial-gradient(circle at 92% 88%, rgba(255, 201, 77, 0.10), transparent 42%);
  filter: blur(10px);
}
body::after {
  content: '';
  position: fixed; inset: 0; z-index: 0;
  pointer-events: none;
  background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noise'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noise)' opacity='0.06'/%3E%3C/svg%3E");
  background-size: 220px;
  opacity: .18;
}
.auth-wrap {
  position: relative; z-index: 1;
  width: min(1040px, 100%);
  border: 1px solid var(--line);
  border-radius: 24px;
  overflow: hidden;
  background: var(--surface);
  box-shadow: var(--shadow-lg);
  display: grid;
  grid-template-columns: 1fr 1.1fr;
}
.form-box { padding: 40px; }
.brand {
  border-left: 1px solid var(--line);
  padding: 40px;
  background:
    radial-gradient(circle at 0% 0%, rgba(255,85,0,0.06), transparent 55%),
    radial-gradient(circle at 100% 100%, rgba(255,201,77,0.06), transparent 55%),
    linear-gradient(180deg, #FFFFFF 0%, #FAFAF8 100%);
}
.logo {
  font-family: var(--font-display);
  font-size: 26px;
  font-weight: 800;
  letter-spacing: -0.03em;
  color: var(--ink);
  text-decoration: none;
  display: inline-block;
  margin-bottom: 28px;
}
.logo em { color: var(--orange); font-style: normal; }
.brand h1 {
  font-family: var(--font-display);
  font-size: clamp(28px, 4vw, 44px);
  line-height: 1.02;
  letter-spacing: -.03em;
  color: var(--ink);
  margin-bottom: 16px;
}
.brand h1 span {
  color: transparent;
  background: linear-gradient(135deg, var(--orange), #FF8A3D);
  -webkit-background-clip: text;
  background-clip: text;
  display: block;
}
.brand p { color: var(--ink-2); line-height: 1.7; max-width: 44ch; font-size: 15px; }
.timeline {
  margin-top: 24px;
  display: grid;
  gap: 10px;
}
.timeline div {
  font-size: 13px;
  color: var(--ink-2);
  padding: 12px 14px;
  border: 1px solid var(--line-2);
  border-radius: 12px;
  background: var(--surface);
  font-weight: 500;
  box-shadow: var(--shadow-sm);
}
.form-box h2 {
  font-family: var(--font-display);
  font-size: clamp(26px, 3vw, 32px);
  letter-spacing: -.02em;
  color: var(--ink);
  margin-bottom: 8px;
}
.form-box > p { color: var(--ink-3); margin-bottom: 24px; font-size: 15px; }
.grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}
.field { margin-bottom: 12px; }
.field label {
  display: block;
  font-size: 12px;
  color: var(--ink-2);
  margin-bottom: 8px;
  font-weight: 600;
  letter-spacing: .02em;
}
.field input, .field select {
  width: 100%;
  border: 1px solid var(--line-2);
  border-radius: 12px;
  background: var(--surface);
  color: var(--ink);
  padding: 13px 14px;
  font-family: inherit;
  font-size: 15px;
  transition: border-color .2s, box-shadow .2s;
}
.field select {
  appearance: none;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%2364748B' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
  background-repeat: no-repeat;
  background-position: right 14px center;
  padding-right: 40px;
}
.slug-preview {
  margin-top: 8px;
  font-size: 12px;
  color: var(--ink-3);
}
.slug-preview strong { color: var(--ink); font-weight: 700; }
.field input:focus, .field select:focus {
  outline: none;
  border-color: var(--orange);
  box-shadow: 0 0 0 4px rgba(255, 85, 0, 0.12);
}
.btn {
  width: 100%;
  border: 0;
  border-radius: 999px;
  background: var(--orange);
  color: #fff;
  font-family: var(--font-body);
  font-size: 15px;
  font-weight: 600;
  padding: 14px 18px;
  cursor: pointer;
  box-shadow: var(--shadow-orange);
  margin-top: 12px;
  transition: transform .2s, background .2s, box-shadow .2s;
}
.btn:hover { background: var(--orange-2); transform: translateY(-1px); box-shadow: 0 16px 40px rgba(255,85,0,0.32); }
.foot {
  margin-top: 18px;
  text-align: center;
  color: var(--ink-3);
  font-size: 14px;
}
a { color: var(--orange); text-decoration: none; font-weight: 600; }
a:hover { text-decoration: underline; }
.alert {
  border: 1px solid rgba(255, 85, 0, 0.35);
  background: var(--orange-dim);
  color: #b0350f;
  border-radius: 12px;
  padding: 11px 14px;
  font-size: 13px;
  margin-bottom: 16px;
  font-weight: 500;
}

@media (max-width: 960px) {
  body { padding: 16px; align-items: flex-start; padding-top: 32px; }
  .auth-wrap { grid-template-columns: 1fr; border-radius: 20px; }
  .brand { border-left: 0; border-top: 1px solid var(--line); padding: 32px 28px; order: 2; }
  .form-box { padding: 32px 28px; order: 1; }
}
@media (max-width: 640px) {
  body { padding: 12px; padding-top: 20px; }
  .auth-wrap { border-radius: 18px; }
  .grid { grid-template-columns: 1fr; gap: 0; }
  .brand { padding: 26px 22px; }
  .brand h1 { font-size: 24px; margin-bottom: 12px; }
  .brand p { font-size: 14px; }
  .form-box { padding: 26px 22px; }
  .form-box h2 { font-size: 24px; }
  .form-box > p { font-size: 14px; margin-bottom: 20px; }
  .logo { font-size: 22px; margin-bottom: 22px; }
  .field input, .field select { font-size: 16px; padding: 12px 14px; }
  .timeline div { font-size: 12px; padding: 10px 12px; }
}
</style>
</head>
<body>
@php
  $basePath = rtrim(request()->getBaseUrl(), '/');
  $landingUrl = ($basePath ?: '').'/';
  $loginUrl = ($basePath ?: '').'/login';
  $registerUrl = ($basePath ?: '').'/cadastro';
@endphp
<main class="auth-wrap">
  <section class="form-box">
    <h2>Criar conta</h2>
    <p>Ative seu acesso e centralize a operacao do seu restaurante.</p>

    @if ($errors->any())
      <div class="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ $registerUrl }}">
      @csrf

      <div class="grid">
        <div class="field">
          <label for="name">Seu nome</label>
          <input id="name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name">
        </div>

        <div class="field">
          <label for="email">E-mail</label>
          <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
        </div>
      </div>

      <div class="field">
        <label for="restaurant_name">Nome do restaurante</label>
        <input id="restaurant_name" type="text" name="restaurant_name" value="{{ old('restaurant_name') }}" placeholder="Ex: Pizzaria do Ze">
      </div>

      <div class="field">
        <label for="restaurant_slug">Slug do restaurante</label>
        <input id="restaurant_slug" type="text" name="restaurant_slug" value="{{ old('restaurant_slug') }}" placeholder="Ex: pizzaria-do-ze" pattern="[a-z0-9\-]+">
        <div class="slug-preview">Painel: <strong id="slug-preview">/admin/seu-slug</strong></div>
      </div>

      <div class="field">
        <label for="role">Perfil de acesso</label>
        <select id="role" name="role" required>
          <option value="restaurant_owner" @selected(old('role') === 'restaurant_owner')>Dono do restaurante</option>
          <option value="restaurant_staff" @selected(old('role') === 'restaurant_staff')>Equipe do restaurante</option>
          <option value="customer" @selected(old('role') === 'customer')>Cliente</option>
          <option value="driver" @selected(old('role') === 'driver')>Entregador</option>
        </select>
      </div>

      <div class="grid">
        <div class="field">
          <label for="password">Senha</label>
          <input id="password" type="password" name="password" required autocomplete="new-password">
        </div>
        <div class="field">
          <label for="password_confirmation">Confirmar senha</label>
          <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
        </div>
      </div>

      <button class="btn" type="submit">Criar conta e entrar</button>
    </form>

    <p class="foot">Ja tem conta? <a href="{{ $loginUrl }}">Entrar agora</a></p>
  </section>

  <section class="brand">
    <a href="{{ $landingUrl }}" class="logo">Delivery<em>OS</em></a>
    <h1>Pronto para escalar <span>seu atendimento.</span></h1>
    <p>Uma unica conta para gerenciar cardapio, pedidos, promocoes e time com padrao profissional para restaurantes e estabelecimentos.</p>
    <div class="timeline">
      <div>Pedidos em tempo real</div>
      <div>Cardapio completo e organizado</div>
      <div>Cupons e campanhas promocionais</div>
      <div>Entregadores e status de entrega</div>
      <div>Relatorios para decisao rapida</div>
    </div>
  </section>
</main>
<script>
const restaurantNameInput = document.getElementById('restaurant_name');
const restaurantSlugInput = document.getElementById('restaurant_slug');
const slugPreview = document.getElementById('slug-preview');

const toSlug = (value) => value
  .normalize('NFD')
  .replace(/[\u0300-\u036f]/g, '')
  .toLowerCase()
  .replace(/[^a-z0-9\s-]/g, '')
  .trim()
  .replace(/\s+/g, '-')
  .replace(/-+/g, '-');

const updatePreview = () => {
  const slug = toSlug(restaurantSlugInput.value || restaurantNameInput.value || 'seu-slug');
  if (restaurantSlugInput.value) {
    restaurantSlugInput.value = toSlug(restaurantSlugInput.value);
  }
  slugPreview.textContent = `/admin/${slug || 'seu-slug'}`;
};

restaurantNameInput.addEventListener('input', () => {
  if (!restaurantSlugInput.dataset.edited) {
    restaurantSlugInput.value = toSlug(restaurantNameInput.value);
  }
  updatePreview();
});

restaurantSlugInput.addEventListener('input', () => {
  restaurantSlugInput.dataset.edited = '1';
  updatePreview();
});

updatePreview();
</script>
</body>
</html>
