<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code', 'Error') - CLASSHUB</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #ffffff;
            color: #17202e;
        }
        @media (prefers-color-scheme: dark) {
            body {
                background-color: #10151d;
                color: #e8ecf2;
            }
            .card {
                background-color: #19202b;
                border-color: #273244;
            }
            .muted {
                color: #a4b0c2;
            }
            .btn-primary {
                background-color: #8ea6ff;
                color: #0b111e;
            }
            .btn-secondary {
                background-color: #10151d;
                color: #e8ecf2;
                border-color: #334155;
            }
        }
        .card {
            width: 100%;
            max-width: 28rem;
            border-radius: 0.75rem;
            border: 1px solid #e2e8f0;
            background-color: #f3f5f8;
            padding: 2rem;
            box-sizing: border-box;
        }
        .code {
            font-size: 0.875rem;
            font-weight: 700;
            letter-spacing: 0.05em;
            color: #2449c6;
            margin: 0;
        }
        @media (prefers-color-scheme: dark) {
            .code {
                color: #8ea6ff;
            }
        }
        h1 {
            margin: 0.5rem 0 0;
            font-size: 1.5rem;
            line-height: 1.25;
        }
        .muted {
            margin: 0.75rem 0 0;
            font-size: 0.9375rem;
            line-height: 1.5;
            color: #475569;
        }
        .actions {
            margin-top: 1.5rem;
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 0 1rem;
            border-radius: 0.5rem;
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-primary {
            background-color: #2449c6;
            color: #ffffff;
            border: 1px solid transparent;
        }
        .btn-secondary {
            background-color: #ffffff;
            color: #17202e;
            border: 1px solid #cbd5e1;
        }
    </style>
</head>
<body>
    <main class="card">
        <p class="code">KODE @yield('code')</p>
        <h1>@yield('heading')</h1>
        <p class="muted">@yield('message')</p>
        <div class="actions">
            <a href="/" class="btn btn-primary">Kembali ke Beranda</a>
            <button type="button" onclick="history.back()" class="btn btn-secondary">Halaman Sebelumnya</button>
        </div>
    </main>
</body>
</html>
