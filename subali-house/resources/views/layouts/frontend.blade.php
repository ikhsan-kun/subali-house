<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Subali House')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">

    <style>
        :root {
            --primary-color: #0d3b66;
            --secondary-color: #155f9e;
            --bg-light: #F8F9FA
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--bg-light);
            overflow-x: hidden
        }

        .navbar-custom {
            background: var(--primary-color);
            box-shadow: 0 10px 30px rgba(13, 59, 102, .22);
            padding: 13px 0
        }

        .navbar-brand {
            font-weight: 800;
            font-size: 1.45rem
        }

        .brand-icon {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: rgba(255, 255, 255, .12);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 8px
        }

        .navbar-custom .nav-link {
            color: rgba(255, 255, 255, .82) !important;
            font-weight: 600;
            border-radius: 999px;
            padding: 9px 14px !important;
            margin: 0 2px;
            transition: .3s
        }

        .navbar-custom .nav-link:hover,
        .navbar-custom .nav-link.active {
            color: #fff !important;
            background: rgba(255, 255, 255, .12)
        }

        .navbar-custom .dropdown:hover .dropdown-menu {
            display: block;
            margin-top: 0
        }

        .navbar-custom .dropdown-menu {
            border: 0;
            border-radius: 16px;
            box-shadow: 0 18px 50px rgba(13, 59, 102, .18);
            padding: 8px;
            min-width: 210px;
            max-width: 230px;
            right: 0;
            left: auto
        }

        .navbar-custom .dropdown-item {
            border-radius: 10px;
            font-weight: 600;
            padding: 9px 12px;
            font-size: 14px
        }

        .navbar-custom .dropdown-item:hover {
            background: #f4f8fc;
            color: var(--primary-color)
        }

        .dropdown-logout {
            color: #dc3545 !important;
            font-weight: 800 !important
        }

        .dropdown-logout:hover {
            background: #ffe8e8 !important;
            color: #b02a37 !important
        }

        .btn-navbar-register {
            background: #fff;
            color: var(--primary-color);
            border-radius: 999px;
            font-weight: 800;
            padding: 9px 20px;
            transition: .3s
        }

        .btn-navbar-register:hover {
            background: #f4f8fc;
            color: var(--primary-color);
            transform: translateY(-2px)
        }

        .navbar-user-photo {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid rgba(255, 255, 255, .75)
        }

        .user-dropdown-header {
            padding: 12px 10px;
            border-bottom: 1px solid #eef2f7;
            text-align: center
        }

        .user-dropdown-photo,
        .user-dropdown-icon {
            width: 58px;
            height: 58px;
            border-radius: 50%;
            margin: 0 auto 8px
        }

        .user-dropdown-photo {
            object-fit: cover;
            border: 3px solid var(--primary-color)
        }

        .user-dropdown-icon {
            background: #f4f8fc;
            color: var(--primary-color);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px
        }

        .user-dropdown-name {
            font-weight: 800;
            color: #1f2937;
            font-size: 13px;
            margin-bottom: 2px
        }

        .user-dropdown-email {
            color: #6b7280;
            font-size: 11px;
            word-break: break-word;
            line-height: 1.4
        }

        .card {
            border: none;
            box-shadow: 0 2px 15px rgba(0, 0, 0, .05);
            border-radius: 12px
        }

        .card-header {
            background-color: white;
            border-bottom: 2px solid var(--bg-light);
            font-weight: 600
        }

        .footer {
            background-color: var(--primary-color);
            color: white;
            padding: 40px 0;
            margin-top: 60px
        }

        .footer a {
            color: rgba(255, 255, 255, .8);
            text-decoration: none
        }

        .footer a:hover {
            color: white
        }

        .footer-social {
            display: flex;
            gap: 12px;
            margin-top: 18px
        }

        .footer-social a {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: rgba(255, 255, 255, .12);
            color: white;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            transition: .3s
        }

        .footer-social a:hover {
            background: white;
            color: var(--primary-color);
            transform: translateY(-3px)
        }

        @media(max-width:991px) {
            .navbar-custom .nav-link {
                margin: 4px 0
            }

            .navbar-custom .dropdown-menu {
                max-width: 100%;
                width: 100%;
                box-shadow: none;
                margin-top: 6px
            }

            .btn-navbar-register {
                display: inline-block;
                margin-top: 6px
            }
        }
    </style>

    @stack('styles')
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="{{ route('home') }}">
                <span class="brand-icon"><i class="bi bi-house-door-fill"></i></span>
                Subali House
            </a>

            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-lg-center">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('/') || request()->is('home') ? 'active' : '' }}" href="{{ route('home') }}">
                            <i class="bi bi-house"></i> Beranda
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('kamar*') ? 'active' : '' }}" href="{{ route('rooms') }}">
                            <i class="bi bi-door-open"></i> Kamar
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('tentang') ? 'active' : '' }}" href="{{ route('about') }}">
                            <i class="bi bi-info-circle"></i> Tentang
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link {{ request()->is('kontak') ? 'active' : '' }}" href="{{ route('contact') }}">
                            <i class="bi bi-telephone"></i> Kontak
                        </a>
                    </li>

                    @auth
                    @php
                    $isAdmin = (Auth::user()->role ?? null) === 'admin' || (Auth::user()->is_admin ?? false);
                    $dashboardRoute = $isAdmin ? route('admin.dashboard') : route('user.dashboard');
                    $dashboardActive = $isAdmin ? request()->is('admin/dashboard') : request()->is('dashboard');

                    $navbarTenant = \App\Models\Tenant::where('email', Auth::user()->email)->first();
                    $navbarPhotoSrc = null;

                    if ($navbarTenant && !empty($navbarTenant->photo)) {
                    $clean = ltrim(str_replace(['storage/', 'public/'], '', $navbarTenant->photo), '/');
                    $paths = [
                    public_path($navbarTenant->photo),
                    public_path($clean),
                    public_path('uploads/profile/' . basename($clean)),
                    public_path('profile_photos/' . basename($clean)),
                    storage_path('app/public/' . $clean),
                    ];

                    foreach (array_unique($paths) as $path) {
                    if (file_exists($path) && is_file($path)) {
                    $mime = mime_content_type($path);
                    if (in_array($mime, ['image/jpeg', 'image/png'])) {
                    $navbarPhotoSrc = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
                    break;
                    }
                    }
                    }
                    }
                    @endphp

                    <li class="nav-item">
                        <a class="nav-link {{ $dashboardActive ? 'active' : '' }}" href="{{ $dashboardRoute }}">
                            <i class="bi bi-speedometer2"></i> Dashboard Saya
                        </a>
                    </li>

                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" role="button">
                            @if($navbarPhotoSrc)
                            <img src="{{ $navbarPhotoSrc }}" class="navbar-user-photo" alt="Foto Profil">
                            @else
                            <i class="bi bi-person-circle"></i>
                            @endif
                            <span>{{ Auth::user()->name }}</span>
                        </a>

                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <div class="user-dropdown-header">
                                    @if($navbarPhotoSrc)
                                    <img src="{{ $navbarPhotoSrc }}" class="user-dropdown-photo" alt="Foto Profil">
                                    @else
                                    <div class="user-dropdown-icon"><i class="bi bi-person"></i></div>
                                    @endif

                                    <div class="user-dropdown-name">{{ Auth::user()->name }}</div>
                                    <div class="user-dropdown-email">{{ Auth::user()->email }}</div>
                                </div>
                            </li>

                            @if(!$isAdmin)
                            <li><a class="dropdown-item" href="{{ route('profile') }}">Profil</a></li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            @endif

                            <li>
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="dropdown-item dropdown-logout">Logout</button>
                                </form>
                            </li>
                        </ul>
                    </li>
                    @else
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('login') }}">
                            <i class="bi bi-box-arrow-in-right"></i> Login
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="btn btn-navbar-register ms-lg-2" href="{{ route('register') }}">Daftar</a>
                    </li>
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    @if(session('success'))
    <div class="container mt-3">
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    </div>
    @endif

    @if(session('error'))
    <div class="container mt-3">
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    </div>
    @endif

    @if(session('info'))
    <div class="container mt-3">
        <div class="alert alert-info alert-dismissible fade show">
            <i class="bi bi-info-circle-fill"></i> {{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    </div>
    @endif

    <main>
        @yield('content')
    </main>

    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4 mb-md-0">
                    <h5><i class="bi bi-house-door-fill"></i> Subali House</h5>
                    <p class="mb-0">Kost modern dengan sistem keamanan canggih untuk kenyamanan dan keamanan penghuni.</p>

                    <div class="footer-social">
                        <a href="https://facebook.com" target="_blank"><i class="bi bi-facebook"></i></a>
                        <a href="https://wa.me/6281234567890" target="_blank"><i class="bi bi-whatsapp"></i></a>
                        <a href="https://instagram.com" target="_blank"><i class="bi bi-instagram"></i></a>
                    </div>
                </div>

                <div class="col-md-4 mb-4 mb-md-0">
                    <h5>Link Cepat</h5>
                    <ul class="list-unstyled">
                        <li><a href="{{ route('home') }}"><i class="bi bi-chevron-right"></i> Beranda</a></li>
                        <li><a href="{{ route('rooms') }}"><i class="bi bi-chevron-right"></i> Kamar</a></li>
                        <li><a href="{{ route('about') }}"><i class="bi bi-chevron-right"></i> Tentang</a></li>
                        <li><a href="{{ route('contact') }}"><i class="bi bi-chevron-right"></i> Kontak</a></li>
                    </ul>
                </div>

                <div class="col-md-4">
                    <h5>Kontak</h5>
                    <ul class="list-unstyled">
                        <li><i class="bi bi-telephone"></i> 0812-3456-7890</li>
                        <li><i class="bi bi-envelope"></i> subalihouse@gmail.com</li>
                        <li><i class="bi bi-geo-alt"></i> Jl. Subali RT.12/02 Slerok</li>
                        <li><i class="bi bi-geo-alt" style="visibility:hidden;"></i> Kec. Tegal Timur, Kota Tegal</li>
                    </ul>
                </div>
            </div>

            <hr class="my-4" style="border-color:rgba(255,255,255,.2);">
            <div class="row align-items-center">
                <div class="col-6 d-flex align-items-center justify-content-start">
                    <img src="{{ asset('images/uhn.png') }}" alt="Universitas Harkat Negeri" style="height:80px;margin-right:12px;">
                    <span style="font-size:0.95rem;color:#fff"><strong>Universitas Harkat Negeri</strong></span>
                </div>
                <div class="col-6 d-flex align-items-center justify-content-end">
                    <p class="mb-0" style="color:#fff">&copy; {{ date('Y') }} Subali House. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>

    @stack('scripts')
</body>

</html>