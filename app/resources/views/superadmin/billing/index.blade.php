@extends('superadmin.layout')

@section('title', 'Faturamento')
@section('page-title', 'Faturamento')
@section('page-sub', 'MRR, faturas e status das assinaturas')

@section('actions')
<a href="{{ route('superadmin.billing.mercadopago') }}" class="btn btn-primary btn-sm">⚙ Configurar Mercado Pago</a>
@endsection

@push('head')
<style>
  .metric-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    margin-bottom: 20px;
  }
  @media (max-width: 900px) { .metric-grid { grid-template-columns: repeat(2, 1fr); } }
  @media (max-width: 480px) { .metric-grid { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
<div class="metric-grid">
  <div class="kpi">
    <div class="kpi-top"><div class="kpi-icon" style="background: var(--green-d); color: var(--green);">💰</div></div>
    <div class="kpi-val">R$ {{ number_format($mrr, 2, ',', '.') }}</div>
    <div class="kpi-label">MRR (Receita Recorrente Mensal)</div>
  </div>
  <div class="kpi">
    <div class="kpi-top"><div class="kpi-icon" style="background: var(--blue-d); color: var(--blue);">📈</div></div>
    <div class="kpi-val">R$ {{ number_format($arr, 2, ',', '.') }}</div>
    <div class="kpi-label">ARR (Receita Anual Projetada)</div>
  </div>
  <div class="kpi">
    <div class="kpi-top"><div class="kpi-icon" style="background: var(--orange-d); color: var(--orange);">🧾</div></div>
    <div class="kpi-val">R$ {{ number_format($receivedMonth, 2, ',', '.') }}</div>
    <div class="kpi-label">Recebido este mês</div>
  </div>
  <div class="kpi">
    <div class="kpi-top"><div class="kpi-icon" style="background: var(--red-d); color: var(--red);">⚠</div></div>
    <div class="kpi-val">{{ $overdueCount }}</div>
    <div class="kpi-label">Faturas vencidas</div>
  </div>
</div>

<div class="metric-grid">
  <div class="kpi">
    <div class="kpi-val" style="color: var(--green);">{{ $activeCount }}</div>
    <div class="kpi-label">Assinaturas ativas</div>
  </div>
  <div class="kpi">
    <div class="kpi-val" style="color: var(--yellow);">{{ $trialCount }}</div>
    <div class="kpi-label">Em trial</div>
  </div>
  <div class="kpi">
    <div class="kpi-val" style="color: var(--orange);">{{ $pastDueCount }}</div>
    <div class="kpi-label">Atrasadas</div>
  </div>
  <div class="kpi">
    <div class="kpi-val" style="color: var(--red);">{{ $suspendedCount }}</div>
    <div class="kpi-label">Suspensas</div>
  </div>
</div>

<div class="card">
  <div class="card-h"><h3>Faturas recentes</h3></div>
  <div class="tbl-wrap" style="border:0; border-radius:0;">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Restaurante</th>
          <th>Valor</th>
          <th>Método</th>
          <th>Status</th>
          <th>Criada</th>
          <th>Paga em</th>
        </tr>
      </thead>
      <tbody>
        @forelse($invoices as $i)
          <tr>
            <td class="mono">#{{ $i->id }}</td>
            <td>
              <a href="{{ route('superadmin.restaurantes.show', $i->restaurant_slug) }}" style="color:var(--orange);">
                {{ $i->restaurant_name ?? $i->restaurant_slug }}
              </a>
            </td>
            <td class="money">R$ {{ number_format((float) $i->amount, 2, ',', '.') }}</td>
            <td><span class="pill pill-neutral">{{ strtoupper($i->method) }}</span></td>
            <td>
              @php
                $map = [
                  'paid' => ['pill-green', '✔ Paga'],
                  'pending' => ['pill-yellow', '⏱ Pendente'],
                  'failed' => ['pill-red', '✕ Falhou'],
                  'canceled' => ['pill-neutral', 'Cancelada'],
                  'refunded' => ['pill-blue', '↩ Estornada'],
                ];
                $m = $map[$i->status] ?? ['pill-neutral', $i->status];
              @endphp
              <span class="pill {{ $m[0] }}">{{ $m[1] }}</span>
            </td>
            <td class="muted" style="font-size:12px;">{{ \Carbon\Carbon::parse($i->created_at)->format('d/m/Y H:i') }}</td>
            <td class="muted" style="font-size:12px;">
              {{ $i->paid_at ? \Carbon\Carbon::parse($i->paid_at)->format('d/m/Y H:i') : '—' }}
            </td>
          </tr>
        @empty
          <tr><td colspan="7" style="text-align:center; padding:24px; color:var(--t3);">Nenhuma fatura ainda.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

{{ $invoices->links() }}
@endsection
