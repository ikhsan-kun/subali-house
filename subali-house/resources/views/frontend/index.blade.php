@extends('layouts.frontend')

@section('title', 'Beranda - Subali House')

@section('content')
<style>
    :root{--nav:#0d3b66;--accent:#155f9e;--soft:#f4f8fc;--line:#dbe7f3;--dark:#1f2937;--muted:#6b7280}
    .home-page{background:#fff;color:var(--dark)}
    .hero-luxury{min-height:88vh;background:url('{{ asset('images/background/background1.jpg') }}') center/cover no-repeat;position:relative;display:flex;align-items:flex-end;overflow:hidden;transition:1s ease}
    .hero-luxury::before{content:"";position:absolute;inset:0;background:linear-gradient(to bottom,rgba(13,59,102,.20),rgba(13,59,102,.78))}
    .hero-luxury::after{content:"";position:absolute;top:-12%;left:-8%;width:4%;height:124%;background:linear-gradient(90deg,transparent,rgba(255,255,255,.18),transparent);transform:rotate(12deg);animation:shine 8s ease-in-out infinite}
    @keyframes shine{0%{left:-8%}50%{left:108%}100%{left:108%}}
    .hero-content{position:relative;z-index:2;color:#fff;padding:120px 0 110px}
    .luxury-label{display:inline-flex;align-items:center;gap:14px;color:var(--nav);font-size:12px;font-weight:800;letter-spacing:2px;text-transform:uppercase;margin-bottom:22px}
    .luxury-label::before{content:"";width:44px;height:1px;background:var(--nav)}
    .hero-label{color:#fff;text-shadow:0 4px 18px rgba(0,0,0,.55)}
    .hero-label::before{background:#fff}
    .hero-title{font-size:68px;line-height:1.05;font-weight:850;max-width:850px;margin-bottom:24px;color:#fff;text-shadow:0 7px 30px rgba(0,0,0,.55)}
    .hero-desc{font-size:18px;line-height:1.9;color:#fff;max-width:650px;margin-bottom:34px;font-weight:500;text-shadow:0 5px 24px rgba(0,0,0,.55)}
    .btn-modern{border-radius:999px;padding:14px 32px;font-size:13px;font-weight:850;text-transform:uppercase;letter-spacing:.5px;box-shadow:0 16px 40px rgba(0,0,0,.22)}
    .btn-main{background:#fff;border:2px solid #fff;color:var(--nav)}
    .btn-main:hover{background:var(--nav);border-color:var(--nav);color:#fff}
    .btn-outline-light-custom{background:rgba(255,255,255,.16);border:2px solid #fff;color:#fff;backdrop-filter:blur(4px)}
    .btn-outline-light-custom:hover{background:#fff;color:var(--nav)}
    .section-pad{padding:90px 0}
    .section-title{font-size:42px;font-weight:800;color:var(--dark)}
    .section-desc{color:var(--muted);line-height:1.8}
    .intro-meta{display:grid;grid-template-columns:repeat(3,1fr);border:1px solid var(--line);margin-top:45px}
    .meta-item{padding:30px;text-align:center;border-right:1px solid var(--line);background:#fff}
    .meta-item:last-child{border-right:0}
    .meta-icon{width:54px;height:54px;border-radius:50%;background:var(--soft);color:var(--nav);display:inline-flex;align-items:center;justify-content:center;font-size:25px;margin-bottom:14px}
    .meta-number{font-size:34px;font-weight:800;color:var(--nav);line-height:1}
    .meta-text{color:var(--muted);font-size:13px;font-weight:700;margin-top:8px;text-transform:uppercase;letter-spacing:1px}
    .room-section{background:linear-gradient(180deg,#f7fbff,#eef6fd)}
    .room-card,.feature-card,.facility-item{background:#fff;border:1px solid var(--line);transition:.3s}
    .room-card{border-radius:26px;overflow:hidden}
    .room-card:hover,.feature-card:hover{transform:translateY(-6px);box-shadow:0 20px 55px rgba(13,59,102,.10)}
    .room-img{height:240px;overflow:hidden;position:relative;background:#eef4fa}
    .room-img img{width:100%;height:100%;object-fit:cover}
    .room-badge{position:absolute;top:16px;right:16px;background:#16a34a;color:#fff;font-size:11px;font-weight:800;padding:8px 12px;border-radius:999px}
    .room-price{color:var(--accent);font-weight:800}
    .experience-grid,.facility-grid{display:grid;gap:28px}
    .experience-grid{grid-template-columns:1fr 1fr}
    .feature-large{min-height:460px;background:url('{{ asset('images/rooms/kamar1.jpg') }}') center/cover no-repeat;position:relative;border-radius:28px;overflow:hidden}
    .feature-large::before{content:"";position:absolute;inset:0;background:linear-gradient(to top,rgba(13,59,102,.68),rgba(13,59,102,.08))}
    .feature-caption{position:absolute;left:32px;right:32px;bottom:32px;color:#fff}
    .feature-card{padding:26px;display:flex;gap:18px;border-radius:24px}
    .feature-icon{width:48px;height:48px;min-width:48px;border-radius:50%;background:var(--soft);color:var(--nav);display:flex;align-items:center;justify-content:center;font-size:22px}
    .facility-grid{grid-template-columns:repeat(4,1fr);border:1px solid var(--line);gap:0;border-radius:24px;overflow:hidden}
    .facility-item{padding:34px 24px;border-width:0 1px 0 0}
    .facility-item i{font-size:34px;color:var(--nav);margin-bottom:22px}
    @media(max-width:991px){
        .hero-title{font-size:44px}
        .intro-meta,.experience-grid,.facility-grid{grid-template-columns:1fr}
        .meta-item,.facility-item{border-right:0;border-bottom:1px solid var(--line)}
        .section-pad{padding:65px 0}
    }
</style>

<div class="home-page">
    <section class="hero-luxury" id="homeHero">
        <div class="container hero-content">
            <div class="luxury-label hero-label">Subali House Room</div>
            <h1 class="hero-title">Selamat datang di Subali House</h1>
            <p class="hero-desc">Buka pintu kamar pakai kartu atau scan wajah. Mudah, aman, dan nyaman untuk tinggal setiap hari.</p>

            <div class="d-flex gap-3 flex-wrap">
                <a href="{{ route('booking.create') }}" class="btn btn-modern btn-main">Pesan Kamar</a>
                <a href="{{ route('rooms') }}" class="btn btn-modern btn-outline-light-custom">Lihat Kamar</a>
            </div>
        </div>
    </section>

    <section class="section-pad">
        <div class="container">
            <div class="luxury-label">Sebuah Hunian Modern</div>
            <h2 class="section-title mb-3">Subali House menghadirkan tempat tinggal yang bersih, aman, dan tertata.</h2>
            <p class="section-desc">Kami menggabungkan kenyamanan kamar, akses pintar, dan fasilitas harian agar penghuni dapat tinggal lebih praktis tanpa kehilangan rasa tenang.</p>

            <div class="intro-meta">
                <div class="meta-item">
                    <div class="meta-icon"><i class="bi bi-house-door"></i></div>
                    <div class="meta-number">12</div>
                    <div class="meta-text">Total Kamar</div>
                </div>
                <div class="meta-item">
                    <div class="meta-icon"><i class="bi bi-check-circle"></i></div>
                    <div class="meta-number">{{ $availableRooms->count() }}</div>
                    <div class="meta-text">Tersedia</div>
                </div>
                <div class="meta-item">
                    <div class="meta-icon"><i class="bi bi-person-fill"></i></div>
                    <div class="meta-number">{{ 12 - $availableRooms->count() }}</div>
                    <div class="meta-text">Ditempati</div>
                </div>
            </div>
        </div>
    </section>

    <section class="section-pad room-section">
        <div class="container">
            <div class="d-flex justify-content-between align-items-end gap-3 flex-wrap mb-4">
                <div>
                    <div class="luxury-label">Kamar & Kenyamanan</div>
                    <h2 class="section-title mb-2">Kamar Tersedia</h2>
                    <p class="section-desc mb-0">Pilih kamar yang nyaman dengan harga ramah dan akses modern.</p>
                </div>
                <a href="{{ route('rooms') }}" class="fw-bold text-decoration-none" style="color:var(--nav)">Lihat Semua Kamar</a>
            </div>

            <div class="row g-4">
                @forelse($availableRooms->take(4) as $index => $room)
                    <div class="col-md-6 col-lg-3">
                        <div class="room-card h-100">
                            <div class="room-img">
                                @php $roomImage = 'images/rooms/kamar' . ($index + 1) . '.jpg'; @endphp
                                @if(file_exists(public_path($roomImage)))
                                    <img src="{{ asset($roomImage) }}" alt="{{ $room->room_number }}">
                                @endif
                                <div class="room-badge">Tersedia</div>
                            </div>
                            <div class="p-4">
                                <h5 class="fw-bold">{{ $room->room_number }}</h5>
                                <div class="room-price mb-3">Rp 500.000/bulan</div>
                                <a href="{{ route('booking.create', ['room_id' => $room->id]) }}" class="btn btn-modern btn-main w-100">Pesan Kamar</a>
                            </div>
                        </div>
                    </div>
                @empty
                    <p>Tidak ada kamar</p>
                @endforelse
            </div>
        </div>
    </section>

    <section class="section-pad">
        <div class="container">
            <div class="experience-grid">
                <div class="feature-large">
                    <div class="feature-caption">
                        <h3 class="fw-bold">Nyaman untuk pulang.</h3>
                        <p>Kamar bersih, lingkungan tenang, dan akses yang dibuat praktis untuk penghuni.</p>
                    </div>
                </div>

                <div class="d-grid gap-3">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="bi bi-shield-check"></i></div>
                        <div>
                            <h5 class="fw-bold">Aman & Terjamin</h5>
                            <p class="section-desc mb-0">Buka pintu kamar pakai kartu atau scan wajah. Tidak perlu kunci lagi!</p>
                        </div>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon"><i class="bi bi-cash-coin"></i></div>
                        <div>
                            <h5 class="fw-bold">Harga Murah</h5>
                            <p class="section-desc mb-0">Cuma Rp 500.000 per bulan sudah termasuk WiFi dan air.</p>
                        </div>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon"><i class="bi bi-heart"></i></div>
                        <div>
                            <h5 class="fw-bold">Nyaman</h5>
                            <p class="section-desc mb-0">Kamar bersih, WiFi kenceng, dan lingkungan aman.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section-pad">
        <div class="container">
            <div class="luxury-label">Fasilitas Lengkap</div>
            <h2 class="section-title mb-4">Semua kebutuhan harian sudah siap.</h2>

            <div class="facility-grid">
                <div class="facility-item">
                    <i class="bi bi-droplet"></i>
                    <h5 class="fw-bold">Air PAM 24 Jam</h5>
                    <p class="section-desc mb-0">Air bersih tersedia setiap hari.</p>
                </div>
                <div class="facility-item">
                    <i class="bi bi-lightning"></i>
                    <h5 class="fw-bold">Listrik 24 Jam</h5>
                    <p class="section-desc mb-0">Aktivitas tetap nyaman kapan saja.</p>
                </div>
                <div class="facility-item">
                    <i class="bi bi-p-circle"></i>
                    <h5 class="fw-bold">Parkir Motor</h5>
                    <p class="section-desc mb-0">Area parkir rapi untuk penghuni.</p>
                </div>
                <div class="facility-item">
                    <i class="bi bi-wifi"></i>
                    <h5 class="fw-bold">WiFi Gratis</h5>
                    <p class="section-desc mb-0">Internet tersedia untuk kebutuhan harian.</p>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
    const backgrounds = [
        "{{ asset('images/background/background1.jpg') }}",
        "{{ asset('images/background/background2.jpg') }}"
    ];

    let bgIndex = 0;

    setInterval(() => {
        bgIndex = (bgIndex + 1) % backgrounds.length;
        document.getElementById('homeHero').style.backgroundImage = `url('${backgrounds[bgIndex]}')`;
    }, 7000);
</script>
@endsection