@extends('superadmin.layout')

@section('title', 'Usuários')
@section('page-title', 'Usuários')
@section('page-sub', 'Todos os usuários da plataforma')

@push('head')
<style>
  .filter-bar {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 16px;
  }
  .filter-bar form { display: flex; gap: 10px; flex-wrap: wrap; flex: 1; }
  .filter-bar .input { flex: 1; min-width: 200px; }
  .filter-bar select { max-width: 200px; }

  .user-avatar {
    width: 34px; height: 34px;
    border-radius: 50%;
    color: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 12px;
    flex-shrink: 0;
  }
  .u-cell { display: flex; align-items: center; gap: 12px; min-width: 0; }
  .u-cell .name { font-weight: 600; color: var(--t1); font-size: 14px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .u-cell .email { font-size: 12px; color: var(--t3); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

  /* Card mobile */
  .u-card-list { display: none; }
  .u-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 14px;
    margin-bottom: 10px;
    box-shadow: var(--shadow-sm);
  }
  .u-card-head { display: flex; align-items: center; gap: 12px; margin-bottom: 10px; }
  .u-card-head .info { flex: 1; min-width: 0; }
  .u-card-head .name { font-weight: 700; color: var(--t1); font-size: 15px; }
  .u-card-head .email { font-size: 12px; color: var(--t3); }
  .u-card-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    font-size: 11px;
    color: var(--t3);
    margin-bottom: 10px;
  }

  @media (max-width: 900px) {
    .tbl-wrap { display: none; }
    .u-card-list { display: block; }
  }
</style>
@endpush

@php
  $roleColors = [
    'super_admin'       => ['bg' => 'linear-gradient(135deg, #FF5500, #7C3AED)', 'pill' => 'pill-purple', 'label' => 'Super Admin'],
    'restaurant_owner'  => ['bg' => 'linear-gradient(135deg, #FF5500, #FF7A2E)', 'pill' => 'pill-orange', 'label' => 'Dono'],
    'restaurant_staff'  => ['bg' => 'linear-gradient(135deg, #FF7A2E, #B45309)', 'pill' => 'pill-yellow', 'label' => 'Staff'],
    'customer'          => ['bg' => 'linear-gradient(135deg, #2563EB, #4D9FFF)', 'pill' => 'pill-blue', 'label' => 'Cliente'],
    'driver'            => ['bg' => 'linear-gradient(135deg, #059669, #00C896)', 'pill' => 'pill-green', 'label' => 'Entregador'],
  ];
@endphp

@section('content')
<div class="filter-bar">
  <form method="GET" action="{{ route('superadmin.usuarios.index') }}">
    <input type="text" name="q" value="{{ $search }}" placeholder="Buscar nome, e-mail ou slug…" class="input">
    <select name="role" onchange="this.form.submit()">
      <option value="all" @selected($role === 'all')>Todos os papéis</option>
      <option value="super_admin" @selected($role === 'super_admin')>Super Admin</option>
      <option value="restaurant_owner" @selected($role === 'restaurant_owner')>Donos</option>
      <option value="restaurant_staff" @selected($role === 'restaurant_staff')>Staff</option>
      <option value="customer" @selected($role === 'customer')>Clientes</option>
      <option value="driver" @selected($role === 'driver')>Entregadores</option>
    </select>
    <button type="submit" class="btn btn-primary">Filtrar</button>
    @if($search || $role !== 'all')
      <a href="{{ route('superadmin.usuarios.index') }}" class="btn btn-ghost">Limpar</a>
    @endif
  </form>
</div>

<div class="mb-2 muted" style="font-size:12px;">
  {{ $users->total() }} {{ $users->total() === 1 ? 'usuário' : 'usuários' }} encontrados
</div>

