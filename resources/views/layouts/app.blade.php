<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Clinic System')</title>
    <style>
        :root {
            color-scheme: light;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: #f6f7fb;
            color: #14171f;
        }
        .container {
            max-width: 1024px;
            margin: 40px auto;
            padding: 0 20px;
        }
        .card {
            background: #fff;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 6px 24px rgba(20, 23, 31, 0.08);
        }
        .row { display: flex; gap: 12px; align-items: center; }
        .row-between { display: flex; justify-content: space-between; align-items: center; }
        .btn {
            display: inline-block;
            border: 0;
            padding: 10px 16px;
            border-radius: 10px;
            background: #2f4bff;
            color: #fff;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-secondary {
            background: #eef2ff;
            color: #2f4bff;
        }
        .input {
            width: 100%;
            padding: 10px 12px;
            border-radius: 10px;
            border: 1px solid #d7dbe7;
            background: #fff;
        }
        .input-phone {
            letter-spacing: 0.02em;
        }
        .label { display: block; margin-bottom: 6px; font-weight: 600; }
        .error { color: #c0392b; margin-top: 6px; }
        .nav { margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="container">
        @if(session('success'))
            <div class="card" style="background:#e8f7ef;border:1px solid #b7ebcd;margin-bottom:16px;color:#1f7a4f;">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="card" style="background:#fdecea;border:1px solid #f5c2c7;margin-bottom:16px;color:#b42318;">
                {{ session('error') }}
            </div>
        @endif
        @yield('content')
    </div>
</body>
</html>
