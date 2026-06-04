@extends('layouts.frontend')

@section('title', 'Tentang - Subali House')

@section('content')
<style>
    :root {
        --nav: #0d3b66;
        --accent: #155f9e;
        --dark: #172033;
        --muted: #6b7280;
        --soft: #f4f8fc;
        --line: #dbe7f3;
    }

    .about-page {
        background: #fff;
        color: var(--dark);
        overflow: hidden;
    }

    .about-hero,
    .section-gap {
        padding: 80px 0;
    }

    .about-hero {
        position: relative;
    }

    .about-hero::before {
        content: "";
        position: absolute;
        width: 340px;
        height: 340px;
        border-radius: 50%;
        background: var(--soft);
        top: 40px;
        right: -130px;
    }

    .about-hero .container {
        position: relative;
        z-index: 1;
    }

    .small-label {
        display: inline-flex;
        align-items: center;
        gap: 12px;
        color: var(--accent);
        font-size: 12px;
        font-weight: 800;
        letter-spacing: 2px;
        text-transform: uppercase;
        margin-bottom: 20px;
    }

    .small-label::before {
        content: "";
        width: 42px;
        height: 1px;
        background: var(--accent);
    }

    .hero-title {
        font-size: 56px;
        line-height: 1.08;
        font-weight: 800;
        letter-spacing: -1.8px;
        margin-bottom: 24px;
    }

    .hero-title span,
    .section-title span {
        color: var(--nav);
        font-style: italic;
    }

    .hero-desc,
    .section-desc,
    .concept-card p,
    .experience-item p,
    .contact-item p,
    .small-cta p {
        color: var(--muted);
        line-height: 1.8;
        margin-bottom: 0;
    }

    .hero-desc {
        font-size: 16px;
        max-width: 590px;
    }

    .hero-actions {
        display: flex;
        gap: 14px;
        flex-wrap: wrap;
        margin-top: 34px;
    }

    .btn-dark-luxury,
    .btn-line-luxury {
        border-radius: 999px;
        padding: 12px 26px;
        font-weight: 700;
    }

    .btn-dark-luxury {
        background: var(--nav);
        color: #fff;
        border: 1px solid var(--nav);
    }

    .btn-dark-luxury:hover {
        background: #092c4c;
        color: #fff;
    }

    .btn-line-luxury {
        color: var(--nav);
        border: 1px solid var(--nav);
        background: #fff;
    }

    .btn-line-luxury:hover {
        background: var(--nav);
        color: #fff;
    }

    .image-frame {
        position: relative;
        padding: 18px;
        border: 1px solid var(--line);
        border-radius: 34px;
        background: #fff;
    }

    .image-frame::after {
        content: "";
        position: absolute;
        width: 120px;
        height: 120px;
        border-right: 2px solid var(--nav);
        border-bottom: 2px solid var(--nav);
        right: -16px;
        bottom: -16px;
        border-radius: 0 0 30px 0;
        z-index: -1;
    }

    .image-frame img,
    .image-placeholder {
        width: 100%;
        height: 500px;
        object-fit: cover;
        border-radius: 24px;
        display: block;
    }

    .image-placeholder {
        background: var(--soft);
        color: var(--nav);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 5rem;
    }

    .section-title {
        font-size: 38px;
        line-height: 1.25;
        font-weight: 800;
        letter-spacing: -0.8px;
        margin-bottom: 18px;
    }

    .concept-card,
    .experience-box,
    .quote-box,
    .small-cta {
        border: 1px solid var(--line);
        border-radius: 28px;
    }

    .concept-card {
        height: 100%;
        padding: 32px 28px;
        background: linear-gradient(180deg, #fff, #f7fbff);
        transition: 0.3s;
    }

    .concept-card:hover,
    .feature-hover:hover {
        transform: translateY(-6px);
        box-shadow: 0 24px 60px rgba(13, 59, 102, 0.10);
    }

    .concept-no {
        color: var(--accent);
        font-weight: 800;
        letter-spacing: 2px;
        margin-bottom: 18px;
    }

    .concept-card h4 {
        font-size: 23px;
        font-weight: 800;
        margin-bottom: 13px;
    }

    .experience-box {
        background: var(--soft);
        padding: 42px;
    }

    .experience-list {
        margin-top: 30px;
    }

    .experience-item {
        display: flex;
        gap: 18px;
        padding: 22px 0;
        border-bottom: 1px solid var(--line);
    }

    .experience-item:last-child {
        border-bottom: 0;
    }

    .experience-icon,
    .contact-icon {
        width: 48px;
        height: 48px;
        min-width: 48px;
        border-radius: 50%;
        background: #fff;
        color: var(--nav);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 21px;
    }

    .experience-item h5,
    .contact-item h6,
    .small-cta h3 {
        font-weight: 800;
    }

    .quote-box {
        height: 100%;
        padding: 42px;
        background: #fff;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .quote-mark {
        font-family: Georgia, serif;
        font-size: 78px;
        line-height: 1;
        color: var(--nav);
    }

    .quote-text {
        font-size: 22px;
        line-height: 1.75;
        font-weight: 600;
        margin-bottom: 26px;
    }

    .quote-sign {
        color: var(--accent);
        letter-spacing: 1.5px;
        text-transform: uppercase;
        font-size: 12px;
        font-weight: 800;
    }

    .contact-panel {
        border-top: 1px solid var(--line);
        border-bottom: 1px solid var(--line);
        padding: 44px 0;
    }

    .contact-item {
        display: flex;
        gap: 16px;
        align-items: flex-start;
    }

    .small-cta {
        background: var(--nav);
        color: #fff;
        padding: 30px;
        max-width: 430px;
        margin-left: auto;
    }

    .small-cta p {
        color: rgba(255,255,255,0.78);
        margin-bottom: 20px;
    }

    @media (max-width: 991px) {
        .about-hero,
        .section-gap {
            padding: 60px 0;
        }

        .hero-title {
            font-size: 40px;
        }

        .image-frame img,
        .image-placeholder {
            height: 380px;
        }

        .experience-box,
        .quote-box {
            padding: 30px;
        }

        .small-cta {
            max-width: 100%;
            margin-left: 0;
            margin-top: 28px;
        }
    }
</style>

<div class="about-page">
    <section class="about-hero">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <div class="small-label">Tentang Subali House</div>
                    <h1 class="hero-title">
                        Hunian tenang dengan sentuhan <span>elegan</span> di Kota Tegal.
                    </h1>
                    <p class="hero-desc">
                        Subali House dirancang sebagai tempat tinggal yang bersih, tenang, dan praktis.
                        Setiap sudut dibuat sederhana namun berkelas, menghadirkan pengalaman kost yang terasa lebih nyaman untuk pulang, beristirahat, dan memulai hari.
                    </p>

                    <div class="hero-actions">
                        <a href="{{ route('booking.create') }}" class="btn btn-dark-luxury">
                            <i class="bi bi-calendar-check me-1"></i> Booking Sekarang
                        </a>
                        <a href="{{ route('rooms') }}" class="btn btn-line-luxury">
                            <i class="bi bi-door-open me-1"></i> Lihat Kamar
                        </a>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="image-frame">
                        @php
                            $aboutImage = 'images/rooms/kamar1.jpg';
                        @endphp

                        @if(file_exists(public_path($aboutImage)))
                            <img src="{{ asset($aboutImage) }}" alt="Subali House">
                        @else
                            <div class="image-placeholder">
                                <i class="bi bi-house-door"></i>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section-gap pt-0">
        <div class="container">
            <div class="mb-5">
                <div class="small-label">Konsep Hunian</div>
                <h2 class="section-title">Bukan sekadar kost, tapi ruang tinggal yang <span>tertata.</span></h2>
                <p class="section-desc">Kami menghadirkan suasana yang rapi, akses yang mudah, dan lingkungan yang mendukung aktivitas harian penghuni.</p>
            </div>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="concept-card feature-hover">
                        <div class="concept-no">01</div>
                        <h4>Lokasi Strategis</h4>
                        <p>Berada di Jl. Subali RT.12/02 Slerok, Tegal Timur, Kota Tegal, dekat dengan kebutuhan harian.</p>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="concept-card feature-hover">
                        <div class="concept-no">02</div>
                        <h4>Akses Modern</h4>
                        <p>RFID Card dan Face Recognition membantu penghuni mengakses kamar dengan lebih praktis dan aman.</p>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="concept-card feature-hover">
                        <div class="concept-no">03</div>
                        <h4>Suasana Nyaman</h4>
                        <p>Ruang tinggal dibuat bersih, sederhana, dan tenang agar penghuni merasa lebih betah setiap hari.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section-gap pt-0">
        <div class="container">
            <div class="row g-4 align-items-stretch">
                <div class="col-lg-7">
                    <div class="experience-box h-100">
                        <div class="small-label">Pengalaman Tinggal</div>
                        <h2 class="section-title">Detail kecil yang membuat tinggal terasa lebih mudah.</h2>
                        <p class="section-desc">
                            Subali House menggabungkan kenyamanan kamar, akses pintar, dan lingkungan yang tenang untuk menunjang aktivitas penghuni.
                        </p>

                        <div class="experience-list">
                            <div class="experience-item">
                                <div class="experience-icon"><i class="bi bi-person-badge"></i></div>
                                <div>
                                    <h5>Face Recognition</h5>
                                    <p>Akses kamar menggunakan wajah yang sudah terdaftar pada sistem.</p>
                                </div>
                            </div>

                            <div class="experience-item">
                                <div class="experience-icon"><i class="bi bi-credit-card"></i></div>
                                <div>
                                    <h5>RFID Card</h5>
                                    <p>Kartu akses khusus untuk masuk kamar dengan lebih cepat dan praktis.</p>
                                </div>
                            </div>

                            <div class="experience-item">
                                <div class="experience-icon"><i class="bi bi-shield-check"></i></div>
                                <div>
                                    <h5>Lingkungan Terjaga</h5>
                                    <p>Area kost dibuat tertib agar penghuni merasa lebih aman dan nyaman.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="quote-box">
                        <div class="quote-mark">“</div>
                        <div class="quote-text">
                            Tempat tinggal yang baik tidak perlu ramai. Cukup bersih, tenang, aman, dan membuat penghuni ingin pulang.
                        </div>
                        <div class="quote-sign">Subali House Residence</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section-gap pt-0">
        <div class="container">
            <div class="contact-panel">
                <div class="row g-4 align-items-center">
                    <div class="col-lg-7">
                        <div class="small-label">Lokasi & Kontak</div>
                        <h2 class="section-title mb-4">Kenali Subali House lebih dekat.</h2>

                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="contact-item">
                                    <div class="contact-icon"><i class="bi bi-geo-alt"></i></div>
                                    <div>
                                        <h6>Alamat</h6>
                                        <p>Jl. Subali RT.12/02 Slerok, Kec. Tegal Timur, Kota Tegal, Jawa Tengah</p>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="contact-item">
                                    <div class="contact-icon"><i class="bi bi-phone"></i></div>
                                    <div>
                                        <h6>Telepon</h6>
                                        <p>0812-3456-7890</p>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="contact-item">
                                    <div class="contact-icon"><i class="bi bi-envelope"></i></div>
                                    <div>
                                        <h6>Email</h6>
                                        <p>info@subalihouse.com</p>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="contact-item">
                                    <div class="contact-icon"><i class="bi bi-clock"></i></div>
                                    <div>
                                        <h6>Jam Layanan</h6>
                                        <p>Senin - Sabtu: 08.00 - 20.00</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="small-cta">
                            <h3>Mulai dari kamar yang tepat.</h3>
                            <p>Pilih kamar tersedia dan lakukan booking untuk tinggal lebih nyaman di Subali House.</p>
                            <a href="{{ route('rooms') }}" class="btn btn-light rounded-pill px-4 fw-bold">
                                Lihat Kamar
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection