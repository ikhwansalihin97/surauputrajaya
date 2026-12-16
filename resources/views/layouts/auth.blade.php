<!DOCTYPE html>
<html lang="ms" class="h-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Log Masuk - Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya')</title>
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    <style>
        body.auth-body {
            background: linear-gradient(180deg, #f0f7fc 0%, #f8fafc 100%);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }

        .auth-card {
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
            box-shadow: 0 14px 36px rgba(15, 23, 42, 0.08);
            overflow: hidden;
        }

        .auth-mini-banner {
            position: relative;
            overflow: hidden;
            background-color: #0f2754;
            padding: 1.25rem 1.5rem;
            color: #ffffff;
        }

        .auth-mini-banner .auth-banner-img {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center 45%;
            z-index: 0;
        }

        .auth-mini-banner .auth-banner-scrim {
            position: absolute;
            inset: 0;
            background: linear-gradient(
                95deg,
                rgba(12, 34, 74, 0.92) 0%,
                rgba(15, 52, 108, 0.78) 58%,
                rgba(15, 52, 108, 0.42) 100%
            );
            z-index: 1;
        }

        .auth-mini-banner .auth-banner-inner {
            position: relative;
            z-index: 2;
        }

        .auth-icon-glass {
            width: 42px;
            height: 42px;
            border-radius: 0.75rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.30);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            color: #ffffff;
            flex-shrink: 0;
        }

        .btn-auth-primary {
            background: linear-gradient(135deg, #1e3a8a 0%, #0284c7 100%);
            border: none;
            color: #ffffff;
            font-weight: 700;
            border-radius: 0.65rem;
            transition: filter 0.18s ease, transform 0.18s ease, box-shadow 0.18s ease;
        }

        .btn-auth-primary:hover,
        .btn-auth-primary:focus {
            color: #ffffff;
            filter: brightness(1.06);
            transform: translateY(-1px);
            box-shadow: 0 8px 18px rgba(30, 58, 138, 0.24);
        }

        .auth-otp-input {
            letter-spacing: 0.45em;
            font-size: 1.5rem;
            border-color: #bfdbfe;
            background-color: #f8fafc;
            color: #1e3a8a;
        }

        .auth-otp-input:focus {
            background-color: #ffffff;
            border-color: #1e40af;
            box-shadow: 0 0 0 0.2rem rgba(30, 64, 175, 0.14);
        }
    </style>
</head>
<body class="auth-body d-flex flex-column min-vh-100">

    {{-- Kandungan Utama (Borang Autentikasi) tanpa Header --}}
    <main class="flex-shrink-0 my-auto py-4 py-md-5">
        @yield('content')
    </main>

    {{-- Footer Sahaja --}}
    @include('layouts.partials.footer')

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const target = document.getElementById(btn.getAttribute('data-toggle-password'));
                    if (!target) return;
                    const isHidden = target.type === 'password';
                    target.type = isHidden ? 'text' : 'password';
                    const icon = btn.querySelector('i');
                    if (icon) {
                        icon.classList.toggle('fa-eye', !isHidden);
                        icon.classList.toggle('fa-eye-slash', isHidden);
                    }
                });
            });
        });
    </script>
</body>
</html>
