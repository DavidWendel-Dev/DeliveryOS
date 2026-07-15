@extends('superadmin.layout')

@section('title', 'Editar template')
@section('page-title', 'Editar template: ' . $tpl->name)
@section('page-sub', 'Chave: ' . $tpl->key)

@push('head')
<style>
  .edit-grid { display: grid; grid-template-columns: 1fr 400px; gap: 16px; }
  @media (max-width: 1100px) { .edit-grid { grid-template-columns: 1fr; } }
  .var-list { display: flex; flex-wrap: wrap; gap: 6px; }
  .var-chip { font-family: ui-monospace, monospace; font-size: 11px; background: var(--card2); border: 1px solid var(--border); color: var(--t2); padding: 3px 8px; border-radius: 999px; cursor: pointer; }
  .var-chip:hover { background: var(--orange); color: #fff; }
  #body-textarea { min-height: 400px; font-family: ui-monospace, monospace; font-size: 12px; }
  #preview-frame { width: 100%; height: 500px; border: 1px solid var(--border); border-radius: 8px; background: #fff; }
</style>
@endpush

@section('content')

@if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
@if($errors->any()) <div class="alert alert-error">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div> @endif

<div style="margin-bottom: 12px;">
  <a href="{{ route('superadmin.emails.templates') }}" style="color: var(--t3); font-size: 13px; text-decoration: none;">← Voltar aos templates</a>
</div>

<form method="POST" action="{{ route('superadmin.emails.templates.update', $tpl->key) }}">
@csrf

<div class="edit-grid">

  <div style="display: flex; flex-direction: column; gap: 12px;">

    <div class="card">
      <div class="card-h"><h3>📝 Conteúdo</h3></div>
      <div class="card-b">
        <div class="field" style="margin-bottom: 12px;">
          <label>Nome interno</label>
          <input type="text" name="name" class="input" value="{{ old('name', $tpl->name) }}" required>
        </div>

        <div class="field" style="margin-bottom: 12px;">
          <label>Assunto do e-mail</label>
          <input type="text" name="subject" id="subject-input" class="input" value="{{ old('subject', $tpl->subject) }}" required>
        </div>

        <div class="field" style="margin-bottom: 12px;">
          <label>Corpo HTML</label>
          <textarea name="body_html" id="body-textarea" class="input" required>{{ old('body_html', $tpl->body_html) }}</textarea>
        </div>

        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; margin-top: 12px;">
          <input type="checkbox" name="is_active" value="1" @checked($tpl->is_active)>
          <span>Template ativo (envios habilitados)</span>
        </label>

        <div style="display: flex; gap: 10px; margin-top: 20px;">
          <button type="submit" class="btn btn-primary">💾 Salvar template</button>
          <button type="button" class="btn btn-secondary" onclick="refreshPreview()">👁️ Atualizar preview</button>
        </div>
      </div>
    </div>

  </div>

  <div style="display: flex; flex-direction: column; gap: 12px;">

    <div class="card">
      <div class="card-h"><h3>🏷️ Variáveis disponíveis</h3><span class="card-sub">Clique para copiar</span></div>
      <div class="card-b">
        <div class="var-list">
          @foreach($variables as $var)
            <span class="var-chip" onclick="copyVar('{{ $var }}')">&#123;&#123;{{ $var }}&#125;&#125;</span>
          @endforeach
        </div>
        <p style="font-size: 11px; color: var(--t3); margin-top: 10px;">Cole a variável no assunto ou corpo. Ela será substituída pelo valor real no momento do envio.</p>
      </div>
    </div>

    <div class="card">
      <div class="card-h"><h3>👁️ Preview</h3></div>
      <div class="card-b">
        <iframe id="preview-frame"></iframe>
      </div>
    </div>

  </div>

</div>

</form>

<script>
function copyVar(v) {
  const chunk = '{{ '{{' }}' + v + '{{ '}}' }}';
  navigator.clipboard.writeText(chunk);
  const el = event.target;
  const old = el.textContent;
  el.textContent = '✓ copiado';
  setTimeout(() => el.textContent = old, 1000);
}
function refreshPreview() {
  const html = document.getElementById('body-textarea').value;
  const iframe = document.getElementById('preview-frame');
  const doc = iframe.contentDocument;
  doc.open();
  doc.write('<style>body{margin:0;padding:20px;background:#F3F4F6;font-family:Arial,sans-serif;}</style>' + html);
  doc.close();
}
document.addEventListener('DOMContentLoaded', refreshPreview);
document.getElementById('body-textarea').addEventListener('input', () => {
  clearTimeout(window._pv);
  window._pv = setTimeout(refreshPreview, 400);
});
</script>

@endsection
