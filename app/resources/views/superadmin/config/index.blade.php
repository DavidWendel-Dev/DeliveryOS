@extends('superadmin.layout')

@section('title', 'Configurações')
@section('page-title', 'Configurações')
@section('page-sub', 'Segurança da sua conta de super admin')

@push('head')
<style>
  .cfg-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
  }
  @media (max-width: 900px) { .cfg-grid { grid-template-columns: 1fr; } }

  .field { margin-bottom: 14px; }
  .field .hint { font-size: 11px; color: var(--t3); margin-top: 4px; }

  .recovery-flash {
    background: var(--orange-d);
    border: 2px solid var(--orange);
    border-radius: 12px;
    padding: 16px;
    margin-bottom: 20px;
  }
  .recovery-flash h4 {
    font-family: var(--font-display);
    font-size: 15px;
    color: var(--orange);
    margin-bottom: 6px;
  }
  .recovery-flash p { font-size: 12px; color: var(--t2); margin-bottom: 10px; }
  .recovery-list {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 6px;
    font-family: 'SFMono-Regular', ui-monospace, monospace;
    font-size: 13px;
  }
  .recovery-list span {
    background: var(--card);
    border: 1px solid var(--border);
    padding: 8px 10px;
    border-radius: 8px;
    color: var(--t1);
    letter-spacing: .04em;
    text-align: center;
  }
  @media (max-width: 540px) {
    .recovery-list { grid-template-columns: 1fr; }
  }

  .status-line {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px dashed var(--border);
    font-size: 13px;
  }
  .status-line:last-child { border-bottom: 0; }
  .status-line .l { color: var(--t3); }
  .status-line .v { color: var(--t1); font-weight: 600; }
</style>
@endpush

@section('content')

@if($errors->any())
  <div class="alert alert-error">
    @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
  </div>
@endif

@if(session('recovery_codes'))
  <div class="recovery-flash">
    <h4>🔐 Novos códigos de recuperação</h4>
    <p><strong>Guarde esses códigos em um lugar seguro!</strong> Eles não serão exibidos novamente. Cada código só pode ser usado uma única vez para acessar sua conta se você perder o autenticador.</p>
    <div class="recovery-list">
      @foreach(session('recovery_codes') as $code)
        <span>{{ $code }}</span>
      @endforeach
    </div>
  </div>
@endif

<div class="cfg-grid">
  {{-- Conta --}}
  <div class="card">
    <div class="card-h"><h3>👤 Sua conta</h3></div>
    <div class="card-b">
      <div class="status-line">
        <span class="l">Nome</span>
        <span class="v">{{ $user->name }}</span>
      </div>
      <div class="status-line">
        <span class="l">E-mail</span>
        <span class="v">{{ $user->email }}</span>
      </div>
      <div class="status-line">
        <span class="l">Papel</span>
        <span class="v"><span class="pill pill-purple">Super Admin</span></span>
      </div>
      <div class="status-line">
        <span class="l">2FA</span>
        <span class="v">
          @if($user->two_factor_confirmed_at)
            <span class="pill pill-green">● Ativado</span>
          @else
            <span class="pill pill-red">■ Não configurado</span>
          @endif
        </span>
      </div>
      <div class="status-line">
        <span class="l">Último login</span>
        <span class="v">
          {{ $user->last_login_at ? \Carbon\Carbon::parse($user->last_login_at)->format('d/m/Y H:i') : '—' }}
        </span>
      </div>
      <div class="status-line">
        <span class="l">IP último login</span>
        <span class="v mono" style="font-size:12px;">{{ $user->last_login_ip ?? '—' }}</span>
      </div>
    </div>
  </div>

  {{-- Alterar senha --}}
  <div class="card">
    <div class="card-h"><h3>🔑 Alterar senha</h3></div>
    <div class="card-b">
      <form method="POST" action="{{ route('superadmin.config.password') }}">
        @csrf
        <div class="field">
          <label>Senha atual</label>
          <input type="password" name="current_password" class="input" autocomplete="current-password" required>
        </div>
        <div class="field">
          <label>Nova senha</label>
          <input type="password" name="new_password" class="input" autocomplete="new-password" required>
          <div class="hint">Mínimo 8 caracteres.</div>
        </div>
        <div class="field">
          <label>Confirmar nova senha</label>
          <input type="password" name="new_password_confirmation" class="input" autocomplete="new-password" required>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">Atualizar senha</button>
      </form>
    </div>
  </div>
</div>

{{-- Recovery codes --}}
<div class="card mt-2">
  <div class="card-h">
    <h3>🆘 Códigos de recuperação</h3>
    <span class="card-sub">Para o caso de perder o autenticador</span>
  </div>
  <div class="card-b">
    <p class="muted mb-2" style="font-size:13px;">
      Você tem <strong style="color:var(--t1);">{{ $recoveryCodes ? count($recoveryCodes) : 0 }}</strong> código(s) de recuperação disponível(is).
      Regenerar irá invalidar os códigos antigos e gerar 8 novos.
    </p>
    <form method="POST" action="{{ route('superadmin.config.recovery-codes') }}" onsubmit="return confirm('Regenerar códigos de recuperação? Os antigos serão invalidados.');">
      @csrf
      <button type="submit" class="btn btn-ghost">🔄 Regenerar códigos</button>
    </form>
  </div>
</div>

{{-- Voltar --}}
<div class="mt-2">
  <a href="{{ route('superadmin.dashboard') }}" class="btn btn-ghost">← Voltar ao dashboard</a>
</div>

@endsection
