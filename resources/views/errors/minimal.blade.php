<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — NusaStay</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('img/favicon.svg') }}">
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: #F7F9FC;
            color: #10233B;
            font-family: "Plus Jakarta Sans", system-ui, -apple-system, "Segoe UI", sans-serif;
            line-height: 1.5;
        }
        .card {
            width: 100%;
            max-width: 520px;
            padding: 32px;
            border: 1px solid #E3E8EF;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 20px 45px -30px rgba(16, 35, 59, .45);
        }
        .brand { font-size: 18px; font-weight: 800; letter-spacing: -.02em; margin: 0 0 20px; }
        .brand span { color: #0194F3; }
        .code { margin: 0; font-size: 48px; font-weight: 800; letter-spacing: -.03em; color: #0194F3; }
        h1 { margin: 8px 0 8px; font-size: 22px; }
        p { margin: 0 0 20px; color: #5B6B7F; font-size: 14px; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; }
        a {
            display: inline-block;
            padding: 10px 16px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
        }
        .primary { background: #0194F3; color: #fff; }
        .ghost { border: 1px solid #E3E8EF; color: #10233B; }
        .hint { margin-top: 20px; font-size: 12px; color: #8A98A9; }
    </style>
</head>
<body>
    <main class="card">
        <p class="brand"><span>nusa</span>stay</p>
        <p class="code">@yield('code')</p>
        <h1>@yield('heading')</h1>
        <p>@yield('message')</p>
        <div class="actions">
            <a href="{{ route('home') }}" class="primary">Back to home</a>
            <a href="{{ route('hotels.index') }}" class="ghost">Browse hotels</a>
        </div>
        <p class="hint">If this keeps happening, contact support from the Contact page.</p>
    </main>
</body>
</html>
