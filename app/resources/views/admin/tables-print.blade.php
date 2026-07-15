<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>QR Codes das Mesas — {{ $restaurant->name ?? 'Restaurante' }}</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      --brand: #f97316;
      --ink: #111827;
      --muted: #6b7280;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: 'Inter', system-ui, sans-serif;
      color: var(--ink);
      background: #f3f4f6;
    }
    .toolbar {
      position: sticky;
      top: 0;
      background: #111827;
      color: #fff;
      padding: 14px 20px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      z-index: 10;
    }
    .toolbar h1 { font-size: 16px; margin: 0; font-weight: 700; }
    .toolbar button {
      background: var(--brand);
      color: #fff;
      border: 0;
      padding: 10px 18px;
      border-radius: 8px;
      font-weight: 700;
      font-size: 14px;
      cursor: pointer;
    }
    .toolbar button:hover { background: #ea580c; }
    .sheet {
      width: 210mm;
      min-height: 297mm;
      margin: 20px auto;
      padding: 15mm;
      background: #fff;
      box-shadow: 0 8px 30px rgba(0,0,0,.12);
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 12mm;
      align-content: start;
    }
    .card {
      border: 2px dashed #9ca3af;
      border-radius: 12px;
      padding: 12mm 8mm;
      text-align: center;
      page-break-inside: avoid;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 6mm;
    }
    .card .restaurant {
      font-size: 12pt;
      color: var(--muted);
      font-weight: 600;
    }
    .card .table-label {
      font-size: 32pt;
      font-weight: 800;
      color: var(--brand);
      line-height: 1;
      letter-spacing: -0.02em;
    }
    .card img {
      width: 55mm;
      height: 55mm;
      display: block;
    }
    .card .instruction {
      font-size: 10pt;
      color: var(--ink);
      line-height: 1.4;
      font-weight: 600;
    }
    .card .instruction strong { color: var(--brand); }
    .card .footer {
      font-size: 8pt;
      color: var(--muted);
      margin-top: auto;
    }
    @media print {
      .toolbar { display: none; }
      body { background: #fff; }
      .sheet {
        margin: 0;
        box-shadow: none;
        width: auto;
        min-height: 0;
      }
      .card { border-color: #d1d5db; }
    }
    .empty {
      grid-column: 1 / -1;
      text-align: center;
      padding: 40px 20px;
      color: var(--muted);
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <h1>🖨️ QR Codes das Mesas — {{ $restaurant->name ?? 'Restaurante' }}</h1>
    <button onclick="window.print()">Imprimir agora</button>
  </div>

  <div class="sheet">
    @if (count($tables) === 0)
      <div class="empty">
        Nenhuma mesa cadastrada. Volte ao painel e cadastre mesas antes de imprimir.
      </div>
    @else
      @foreach ($tables as $t)
        <div class="card">
          <div class="restaurant">{{ $restaurant->name ?? 'Restaurante' }}</div>
          <div class="table-label">{{ $t['label'] }}</div>
          <img src="{{ $t['qr_image_url'] }}" alt="QR Code {{ $t['label'] }}">
          <div class="instruction">
            📱 <strong>Escaneie o código</strong> com a câmera do celular<br>
            para ver o cardápio e fazer seu pedido.
          </div>
          <div class="footer">DeliveryOS · {{ $slug }}</div>
        </div>
      @endforeach
    @endif
  </div>
</body>
</html>
