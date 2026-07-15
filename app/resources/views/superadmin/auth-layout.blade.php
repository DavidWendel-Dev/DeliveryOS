<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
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
  --bg: #FAFAF8;
  --surface: #FFFFFF;
  --ink: #0F172A;
  --ink-2: #334155;
  --ink-3: #64748B;
  --orange: #FF5500;
  --orange-2: #FF7A2E;
  --orange-d: rgba(255,85,0,0.10);
  --line: rgba(15,23,42,0.08);
  --line-2: rgba(15,23,42,0.14);
  --shadow-lg: 0 24px 60px rgba(15,23,42,0.10);
  --shadow-orange: 0 12px 32px rgba(255,85,0,0.24);
}
[data-theme="dark"] {
  --bg: #0B0B0F;
  --surface: #16161F;
  --ink: rgba(255,255,255,0.92);
  --ink-2: rgba(255,255,255,0.6);
  --ink-3: rgba(255,255,255,0.4);
  --line: rgba(255,255,255,0.08);
  --line-2: rgba(255,255,255,0.14);
  --shadow-lg: 0 24px 60px rgba(0,0,0,0.5);
}
body {
  font-family: 'Plus Jakarta Sans', sans-serif;
  min-height: 100vh;
  background: var(--bg);
  color: var(--ink);
  display: grid;
  place-items: center;
  padding: 24px;
  overflow-x: hidden;
  -webkit-font-smoothing: antialiased;
}
body::before {
  content: '';
  position: fixed;
  inset: 0;
  z-index: 0;
  pointer-events: none;
  background:
    radial-gradient(circle at 88% 12%, rgba(255,85,0,0.14), transparent 42%),
    radial-gradient(circle at 8% 88%, rgba(124,58,237,0.12), transparent 42%);
  filter: blur(10px);
}
.wrap {
  position: relative;
  z-index: 1;
  width: min(440px, 100%);
  background: var(--surface);
  border: 1px solid var(--line);
  border-radius: 20px;
  padding: 36px 32px;
  box-shadow: var(--shadow-lg);
}
.brand {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 24px;
}
.brand-logo {
  font-family: 'Bricolage Grotesque', sans-serif;
  font-size: 22px;
  font-weight: 800;
  color: var(--ink);
  letter-spacing: -0.03em;
}
.brand-logo em { color: var(--orange); font-style: normal; }
.brand-tag {
  padding: 3px 10px;
  border-radius: 999px;
  background: var(--orange-d);
  color: var(--orange);
  font-size: 10px;
  font-weight: 800;
  letter-spacing: .08em;
  text-transform: uppercase;
}
h1 {
  font-family: 'Bricolage Grotesque', sans-serif;
  font-size: 28px;
  letter-spacing: -.02em;
  color: var(--ink);
  margin-bottom: 8px;
}
p.desc { color: var(--ink-3); font-size: 14px; margin-bottom: 24px; }

.field { margin-bottom: 14px; }
.field label {
  display: block;
  font-size: 12px;
  color: var(--ink-2);
  font-weight: 600;
  margin-bottom: 6px;
}
.field input {
  width: 100%;
  padding: 13px 14px;
  border: 1px solid var(--line-2);
  border-radius: 12px;
  background: var(--surface);
  color: var(--ink);
  font-family: inherit;
  font-size: 15px;
  transition: border-color .2s, box-shadow .2s;
}
.field input:focus {
  outline: none;
  border-color: var(--orange);
  box-shadow: 0 0 0 4px rgba(255,85,0,.12);
}
.field input.otp {
  font-family: 'SFMono-Regular', ui-monospace, monospace;
  font-size: 20px;
  letter-spacing: .4em;
  text-align: center;
}

.btn {
  width: 100%;
  border: 0;
  border-radius: 999px;
  background: var(--orange);
  color: #fff;
  font-family: inherit;
  font-size: 15px;
  font-weight: 600;
  padding: 14px 18px;
  cursor: pointer;
  box-shadow: var(--shadow-orange);
  transition: transform .2s, background .2s;
  margin-top: 8px;
}
.btn:hover { background: var(--orange-2); transform: translateY(-1px); }
.btn-ghost {
  background: transparent;
  color: var(--ink-2);
  box-shadow: none;
  border: 1px solid var(--line-2);
  margin-top: 12px;
}
.btn-ghost:hover { background: var(--line); color: var(--ink); transform: none; }

.alert {
  padding: 10px 14px;
  border-radius: 10px;
  font-size: 13px;
  margin-bottom: 16px;
  border: 1px solid;
}
.alert-error {
  color: #b0350f;
  background: rgba(255,85,0,.08);
  border-color: rgba(255,85,0,.25);
}
[data-theme="dark"] .alert-error { color: #ff8560; }
.alert-info {
  color: var(--ink-2);
  background: var(--line);
  border-color: var(--line-2);
}

.qr-box {
  padding: 16px;
  background: #fff;
  border-radius: 14px;
  border: 1px solid var(--line-2);
  display: flex;
  justify-content: center;
  margin-bottom: 14px;
}
.qr-box img { display: block; max-width: 220px; }
.secret-box {
  background: var(--bg);
  border: 1px solid var(--line);
  border-radius: 10px;
  padding: 12px 14px;
  font-family: 'SFMono-Regular', ui-monospace, monospace;
  font-size: 13px;
  color: var(--ink);
  word-break: break-all;
  text-align: center;
  margin-bottom: 16px;
  letter-spacing: .06em;
}
.recovery-list {
  columns: 2;
  column-gap: 12px;
  background: var(--bg);
  border: 1px dashed var(--line-2);
  border-radius: 10px;
  padding: 14px;
  margin-bottom: 12px;
}
.recovery-list code {
  display: block;
  font-family: 'SFMono-Regular', ui-monospace, monospace;
  font-size: 13px;
  color: var(--ink);
  padding: 3px 0;
  break-inside: avoid;
}
ol.steps {
  padding-left: 20px;
  color: var(--ink-2);
  line-height: 1.6;
  font-size: 13px;
  margin-bottom: 16px;
}
ol.steps li { margin-bottom: 6px; }
.foot { text-align: center; font-size: 13px; color: var(--ink-3); margin-top: 18px; }
a { color: var(--orange); text-decoration: none; font-weight: 600; }
a:hover { text-decoration: underline; }

@media (max-width: 480px) {
  body { padding: 12px; align-items: flex-start; padding-top: 24px; }
  .wrap { padding: 28px 22px; border-radius: 18px; }
  h1 { font-size: 24px; }
  .field input { font-size: 16px; }
  .recovery-list { columns: 1; }
}
</style>
</head>
<body>
<main class="wrap">
  <div class="brand">
    <span class="brand-logo">Delivery<em>OS</em></span>
    <span class="brand-tag">Super Admin</span>
  </div>
  @yield('content')
</main>
</body>
</html>
