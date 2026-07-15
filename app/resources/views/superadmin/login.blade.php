@extends('superadmin.auth-layout')
@section('title', 'Entrar')
@section('content')
<h1>Acesso restrito</h1>
<p class="desc">Entre com sua conta de super administrador do DeliveryOS.</p>

@if ($errors->any())
  <div class="alert alert-error">{{ $errors->first() }}</div>
@endif

<form method="POST" action="{{ route('superadmin.login') }}">
  @csrf
  <div class="field">
    <label for="email">E-mail</label>
    <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus>
  </div>
  <div class="field">
    <label for="password">Senha</label>
    <input id="password" type="password" name="password" required autocomplete="current-password">
  </div>
  <button type="submit" class="btn">Continuar</button>
</form>

<div class="foot">🔒 Login com dois fatores obrigatório</div>
@endsection
