@extends('superadmin.layout')

@section('title', 'Config Mercado Pago')
@section('page-title', 'Mercado Pago')
@section('page-sub', 'Credenciais, métodos de pagamento e regras')

@push('head')
<style>
  .cfg-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
  @media (max-width: 900px) { .cfg-grid { grid-template-columns: 1fr; } }
  .field { margin-bottom: 14px; }
  .field .hint { font-size: 11px; color: var(--t3); margin-top: 4px; }
  .toggle-row {
    display: flex; align-items: center; justify-content: space-between;
    padding: 12px 0; border-bottom: 1px dashed var(--border);
  }
  .toggle-row:last-child { border-bottom: 0; }
  .toggle-row .l { font-size: 14px; font-weight: 600; }
  .toggle-row .s { font-size: 12px; color: var(--t3); }
  .switch { position: relative; width: 46px; height: 26px; }
  .switch input { opacity: 0; width: 0; height: 0; }
  .slider {
    position: absolute; inset: 0; background: #E5E7EB;
    border-radius: 999px; cursor: pointer; transition: .2s;
  }
  .slider::before {
    content: ''; position: absolute; height: 20px; width: 20px;
    left: 3px; bottom: 3px; background: #fff; border-radius: 50%;
    transition: .2s; box-shadow: 0 2px 4px rgba(0,0,0,.15);
  }
  .switch input:checked + .slider { background: var(--orange); }
  .switch input:checked + .slider::before { transform: translateX(20px); }
  .switch input:disabled + .slider { opacity: .5; cursor: not-allowed; }
  .webhook-box {
    background: var(--card2); border: 1px dashed var(--border-2);
    border-radius: 10px; padding: 12px;
    font-family: 'SFMono-Regular', ui-monospace, monospace;
    font-size: 12px; color: var(--t2); word-break: break-all;
  }
  .oauth-card {
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 16px;
    background: var(--card2);
    margin-bottom: 16px;
  }
  .oauth-status {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 6px 12px; border-radius: 999px;
    font-size: 12px; font-weight: 600;
  }
  .oauth-status.on  { background: rgba(34,197,94,.12); color: #16a34a; }
  .oauth-status.off { background: rgba(148,163,184,.15); color: #64748b; }
  .oauth-status .dot { width: 8px; height: 8px; border-radius: 50%; background: currentColor; }
  .btn-mp {
    background: #009EE3; color: #fff; border: 0;
    padding: 10px 18px; border-radius: 10px; font-weight: 700;
    display: inline-flex; align-items: center; gap: 8px;
    text-decoration: none; cursor: pointer;
  }
  .btn-mp:hover { background: #0089c7; color: #fff; }
  .btn-mp[disabled] { opacity: .5; cursor: not-allowed; }
  .info-row { display: flex; gap: 12px; flex-wrap: wrap; margin-top: 10px; font-size: 12px; color: var(--t3); }
  .info-row .pill { background: var(--card); border: 1px solid var(--border); padding: 4px 10px; border-radius: 6px; }
</style>
@endpush

@section('content')

@if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
@if($errors->any()) <div class="alert alert-error">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div> @endif

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- OAuth Marketplace: dono do SaaS conecta a própria conta MP --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<div class="card mb-3">
  <div class="card-h">
    <h3>🔗 Conectar sua conta Mercado Pago</h3>
    <span class="card-sub">Sem colar tokens — conecte via botão (OAuth Marketplace)</span>
  </div>
  <div class="card-b">

    @if($oauthConnected)
      <div class="oauth-card" style="border-color: rgba(34,197,94,.35); background: rgba(34,197,94,.05);">
        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
          <div>
            <div class="oauth-status on"><span class="dot"></span> Conta conectada</div>
            <div style="margin-top:8px; font-size:14px; font-weight:600;">
              {{ $mpUserEmail ?: 'Conta Mercado Pago #' . $mpUserId }}
            </div>
            <div class="info-row">
              @if($mpUserId)   <span class="pill">User ID: {{ $mpUserId }}</span>       @endif
              @if($mpLiveMode) <span class="pill">Modo: {{ $mpLiveMode === '1' ? 'Produção' : 'Sandbox' }}</span> @endif
              @if($mpConnectedAt)
                <span class="pill">Conectado em: {{ \Illuminate\Support\Carbon::parse($mpConnectedAt)->format('d/m/Y H:i') }}</span>
              @endif
            </div>
          </div>
          <div style="display:flex; gap:8px;">
            <a href="{{ route('superadmin.oauth.mercadopago.connect') }}" class="btn btn-ghost">🔄 Reconectar</a>
            <form method="POST" action="{{ route('superadmin.oauth.mercadopago.disconnect') }}"
                  onsubmit="return confirm('Desconectar sua conta Mercado Pago? As cobranças da mensalidade vão parar até você reconectar.');">
              @csrf
              <button type="submit" class="btn btn-danger">🔌 Desconectar</button>
            </form>
          </div>
        </div>
      </div>
    @else
      <div class="oauth-card">
        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
          <div>
            <div class="oauth-status off"><span class="dot"></span> Nenhuma conta conectada</div>
            <p style="margin-top:8px; font-size:13px; color: var(--t2); max-width: 560px;">
              Cadastre <strong>Client ID</strong> e <strong>Client Secret</strong> da sua aplicação
              logo abaixo e depois clique em <strong>Conectar minha conta MP</strong>.
              O Access Token será gerado e salvo automaticamente.
            </p>
          </div>
          <a href="{{ route('superadmin.oauth.mercadopago.connect') }}"
             class="btn-mp"
             @if(empty($clientId) || empty($clientSecret)) onclick="alert('Preencha e salve o Client ID e Client Secret antes de conectar.'); return false;" @endif>
            🔗 Conectar minha conta MP
          </a>
        </div>
      </div>
    @endif

    <div class="webhook-box" style="margin-top:8px;">
      <strong>Redirect URI (cole no painel MP em "URLs de redirect"):</strong><br>
      {{ $oauthRedirectUri }}
    </div>
    <p class="muted mt-2" style="font-size:12px;">
      Vá em <a href="https://www.mercadopago.com.br/developers/panel/app" target="_blank" style="color:var(--orange);">developers.mercadopago.com/panel/app</a>
      → sua aplicação → <strong>Produção &gt; Credenciais &gt; URLs de redirect</strong>, cole a URL acima e salve.
    </p>
  </div>
</div>

<form method="POST" action="{{ route('superadmin.billing.mercadopago.save') }}">
@csrf

<div class="cfg-grid">
  {{-- Credenciais da aplicação (OAuth Marketplace) --}}
  <div class="card">
    <div class="card-h">
      <h3>🔑 Credenciais da aplicação</h3>
      <span class="card-sub">Client ID + Client Secret (developers.mercadopago.com)</span>
    </div>
    <div class="card-b">
      <div class="field">
        <label>Client ID</label>
        <input type="text" name="mp_client_id" class="input"
               value="{{ old('mp_client_id', $clientId) }}"
               placeholder="1234567890123456">
        <div class="hint">Encontra em: sua aplicação MP → <strong>Produção &gt; Credenciais &gt; Client ID</strong>.</div>
      </div>
      <div class="field">
        <label>Client Secret</label>
        <input type="password" name="mp_client_secret" class="input"
               placeholder="{{ $clientSecret ? '••••••• (configurado — deixe vazio para manter)' : 'client-secret-aqui' }}"
               autocomplete="off">
        <div class="hint">Segredo da aplicação — nunca compartilhe.</div>
      </div>
      <div class="field">
        <label>Public Key</label>
        <input type="text" name="mp_public_key" class="input"
               value="{{ old('mp_public_key', $publicKey) }}"
               placeholder="APP_USR-xxxxxxxx-xxxxx-xxxxxx">
        <div class="hint">Preenchida automaticamente ao conectar via OAuth. Usada no cartão (futuro).</div>
      </div>
    </div>
  </div>

  {{-- Access Token manual (fallback) --}}
  <div class="card">
    <div class="card-h">
      <h3>🎫 Access Token manual (opcional)</h3>
      <span class="card-sub">Preenchido automaticamente pelo OAuth acima</span>
    </div>
    <div class="card-b">
      <div class="field">
        <label>Access Token (Production)</label>
        <input type="password" name="mp_access_token" class="input"
               placeholder="{{ $accessToken ? '••••••• (configurado via OAuth ou manual — deixe vazio para manter)' : 'APP_USR-xxxxxxxx-xxxxx-xxxxxx' }}"
               autocomplete="off">
        <div class="hint">
          <strong>Recomendado:</strong> use o botão "Conectar minha conta MP" acima.
          Só use este campo se preferir colar manualmente.
        </div>
      </div>
      <div class="field">
        <label>Webhook Secret (opcional)</label>
        <input type="password" name="mp_webhook_secret" class="input"
               placeholder="{{ $webhookSecret ? '••••••• (configurado)' : 'Deixe vazio se não usar assinatura' }}"
               autocomplete="off">
      </div>
    </div>
  </div>

  {{-- Métodos habilitados --}}
  <div class="card">
    <div class="card-h"><h3>💳 Métodos de pagamento</h3><span class="card-sub">Habilite/desabilite formas de pagamento</span></div>
    <div class="card-b">
      <div class="toggle-row">
        <div>
          <div class="l">💠 PIX</div>
          <div class="s">Pagamento único mensal via QR Code</div>
        </div>
        <label class="switch">
          <input type="checkbox" name="pay_pix_enabled" value="1" {{ $pixEnabled ? 'checked' : '' }}>
          <span class="slider"></span>
        </label>
      </div>
      <div class="toggle-row">
        <div>
          <div class="l">💳 Cartão de crédito</div>
          <div class="s">Cobrança automática recorrente (em breve)</div>
        </div>
        <label class="switch">
          <input type="checkbox" name="pay_credit_card_enabled" value="1" {{ $cardEnabled ? 'checked' : '' }}>
          <span class="slider"></span>
        </label>
      </div>
      <div class="toggle-row">
        <div>
          <div class="l">🧾 Boleto</div>
          <div class="s">Boleto bancário mensal (em breve)</div>
        </div>
        <label class="switch">
          <input type="checkbox" name="pay_boleto_enabled" value="1" {{ $boletoEnabled ? 'checked' : '' }}>
          <span class="slider"></span>
        </label>
      </div>
    </div>
  </div>

  {{-- Regras do plano --}}
  <div class="card">
    <div class="card-h"><h3>📅 Plano e trial</h3></div>
    <div class="card-b">
      <div class="field">
        <label>Dias de teste grátis (trial)</label>
        <input type="number" name="trial_days" class="input" value="{{ old('trial_days', $trialDays) }}" min="0" max="365" required>
        <div class="hint">Cada novo restaurante ganha esses dias grátis.</div>
      </div>
      <div class="field">
        <label>Preço mensal (R$)</label>
        <input type="number" step="0.01" name="subscription_price" class="input" value="{{ old('subscription_price', number_format($subscriptionPrice, 2, '.', '')) }}" min="0" required>
      </div>
      <div class="field">
        <label>Dias de graça após vencimento</label>
        <input type="number" name="grace_days_after_due" class="input" value="{{ old('grace_days_after_due', $graceDays) }}" min="0" max="60" required>
        <div class="hint">Após isso, a loja é suspensa automaticamente.</div>
      </div>
    </div>
  </div>

  {{-- Webhook --}}
  <div class="card">
    <div class="card-h"><h3>🔗 Webhook</h3><span class="card-sub">Cadastre esta URL no painel do Mercado Pago</span></div>
    <div class="card-b">
      <p class="muted mb-2" style="font-size:13px;">
        No painel do MP → sua aplicação → <strong>Webhooks</strong>, adicione:
      </p>
      <div class="webhook-box">{{ $webhookUrl }}</div>
      <p class="muted mt-2" style="font-size:12px;">Eventos a marcar: <strong>Pagamentos</strong> (payment)</p>
    </div>
  </div>
</div>

<div class="mt-2" style="display:flex; gap:10px; justify-content:flex-end;">
  <a href="{{ route('superadmin.billing.index') }}" class="btn btn-ghost">Cancelar</a>
  <button type="submit" class="btn btn-primary">💾 Salvar configurações</button>
</div>

</form>

<div class="card mt-3">
  <div class="card-h"><h3>📖 Como obter as credenciais e conectar</h3></div>
  <div class="card-b" style="font-size: 13px; line-height: 1.7; color: var(--t2);">
    <ol style="margin-left: 20px;">
      <li>Crie uma conta em <a href="https://www.mercadopago.com.br" target="_blank" style="color:var(--orange);">mercadopago.com.br</a>.</li>
      <li>Acesse <a href="https://www.mercadopago.com.br/developers/panel/app" target="_blank" style="color:var(--orange);">developers.mercadopago.com/panel/app</a>.</li>
      <li>Clique em <strong>"Criar aplicação"</strong> → nome: <strong>DeliveryOS</strong>.</li>
      <li>Selecione: <strong>Pagamentos online</strong> + <strong>Marketplace</strong>.</li>
      <li>Copie <strong>Client ID</strong> e <strong>Client Secret</strong> e cole no card <em>"Credenciais da aplicação"</em> acima. Salve.</li>
      <li>Ainda no MP, em <strong>URLs de redirect</strong>, cole a URL exibida no topo desta página.</li>
      <li>Volte aqui e clique em <strong>🔗 Conectar minha conta MP</strong>. Você será levado ao MP, autoriza, e o Access Token é gerado automaticamente. 🎉</li>
      <li>Em <strong>Webhooks</strong>, cole a URL de webhook mais abaixo e marque evento <strong>Pagamentos</strong>.</li>
    </ol>
  </div>
</div>

@endsection
