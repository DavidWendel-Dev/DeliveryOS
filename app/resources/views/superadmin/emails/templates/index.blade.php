@extends('superadmin.layout')

@section('title', 'Templates de E-mail')
@section('page-title', 'Templates de E-mail')
@section('page-sub', 'Edite os textos e assuntos dos e-mails automáticos')

@push('head')
<style>
  .tpl-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 14px; }
  .tpl-card { background: var(--card); border: 1px solid var(--border); border-radius: 12px; padding: 16px; display: flex; flex-direction: column; gap: 8px; }
  .tpl-key { font-family: ui-monospace, monospace; font-size: 11px; color: var(--t3); background: var(--card2); padding: 2px 6px; border-radius: 4px; display: inline-block; }
  .tpl-name { font-size: 15px; font-weight: 700; color: var(--t1); margin-top: 4px; }
  .tpl-desc { font-size: 12px; color: var(--t3); flex: 1; }
  .tpl-status { font-size: 11px; padding: 2px 8px; border-radius: 999px; font-weight: 600; }
  .tpl-status.on { background: rgba(5,150,105,.12); color: #059669; }
  .tpl-status.off { background: rgba(107,114,128,.12); color: #6B7280; }
  .tpl-actions { display: flex; gap: 6px; margin-top: 8px; }
  .tpl-actions a, .tpl-actions button { flex: 1; text-align: center; padding: 6px 8px; font-size: 12px; border-radius: 8px; font-weight: 600; text-decoration: none; border: 0; cursor: pointer; }
  .tpl-actions .edit { background: var(--orange); color: #fff; }
  .tpl-actions .test { background: var(--card2); color: var(--t2); border: 1px solid var(--border); }
</style>
@endpush

@section('content')

@if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
@if(session('error')) <div class="alert alert-error">{{ session('error') }}</div> @endif

<div class="tpl-grid">
  @foreach($templates as $tpl)
    <div class="tpl-card">
      <div style="display: flex; justify-content: space-between; align-items: start;">
        <span class="tpl-key">{{ $tpl->key }}</span>
        <span class="tpl-status {{ $tpl->is_active ? 'on' : 'off' }}">{{ $tpl->is_active ? '● Ativo' : '○ Inativo' }}</span>
      </div>
      <div class="tpl-name">{{ $tpl->name }}</div>
      <div class="tpl-desc">{{ $tpl->description }}</div>
      <div style="font-size: 11px; color: var(--t3); margin-top: 6px;"><strong>Assunto:</strong> {{ $tpl->subject }}</div>
      <div class="tpl-actions">
        <a href="{{ route('superadmin.emails.templates.edit', $tpl->key) }}" class="edit">✏️ Editar</a>
        <button type="button" class="test" onclick="testTpl('{{ $tpl->key }}')">📨 Testar</button>
      </div>
    </div>
  @endforeach
</div>

<div id="test-modal" style="display:none; position: fixed; inset: 0; background: rgba(0,0,0,.5); z-index: 300; align-items: center; justify-content: center;">
  <div style="background: var(--card); border-radius: 12px; padding: 24px; max-width: 400px; width: 90%;">
    <h3 style="margin: 0 0 12px;">Testar template</h3>
    <p style="color: var(--t3); font-size: 13px; margin-bottom: 16px;">Enviar amostra de <strong id="test-key"></strong> com dados fictícios.</p>
    <form id="test-form" method="POST">
      @csrf
      <div style="margin-bottom: 12px;">
        <label style="font-size: 13px; font-weight: 600;">Enviar para:</label>
        <input type="email" name="to" class="input" placeholder="voce@exemplo.com" required style="margin-top: 4px;">
      </div>
      <div style="display: flex; gap: 8px; justify-content: flex-end;">
        <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancelar</button>
        <button type="submit" class="btn btn-primary">Enviar</button>
      </div>
    </form>
  </div>
</div>

<script>
function testTpl(key) {
  document.getElementById('test-key').textContent = key;
  document.getElementById('test-form').action = '{{ url('superadmin/emails/templates') }}/' + key + '/test';
  document.getElementById('test-modal').style.display = 'flex';
}
function closeModal() {
  document.getElementById('test-modal').style.display = 'none';
}
</script>

@endsection
