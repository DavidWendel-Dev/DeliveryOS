@extends('superadmin.auth-layout')
@section('title', 'Configurar 2FA')
@section('content')
<h1>Ativar dois fatores</h1>
<p class="desc">Escaneie o QR code abaixo com o Google Authenticator, 1Password, Authy ou Microsoft Authenticator.</p>

<ol class="steps">
  <li>Abra o app autenticador no celular</li>
  <li>Adicione uma nova conta escaneando o QR code</li>
  <li>Digite o código de 6 dígitos que aparecerá</li>
</ol>

<div class="qr-box">
  <img src="{{ $qrUrl }}" alt="QR code 2FA">
</div>

<div class="alert alert-info" style="text-align:center;">
  Não consegue escanear? Digite este código manualmente no app:
</div>
<div class="secret-box">{{ chunk_split($secret, 4, ' ') }}</div>

@if ($errors->any())
  <div class="alert alert-error">{{ $errors->first() }}</div>
@endif

<form method="POST" action="{{ route('superadmin.2fa.setup.confirm') }}">
  @csrf
  <div class="field">
    <label for="code">Código de verificação</label>
    <input id="code" name="code" class="otp" required autocomplete="one-time-code" inputmode="numeric" pattern="\d{6}" maxlength="6" autofocus>
  </div>
  <button type="submit" class="btn">Ativar e continuar</button>
</form>
@endsection
