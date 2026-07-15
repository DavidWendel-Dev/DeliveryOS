@extends('superadmin.layout')

@section('title', 'Logs de e-mail')
@section('page-title', 'Log de e-mails enviados')
@section('page-sub', 'Histórico completo de envios da plataforma')

@push('head')
<style>
  .kpi-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 16px; }
  @media (max-width: 900px) { .kpi-grid { grid-template-columns: repeat(2, 1fr); } }
  .filters { display: flex; gap: 10px; align-items: end; flex-wrap: wrap; margin-bottom: 12px; }
  .filters .field { margin: 0; }
  .status-badge { font-size: 11px; padding: 3px 8px; border-radius: 999px; font-weight: 600; }
  .status-badge.sent { background: rgba(5,150,105,.12); color: #059669; }
  .status-badge.failed { background: rgba(220,38,38,.12); color: #DC2626; }
  .status-badge.pending { background: rgba(180,83,9,.12); color: #B45309; }
  .err-text { font-size: 11px; color: #DC2626; max-width: 260px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .tpl-tag { font-family: ui-monospace, monospace; font-size: 11px; color: var(--t3); }
  table.tbl { width: 100%; border-collapse: collapse; }
  table.tbl th { text-align: left; font-size: 11px; text-transform: uppercase; color: var(--t3); padding: 10px 12px; border-bottom: 1px solid var(--border); background: var(--card2); }
  table.tbl td { padding: 10px 12px; border-bottom: 1px solid var(--border); font-size: 13px; }
</style>
@endpush

@section('content')

@if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
@if(session('error')) <div class="alert alert-error">{{ session('error') }}</div> @endif

<div class="kpi-grid">
  <div class="kpi"><div class="kpi-val">{{ number_format($stats['total']) }}</div><div class="kpi-label">Total</div></div>
  <div class="kpi"><div class="kpi-val" style="color:#059669;">{{ number_format($stats['sent']) }}</div><div class="kpi-label">Enviados</div></div>
  <div class="kpi"><div class="kpi-val" style="color:#DC2626;">{{ number_format($stats['failed']) }}</div><div class="kpi-label">Falhas</div></div>
  <div class="kpi"><div class="kpi-val">{{ number_format($stats['today']) }}</div><div class="kpi-label">Hoje</div></div>
</div>

<form method="GET" class="filters">
  <div class="field">
    <label style="font-size:11px;">Status</label>
    <select name="status" class="input">
      <option value="">Todos</option>
      <option value="sent" @selected(request('status')==='sent')>Enviados</option>
      <option value="failed" @selected(request('status')==='failed')>Falhas</option>
      <option value="pending" @selected(request('status')==='pending')>Pendentes</option>
    </select>
  </div>
  <div class="field">
    <label style="font-size:11px;">Template</label>
    <input type="text" name="template" class="input" value="{{ request('template') }}" placeholder="ex: welcome">
  </div>
  <div class="field" style="flex:1;">
    <label style="font-size:11px;">E-mail</label>
    <input type="text" name="email" class="input" value="{{ request('email') }}" placeholder="parcial ou completo">
  </div>
  <button type="submit" class="btn btn-primary">Filtrar</button>
  <a href="{{ route('superadmin.emails.logs') }}" class="btn btn-secondary">Limpar</a>
</form>

<div class="card">
  <div class="card-b" style="padding: 0;">
    <table class="tbl">
      <thead>
        <tr>
          <th>Enviado em</th>
          <th>Destinatário</th>
          <th>Template</th>
          <th>Assunto</th>
          <th>Status</th>
          <th>Erro / Ação</th>
        </tr>
      </thead>
      <tbody>
        @forelse($logs as $l)
          <tr>
            <td style="white-space: nowrap;">{{ \Carbon\Carbon::parse($l->created_at)->format('d/m H:i') }}</td>
            <td>
              <div style="font-weight:600;">{{ $l->to_email }}</div>
              @if($l->to_name)<div style="font-size:11px;color:var(--t3);">{{ $l->to_name }}</div>@endif
            </td>
            <td><span class="tpl-tag">{{ $l->template_key ?? '—' }}</span></td>
            <td style="max-width:280px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $l->subject }}</td>
            <td><span class="status-badge {{ $l->status }}">{{ strtoupper($l->status) }}</span></td>
            <td>
              @if($l->status === 'failed')
                <div style="display:flex;align-items:center;gap:8px;">
                  <span class="err-text" title="{{ $l->error }}">{{ $l->error }}</span>
                  <form method="POST" action="{{ route('superadmin.emails.logs.resend', $l->id) }}" style="margin:0;">
                    @csrf
                    <button type="submit" class="btn btn-secondary" style="padding: 4px 10px; font-size: 11px;">↻ Reenviar</button>
                  </form>
                </div>
              @elseif($l->status === 'sent')
                <span style="color:var(--t3);font-size:11px;">{{ $l->sent_at ? \Carbon\Carbon::parse($l->sent_at)->format('d/m H:i:s') : '—' }}</span>
              @else
                <span style="color:var(--t3);font-size:11px;">—</span>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="6" style="text-align:center;padding:40px;color:var(--t3);">Nenhum e-mail enviado ainda.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<div style="margin-top:12px;">{{ $logs->links() }}</div>

@endsection
