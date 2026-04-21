
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Customer Statement - Login</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body style="font-family:Arial;padding:24px;max-width:420px;">
  <h2>Customer Statement</h2>
  <p style="color:#666666;margin-top:4px;">This login will be removed once the module is embedded in the Scriptcase web portal.</p>
  <p style="color:#000000;margin-top:4px;">The Customer Statement screens are designed to be embedded in the Scriptcase web portal, which is why the layout is currently simple. If embedding is not pursued, the design will be enhanced.
</p>
  <p style="color:#FF0000;margin-top:4px;">Credentials will be the same as those used for the web portal.</p>

  @if ($errors->any())
    <div style="background:#ffe6e6;padding:10px;margin:12px 0;">
      {{ $errors->first() }}
    </div>
  @endif

  <form method="POST" action="{{ route('auth.validate') }}">
    @csrf
    <div style="margin-bottom:10px;">
      <label>Login</label><br>
      <input name="login" style="width:100%;padding:8px;" autocomplete="username">
    </div>
    <div style="margin-bottom:10px;">
      <label>Password</label><br>
      <input type="password" name="pswd" style="width:100%;padding:8px;" autocomplete="current-password">
    </div>

    <button type="submit" style="padding:8px 12px;">Sign in</button>
  </form>
</body>
</html>
