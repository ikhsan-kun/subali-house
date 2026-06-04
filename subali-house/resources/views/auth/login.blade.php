<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login - Subali House</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Dancing+Script:wght@700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        * {
            font-family: 'Poppins', sans-serif;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;
            padding: 0;
            background-color: #ffffff;
            display: flex;
            align-items: stretch;
            justify-content: stretch;
            overflow-x: hidden;
        }

        .auth-card {
            width: 100%;
            display: flex;
            min-height: 100vh;
            border-radius: 0;
            border: none;
            box-shadow: none;
            margin: 0;
        }

        .auth-left-side {
            width: 50%;
            background: linear-gradient(135deg, #0d3b66 0%, #155f9e 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px;
            text-align: center;
            min-height: 100vh;
        }

        .auth-image-frame {
            width: 80%;
            max-width: 420px;
            aspect-ratio: 1.25;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
            margin-bottom: 30px;
            background: rgba(255, 255, 255, 0.15);
        }

        .auth-image-frame img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .auth-left-title {
            font-size: 24px;
            font-weight: 700;
            color: #ffffff;
            margin-bottom: 10px;
            letter-spacing: -0.3px;
        }

        .auth-left-desc {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.9);
            line-height: 1.6;
            max-width: 80%;
            margin: 0 auto 24px;
        }

        .auth-dots-container {
            display: flex;
            gap: 6px;
            justify-content: center;
        }

        .auth-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.4);
        }

        .auth-dot.active {
            background: #ffffff;
            width: 16px;
            border-radius: 4px;
        }

        .auth-right-side {
            width: 50%;
            padding: 50px 80px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: #ffffff;
            min-height: 100vh;
        }

        .brand-logo {
            font-family: 'Dancing Script', cursive;
            font-size: 42px;
            font-weight: 700;
            color: #0d3b66;
            margin-bottom: 8px;
            text-align: center;
        }

        .welcome-title {
            font-size: 16px;
            color: #9ca3af;
            text-align: center;
            margin-bottom: 45px;
            font-weight: 500;
        }

        .auth-form-wrapper {
            width: 100%;
            max-width: 420px;
            margin: 0 auto;
        }

        .form-group-custom {
            margin-bottom: 28px;
            position: relative;
        }

        .form-label-custom {
            font-size: 12px;
            color: #9ca3af;
            margin-bottom: 4px;
            display: block;
            font-weight: 500;
        }

        .form-control-custom {
            width: 100%;
            border: none;
            border-bottom: 1.5px solid #e2e8f0;
            border-radius: 0;
            padding: 8px 0;
            font-size: 14px;
            color: #374151;
            background: transparent;
            transition: border-color 0.3s;
        }

        .form-control-custom:focus {
            outline: none;
            border-bottom-color: #0d3b66;
        }

        .password-container {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #9ca3af;
            font-size: 16px;
            cursor: pointer;
            padding: 4px;
        }

        .toggle-password:hover {
            color: #0d3b66;
        }

        .forgot-password-link {
            display: block;
            text-align: right;
            font-size: 12px;
            color: #9ca3af;
            text-decoration: none;
            margin-top: 8px;
            transition: color 0.3s;
        }

        .forgot-password-link:hover {
            color: #0d3b66;
        }

        .btn-signin {
            width: 160px;
            height: 46px;
            border-radius: 23px;
            background: #0d3b66; /* Deep navy blue button */
            border: none;
            color: #ffffff;
            font-size: 14px;
            font-weight: 600;
            margin: 40px auto 0;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.3s, transform 0.2s;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        .btn-signin:hover {
            background: #155f9e;
            transform: translateY(-1px);
        }

        .btn-signin:active {
            transform: translateY(0);
        }

        .bottom-link-container {
            text-align: center;
            margin-top: 40px;
            font-size: 13px;
            color: #9ca3af;
        }

        .bottom-link {
            color: #0d3b66;
            text-decoration: none;
            font-weight: 600;
            margin-left: 4px;
        }

        .bottom-link:hover {
            color: #155f9e;
            text-decoration: underline;
        }

        .back-home {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: #374151;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            position: fixed;
            top: 24px;
            right: 24px;
            background: rgba(241, 245, 249, 0.8);
            border: 1px solid rgba(226, 232, 240, 0.8);
            border-radius: 999px;
            padding: 8px 16px;
            backdrop-filter: blur(8px);
            transition: all 0.3s;
            z-index: 10;
        }

        .back-home:hover {
            background: rgba(226, 232, 240, 1);
            transform: translateY(-1px);
        }

        /* Alert styling */
        .alert-custom {
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 13px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .alert-danger-custom {
            background-color: #fef2f2;
            border: 1px solid #fee2e2;
            color: #ef4444;
        }

        .alert-success-custom {
            background-color: #f0fdf4;
            border: 1px solid #dcfce7;
            color: #22c55e;
        }

        @media (max-width: 820px) {
            .auth-card {
                flex-direction: column;
            }
            .auth-left-side {
                display: none;
            }
            .auth-right-side {
                width: 100%;
                padding: 60px 24px;
                min-height: 100vh;
            }
            .back-home {
                top: 16px;
                right: 16px;
            }
        }
    </style>
</head>
<body>

<a href="{{ route('home') }}" class="back-home">
    <i class="bi bi-arrow-left"></i> Beranda
</a>

<div class="auth-card">
    <div class="auth-left-side">
        <div class="auth-image-frame">
            <img src="{{ asset('images/rooms/kamar1.jpg') }}" alt="Subali House Room">
        </div>
        <h3 class="auth-left-title">Subali House</h3>
        <p class="auth-left-desc">Nikmati hunian kamar kost eksklusif dengan keamanan modern terintegrasi RFID & Face Recognition.</p>
        <div class="auth-dots-container">
            <div class="auth-dot active"></div>
            <div class="auth-dot"></div>
            <div class="auth-dot"></div>
            <div class="auth-dot"></div>
        </div>
    </div>
    <div class="auth-right-side">
        <div class="auth-form-wrapper">
            <h2 class="brand-logo">Subali House</h2>
            <div class="welcome-title">Welcome to Subali House</div>

            @if(session('success'))
                <div class="alert alert-custom alert-success-custom">
                    <i class="bi bi-check-circle"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-custom alert-danger-custom">
                    <i class="bi bi-exclamation-circle"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf

                <div class="form-group-custom">
                    <label class="form-label-custom">Email Address</label>
                    <input type="email" name="email" class="form-control-custom" value="{{ old('email') }}" placeholder="Masukkan email Anda" required autofocus>
                </div>

                <div class="form-group-custom">
                    <label class="form-label-custom">Password</label>
                    <div class="password-container">
                        <input type="password" name="password" id="loginPassword" class="form-control-custom" placeholder="••••••••" required>
                        <button type="button" class="toggle-password" data-target="loginPassword">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    @if(Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="forgot-password-link">Forgot password?</a>
                    @endif
                </div>

                <div class="d-flex align-items-center mt-3" style="font-size:13px; color:#9ca3af;">
                    <input type="checkbox" name="remember" id="remember" class="form-check-input me-2" style="border-color:#cbd5e1;">
                    <label for="remember" style="cursor:pointer; font-weight:500;">Ingat saya</label>
                </div>

                <button type="submit" class="btn-signin">Sign in</button>

                <div class="bottom-link-container">
                    New to Subali House? <a href="{{ route('register') }}" class="bottom-link">Create Account</a>
                </div>
            </form>
        </div>
    </div>
</div>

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