<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <style>
    body { font-family: Arial, Helvetica, sans-serif; background:#f4f6f8; margin:0; padding:0 }
    .container { max-width:600px; margin:20px auto; background:#ffffff; border-radius:8px; overflow:hidden }
    .header { background:#0A4D8C; color:#fff; padding:20px; text-align:center }
    .body { padding:24px; color:#222 }
    .btn { display:inline-block; background:#0F9D58; color:#fff; padding:12px 18px; border-radius:6px; text-decoration:none }
    .footer { background:#f1f3f5; color:#666; padding:12px; text-align:center; font-size:12px }
    .code { font-size:20px; font-weight:700; background:#eef6f1; padding:8px 12px; border-radius:6px; display:inline-block }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <img src="{{ asset('images/logo.png') }}" alt="logo" style="height:36px; display:block; margin:0 auto 8px">
      <div style="font-weight:700">Facilita</div>
    </div>
    <div class="body">
      {{-- content goes here --}}
      @yield('content')
    </div>
    <div class="footer">
      {{ date('Y') }} • Por favor, NÃO compartilhe códigos de autenticação. Se não for você, ignore este email.
    </div>
  </div>
</body>
</html>
