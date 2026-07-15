@extends('superadmin.layout')

@section('title', 'Restaurantes')
@section('page-title', 'Restaurantes')
@section('page-sub', 'Todas as lojas da plataforma')

@push('head')
<style>
  .filter-bar {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    align-items: center;
    margin-bottom: 16px;
  }
  .filter-bar form { display: flex; gap: 10px; flex-wrap: wrap; flex: 1; min-width: 0; }
  .filter-bar .input { flex: 1; min-width: 200px; }
  .filter-bar select { max-width: 180px; }
  .rest-avatar {
    width: 36px; height: 36px;
    border-radius: 10px;
    background: linear-gradient(135deg, var(--orange), var(--orange-2));
    color: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 13px;
    flex-shrink: 0;
  }
  .rest-cell {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
  }
  .rest-cell-info { min-width: 0; }
  .rest-cell-info .name {
    font-weight: 600;
    color: var(--t1);
    font-size: 14px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
  .rest-cell-info .slug {
    font-size: 11px;
    color: var(--t3);
    font-family: 'SFMono-Regular', ui-monospace, monospace;
  }
  .money { font-weight: 700; color: var(--green); }
  .actions-cell { display: flex; gap: 6px; justify-content: flex-end; }

  /* Card list mobile */
  .rest-card-list { display: none; }
  .rest-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 14px;
    margin-bottom: 10px;
    box-shadow: var(--shadow-sm);
  }
  .rest-card-head {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 12px;
  }
  .rest-card-head .name { font-weight: 700; color: var(--t1); font-size: 15px; }
  .rest-card-head .slug { font-size: 11px; color: var(--t3); font-family: 'SFMono-Regular', ui-monospace, monospace; }
  .rest-card-stats {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
    margin-bottom: 12px;
  }
  .rest-card-stat {
    background: var(--card2);
    border-radius: 8px;
    padding: 8px 10px;
  }
  .rest-card-stat .l { font-size: 10px; color: var(--t3); text-transform: uppercase; letter-spacing: .06em; font-weight: 700; }
  .rest-card-stat .v { font-size: 15px; font-weight: 700; color: var(--t1); margin-top: 2px; }
  .rest-card-actions { display: flex; gap: 6px; flex-wrap: wrap; }
  .rest-card-actions .btn { flex: 1; justify-content: center; min-width: 100px; }

  @media (max-width: 900px) {
    .tbl-wrap { display: none; }
    .rest-card-list { display: block; }
  }
</style>
@endpush

@section('content')
<div class="filter-bar">
  <form method="GET" action="{{ route('superadmin.restaurantes.index') }}">
    <input type="text" name="q" value="{{ $search }}" placeholder="Buscar por nome, slug, e-mail ou telefone…" class="input">
    <select name="status" onchange="this.form.submit()">
      <option value="all" @selected($status === 'all')>Todos os status</option>
      <option value="active" @selected($status === 'active')>Ativos</option>
      <option value="paused" @selected($status === 'paused')>Pausados</option>
    </select>
    <button type="submit" class="btn btn-primary">Buscar</button>
    @if($search || $status !== 'all')
      <a href="{{ route('superadmin.restaurantes.index') }}" class="btn btn-ghost">Limpar</a>
    @endif
  </form>
</div>

<div class="mb-2 muted" style="font-size:12px;">
  {{ $restaurants->total() }} {{ $restaurants->total() === 1 ? 'restaurante' : 'restaurantes' }} encontrados
</div>

{{-- Tabela desktop --}}
<div class="tbl-wrap">
  <table>
    <thead>
      <tr>
        <th>Restaurante</th>
        <th>Status</th>
        <th style="text-align:right;">Pedidos</th>
        <th style="text-align:right;">Faturamento</th>
        <th>Cadastro</th>
        <th style="text-align:right;">Ações</th>
      </tr>
    </thead>
    <tbody>
      @forelse($restaurants as $r)
        <tr>
          <td>
            <div class="rest-cell">
              <div class="rest-avatar">{{ strtoupper(substr($r->name ?? 'R', 0, 1)) }}</div>
              <div class="rest-cell-info">
                <div class="name">{{ $r->name }}</div>
                <div class="slug">/{{ $r->slug }}</div>
              </div>
            </div>
          </td>
          <td>
            @if(($r->status ?? '') === 'ativo')
              <span class="pill pill-green">● Ativo</span>
            @else
              <span class="pill pill-red">■ Pausado</span>
            @endif
          </td>
          <td style="text-align:right;">{{ number_format($r->orders_count, 0, ',', '.') }}</td>
          <td style="text-align:right;" class="money">R$ {{ number_format($r->revenue, 2, ',', '.') }}</td>
          <td class="muted" style="font-size:12px;">
            {{ \Carbon\Carbon::parse($r->created_at)->format('d/m/Y') }}
          </td>
          <td>
            <div class="actions-cell">
              <a href="{{ route('superadmin.restaurantes.show', $r->slug) }}" class="btn btn-ghost btn-sm">Ver</a>
              <form method="POST" action="{{ route('superadmin.restaurantes.impersonate', $r->slug) }}" style="margin:0;">
                @csrf
                <button type="submit" class="btn btn-primary btn-sm" title="Entrar como este restaurante">Entrar</button>
              </form>
            </div>
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="6" style="text-align:center; padding:32px; color: var(--t3);">
            Nenhum restaurante encontrado.
          </td>
        </tr>
      @endforelse
    </tbody>
  </table>
</div>

{{-- Cards mobile --}}
<div class="rest-card-list">
  @forelse($restaurants as $r)
    <div class="rest-card">
      <div class="rest-card-head">
        <div class="rest-avatar">{{ strtoupper(substr($r->name ?? 'R', 0, 1)) }}</div>
        <div style="flex:1; min-width:0;">
          <div class="name">{{ $r->name }}</div>
          <div class="slug">/{{ $r->slug }}</div>
        </div>
        @if(($r->status ?? '') === 'ativo')
          <span class="pill pill-green">● Ativo</span>
        @else
          <span class="pill pill-red">■ Pausado</span>
        @endif
      </div>
      <div class="rest-card-stats">
        <div class="rest-card-stat">
          <div class="l">Pedidos</div>
          <div class="v">{{ number_format($r->orders_count, 0, ',', '.') }}</div>
        </div>
        <div class="rest-card-stat">
          <div class="l">Faturamento</div>
          <div class="v money">R$ {{ number_format($r->revenue, 2, ',', '.') }}</div>
        </div>
      </div>
      <div class="rest-card-actions">
        <a href="{{ route('superadmin.restaurantes.show', $r->slug) }}" class="btn btn-ghost btn-sm">Ver detalhes</a>
        <form method="POST" action="{{ route('superadmin.restaurantes.impersonate', $r->slug) }}" style="margin:0; flex:1;">
          @csrf
          <button type="submit" class="btn btn-primary btn-sm" style="width:100%;">Entrar como</button>
        </form>
      </div>
    </div>
  @empty
    <div class="card"><div class="card-b" style="text-align:center; color: var(--t3);">Nenhum restaurante encontrado.</div></div>
  @endforelse
</div>

{{ $restaurants->links() }}
@endsection
