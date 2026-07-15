<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Entrar | DeliveryOS</title>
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
  position: fixed;
  inset: 0;
  z-index: 0;
  pointer-events: none;
  background:
    radial-gradient(circle at 88% 12%, rgba(255, 85, 0, 0.10), transparent 42%),
    radial-gradient(circle at 8% 88%, rgba(255, 201, 77, 0.10), transparent 42%);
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
  width: min(980px, 100%);
  border: 1px solid var(--line);
  border-radius: 24px;
  overflow: hidden;
  background: var(--surface);
  box-shadow: var(--shadow-lg);
  display: grid;
  grid-template-columns: 1.1fr 1fr;
}
.brand {
  border-right: 1px solid var(--line);
  padding: 44px;
  background:
    radial-gradient(circle at 100% 0%, rgba(255,85,0,0.06), transparent 55%),
    radial-gradient(circle at 0% 100%, rgba(255,201,77,0.06), transparent 55%),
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
  margin-bottom: 32px;
}
.logo em { color: var(--orange); font-style: normal; }
.brand h1 {
  font-family: var(--font-display);
  font-size: clamp(28px, 4vw, 46px);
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
.brand p { color: var(--ink-2); line-height: 1.7; max-width: 42ch; font-size: 15px; }
.tags {
  margin-top: 28px;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}
.tags span {
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  padding: 7px 12px;
  border-radius: 999px;
  background: var(--surface);
  border: 1px solid var(--line-2);
  color: var(--ink-2);
  font-weight: 600;
  box-shadow: var(--shadow-sm);
}
.form-box { padding: 44px; }
.form-box h2 {
  font-family: var(--font-display);
  font-size: clamp(26px, 3vw, 32px);
  letter-spacing: -.02em;
  color: var(--ink);
  margin-bottom: 8px;
}
.form-box > p { color: var(--ink-3); margin-bottom: 28px; font-size: 15px; }
.field { margin-bottom: 14px; }
.field label {
  display: block;
  font-size: 12px;
  color: var(--ink-2);
  margin-bottom: 8px;
  font-weight: 600;
  letter-spacing: .02em;
}
.field input {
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
.field input:focus {
  outline: none;
  border-color: var(--orange);
  box-shadow: 0 0 0 4px rgba(255, 85, 0, 0.12);
}
.row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin: 14px 0 22px;
  gap: 12px;
  flex-wrap: wrap;
}
.remember {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  color: var(--ink-2);
  font-size: 13px;
  cursor: pointer;
}
.remember input { accent-color: var(--orange); width: 16px; height: 16px; }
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
  transition: transform .2s, background .2s, box-shadow .2s;
}
.btn:hover { background: var(--orange-2); transform: translateY(-1px); box-shadow: 0 16px 40px rgba(255,85,0,0.32); }
.foot {
  margin-top: 20px;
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

@media (max-width: 900px) {
  body { padding: 16px; align-items: flex-start; padding-top: 32px; }
  .auth-wrap { grid-template-columns: 1fr; border-radius: 20px; }
  .brand { border-right: 0; border-bottom: 1px solid var(--line); padding: 32px 28px; }
  .form-box { padding: 32px 28px; }
  .tags { margin-top: 20px; }
}
@media (max-width: 480px) {
  body { padding: 12px; padding-top: 20px; }
  .auth-wrap { border-radius: 18px; }
  .brand { padding: 26px 22px; }
  .brand h1 { font-size: 26px; margin-bottom: 12px; }
  .brand p { font-size: 14px; }
  .form-box { padding: 26px 22px; }
  .form-box h2 { font-size: 24px; }
  .form-box > p { font-size: 14px; margin-bottom: 22px; }
  .logo { font-size: 22px; margin-bottom: 22px; }
  .field input { font-size: 16px; padding: 12px 14px; }
  .tags span { font-size: 10px; padding: 6px 10px; }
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
  <section class="brand">
    <a href="{{ $landingUrl }}" class="logo">Delivery<em>OS</em></a>
    <h1>Acesse o painel <span>do seu restaurante.</span></h1>
    <p>Gestao completa em tempo real para operacao de delivery, retirada e atendimento local, com performance e controle.</p>
    <div class="tags">
      <span>Pedidos ao vivo</span>
      <span>Kanban</span>
      <span>Cupons</span>
      <span>CRM</span>
    </div>
  </section>

  <section class="form-box">
    <h2>Entrar</h2>
    <p>Entre para acompanhar pedidos, vendas e operacao diaria.</p>

    @if ($errors->any())
      <div class="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ $loginUrl }}">
      @csrf
      <div class="field">
        <label for="email">E-mail</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
      </div>

      <div class="field">
        <label for="password">Senha</label>
        <input id="password" type="password" name="password" required autocomplete="current-password">
      </div>

      <div class="row">
        <label class="remember"><input type="checkbox" name="remember"> Lembrar de mim</label>
      </div>

      <button class="btn" type="submit">Entrar no painel</button>
    </form>

    <p class="foot">Ainda nao tem conta? <a href="{{ $registerUrl }}">Criar cadastro</a></p>
  </section>
</main>
</body>
</html>