{{-- Tabela desktop --}}
<div class="tbl-wrap">
  <table>
    <thead>
      <tr>
        <th>Usuário</th>
        <th>Papel</th>
        <th>Restaurante</th>
        <th>Último login</th>
        <th>Cadastro</th>
        <th style="text-align:right;">Ações</th>
      </tr>
    </thead>
    <tbody>
      @forelse($users as $u)
        @php $rc = $roleColors[$u->role] ?? ['bg'=>'var(--card2)', 'pill'=>'pill-neutral', 'label'=>$u->role]; @endphp
        <tr>
          <td>
            <div class="u-cell">
              <div class="user-avatar" style="background: {{ $rc['bg'] }};">{{ strtoupper(substr($u->name ?? 'U', 0, 1)) }}</div>
              <div style="min-width:0;">
                <div class="name">{{ $u->name }}</div>
                <div class="email">{{ $u->email }}</div>
              </div>
            </div>
          </td>
          <td><span class="pill {{ $rc['pill'] }}">{{ $rc['label'] }}</span></td>
          <td>
            @if($u->restaurant_slug)
              <a href="{{ route('superadmin.restaurantes.show', $u->restaurant_slug) }}" class="mono" style="color:var(--orange);">/{{ $u->restaurant_slug }}</a>
            @else
              <span class="muted">—</span>
            @endif
          </td>
          <td class="muted" style="font-size:12px;">
            {{ $u->last_login_at ? \Carbon\Carbon::parse($u->last_login_at)->diffForHumans() : '—' }}
          </td>
          <td class="muted" style="font-size:12px;">{{ \Carbon\Carbon::parse($u->created_at)->format('d/m/Y') }}</td>
          <td style="text-align:right;">
            <form method="POST" action="{{ route('superadmin.usuarios.reset-password', $u->id) }}" style="margin:0;" onsubmit="return confirm('Resetar a senha de {{ addslashes($u->name) }}? Uma nova senha aleatória será gerada e exibida.');">
              @csrf
              <button type="submit" class="btn btn-ghost btn-sm">🔑 Resetar senha</button>
            </form>
          </td>
        </tr>
      @empty
        <tr><td colspan="6" style="text-align:center; padding:32px; color:var(--t3);">Nenhum usuário encontrado.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>

{{-- Cards mobile --}}
<div class="u-card-list">
  @forelse($users as $u)
    @php $rc = $roleColors[$u->role] ?? ['bg'=>'var(--card2)', 'pill'=>'pill-neutral', 'label'=>$u->role]; @endphp
    <div class="u-card">
      <div class="u-card-head">
        <div class="user-avatar" style="background: {{ $rc['bg'] }};">{{ strtoupper(substr($u->name ?? 'U', 0, 1)) }}</div>
        <div class="info">
          <div class="name">{{ $u->name }}</div>
          <div class="email">{{ $u->email }}</div>
        </div>
        <span class="pill {{ $rc['pill'] }}">{{ $rc['label'] }}</span>
      </div>
      <div class="u-card-meta">
        @if($u->restaurant_slug)
          <span>🏪 <a href="{{ route('superadmin.restaurantes.show', $u->restaurant_slug) }}" style="color:var(--orange);">/{{ $u->restaurant_slug }}</a></span>
        @endif
        <span>📅 Desde {{ \Carbon\Carbon::parse($u->created_at)->format('d/m/Y') }}</span>
        @if($u->last_login_at)
          <span>🕘 {{ \Carbon\Carbon::parse($u->last_login_at)->diffForHumans() }}</span>
        @endif
      </div>
      <form method="POST" action="{{ route('superadmin.usuarios.reset-password', $u->id) }}" style="margin:0;" onsubmit="return confirm('Resetar a senha? Uma nova senha aleatória será gerada.');">
        @csrf
        <button type="submit" class="btn btn-ghost btn-sm" style="width:100%; justify-content:center;">🔑 Resetar senha</button>
      </form>
    </div>
  @empty
    <div class="card"><div class="card-b" style="text-align:center; color:var(--t3);">Nenhum usuário encontrado.</div></div>
  @endforelse
</div>

{{ $users->links() }}
@endsection
