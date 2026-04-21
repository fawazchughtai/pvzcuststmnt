<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Send Statement Batches</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body style="font-family:Arial;padding:16px;">
  <h2 style="margin-top:0;">Send Statement Batches</h2>
  <p style="color:#555;">Send statements to all customers by:</p>

  <form method="POST" action="{{ route('batchsend.execute') }}">
    @csrf

    <div style="margin:10px 0;">
      <label>
        <input type="radio" name="mode" value="salesperson" checked>
        Representative (Salesperson)
      </label>
      <div style="margin:8px 0 0 22px;">
        <select name="salesperson" id="salespersonSelect" style="min-width:320px;padding:6px;">
          @foreach($salespersons as $sp)
            <option value="{{ $sp->CODESLSP }}">{{ $sp->NAMEEMPL }}</option>
          @endforeach
        </select>
      </div>
    </div>

    <div style="margin:10px 0;">
      <label>
        <input type="radio" name="mode" value="region">
        Region / Territory
      </label>
      <div style="margin:8px 0 0 22px;">
        <select name="region" id="regionSelect" style="min-width:320px;padding:6px;" disabled>
          @foreach($regions as $r)
            <option value="{{ $r->Region }}">{{ $r->Region }}</option>
          @endforeach
        </select>
      </div>
    </div>

    <div style="margin:10px 0;">
      <label>
        <input type="radio" name="mode" value="all">
        All
      </label>
    </div>

    <div style="margin-top:16px;">
      <button type="submit" style="padding:8px 14px;">Execute</button>
      <a href="{{ route('index') }}" style="margin-left:10px;">Back</a>
    </div>
  </form>

  <script>
    function updateControls() {
      const mode = document.querySelector('input[name="mode"]:checked').value;
      const sp = document.getElementById('salespersonSelect');
      const rg = document.getElementById('regionSelect');

      if (mode === 'salesperson') {
        sp.disabled = false;
        rg.disabled = true;
      } else if (mode === 'region') {
        sp.disabled = true;
        rg.disabled = false;
      } else {
        sp.disabled = true;
        rg.disabled = true;
      }
    }

    document.querySelectorAll('input[name="mode"]').forEach(r => {
      r.addEventListener('change', updateControls);
    });
    updateControls();
  </script>
</body>
</html>
