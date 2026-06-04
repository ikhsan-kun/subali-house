<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login - Subali House</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        :root {
            --nav: #0d3b66;
            --nav-dark: #092c4c;
            --line: #bdd4e8;
            --dark: #1f2937;
            --muted: #6b7280;
        }

        * {
            font-family: 'Poppins', sans-serif;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;
            background-image:
                linear-gradient(rgba(13, 59, 102, .48), rgba(13, 59, 102, .62)),
                url("{{ asset('images/dashboard-bg.jpg') }}");
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
        }

        .auth-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .auth-card {
            width: 100%;
            max-width: 410px;
            background: rgba(255,255,255,.94);
            border: 1px solid rgba(255,255,255,.55);
            border-radius: 24px;
            padding: 28px;
            box-shadow: 0 24px 65px rgba(0,0,0,.22);
            backdrop-filter: blur(10px);
        }

        .auth-logo {
            width: 58px;
            height: 58px;
            border-radius: 18px;
            background: var(--nav);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin: 0 auto 14px;
        }

        .auth-title {
            text-align: center;
            color: var(--nav);
            font-size: 28px;
            font-weight: 900;
            margin-bottom: 6px;
        }

        .auth-subtitle {
            text-align: center;
            color: var(--muted);
            font-size: 13px;
            margin-bottom: 24px;
        }

        .form-label {
            color: var(--dark);
            font-size: 13px;
            font-weight: 800;
            margin-bottom: 7px;
        }

        .form-control {
            height: 48px;
            border: 1.8px solid var(--line);
            border-radius: 14px;
            padding: 11px 14px;
            font-size: 14px;
            color: var(--dark);
            background: #fff;
        }

        .form-control::placeholder {
            color: #9ca3af;
            font-size: 13px;
        }

        .form-control:focus {
            border-color: var(--nav);
            box-shadow: 0 0 0 .18rem rgba(13, 59, 102, .13);
        }

        .password-wrap {
            position: relative;
        }

        .password-wrap .form-control {
            padding-right: 48px;
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            border: 0;
            background: transparent;
            color: var(--nav);
            font-size: 18px;
            padding: 4px;
            line-height: 1;
        }

        .auth-check {
            font-size: 13px;
            color: var(--muted);
        }

        .btn-auth {
            width: 100%;
            height: 48px;
            border-radius: 999px;
            background: var(--nav);
            border: 1px solid var(--nav);
            color: #fff;
            font-size: 15px;
            font-weight: 850;
            transition: .25s;
        }

        .btn-auth:hover {
            background: var(--nav-dark);
            border-color: var(--nav-dark);
            color: #fff;
            transform: translateY(-1px);
        }

        .auth-link {
            color: var(--nav);
            text-decoration: none;
            font-size: 13px;
            font-weight: 800;
        }

        .auth-link:hover {
            color: var(--nav-dark);
        }

        .back-home {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: #fff;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            position: fixed;
            top: 22px;
            left: 24px;
            background: rgba(255,255,255,.14);
            border: 1px solid rgba(255,255,255,.24);
            border-radius: 999px;
            padding: 9px 14px;
            backdrop-filter: blur(8px);
        }

        .back-home:hover {
            color: #fff;
            background: rgba(255,255,255,.22);
        }
    </style>
</head>
<body>
<a href="{{ route('home') }}" class="back-home">
    <i class="bi bi-arrow-left"></i> Beranda
</a>

<section class="auth-page">
    <div class="auth-card">
        <div class="auth-logo">
            <i class="bi bi-house-door-fill"></i>
        </div>

        <h1 class="auth-title">Login</h1>
        <p class="auth-subtitle">Masuk ke akun Subali House.</p>

        @if(session('success'))
            <div class="alert alert-success">
                <i class="bi bi-check-circle"></i> {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle"></i> {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="{{ old('email') }}" placeholder="Masukkan email Anda" required autofocus>
            </div>

            <div class="mb-3">
                <label class="form-label">Password</label>
                <div class="password-wrap">
                    <input type="password" name="password" id="loginPassword" class="form-control" placeholder="Masukkan password Anda" required>
                    <button type="button" class="toggle-password" data-target="loginPassword">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <label class="auth-check">
                    <input type="checkbox" name="remember" class="form-check-input me-1">
                    Ingat saya
                </label>

                @if(Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="auth-link">Lupa password?</a>
                @endif
            </div>

            <button type="submit" class="btn btn-auth">
                <i class="bi bi-box-arrow-in-right"></i> Login
            </button>

            <div class="text-center mt-4">
                <span class="text-muted" style="font-size:13px;">Belum punya akun?</span>
                <a href="{{ route('register') }}" class="auth-link">Daftar akun sekarang</a>
            </div>
        </form>
    </div>
</section>

<script>
    document.querySelectorAll('.toggle-password').forEach(button => {
        button.addEventListener('click', function () {
            const input = document.getElementById(this.dataset.target);
            const icon = this.querySelector('i');

            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        });
    });
</script>
</body>
</html>