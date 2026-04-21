@extends('layouts.app')

@section('title', 'Customer Statement - Login')

@push('head')
<style>
  .login-wrapper{
    padding:24px;
    max-width:420px;
    margin:0 auto;
  }
  .login-wrapper h2{ margin:0; }
  .login-wrapper p{ margin-top:8px; }
  .login-hint { color:#666; }
  .login-warn { color:#ff0000; }
  .login-error{
    background:#ffe6e6;
    padding:10px;
    margin:12px 0;
    border:1px solid #f1b0b0;
  }
  .login-input{
    width:100%;
    padding:8px;
    box-sizing:border-box;
  }
  .login-btn{
    padding:8px 12px;
    cursor:pointer;
  }
</style>
@endpush

@section('content')
<div class="login-wrapper">
  <h2>Customer Statement</h2>

  <p class="login-hint">
    This login will be removed once the module is embedded in the Scriptcase web portal.
  </p>

  <p>
    The Customer Statement screens are designed to be embedded in the Scriptcase web portal, which is why the layout is currently simple.
    If embedding is not pursued, the design will be enhanced.
  </p>

  <p class="login-warn">
    Credentials will be the same as those used for the web portal.
  </p>

  @if ($errors->any())
    <div class="login-error">
      {{ $errors->first() }}
    </div>
  @endif

  <form method="POST" action="{{ route('auth.validate') }}">
    @csrf

    <div style="margin-bottom:10px;">
      <label>Login</label><br>
      <input name="login" class="login-input" autocomplete="username">
    </div>

    <div style="margin-bottom:10px;">
      <label>Password</label><br>
      <input type="password" name="pswd" class="login-input" autocomplete="current-password">
    </div>

    <button type="submit" class="login-btn">Sign in</button>
  </form>
</div>
@endsection
