<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'XI')</title>
  <link rel="icon" type="image/png" href="{{ asset('images/XI.png') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  {{-- Same look as the login page: dark photo background, white card, green actions --}}
  <style>
    * { box-sizing: border-box; }

    body {
      font-family: 'Inter', sans-serif;
      margin: 0;
      padding: 20px;
      min-height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
      background-image: linear-gradient(rgba(0, 0, 0, 0.55), rgba(0, 0, 0, 0.55)), url('{{ asset('images/bg.jpg') }}');
      background-size: cover;
      background-position: center;
      background-attachment: fixed;
    }

    .auth-card {
      width: 100%;
      max-width: 440px;
      background: #ffffff;
      border-radius: 12px;
      box-shadow: 0 20px 40px rgba(0, 0, 0, 0.35);
      padding: 36px 36px 30px;
    }

    .auth-brand {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 56px;
      height: 56px;
      border-radius: 14px;
      background: #2e6417;
      margin-bottom: 18px;
    }

    .auth-brand img { height: 44px; width: auto; }

    h1 { margin: 0 0 8px; font-size: 24px; font-weight: 700; color: #111827; }

    .lead { margin: 0 0 22px; font-size: 14px; color: #6b7280; line-height: 1.55; }

    .form-group { margin-bottom: 16px; }

    .form-group label { display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px; }

    .form-group input {
      width: 100%;
      padding: 11px 14px;
      font-family: inherit;
      font-size: 14px;
      color: #111827;
      border: 1px solid #d1d5db;
      border-radius: 8px;
      outline: none;
      transition: border-color 0.2s, box-shadow 0.2s;
    }

    .form-group input:focus { border-color: #2e6417; box-shadow: 0 0 0 3px rgba(46, 100, 23, 0.15); }

    .error-text { color: #dc2626; font-size: 12.5px; margin: 6px 0 0; }

    .status {
      background: #ecfdf5;
      color: #065f46;
      border: 1px solid #a7f3d0;
      border-radius: 8px;
      padding: 11px 14px;
      font-size: 13.5px;
      line-height: 1.5;
      margin-bottom: 18px;
    }

    .btn-primary {
      width: 100%;
      padding: 12px;
      font-family: inherit;
      font-size: 15px;
      font-weight: 600;
      color: #ffffff;
      background-color: #2e6417;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      transition: background-color 0.2s;
    }

    .btn-primary:hover { background-color: #234d11; }

    .back-link {
      display: block;
      text-align: center;
      margin-top: 18px;
      font-size: 13.5px;
      font-weight: 600;
      color: #2e6417;
      text-decoration: none;
    }

    .back-link:hover { text-decoration: underline; }

    @media (max-width: 480px) {
      .auth-card { padding: 28px 22px 24px; }
    }
  </style>
  <script>
    // Back/forward cache: reload pages restored from memory so the server decides what is shown.
    window.addEventListener('pageshow', function (event) {
      if (event.persisted) { window.location.reload(); }
    });
  </script>
</head>
<body>
  <main class="auth-card">
    <div class="auth-brand"><img src="{{ asset('images/XI.png') }}" alt="XI"></div>
    @yield('content')
  </main>
</body>
</html>
