<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Batch Started</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body style="font-family:Arial;padding:16px;">
  <h2 style="margin-top:0;">Batch Started</h2>

  <p>
    Your batch has been queued for processing in the background.
  </p>

  <div style="margin:12px 0;">
    <div><strong>Total customers queued:</strong> {{ $total }}</div>
    <div><strong>Mode:</strong> {{ $mode }}</div>
  </div>

  <p style="color:#666;">
    You can view results in <strong>View Log</strong>. Logs will be written as each customer completes.
  </p>

  <p style="margin-top:16px;">
    <a href="{{ route('viewlog') }}">View Log</a> |
    <a href="{{ route('batchsend') }}">Back to Batch Send</a> |
    <a href="{{ route('index') }}">Back to Index</a>
  </p>
</body>
</html>
