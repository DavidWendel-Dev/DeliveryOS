@extends('superadmin.layout')

@section('title', 'E-mail (SMTP)')
@section('page-title', 'Configuração de E-mail')
@section('page-sub', 'SMTP usado para envio de e-mails transacionais')

@push('head')
<style>
  .cfg-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
  @media (max-width: 900px) { .cfg-grid { grid-template-columns: 1fr; } }
  .field { margin-bottom: 14px; }
  .field .hint { font-size: 11px; color: var(--t3); margin-top: 4px; }
  .toggle-row { display: flex; align-items: center; justify-content: space-between; padding: 12px 0; border-bottom: 1px dashed var(--border); }
  .toggle-row:last-child { border-bottom: 0; }
  .toggle-row .l { font-size: 14px; font-weight: 600; }
  .toggle-row .s { font-size: 12px; color: var(--t3); }
  .switch { position: relative; width: 46px; height: 26px; }
  .switch input { opacity: 0; width: 0; height: 0; }
  .slider { position: absolute; inset: 0; background: #E5E7EB; border-radius: 999px; cursor: pointer; transition: .2s; }
  .slider::before { content: ''; position: absolute; height: 20px; width: 20px; left: 3px; bottom: 3px; background: #fff; border-radius: 50%; transition: .2s; box-shadow: 0 2px 4px rgba(0,0,0,.15); }
  .switch input:checked + .slider { background: var(--orange); }
  .switch input:checked + .slider::before { transform: translateX(20px); }
  .row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
  .guide { background: var(--card2); border: 1px dashed var(--border2); border-radius: 10px; padding: 14px; font-size: 12px; color: var(--t2); }
  .guide code { background: var(--card); padding: 2px 6px; border-radius: 4px; font-family: ui-monospace,monospace; }
</style>
@endpush

@section('content')

@if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
@if(session('error')) <div class="alert alert-error">{{ session('error') }}</div> @endif
@if($errors->any()) <div class="alert alert-error">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div> @endif

<div class="cfg-grid">

  {{-- Ativação global --}}
  <div class="card">
    <div class="card-h"><h3>⚡ Ativação</h3><span class="card-sub">Kill-switch global de envio</span></div>
    <div class="card-b">
      <form method="POST" action="{{ route('superadmin.emails.config.save') }}" id="frm-config">
        @csrf
        <div class="toggle-row">
          <div>
            <div class="l">Envio de e-mails habilitado</div>
            <div class="s">Se desligado, nenhum e-mail transacional será enviado</div>
          </div>
          <label class="switch">
            <input type="checkbox" name="mail_enabled" value="1" form="frm-config" {{ $settings['mail_enabled'] ? 'checked' : '' }}>
            <span class="slider"></span>
          </label>
        </div>
      </form>
    </div>
  </div>

  {{-- Remetente --}}
  <div class="card">
    <div class="card-h"><h3>👤 Remetente</h3><span class="card-sub">Aparece como remetente nos e-mails</span></div>
    <div class="card-b">
      <div class="row-2">
        <div class="field">
          <label>Nome</label>
          <input type="text" name="mail_from_name" class="input" form="frm-config" value="{{ old('mail_from_name', $settings['mail_from_name']) }}" placeholder="DeliveryOS">
        </div>
        <div class="field">
          <label>E-mail</label>
          <input type="email" name="mail_from_address" class="input" form="frm-config" value="{{ old('mail_from_address', $settings['mail_from_address']) }}" placeholder="no-reply@seudominio.com">
        </div>
      </div>
    </div>
  </div>

  {{-- Servidor SMTP --}}
  <div class="card" style="grid-column: 1 / -1;">
    <div class="card-h"><h3>📡 Servidor SMTP</h3><span class="card-sub">Credenciais do servidor de envio</span></div>
    <div class="card-b">
      <div class="row-2">
        <div class="field">
          <label>Host</label>
          <input type="text" name="mail_host" class="input" form="frm-config" value="{{ old('mail_host', $settings['mail_host']) }}" placeholder="smtp.gmail.com">
          <div class="hint">Ex: smtp.gmail.com, smtp.zoho.com, smtp.hostinger.com</div>
        </div>
        <div class="field">
          <label>Porta</label>
          <input type="number" name="mail_port" class="input" form="frm-config" value="{{ old('mail_port', $settings['mail_port']) }}" placeholder="587">
          <div class="hint">TLS: 587 · SSL: 465</div>
        </div>
      </div>
      <div class="row-2">
        <div class="field">
          <label>Criptografia</label>
          <select name="mail_encryption" class="input" form="frm-config">
            @foreach(['tls' => 'TLS (porta 587)', 'ssl' => 'SSL (porta 465)', 'none' => 'Nenhuma'] as $v => $l)
              <option value="{{ $v }}" @selected($settings['mail_encryption'] === $v)>{{ $l }}</option>
            @endforeach
          </select>
        </div>
        <div class="field">
          <label>Usuário</label>
          <input type="text" name="mail_username" class="input" form="frm-config" value="{{ old('mail_username', $settings['mail_username']) }}" placeholder="seu-email@gmail.com" autocomplete="off">
        </div>
      </div>
      <div class="field">
        <label>Senha (App Password)</label>
        <input type="password" name="mail_password" class="input" form="frm-config"
               placeholder="{{ $settings['mail_password'] ? '••••••• (configurado — deixe vazio para manter)' : 'Sua senha ou app password' }}"
               autocomplete="new-password">
        <div class="hint">No Gmail, use uma <strong>Senha de app</strong> (não sua senha real). Ative 2FA e crie em myaccount.google.com/apppasswords</div>
      </div>

      <div style="display: flex; gap: 10px; margin-top: 20px;">
        <button type="submit" form="frm-config" class="btn btn-primary">💾 Salvar configurações</button>
      </div>
    </div>
  </div>

  {{-- Enviar teste --}}
  <div class="card" style="grid-column: 1 / -1;">
    <div class="card-h"><h3>🧪 Testar envio</h3><span class="card-sub">Envie um e-mail de teste para validar a configuração</span></div>
    <div class="card-b">
      <form method="POST" action="{{ route('superadmin.emails.config.test') }}" style="display: flex; gap: 10px; align-items: end;">
        @csrf
        <div class="field" style="flex: 1; margin: 0;">
          <label>Enviar para</label>
          <input type="email" name="to" class="input" placeholder="seu-email@exemplo.com" required>
        </div>
        <button type="submit" class="btn btn-secondary">📨 Enviar teste</button>
      </form>
      <p style="margin-top: 12px; font-size: 12px; color: var(--t3);">
        Salve as configurações antes de testar. Se o e-mail não chegar, verifique a caixa de spam.
      </p>
    </div>
  </div>

  {{-- Guia rápido --}}
  <div class="card" style="grid-column: 1 / -1;">
    <div class="card-h"><h3>📚 Guia rápido (Gmail)</h3></div>
    <div class="card-b">
      <div class="guide">
        <ol style="padding-left: 20px; line-height: 1.8;">
          <li>Ative a verificação em 2 etapas em <code>myaccount.google.com/security</code></li>
          <li>Acesse <code>myaccount.google.com/apppasswords</code> e crie uma senha de app</li>
          <li>Use como <strong>usuário</strong> seu e-mail <code>@gmail.com</code></li>
          <li>Use como <strong>senha</strong> a senha de app de 16 caracteres gerada</li>
          <li>Host: <code>smtp.gmail.com</code> · Porta: <code>587</code> · TLS</li>
        </ol>
      </div>
    </div>
  </div>

</div>

@endsection
