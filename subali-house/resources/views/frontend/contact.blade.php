@extends('layouts.frontend')

@section('title', 'Kontak - Subali House')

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

    .contact-page {
        background: #fff;
        color: var(--dark);
        overflow: hidden;
    }

    .contact-hero {
        padding: 80px 0 45px;
        position: relative;
    }

    .contact-hero::before {
        content: "";
        position: absolute;
        width: 340px;
        height: 340px;
        border-radius: 50%;
        background: var(--soft);
        top: -140px;
        right: -120px;
        z-index: 0;
    }

    .contact-hero .container {
        position: relative;
        z-index: 1;
    }

    .contact-title {
        font-size: 48px;
        font-weight: 850;
        letter-spacing: -1px;
        color: var(--dark);
        margin-bottom: 12px;
    }

    .contact-title i,
    .map-title i {
        color: var(--nav);
    }

    .contact-subtitle {
        color: var(--muted);
        font-size: 17px;
        margin-bottom: 0;
    }

    .contact-layout {
        padding-bottom: 70px;
    }

    .glass-card,
    .map-card {
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 30px;
        box-shadow: 0 26px 80px rgba(13, 59, 102, 0.08);
        overflow: hidden;
    }

    .info-card {
        background: linear-gradient(145deg, #0d3b66, #155f9e);
        color: #fff;
        height: 100%;
        position: relative;
    }

    .info-card::after {
        content: "";
        position: absolute;
        width: 190px;
        height: 190px;
        border-radius: 50%;
        border: 1px solid rgba(255,255,255,0.22);
        right: -75px;
        bottom: -75px;
    }

    .card-inner {
        padding: 34px;
        position: relative;
        z-index: 1;
    }

    .section-heading {
        font-size: 25px;
        font-weight: 850;
        margin-bottom: 28px;
        color: #fff;
    }

    .form-card .section-heading {
        color: var(--dark);
    }

    .contact-info-item {
        display: flex;
        gap: 16px;
        padding: 20px 0;
        border-bottom: 1px solid rgba(255,255,255,0.22);
    }

    .contact-info-item:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }

    .contact-icon {
        width: 50px;
        height: 50px;
        min-width: 50px;
        border-radius: 50%;
        background: #fff;
        color: var(--nav);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 21px;
        box-shadow: 0 12px 30px rgba(0,0,0,0.12);
    }

    .contact-info-item h5 {
        font-size: 17px;
        font-weight: 850;
        margin-bottom: 7px;
        color: #fff;
    }

    .contact-info-item p {
        color: rgba(255,255,255,0.94);
        margin-bottom: 0;
        line-height: 1.75;
        font-size: 15px;
        font-weight: 500;
    }

    .form-card {
        height: 100%;
        border: 1px solid rgba(13, 59, 102, 0.18);
    }

    .form-label {
        font-weight: 800;
        color: var(--nav);
        margin-bottom: 8px;
        font-size: 14px;
    }

    .form-control {
        border: 2px solid rgba(13, 59, 102, 0.45);
        border-radius: 16px;
        padding: 14px 16px;
        color: var(--dark);
        background: #ffffff;
        font-weight: 500;
        box-shadow: 0 8px 22px rgba(13, 59, 102, 0.05);
        transition: 0.25s;
    }

    .form-control::placeholder {
        color: #94a3b8;
    }

    .form-control:hover {
        border-color: rgba(13, 59, 102, 0.75);
        background: #fcfdff;
    }

    .form-control:focus {
        border-color: var(--nav);
        box-shadow: 0 0 0 0.22rem rgba(13, 59, 102, 0.16);
        background: #fff;
    }

    textarea.form-control {
        resize: none;
    }

    .btn-contact {
        background: var(--nav);
        border: 1px solid var(--nav);
        color: #fff;
        border-radius: 999px;
        padding: 13px 22px;
        font-weight: 800;
        transition: 0.3s;
    }

    .btn-contact:hover {
        background: #092c4c;
        color: #fff;
        transform: translateY(-2px);
    }

    .map-title {
        padding: 22px 28px;
        margin: 0;
        font-weight: 800;
        color: var(--dark);
        border-bottom: 1px solid var(--line);
        background: var(--soft);
    }

    .map-frame {
        width: 100%;
        height: 380px;
        border: 0;
        display: block;
        filter: grayscale(8%) contrast(96%);
    }

    @media (max-width: 991px) {
        .contact-hero {
            padding: 60px 0 35px;
        }

        .contact-title {
            font-size: 36px;
        }

        .card-inner {
            padding: 26px;
        }

        .map-frame {
            height: 330px;
        }
    }
