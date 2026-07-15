@extends('superadmin.layout')

@section('title', 'Tickets de suporte')
@section('page-title', 'Central de tickets')
@section('page-sub', 'Suporte aos restaurantes da plataforma')

@push('head')
<style>
  .kpi-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 16px; }
  @media (max-width: 900px) { .kpi-grid { grid-template-columns: repeat(2, 1fr); } }
  .filters { display: flex; gap: 10px; align-items: end; flex-wrap: wrap; margin-bottom: 12px; }
  .filters .field { margin: 0; }
  table.tbl { width: 100%; border-collapse: collapse; }
  table.tbl th { text-align: left; font-size: 11px; text-transform: uppercase; color: var(--t3); padding: 10px 12px; border-bottom: 1px solid var(--border); background: var(--card2); }
  table.tbl td { padding: 10px 12px; border-bottom: 1px solid var(--border); font-size: 13px; }
  table.tbl tr:hover td { background: var(--card2); cursor: pointer; }
  .pill { font-size: 11px; padding: 2px 8px; border-radius: 999px; font-weight: 600; white-space: nowrap; }
  .pill.open { background: rgba(37,99,235,.12); color: #2563EB; }
  .pill.in_progress { background: rgba(180,83,9,.12); color: #B45309; }
  .pill.waiting_customer { background: rgba(220,38,38,.12); color: #DC2626; }
  .pill.resolved { background: rgba(5,150,105,.12); color: #059669; }
  .pill.closed { background: rgba(100,116,139,.12); color: #64748B; }
  .pill.p-baixa { background: rgba(5,150,105,.12); color: #059669; }
  .pill.p-normal { background: rgba(37,99,235,.12); color: #2563EB; }
  .pill.p-alta { background: rgba(180,83,9,.12); color: #B45309; }
  .pill.p-urgente { background: rgba(220,38,38,.18); color: #DC2626; }
  .unread-dot { display: inline-block; width: 8px; height: 8px; background: #DC2626; border-radius: 50%; margin-right: 6px; }
</style>
@endpush

@section('content')

@if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif

<div class="kpi-grid">
  <div class="kpi"><div class="kpi-val" style="color:#2563EB;">{{ $stats['open'] }}</div><div class="kpi-label">Abertos</div></div>
  <div class="kpi"><div class="kpi-val" style="color:#DC2626;">{{ $stats['awaiting'] }}</div><div class="kpi-label">Aguardando resposta</div></div>
  <div class="kpi"><div class="kpi-val" style="color:#059669;">{{ $stats['resolved_today'] }}</div><div class="kpi-label">Resolvidos hoje</div></div>
  <div class="kpi"><div class="kpi-val" style="color:#DC2626;">{{ $stats['urgent'] }}</div><div class="kpi-label">Urgentes</div></div>
</div>

<form method="GET" class="filters">
  <div class="field">
    <label style="font-size:11px;">Status</label>
    <select name="status" class="input">
      <option value="">Ativos</option>
      @foreach($statuses as $k => $l)
        <option value="{{ $k }}" @selected(request('status')===$k)>{{ $l }}</option>
      @endforeach
    </select>
  </div>
  <div class="field">
    <label style="font-size:11px;">Categoria</label>
    <select name="category" class="input">
      <option value="">Todas</option>
      @foreach($categories as $k => $l)
        <option value="{{ $k }}" @selected(request('category')===$k)>{{ $l }}</option>
      @endforeach
    </select>
  </div>
  <div class="field">
    <label style="font-size:11px;">Prioridade</label>
    <select name="priority" class="input">
      <option value="">Todas</option>
      @foreach($priorities as $k => $l)
        <option value="{{ $k }}" @selected(request('priority')===$k)>{{ $l }}</option>
      @endforeach
    </select>
  </div>
  <div class="field">
    <label style="font-size:11px;">Restaurante</label>
    <input type="text" name="restaurant" class="input" value="{{ request('restaurant') }}" placeholder="slug">
  </div>
  <div class="field" style="flex:1;">
    <label style="font-size:11px;">Buscar assunto</label>
    <input type="text" name="search" class="input" value="{{ request('search') }}">
  </div>
  <button type="submit" class="btn btn-primary">Filtrar</button>
  <a href="{{ route('superadmin.tickets.index') }}" class="btn btn-secondary">Limpar</a>
</form>

<div class="card">
  <div class="card-b" style="padding:0;">
    <table class="tbl">
      <thead>
        <tr>
          <th>#</th>
          <th>Assunto</th>
          <th>Restaurante</th>
          <th>Categoria</th>
          <th>Prioridade</th>
          <th>Status</th>
          <th>Última resposta</th>
        </tr>
      </thead>
      <tbody>
        @forelse($tickets as $t)
          <tr onclick="location.href='{{ route('superadmin.tickets.show', $t->id) }}'">
            <td style="color:var(--t3);">#{{ $t->id }}</td>
            <td>
              <div style="font-weight:{{ $t->unread_by_admin > 0 ? '700' : '600' }};">
                @if($t->unread_by_admin > 0) <span class="unread-dot"></span> @endif
                {{ $t->subject }}
              </div>
              <div style="font-size:11px;color:var(--t3);">por {{ $t->opened_by_name }}</div>
            </td>
            <td><span style="font-family:ui-monospace,monospace;font-size:11px;">{{ $t->restaurant_slug }}</span></td>
            <td>{{ $categories[$t->category] ?? $t->category }}</td>
            <td><span class="pill p-{{ $t->priority }}">{{ $priorities[$t->priority] ?? $t->priority }}</span></td>
            <td><span class="pill {{ $t->status }}">{{ $statuses[$t->status] ?? $t->status }}</span></td>
            <td style="white-space:nowrap;color:var(--t3);font-size:12px;">
              {{ $t->last_reply_at ? \Carbon\Carbon::parse($t->last_reply_at)->diffForHumans() : '—' }}
              <div style="font-size:10px;">{{ $t->last_reply_from === 'customer' ? '👤 cliente' : '🛠️ suporte' }}</div>
            </td>
          </tr>
        @empty
          <tr><td colspan="7" style="text-align:center;padding:40px;color:var(--t3);">Nenhum ticket encontrado.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<div style="margin-top:12px;">{{ $tickets->links() }}</div>

@endsection
