<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Assinatura · {{ $restaurant->name }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body {
  font-family: 'Plus Jakarta Sans', sans-serif;
  background: #FAFAF8; color: #0F172A;
  min-height: 100vh;
}
.topbar {
  background: #fff; border-bottom: 1px solid rgba(15,23,42,.08);
  padding: 14px 24px; display: flex; align-items: center; justify-content: space-between; gap: 12px;
}
.brand { font-family: 'Bricolage Grotesque', sans-serif; font-size: 20px; letter-spacing: -.02em; }
.brand em { color: #FF5500; font-style: normal; }
.back-btn {
  display: inline-flex; align-items: center; gap: 6px;
  padding: 8px 14px; border-radius: 999px;
  background: #F5F5F7; color: #0F172A;
  text-decoration: none; font-size: 13px; font-weight: 600;
}
.back-btn:hover { background: #EFEFF2; }

.wrap { max-width: 1000px; margin: 24px auto; padding: 0 20px; }

.sub-hero {
  background: linear-gradient(135deg, #fff, #FFF8F0);
  border: 1px solid rgba(255,85,0,.15);
  border-radius: 16px;
  padding: 22px;
  margin-bottom: 20px;
  display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap;
}
.sub-hero .info h2 { font-family: 'Bricolage Grotesque', sans-serif; font-size: 22px; margin-bottom: 4px; }
.sub-hero .info p { font-size: 14px; color: #64748B; }
.sub-status {
  padding: 8px 16px; border-radius: 999px; font-weight: 700; font-size: 12px;
  text-transform: uppercase; letter-spacing: .06em;
}
.sub-status.trial      { background: #FEF3C7; color: #92400E; }
.sub-status.active     { background: #D1FAE5; color: #065F46; }
.sub-status.past_due   { background: #FEE2E2; color: #991B1B; }
.sub-status.suspended  { background: #FEE2E2; color: #991B1B; }
.sub-status.canceled   { background: #E5E7EB; color: #374151; }

.sub-grid { display: grid; grid-template-columns: 1.2fr 1fr; gap: 16px; }
@media (max-width: 900px) { .sub-grid { grid-template-columns: 1fr; } }

.card {
  background: #fff;
  border: 1px solid rgba(15,23,42,.08);
  border-radius: 14px;
  padding: 20px;
  box-shadow: 0 6px 18px rgba(15,23,42,.05);
}
.card h3 { font-family: 'Bricolage Grotesque', sans-serif; font-size: 17px; margin-bottom: 4px; }
.card .sub { font-size: 12px; color: #94A3B8; margin-bottom: 14px; display: block; }

.amount-box { text-align: center; padding: 18px; background: #F9FAFB; border-radius: 12px; margin-bottom: 14px; }
.amount-box .value { font-family: 'Bricolage Grotesque', sans-serif; font-size: 36px; color: #FF5500; font-weight: 800; }
.amount-box .label { font-size: 12px; color: #64748B; margin-top: 2px; }

.qr-panel { display: flex; flex-direction: column; align-items: center; padding: 12px 0; }
.qr-panel img { width: 220px; height: 220px; border-radius: 12px; border: 1px solid #eee; }
.copy-btn {
  display: flex; align-items: center; gap: 8px;
  width: 100%; padding: 10px; margin-top: 12px;
  background: #F5F5F7; border: 1px solid #e5e7eb; border-radius: 10px;
  font-family: ui-monospace, 'SFMono-Regular', monospace;
  font-size: 11px; color: #334155; cursor: pointer; text-align: left; word-break: break-all;
}
.copy-btn:hover { background: #EFEFF2; }

.btn {
  display: inline-flex; align-items: center; gap: 8px;
  padding: 12px 16px; border-radius: 10px; border: 0;
  font-weight: 700; font-size: 14px; cursor: pointer; text-decoration: none;
  font-family: inherit;
}
.btn-primary { background: #FF5500; color: #fff; box-shadow: 0 8px 20px rgba(255,85,0,.24); }
.btn-primary:hover { background: #FF7A2E; }
.btn-block { width: 100%; justify-content: center; }

.inv-table { width: 100%; border-collapse: collapse; }
.inv-table th, .inv-table td { padding: 10px 12px; text-align: left; font-size: 13px; border-bottom: 1px solid #F3F4F6; }
.inv-table th { font-size: 11px; text-transform: uppercase; color: #64748B; letter-spacing: .06em; }
.inv-status { padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; }
.inv-status.paid    { background: #D1FAE5; color: #065F46; }
.inv-status.pending { background: #FEF3C7; color: #92400E; }
.inv-status.failed  { background: #FEE2E2; color: #991B1B; }
.inv-status.canceled{ background: #E5E7EB; color: #374151; }
.inv-status.refunded{ background: #DBEAFE; color: #1E40AF; }

.alert { padding: 12px 14px; border-radius: 10px; margin-bottom: 14px; font-size: 13px; }
.alert-success { background: #D1FAE5; color: #065F46; border: 1px solid #A7F3D0; }
.alert-warning { background: #FEF3C7; color: #92400E; border: 1px solid #FDE68A; }
.alert-error   { background: #FEE2E2; color: #991B1B; border: 1px solid #FECACA; }
</style>
</head>
<body>

<div class="topbar">
  <div class="brand">Delivery<em>OS</em></div>
  <a href="/admin/{{ $restaurant->slug }}" class="back-btn">← Voltar ao painel</a>
</div>

<div class="wrap">

<div class="sub-hero">
  <div class="info">
    <h2>Sua assinatura</h2>
    <p>
      @if($state['is_trial'])
        Você está no período grátis. <strong>Faltam {{ $state['days_left'] }} dia(s)</strong> para o fim do teste.
      @elseif($state['is_active'])
        Ativa até <strong>{{ optional($state['period_ends_at'])->format('d/m/Y') }}</strong> ({{ $state['days_left'] }} dia(s) restantes).
      @elseif($state['is_suspended'])
        Sua loja está <strong>pausada</strong>. Faça o pagamento abaixo para reativar.
      @else
        {{ ucfirst($state['status']) }}
      @endif
    </p>
  </div>
  <span class="sub-status {{ $state['status'] }}">{{ strtoupper($state['status']) }}</span>
</div>

@if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
@if(session('warning')) <div class="alert alert-warning">{{ session('warning') }}</div> @endif
@if($errors->any())
  <div class="alert alert-error">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
@endif

<div class="sub-grid">
  <div class="card">
    <h3>💰 Pagar mensalidade</h3>
    <span class="sub">R$ {{ number_format($price, 2, ',', '.') }} / mês · sem fidelidade</span>

    @if(!$mpConfigured)
      <div class="alert alert-warning">O pagamento ainda não foi ativado pelo administrador. Sua loja continua funcionando normalmente. Volte em breve.</div>
    @elseif(!$pixEnabled)
      <div class="alert alert-warning">PIX está desativado no momento.</div>
    @else
      @if($state['open_invoice'] ?? false)
        @php $inv = $state['open_invoice']; @endphp
        <div class="amount-box">
          <div class="value">R$ {{ number_format($inv->amount, 2, ',', '.') }}</div>
          <div class="label">Aguardando pagamento</div>
        </div>
        <div class="qr-panel">
          @if($inv->pix_qr_code_base64)
            <img src="data:image/png;base64,{{ $inv->pix_qr_code_base64 }}" alt="QR Code PIX">
          @endif
          @if($inv->pix_qr_code)
            <button class="copy-btn" type="button" onclick="copyPix(this)" data-code="{{ $inv->pix_qr_code }}">
              📋 <span>Copiar código PIX (copia e cola)</span>
            </button>
          @endif
        </div>
        <form method="POST" action="{{ route('restaurant.subscription.check', $restaurant->slug) }}" style="margin-top:12px;">
          @csrf
          <input type="hidden" name="invoice_id" value="{{ $inv->id }}">
          <button type="submit" class="btn btn-primary btn-block">✔ Já paguei — verificar</button>
        </form>
      @else
        <div class="amount-box">
          <div class="value">R$ {{ number_format($price, 2, ',', '.') }}</div>
          <div class="label">Renovação de 30 dias</div>
        </div>
        <form method="POST" action="{{ route('restaurant.subscription.pix', $restaurant->slug) }}">
          @csrf
          <button type="submit" class="btn btn-primary btn-block">💠 Gerar PIX para pagar</button>
        </form>
      @endif
    @endif

    @if($cardEnabled && $mpConfigured && !empty($mpPublicKey))
      <div id="card-section" style="margin-top:14px; border-top:1px dashed #E5E7EB; padding-top:14px;">
        <div style="font-size:12px; color:#64748B; text-align:center; margin-bottom:10px;">— ou pague com cartão —</div>
        <button type="button" id="btn-card-start"
                onclick="startCardBrick()"
                class="btn btn-primary btn-block"
                style="background:#0F172A; box-shadow:none;">
          💳 Pagar mensalidade com cartão
        </button>
        <div id="card-brick-container" style="display:none; margin-top:14px;">
          <div id="mp-card-brick" style="min-height:280px;"></div>
          <div id="mp-card-msg" style="margin-top:10px; font-size:12px; color:#64748B; text-align:center;"></div>
        </div>
      </div>
    @elseif($cardEnabled && (empty($mpPublicKey) || !$mpConfigured))
      <p style="text-align:center; margin-top:14px; font-size:12px; color:#64748B;">
        Pagamento por cartão ainda não está pronto — aguarde o administrador finalizar a configuração.
      </p>
    @endif
  </div>

  <div class="card">
    <h3>📄 Histórico</h3>
    <span class="sub">Últimas 20 faturas</span>
    <table class="inv-table">
      <thead><tr><th>Data</th><th>Valor</th><th>Status</th></tr></thead>
      <tbody>
        @forelse($invoices as $inv)
          <tr>
            <td>{{ \Carbon\Carbon::parse($inv->created_at)->format('d/m/Y') }}</td>
            <td>R$ {{ number_format($inv->amount, 2, ',', '.') }}</td>
            <td><span class="inv-status {{ $inv->status }}">{{ $inv->status }}</span></td>
          </tr>
        @empty
          <tr><td colspan="3" style="text-align:center; padding:20px; color:#94A3B8;">Nenhuma fatura ainda.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

</div>

<script>
function copyPix(btn) {
  const code = btn.dataset.code;
  navigator.clipboard.writeText(code).then(() => {
    const span = btn.querySelector('span');
    const old = span.textContent;
    span.textContent = '✔ Copiado!';
    setTimeout(() => span.textContent = old, 2000);
  });
}

@if($cardEnabled && $mpConfigured && !empty($mpPublicKey))
// ── Card Payment Brick (mensalidade DeliveryOS) ───────────────────────────
// Fluxo 100% embutido: o restaurante-assinante digita o cartão AQUI,
// o SDK do MP tokeniza no browser, e enviamos só o token pro backend.
let mpSdkPromise = null;
const loadMpSdk = () => {
  if (window.MercadoPago) return Promise.resolve();
  if (mpSdkPromise) return mpSdkPromise;
  mpSdkPromise = new Promise((resolve, reject) => {
    const s = document.createElement('script');
    s.src = 'https://sdk.mercadopago.com/js/v2';
    s.async = true;
    s.onload = () => resolve();
    s.onerror = () => reject(new Error('Falha ao carregar SDK do Mercado Pago.'));
    document.head.appendChild(s);
  });
  return mpSdkPromise;
};

let cardBrickController = null;
const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
const PREPARE_URL = @json(route('restaurant.subscription.card.prepare', $restaurant->slug));
const PAY_URL     = @json(route('restaurant.subscription.card.pay',     $restaurant->slug));

async function startCardBrick() {
  const btn = document.getElementById('btn-card-start');
  const box = document.getElementById('card-brick-container');
  const msgEl = document.getElementById('mp-card-msg');
  const setMsg = (t, c) => { if (msgEl) { msgEl.textContent = t; msgEl.style.color = c || '#64748B'; } };

  if (btn) { btn.disabled = true; btn.textContent = 'Carregando...'; }
  setMsg('Preparando formulário seguro...', '#64748B');

  try {
    // 1) Cria/reaproveita fatura de cartão pendente
    const prep = await fetch(PREPARE_URL, {
      method: 'POST',
      headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin',
    });
    const prepData = await prep.json().catch(() => ({}));
    if (!prep.ok) throw new Error(prepData.message || 'Erro ao preparar cobrança.');

    box.style.display = 'block';

    // 2) Carrega SDK e monta o Card Brick
    await loadMpSdk();
    const mp = new window.MercadoPago(prepData.public_key, { locale: 'pt-BR' });
    const bricksBuilder = mp.bricks();

    const settings = {
      initialization: { amount: Number(prepData.amount) },
      customization: {
        visual: { style: { theme: 'default' } },
        paymentMethods: { maxInstallments: 1 },
      },
      callbacks: {
        onReady: () => { setMsg(''); if (btn) { btn.style.display = 'none'; } },
        onSubmit: async ({ formData }) => {
          setMsg('Processando pagamento...', '#64748B');
          try {
            const res = await fetch(PAY_URL, {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF,
                'X-Requested-With': 'XMLHttpRequest',
              },
              credentials: 'same-origin',
              body: JSON.stringify({
                invoice_id: prepData.invoice_id,
                token: formData.token,
                payment_method_id: formData.payment_method_id,
                installments: formData.installments,
                issuer_id: formData.issuer_id,
                payer_email: formData.payer?.email,
                payer_id_type: formData.payer?.identification?.type,
                payer_id_number: formData.payer?.identification?.number,
              }),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
              setMsg(data.message || 'Cartão recusado. Tente outro.', '#991B1B');
              return Promise.reject(data);
            }
            if (data.status === 'paid') {
              box.innerHTML = `
                <div style="text-align:center; padding:20px;">
                  <div style="font-size:20px; font-weight:800; color:#065F46; margin-bottom:6px;">✅ Pagamento aprovado!</div>
                  <div style="font-size:13px; color:#64748B;">Sua assinatura foi renovada por 30 dias.</div>
                </div>`;
              setTimeout(() => window.location.reload(), 2500);
            } else if (data.status === 'pending') {
              setMsg('Pagamento em análise. Aguardando confirmação do banco...', '#92400E');
            } else {
              setMsg('Pagamento ' + data.status + '. ' + (data.status_detail || ''), '#991B1B');
            }
            return Promise.resolve();
          } catch (err) {
            setMsg('Erro de comunicação. Tente novamente.', '#991B1B');
            return Promise.reject(err);
          }
        },
        onError: (err) => {
          console.warn('Brick error:', err);
          setMsg(err?.message || 'Erro no formulário.', '#991B1B');
        },
      },
    };

    if (cardBrickController) { try { cardBrickController.unmount(); } catch(_) {} cardBrickController = null; }
    cardBrickController = await bricksBuilder.create('cardPayment', 'mp-card-brick', settings);
  } catch (err) {
    console.error(err);
    setMsg('Não foi possível iniciar: ' + (err.message || 'erro desconhecido'), '#991B1B');
    if (btn) { btn.disabled = false; btn.textContent = '💳 Pagar mensalidade com cartão'; }
  }
}
@endif
</script>
</body>
</html>