</style>

<div class="contact-page">
    <section class="contact-hero">
        <div class="container text-center">
            <h1 class="contact-title">
                <i class="bi bi-telephone"></i> Hubungi Kami
            </h1>
            <p class="contact-subtitle">Ada pertanyaan? Jangan ragu untuk menghubungi kami</p>
        </div>
    </section>

    <section class="contact-layout">
        <div class="container">
            <div class="row g-4 align-items-stretch">
                <div class="col-lg-5">
                    <div class="glass-card info-card">
                        <div class="card-inner">
                            <h4 class="section-heading">Informasi Kontak</h4>

                            <div class="contact-info-item">
                                <div class="contact-icon"><i class="bi bi-geo-alt"></i></div>
                                <div>
                                    <h5>Alamat</h5>
                                    <p>Jl. Subali RT.12/02 Slerok, Kelurahan<br>Kecamatan, Kota Tegal 12345</p>
                                </div>
                            </div>

                            <div class="contact-info-item">
                                <div class="contact-icon"><i class="bi bi-telephone"></i></div>
                                <div>
                                    <h5>Telepon</h5>
                                    <p>0812-3456-7890</p>
                                </div>
                            </div>

                            <div class="contact-info-item">
                                <div class="contact-icon"><i class="bi bi-envelope"></i></div>
                                <div>
                                    <h5>Email</h5>
                                    <p>info@subalihouse.com</p>
                                </div>
                            </div>

                            <div class="contact-info-item">
                                <div class="contact-icon"><i class="bi bi-clock"></i></div>
                                <div>
                                    <h5>Jam Operasional</h5>
                                    <p>Senin - Sabtu: 08.00 - 20.00<br>Minggu: 10.00 - 18.00</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="glass-card form-card">
                        <div class="card-inner">
                            <h4 class="section-heading">Kirim Pesan</h4>

                            @if(session('success'))
                                <div class="alert alert-success">
                                    <i class="bi bi-check-circle"></i> {{ session('success') }}
                                </div>
                            @endif

                            <form action="{{ route('contact.submit') }}" method="POST">
                                @csrf

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Nama</label>
                                        <input type="text" name="name" class="form-control" placeholder="Masukkan nama" required>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" name="email" class="form-control" placeholder="Masukkan email" required>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Telepon</label>
                                    <input type="text" name="phone" class="form-control" placeholder="Masukkan nomor telepon">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Subjek</label>
                                    <input type="text" name="subject" class="form-control" placeholder="Masukkan subjek" required>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label">Pesan</label>
                                    <textarea name="message" class="form-control" rows="5" placeholder="Tulis pesan Anda" required></textarea>
                                </div>

                                <button type="submit" class="btn btn-contact w-100">
                                    <i class="bi bi-send"></i> Kirim Pesan
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="map-card mt-4">
                <h5 class="map-title"><i class="bi bi-map"></i> Lokasi</h5>
                <iframe
                    class="map-frame"
                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3961.123456789!2d109.123456789!3d-6.876543210!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zNsKwNTInMzAuMyJTIDEwOcKwMDcnMjQuMiJF!5e0!3m2!1sen!2sid!4v1234567890"
                    allowfullscreen=""
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade">
                </iframe>
            </div>
        </div>
    </section>
</div>
@endsection