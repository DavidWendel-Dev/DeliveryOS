@extends('superadmin.layout')
@section('title', 'Dashboard')
@section('page-title', 'Visão geral')
@section('page-sub', 'Métricas consolidadas de toda a plataforma')

@section('content')
@php
  $money = fn ($v) => 'R$ '.number_format($v, 2, ',', '.');
  $recoveryCodesFlash = session('superadmin_recovery_codes_flash');
@endphp

@if ($recoveryCodesFlash)
  <div class="card mb-3" style="border-color: var(--orange); background: var(--orange-d);">
    <div class="card-h">
      <div>
        <h3 style="color: var(--orange);">🔑 Seus códigos de recuperação</h3>
        <div class="card-sub">Guarde estes códigos em local seguro. Cada um só pode ser usado uma vez.</div>
      </div>
    </div>
    <div class="card-b">
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:8px;font-family:'SFMono-Regular',monospace;font-size:13px;">
        @foreach ($recoveryCodesFlash as $code)
          <code style="background:var(--card);padding:6px 10px;border-radius:6px;text-align:center;">{{ $code }}</code>
        @endforeach
      </div>
    </div>
  </div>
  @php session()->forget('superadmin_recovery_codes_flash'); @endphp
@endif

<div class="kpi-grid">
  <div class="kpi">
    <div class="kpi-top"><div class="kpi-icon" style="background:var(--orange-d);color:var(--orange);">💰</div></div>
    <div class="kpi-val">{{ $money($revenueMonth) }}</div>
    <div class="kpi-label">GMV do mês</div>
  </div>
  <div class="kpi">
    <div class="kpi-top"><div class="kpi-icon" style="background:var(--green-d);color:var(--green);">📅</div></div>
    <div class="kpi-val">{{ $money($revenueToday) }}</div>
    <div class="kpi-label">GMV hoje</div>
  </div>
  <div class="kpi">
    <div class="kpi-top"><div class="kpi-icon" style="background:var(--blue-d);color:var(--blue);">🧾</div></div>
    <div class="kpi-val">{{ number_format($ordersMonth, 0, ',', '.') }}</div>
    <div class="kpi-label">Pedidos no mês</div>
  </div>
  <div class="kpi">
    <div class="kpi-top"><div class="kpi-icon" style="background:var(--purple-d);color:var(--purple);">🍔</div></div>
    <div class="kpi-val">{{ $restaurantsActive }}/{{ $restaurantsTotal }}</div>
    <div class="kpi-label">Restaurantes ativos</div>
  </div>
</div>

