<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Statement Setup</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body { font-family: Arial; padding:16px; }
    .row { margin-bottom: 10px; }
    label { display:block; font-size:12px; color:#555; margin-bottom:4px; }
    /* input[type="text"] { width: 520px; max-width: 100%; padding: 7px; } */
    /* input[type="text"],
    input[type="email"] {
        width: 520px;
        max-width: 100%;
        padding: 7px;
        height: 34px;
        box-sizing: border-box;
    } */
    input[type="text"],
    textarea {
        width: 520px;
        max-width: 100%;
        padding: 7px;
        box-sizing: border-box;
    }

    input[type="text"] {
        height: 34px;
    }

    textarea {
        min-height: 34px;
        resize: none;          /* user can’t drag; it grows automatically */
        overflow: hidden;      /* hide scrollbars; we grow instead */
        line-height: 18px;
    }

    input[readonly] { background:#f3f3f3; }
    .btn { padding:8px 14px; cursor:pointer; }
    .ok { background:#e8ffe8; border:1px solid #9ad39a; padding:10px; margin-bottom:12px; }
    .err { background:#ffecec; border:1px solid #d39a9a; padding:10px; margin-bottom:12px; }
  </style>
  <style>
    .hint {
      font-size: 12px;
      color: #777;
      margin-top: 4px;
    }
  </style>
</head>
<body>

  <h2 style="margin-top:0;">Statement Setup</h2>

  @if(session('ok'))
    <div class="ok">{{ session('ok') }}</div>
  @endif

  @if($errors->any())
    <div class="err">
      <ul style="margin:0;padding-left:18px;">
        @foreach($errors->all() as $e)
          <li>{{ $e }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <form method="POST" action="{{ route('setup.save', ['token' => $token]) }}">
    @csrf

    <div class="row">
      <label>Customer ID</label>
      <input type="text" readonly value="{{ $row->idcust }}">
    </div>

    <div class="row">
      <label>Name</label>
      <input type="text" readonly value="{{ $row->namecust }}">
    </div>

    <div class="row">
      <label>Email from Sage (default)</label>
      <input type="text" readonly value="{{ $row->email_sage }}">
    </div>

    <!-- <div class="row">
      <label>Email to Override (if other than Sage)</label>
      <input
        type="email"
        name="email_setup"
        value="{{-- old('email_setup', $row->email_setup) --}}"
        maxlength="150"
        placeholder="optional@example.com"
        autocomplete="off"
    >

    </div> -->

    <div class="row">
        <label>Email to Override (if other than Sage)</label>
        <textarea
          id="email_setup"
          name="email_setup"
          placeholder="optional@example.com; another@example.com"
          autocomplete="off"
        >{{ old('email_setup', $row->email_setup) }}</textarea>

        <div class="hint">
          Separate multiple emails with comma or semicolon.
        </div>
    </div>

    <div class="row">
      <label>Exclude? Yes/No</label>
      <label style="display:flex;align-items:center;gap:8px;">
        <input id="excluded" type="checkbox" name="excluded" value="1" {{ ((int)$row->excluded === 1) ? 'checked' : '' }}>
        <span id="excludedLabel">{{ ((int)$row->excluded === 1) ? 'Yes' : 'No' }}</span>
      </label>
    </div>

    <div class="row">
      <button class="btn" type="submit">Save</button>
      <a class="btn" href="{{ route('index') }}" style="text-decoration:none;">Back</a>
    </div>
  </form>

  <!-- <script>
    const cb = document.getElementById('excluded');
    const lbl = document.getElementById('excludedLabel');
    if (cb && lbl) {
      cb.addEventListener('change', () => lbl.textContent = cb.checked ? 'Yes' : 'No');
    }
  </script> -->

  <script>
    function autoGrowTextarea(el) {
      if (!el) return;
      el.style.height = 'auto';
      el.style.height = (el.scrollHeight) + 'px';
    }

    const emailTa = document.getElementById('email_setup');
    if (emailTa) {
      autoGrowTextarea(emailTa);              // grow on load (DB value)
      emailTa.addEventListener('input', () => autoGrowTextarea(emailTa)); // grow while typing
    }

    const cb = document.getElementById('excluded');
    const lbl = document.getElementById('excludedLabel');
    if (cb && lbl) {
      cb.addEventListener('change', () => lbl.textContent = cb.checked ? 'Yes' : 'No');
    }
  </script>

</body>
</html>
