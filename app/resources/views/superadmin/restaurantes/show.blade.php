@extends('superadmin.layout')

@section('title', $restaurant->name)
@section('page-title', $restaurant->name)
@section('page-sub', '/'.$restaurant->slug)

@section('actions')
<form method="POST" action="{{ route('superadmin.restaurantes.impersonate', $restaurant->slug) }}" style="margin:0;">
  @csrf
  <button type="submit" class="btn btn-primary btn-sm">↪ Entrar como</button>
</form>
@endsection

@push('head')
<style>
  .r-header {
    background: linear-gradient(135deg, var(--card), var(--card2));
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 20px;
    flex-wrap: wrap;
  }
  .r-avatar-lg {
    width: 60px; height: 60px;
    border-radius: 14px;
    background: linear-gradient(135deg, var(--orange), var(--orange-2));
    color: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 24px;
    box-shadow: var(--shadow-orange);
    flex-shrink: 0;
  }
  .r-header-info { flex: 1; min-width: 0; }
  .r-header-info h1 {
    font-family: var(--font-display);
    font-size: 24px;
    letter-spacing: -.02em;
    color: var(--t1);
    margin-bottom: 4px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
  .r-header-meta { display: flex; gap: 14px; flex-wrap: wrap; font-size: 12px; color: var(--t3); }
  .r-header-meta strong { color: var(--t2); font-weight: 600; }
  .r-header-actions { display: flex; gap: 8px; flex-wrap: wrap; }

  .info-block dt {
    font-size: 11px;
    text-transform: uppercase;
    color: var(--t3);
    letter-spacing: .06em;
    font-weight: 700;
    margin-bottom: 3px;
  }
  .info-block dd {
    font-size: 14px;
    color: var(--t1);
    margin-bottom: 12px;
    word-break: break-word;
  }
  .info-block dd.mono { font-family: 'SFMono-Regular', ui-monospace, monospace; font-size: 12px; }

  @media (max-width: 540px) {
    .r-header { padding: 16px; gap: 12px; }
    .r-avatar-lg { width: 50px; height: 50px; font-size: 20px; }
    .r-header-info h1 { font-size: 18px; }
    .r-header-actions { width: 100%; }
    .r-header-actions .btn { flex: 1; justify-content: center; }
  }
</style>
@endpush

@section('content')
<div class="r-header">
  <div class="r-avatar-lg">{{ strtoupper(substr($restaurant->name ?? 'R', 0, 1)) }}</div>
  <div class="r-header-info">
    <h1>{{ $restaurant->name }}</h1>
    <div class="r-header-meta">
      @if(($restaurant->status ?? '') === 'ativo')
        <span class="pill pill-green">● Ativo</span>
      @else
        <span class="pill pill-red">■ Pausado</span>
      @endif
      @if($restaurant->accepting_orders ?? false)
        <span class="pill pill-blue">Aceitando pedidos</span>
      @else
        <span class="pill pill-neutral">Pausado para pedidos</span>
      @endif
      <span><strong>Slug:</strong> /{{ $restaurant->slug }}</span>
      <span><strong>Desde:</strong> {{ \Carbon\Carbon::parse($restaurant->created_at)->format('d/m/Y') }}</span>
    </div>
  </div>
  <div class="r-header-actions">
    @if(($restaurant->status ?? '') === 'ativo')
      <form method="POST" action="{{ route('superadmin.restaurantes.pause', $restaurant->slug) }}" style="margin:0;" onsubmit="return confirm('Pausar este restaurante? Ele parará de aceitar pedidos.');">
        @csrf
        <button type="submit" class="btn btn-ghost btn-sm">⏸ Pausar</button>
      </form>
    @else
      <form method="POST" action="{{ route('superadmin.restaurantes.activate', $restaurant->slug) }}" style="margin:0;">
        @csrf
        <button type="submit" class="btn btn-primary btn-sm">▶ Reativar</button>
      </form>
    @endif
    <a href="{{ route('superadmin.restaurantes.index') }}" class="btn btn-ghost btn-sm">← Lista</a>
  </div>
</div>

{{-- KPIs --}}
<div class="kpi-grid" style="grid-template-columns: repeat(4, 1fr);">
  <div class="kpi">
    <div class="kpi-top">
      <div class="kpi-icon" style="background: var(--green-d); color: var(--green);">💰</div>
    </div>
    <div class="kpi-val">R$ {{ number_format($revenueTotal, 2, ',', '.') }}</div>
    <div class="kpi-label">Faturamento total</div>
  </div>
  <div class="kpi">
    <div class="kpi-top">
      <div class="kpi-icon" style="background: var(--orange-d); color: var(--orange);">🧾</div>
    </div>
    <div class="kpi-val">{{ number_format($ordersTotal, 0, ',', '.') }}</div>
    <div class="kpi-label">Pedidos totais</div>
  </div>
  <div class="kpi">
    <div class="kpi-top">
      <div class="kpi-icon" style="background: var(--blue-d); color: var(--blue);">👥</div>
    </div>
    <div class="kpi-val">{{ number_format($customersCount, 0, ',', '.') }}</div>
    <div class="kpi-label">Clientes</div>
  </div>
  <div class="kpi">
    <div class="kpi-top">
      <div class="kpi-icon" style="background: var(--purple-d); color: var(--purple);">🍔</div>
    </div>
    <div class="kpi-val">{{ number_format($productsCount, 0, ',', '.') }}</div>
    <div class="kpi-label">Produtos</div>
  </div>
</div>

<div class="grid-2 mb-3">
  {{-- Info do restaurante --}}
  <div class="card">
    <div class="card-h"><h3>Informações da loja</h3></div>
    <div class="card-b info-block">
      <dl>
        <dt>Nome</dt><dd>{{ $restaurant->name }}</dd>
        <dt>Slug</dt><dd class="mono">{{ $restaurant->slug }}</dd>
        @if($restaurant->email ?? null)
          <dt>E-mail</dt><dd>{{ $restaurant->email }}</dd>
        @endif
        @if($restaurant->phone ?? null)
          <dt>Telefone</dt><dd>{{ $restaurant->phone }}</dd>
        @endif
        @if($restaurant->address ?? null)
          <dt>Endereço</dt><dd>{{ $restaurant->address }}</dd>
        @endif
      </dl>
    </div>
  </div>

  {{-- Dono e staff --}}
  <div class="card">
    <div class="card-h"><h3>Dono & equipe</h3></div>
    <div class="card-b info-block">
      @if($owner)
        <dt>Dono</dt>
        <dd>
          <div style="font-weight:600;">{{ $owner->name }}</div>
          <div class="muted" style="font-size:12px;">{{ $owner->email }}</div>
        </dd>
      @else
        <dd class="muted">Nenhum dono associado.</dd>
      @endif

      <dt style="margin-top:12px;">Staff ({{ $staff->count() }})</dt>
      @forelse($staff as $s)
        <dd style="display:flex; justify-content:space-between; align-items:center;">
          <span>{{ $s->name }}</span>
          <span class="muted" style="font-size:12px;">{{ $s->email }}</span>
        </dd>
      @empty
        <dd class="muted" style="font-size:12px;">Sem staff cadastrado.</dd>
      @endforelse
    </div>
  </div>
</div>

{{-- Últimos pedidos --}}
<div class="card">
  <div class="card-h">
    <h3>Últimos pedidos</h3>
    <span class="card-sub">10 mais recentes</span>
  </div>
  <div class="tbl-wrap" style="border:0; border-radius:0;">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Cliente</th>
          <th>Tipo</th>
          <th>Status</th>
          <th style="text-align:right;">Total</th>
          <th>Data</th>
        </tr>
      </thead>
      <tbody>
        @forelse($recentOrders as $o)
          <tr>
            <td class="mono">#{{ $o->id }}</td>
            <td>{{ $o->customer_name ?? '—' }}</td>
            <td>
              @php $t = $o->order_type ?? '—'; @endphp
              <span class="pill pill-neutral">{{ $t }}</span>
            </td>
            <td>
              @php
                $st = $o->status ?? '';
                $stMap = [
                  'novo' => ['pill-blue', 'Novo'],
                  'preparo' => ['pill-yellow', 'Preparo'],
                  'saiu' => ['pill-orange', 'Saiu p/ entrega'],
                  'entregue' => ['pill-green', 'Entregue'],
                  'cancelado' => ['pill-red', 'Cancelado'],
                  'aguardando_pagamento' => ['pill-neutral', 'Aguard. pagto'],
                ];
                $meta = $stMap[$st] ?? ['pill-neutral', $st];
              @endphp
              <span class="pill {{ $meta[0] }}">{{ $meta[1] }}</span>
            </td>
            <td style="text-align:right;" class="money">R$ {{ number_format((float)($o->total ?? 0), 2, ',', '.') }}</td>
            <td class="muted" style="font-size:12px;">{{ \Carbon\Carbon::parse($o->created_at)->format('d/m H:i') }}</td>
          </tr>
        @empty
          <tr><td colspan="6" style="text-align:center; padding:24px; color:var(--t3);">Sem pedidos ainda.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
