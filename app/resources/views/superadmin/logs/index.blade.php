@extends('superadmin.layout')

@section('title', 'Auditoria')
@section('page-title', 'Log de auditoria')
@section('page-sub', 'Todas as ações dos super admins')

@push('head')
<style>
  .filter-bar {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 16px;
  }
  .filter-bar form { display: flex; gap: 10px; flex-wrap: wrap; flex: 1; }
  .filter-bar select { flex: 1; min-width: 180px; }

  .log-card-list { display: none; }
  .log-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 14px;
    margin-bottom: 10px;
    box-shadow: var(--shadow-sm);
  }
  .log-card-head { display:flex; align-items:center; justify-content:space-between; margin-bottom: 8px; gap:8px; flex-wrap:wrap; }
  .log-card-body { font-size: 13px; color: var(--t2); }
  .log-card-body div { margin-bottom: 4px; }
  .log-card-body strong { color: var(--t1); font-weight: 600; }

  .action-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 700;
    font-family: 'SFMono-Regular', ui-monospace, monospace;
  }

  @media (max-width: 900px) {
    .tbl-wrap { display: none; }
    .log-card-list { display: block; }
  }
</style>
@endpush

@php
  $actionMap = [
    'login_success'              => ['pill-green',  '✔ login'],
    'login_failed'               => ['pill-red',    '✕ login'],
    '2fa_setup'                  => ['pill-blue',   '🔐 2fa setup'],
    '2fa_verified'               => ['pill-green',  '🔐 2fa ok'],
    '2fa_failed'                 => ['pill-red',    '🔐 2fa fail'],
    'logout'                     => ['pill-neutral','↩ logout'],
    'restaurant_paused'          => ['pill-yellow', '⏸ pausar'],
    'restaurant_activated'       => ['pill-green',  '▶ ativar'],
    'impersonate_start'          => ['pill-purple', '👁 impersonate'],
    'impersonate_end'            => ['pill-neutral','⇦ voltar'],
    'reset_password'             => ['pill-orange', '🔑 reset senha'],
    'password_changed'           => ['pill-blue',   '🔑 senha alterada'],
    'recovery_codes_regenerated' => ['pill-blue',   '🔄 recovery codes'],
  ];
@endphp

@section('content')
<div class="filter-bar">
  <form method="GET" action="{{ route('superadmin.logs.index') }}">
    <select name="action" onchange="this.form.submit()">
      <option value="all" @selected($action === 'all')>Todas as ações</option>
      @foreach($actions as $a)
        <option value="{{ $a }}" @selected($action === $a)>{{ $a }}</option>
      @endforeach
    </select>
    <select name="admin_id" onchange="this.form.submit()">
      <option value="all" @selected($adminId === 'all')>Todos os admins</option>
      @foreach($admins as $a)
        <option value="{{ $a->id }}" @selected((string)$adminId === (string)$a->id)>{{ $a->name }}</option>
      @endforeach
    </select>
    @if($action !== 'all' || $adminId !== 'all')
      <a href="{{ route('superadmin.logs.index') }}" class="btn btn-ghost">Limpar</a>
    @endif
  </form>
</div>

<div class="mb-2 muted" style="font-size:12px;">
  {{ $logs->total() }} {{ $logs->total() === 1 ? 'registro' : 'registros' }} encontrados
</div>

{{-- Tabela desktop --}}
<div class="tbl-wrap">
  <table>
    <thead>
      <tr>
        <th>Quando</th>
        <th>Admin</th>
        <th>Ação</th>
        <th>Alvo</th>
        <th>IP</th>
      </tr>
    </thead>
    <tbody>
      @forelse($logs as $log)
        @php $am = $actionMap[$log->action] ?? ['pill-neutral', $log->action]; @endphp
        <tr>
          <td class="muted" style="font-size:12px; white-space:nowrap;">
            {{ \Carbon\Carbon::parse($log->created_at)->format('d/m/Y H:i:s') }}
            <div style="color:var(--t3); font-size:11px;">{{ \Carbon\Carbon::parse($log->created_at)->diffForHumans() }}</div>
          </td>
          <td>
            <div style="font-weight:600;">{{ $log->admin_name ?? '—' }}</div>
            <div class="muted" style="font-size:11px;">{{ $log->admin_email ?? '' }}</div>
          </td>
          <td><span class="pill {{ $am[0] }}">{{ $am[1] }}</span></td>
          <td class="mono" style="font-size:12px;">
            @if($log->target_type)
              <span class="muted">{{ $log->target_type }}:</span> {{ $log->target_id }}
            @else
              <span class="muted">—</span>
            @endif
          </td>
          <td class="mono" style="font-size:12px;">{{ $log->ip ?? '—' }}</td>
        </tr>
      @empty
        <tr><td colspan="5" style="text-align:center; padding:32px; color:var(--t3);">Nenhum log encontrado.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>

{{-- Cards mobile --}}
<div class="log-card-list">
  @forelse($logs as $log)
    @php $am = $actionMap[$log->action] ?? ['pill-neutral', $log->action]; @endphp
    <div class="log-card">
      <div class="log-card-head">
        <span class="pill {{ $am[0] }}">{{ $am[1] }}</span>
        <span class="muted" style="font-size:11px;">{{ \Carbon\Carbon::parse($log->created_at)->diffForHumans() }}</span>
      </div>
      <div class="log-card-body">
        <div><strong>{{ $log->admin_name ?? '—' }}</strong> <span class="muted">({{ $log->admin_email ?? '' }})</span></div>
        @if($log->target_type)
          <div class="mono" style="font-size:12px;"><span class="muted">alvo:</span> {{ $log->target_type }}:{{ $log->target_id }}</div>
        @endif
        <div class="mono" style="font-size:11px; color:var(--t3);">
          {{ \Carbon\Carbon::parse($log->created_at)->format('d/m/Y H:i:s') }} · IP {{ $log->ip ?? '—' }}
        </div>
      </div>
    </div>
  @empty
    <div class="card"><div class="card-b" style="text-align:center; color:var(--t3);">Nenhum log encontrado.</div></div>
  @endforelse
</div>

{{ $logs->links() }}
@endsection
