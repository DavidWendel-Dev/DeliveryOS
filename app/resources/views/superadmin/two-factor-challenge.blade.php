@extends('superadmin.auth-layout')
@section('title', 'Confirmar acesso')
@section('content')
<h1>Verificação</h1>
<p class="desc">Digite o código de 6 dígitos do seu app autenticador ou um código de recuperação.</p>

@if ($errors->any())
  <div class="alert alert-error">{{ $errors->first() }}</div>
@endif

<form method="POST" action="{{ route('superadmin.2fa.challenge.verify') }}">
  @csrf
  <div class="field">
    <label for="code">Código</label>
    <input id="code" name="code" class="otp" required autocomplete="one-time-code" inputmode="numeric" maxlength="10" autofocus>
  </div>
  <button type="submit" class="btn">Confirmar</button>
</form>

<form method="POST" action="{{ route('superadmin.logout') }}" style="margin-top:12px;">
  @csrf
  <button type="submit" class="btn btn-ghost">Cancelar e voltar</button>
</form>
@endsection
