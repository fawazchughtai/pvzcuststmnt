<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Batch Send Result</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body style="font-family:Arial;padding:16px;">
  <h2 style="margin-top:0;">Batch Send Result</h2>

  <div style="margin:12px 0;">
    <div><strong>Total:</strong> {{ $results['total'] }}</div>
    <div><strong>Completed:</strong> {{ $results['completed'] }}</div>
    <div><strong>Errors:</strong> {{ $results['errors'] }}</div>
  </div>

  <table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;width:100%;max-width:1000px;">
    <thead>
      <tr>
        <th>Customer ID</th>
        <th>Status</th>
        <th>Message</th>
      </tr>
    </thead>
    <tbody>
      @foreach($results['items'] as $it)
        <tr>
          <td style="white-space:pre;">{{ $it['idcust'] }}</td>
          <td>{{ $it['status'] }}</td>
          <td>{{ $it['message'] }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>

  <p style="margin-top:16px;">
    <a href="{{ route('batchsend') }}">Back to Batch Send</a> |
    <a href="{{ route('index') }}">Back to Index</a>
  </p>
</body>
</html>
