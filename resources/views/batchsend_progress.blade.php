<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Batch Progress</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body { font-family: Arial; padding: 16px; }
    .bar-wrap { width: 520px; max-width: 100%; border: 1px solid #ccc; height: 22px; }
    .bar { height: 22px; width: 0%; background: #4caf50; }
    .muted { color:#666; }
  </style>
</head>
<body>
  <h2 style="margin-top:0;">Batch Started</h2>
  <p class="muted">Processing in background. This page will update automatically.</p>

  <div style="margin:10px 0;">
    <div class="bar-wrap">
      <div id="bar" class="bar"></div>
    </div>
    <div style="margin-top:8px;">
      <strong id="counter">Processed: 0 / {{ $total }}</strong>
      <span style="margin-left:12px;">Completed: <strong id="completed">0</strong></span>
      <span style="margin-left:12px;">Errors: <strong id="errors">0</strong></span>
      <div class="muted" style="margin-top:6px;">
        Status: <span id="status">queued</span>
        <div class="muted" id="debug" style="margin-top:6px;"></div>

      </div>
    </div>
  </div>

  <p style="margin-top:16px;">
    <a href="{{ route('viewlog') }}">View Log</a> |
    <a href="{{ route('batchsend') }}">Back to Batch Send</a> |
    <a href="{{ route('index') }}">Back to Index</a>
  </p>

  <script>
    async function poll() {
      try {
        const res = await fetch("{{ route('batchsend.progress', ['batchId' => $batchId]) }}", {
        
          method: "POST",
          credentials: "same-origin",
          headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": "{{ csrf_token() }}"
          },
          body: JSON.stringify({})
        });

        //if (!res.ok) return;
        if (!res.ok) {
          document.getElementById('debug').textContent = "Progress poll failed: HTTP " + res.status;
          setTimeout(poll, 2000);
          return;
        }


        const data = await res.json();
        //This to Debug
        //document.getElementById('debug').textContent = "Poll OK: " + JSON.stringify(data);
        const total = data.total || 0;
        const processed = data.processed || 0;
        const completed = data.completed || 0;
        const errors = data.errors || 0;

        const pct = total > 0 ? Math.round((processed / total) * 100) : 0;

        document.getElementById('bar').style.width = pct + "%";
        document.getElementById('counter').textContent = "Processed: " + processed + " / " + total;
        document.getElementById('completed').textContent = completed;
        document.getElementById('errors').textContent = errors;
        document.getElementById('status').textContent = data.status || '';

        // stop polling when done
        if ((data.status || '') === 'done' || (total > 0 && processed >= total)) return;

      } catch (e) {
        // ignore transient errors; keep polling
        document.getElementById('debug').textContent = "Progress poll error: " + (e.message || e);
      }

      setTimeout(poll, 2000); // every 2 seconds
    }

    poll();
  </script>
</body>
</html>
