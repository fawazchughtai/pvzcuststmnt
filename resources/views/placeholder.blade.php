<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>{{ $title }}</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body style="font-family:Arial;padding:24px;">
  <h2>{{ $title }}</h2>
  <p>{{ $message }}</p>
  <p><a href="{{ route('index') }}">Back to Index</a></p>
</body>
</html>
