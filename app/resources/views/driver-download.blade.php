<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Instalar App do Motoboy</title>
  <style>
    body{margin:0;font-family:Arial,sans-serif;background:#0f141a;color:#edf2f7}
    .wrap{max-width:760px;margin:0 auto;padding:28px}
    .card{background:#161d24;border:1px solid #2b3642;border-radius:14px;padding:18px;margin-bottom:14px}
    a.btn{display:inline-block;background:#ff5500;color:#fff;padding:12px 16px;border-radius:10px;text-decoration:none;font-weight:700}
    .muted{color:#9fb0c2;font-size:14px}
    code{background:#0d1218;padding:2px 6px;border-radius:6px}
  </style>
</head>
<body>
  <div class="wrap">
    <h1>App do Motoboy - {{ $restaurantName }}</h1>
    <div class="card">
      <p>Envie este link para seu entregador instalar o webapp (PWA):</p>
      <p><code>{{ $driverAppUrl }}</code></p>
      <p><a class="btn" href="{{ $driverAppUrl }}" target="_blank" rel="noopener">Abrir App do Motoboy</a></p>
      <p class="muted">No Android: abrir no Chrome e tocar em "Adicionar à tela inicial". No iPhone: abrir no Safari e usar "Compartilhar > Adicionar à Tela de Início".</p>
    </div>
    <div class="card">
      <strong>Credenciais</strong>
      <p class="muted">O motoboy entra com telefone e senha cadastrados no painel do restaurante.</p>
    </div>
  </div>
</body>
</html>
