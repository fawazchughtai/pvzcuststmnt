<!doctype html>
<html>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', 'Customer Statements')</title>

  <style>
    body {
      font-family: Arial, sans-serif;
      margin: 0;
    }

    body.has-env-toast {
      padding-top: 44px;
    }

    .env-toast {
      position: fixed;
      top: 14px;
      left: 50%;
      transform: translateX(-50%);
      z-index: 999999;
      padding: 10px 16px;
      border-radius: 999px;
      font-weight: 700;
      font-size: 13px;
      letter-spacing: .3px;
      color: #fff;
      background: #c1121f; /* bright red */
      box-shadow: 0 6px 18px rgba(0,0,0,.25);
      opacity: .95;
      pointer-events: none;
    }
  </style>

  @stack('head')
</head>

<body class="{{ ((int)env('APP_IS_TEST', 0) === 1) ? 'has-env-toast' : '' }}">

  @if((int)env('APP_IS_TEST', 0) === 1)
    <div class="env-toast">{{ env('APP_ENV_LABEL', 'Test Environment') }}</div>
  @endif

  @yield('content')

  @stack('scripts')
</body>
</html>