<div class="kpi-grid">
  <div class="kpi">
    <div class="kpi-top"><div class="kpi-icon" style="background:var(--card2);">🧑‍🍳</div></div>
    <div class="kpi-val">{{ $totalUsers }}</div>
    <div class="kpi-label">Usuários totais</div>
  </div>
  <div class="kpi">
    <div class="kpi-top"><div class="kpi-icon" style="background:var(--card2);">👥</div></div>
    <div class="kpi-val">{{ $totalCustomers }}</div>
    <div class="kpi-label">Clientes cadastrados</div>
  </div>
  <div class="kpi">
    <div class="kpi-top"><div class="kpi-icon" style="background:var(--card2);">✨</div></div>
    <div class="kpi-val">{{ $restaurantsNew7d }}</div>
    <div class="kpi-label">Novos restaurantes (7d)</div>
  </div>
  <div class="kpi">
    <div class="kpi-top"><div class="kpi-icon" style="background:var(--card2);">🎯</div></div>
    <div class="kpi-val">{{ $ordersToday }}</div>
    <div class="kpi-label">Pedidos hoje</div>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-h">
      <div>
        <h3>Pedidos por dia</h3>
        <div class="card-sub">Últimos 30 dias</div>
      </div>
    </div>
    <div class="card-b">
      <div style="display:flex;align-items:flex-end;gap:3px;height:180px;">
        @php $maxOrders = max($dailyOrders) ?: 1; @endphp
        @foreach ($dailyOrders as $i => $qty)
          @php $h = max(2, round(($qty / $maxOrders) * 100)); @endphp
          <div style="flex:1;background:linear-gradient(180deg, var(--orange) 0%, var(--orange-2) 100%);border-radius:4px 4px 0 0;height:{{ $h }}%;position:relative;min-height:2px;" title="{{ $dailyLabels[$i] }}: {{ $qty }} pedidos"></div>
        @endforeach
      </div>
      <div style="display:flex;justify-content:space-between;margin-top:6px;font-size:10px;color:var(--t3);">
        <span>{{ $dailyLabels[0] }}</span>
        <span>{{ $dailyLabels[14] ?? '' }}</span>
        <span>{{ end($dailyLabels) }}</span>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-h">
      <div>
        <h3>Top 5 restaurantes (mês)</h3>
        <div class="card-sub">Por faturamento</div>
      </div>
    </div>
    <div class="card-b">
      @forelse ($topRestaurants as $r)
        <div style="display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid var(--border);">
          <div style="width:32px;height:32px;border-radius:8px;background:var(--orange-d);color:var(--orange);display:flex;align-items:center;justify-content:center;font-weight:700;flex-shrink:0;">{{ $loop->iteration }}</div>
          <div style="flex:1;min-width:0;">
            <a href="{{ route('superadmin.restaurantes.show', $r->slug) }}" style="color:var(--t1);font-weight:600;font-size:13px;display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $r->name }}</a>
            <div class="muted" style="font-size:11px;">{{ $r->orders }} pedidos</div>
          </div>
          <div style="font-family:var(--font-display);font-weight:700;color:var(--t1);font-size:14px;">{{ $money($r->revenue) }}</div>
        </div>
      @empty
        <div class="muted" style="text-align:center;padding:20px;">Nenhum pedido no mês ainda.</div>
      @endforelse
    </div>
  </div>
</div>

<div class="grid-2 mt-2">
  <div class="card">
    <div class="card-h">
      <div><h3>Novos restaurantes</h3><div class="card-sub">Últimos cadastrados</div></div>
      <a href="{{ route('superadmin.restaurantes.index') }}" class="btn btn-ghost btn-sm">Ver todos</a>
    </div>
    <div class="card-b" style="padding:0;">
      <div class="tbl-wrap" style="border:0;">
        <table>
          <tbody>
            @forelse ($latestRestaurants as $r)
              <tr>
                <td>
                  <a href="{{ route('superadmin.restaurantes.show', $r->slug) }}" style="color:var(--t1);font-weight:600;">{{ $r->name }}</a>
                  <div class="muted mono">{{ $r->slug }}</div>
                </td>
                <td style="text-align:right;">
                  @if ($r->status === 'ativo')
                    <span class="pill pill-green">Ativo</span>
                  @else
                    <span class="pill pill-red">{{ $r->status }}</span>
                  @endif
                  <div class="muted" style="font-size:11px;margin-top:2px;">{{ \Illuminate\Support\Carbon::parse($r->created_at)->diffForHumans() }}</div>
                </td>
              </tr>
            @empty
              <tr><td class="muted" style="text-align:center;">Nenhum restaurante cadastrado.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-h">
      <div><h3>Atividade recente</h3><div class="card-sub">Ações do super admin</div></div>
      <a href="{{ route('superadmin.logs.index') }}" class="btn btn-ghost btn-sm">Ver tudo</a>
    </div>
    <div class="card-b" style="padding:0;">
      <div class="tbl-wrap" style="border:0;">
        <table>
          <tbody>
            @forelse ($recentActivity as $log)
              <tr>
                <td>
                  <div style="font-weight:600;color:var(--t1);font-size:12px;">{{ $log->action }}</div>
                  <div class="muted" style="font-size:11px;">{{ $log->admin_name }} · {{ $log->ip }}</div>
                </td>
                <td style="text-align:right;font-size:11px;" class="muted">{{ \Illuminate\Support\Carbon::parse($log->created_at)->diffForHumans() }}</td>
              </tr>
            @empty
              <tr><td class="muted" style="text-align:center;">Ainda não há atividade registrada.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
@endsection
