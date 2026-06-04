@extends('layouts.frontend')

@section('title', 'Kamar - Subali House')

@section('content')
    @php
        $isRoomOccupied = function ($room) {
            if (($room->status ?? 'available') !== 'occupied') {
                return false;
            }

            return \App\Models\Booking::where('room_id', $room->id)
                ->whereIn('payment_status', ['paid', 'success', 'settlement'])
                ->whereDate('start_date', '<=', now())
                ->where(function ($query) {
                    $query->whereNull('end_date')
                        ->orWhereDate('end_date', '>=', now());
                })
                ->exists();
        };

        $sortedRooms = $rooms->sortBy(function ($room) use ($isRoomOccupied) {
            preg_match('/\d+/', $room->room_number, $match);
            $number = isset($match[0]) ? (int) $match[0] : 999;
            $statusOrder = $isRoomOccupied($room) ? 1 : 0;
            return sprintf('%d-%03d', $statusOrder, $number);
        });
    @endphp

    <style>
        :root {
            --nav: #0d3b66;
            --accent: #155f9e;
            --soft: #f4f8fc;
            --line: #dbe7f3;
            --dark: #1f2937;
            --muted: #6b7280
        }

        .rooms-page {
            background: #fff;
            color: var(--dark)
        }

        .rooms-hero {
            min-height: 55vh;
            background: url('{{ asset('images/background/background1.jpg') }}') center/cover no-repeat;
            position: relative;
            display: flex;
            align-items: flex-end;
            overflow: hidden;
            transition: 1s ease
        }

        .rooms-hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(to bottom, rgba(13, 59, 102, .20), rgba(13, 59, 102, .78))
        }

        .rooms-hero::after {
            content: "";
            position: absolute;
            top: -12%;
            left: -8%;
            width: 4%;
            height: 124%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, .18), transparent);
            transform: rotate(12deg);
            animation: shine 8s ease-in-out infinite
        }

        @keyframes shine {
            0% {
                left: -8%
            }

            50% {
                left: 108%
            }

            100% {
                left: 108%
            }
        }

        .rooms-hero-content {
            position: relative;
            z-index: 2;
            color: #fff;
            padding: 95px 0 80px
        }

        .hero-text-box {
            max-width: 760px
        }

        .luxury-label {
            display: inline-flex;
            align-items: center;
            gap: 14px;
            color: #fff;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 18px
        }

        .luxury-label::before {
            content: "";
            width: 44px;
            height: 1px;
            background: #fff
        }

        .rooms-title {
            font-size: 58px;
            line-height: 1.08;
            font-weight: 800;
            max-width: 760px;
            margin-bottom: 16px;
            text-shadow: 0 4px 22px rgba(0, 0, 0, .35)
        }

        .rooms-desc {
            color: #fff;
            font-size: 19px;
            line-height: 1.9;
            max-width: 650px;
            margin: 0;
            text-shadow: 0 3px 16px rgba(0, 0, 0, .35);
            font-weight: 500
        }

        .filter-box {
            background: #fff;
            border: 1px solid var(--line);
            box-shadow: 0 24px 70px rgba(13, 59, 102, .12);
            padding: 28px;
            margin-top: -46px;
            position: relative;
            z-index: 4;
            border-radius: 26px
        }

        .form-label {
            color: var(--nav);
            font-size: 14px;
            font-weight: 800;
            letter-spacing: 1.2px;
            text-transform: uppercase
        }

        .form-control,
        .form-select {
            border: 1px solid rgba(13, 59, 102, .35);
            border-radius: 16px;
            padding: 14px 16px;
            background: #fcfdff
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--nav);
            box-shadow: 0 0 0 .2rem rgba(13, 59, 102, .14)
        }

        .btn-main {
            background: var(--nav);
            border: 1px solid var(--nav);
            color: #fff;
            border-radius: 999px;
            padding: 13px 22px;
            font-size: 13px;
            font-weight: 800;
            text-transform: uppercase
        }

        .btn-main:hover {
            background: #092c4c;
            color: #fff
        }

        .section-pad {
            padding: 80px 0
        }

        .section-title {
            color: var(--dark);
            font-size: 42px;
            font-weight: 800;
            margin-bottom: 10px
        }

        .section-desc {
            color: var(--muted);
            line-height: 1.8;
            max-width: 650px
        }

        .section-label {
            display: inline-flex;
            align-items: center;
            gap: 14px;
            color: var(--nav);
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 18px
        }

        .section-label::before {
            content: "";
            width: 44px;
            height: 1px;
            background: var(--nav)
        }

        .room-card {
            height: 100%;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 28px;
            overflow: hidden;
            transition: .3s;
            box-shadow: 0 14px 38px rgba(13, 59, 102, .07)
        }

        .room-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 28px 70px rgba(13, 59, 102, .15);
            border-color: rgba(13, 59, 102, .25)
        }

        .room-image {
            height: 260px;
            overflow: hidden;
            background: #eef4fa;
            position: relative
        }

        .room-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: .5s
        }

        .room-card:hover .room-image img {
            transform: scale(1.07)
        }

        .room-badge {
            position: absolute;
            top: 16px;
            right: 16px;
            font-size: 11px;
            font-weight: 800;
            padding: 8px 13px;
            border-radius: 999px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #fff;
            box-shadow: 0 10px 28px rgba(0, 0, 0, .18)
        }

        .room-badge.available {
            background: #16a34a
        }

        .room-badge.occupied {
            background: #6b7280
        }

        .room-body {
            padding: 26px
        }

        .room-name {
            font-size: 23px;
            font-weight: 800;
            margin-bottom: 8px;
            color: var(--dark)
        }

        .room-price {
            color: var(--accent);
            font-weight: 800;
            margin-bottom: 18px
        }

        .btn-outline-main {
            border: 1px solid var(--nav);
            color: var(--nav);
            border-radius: 999px;
            padding: 11px;
            font-weight: 800;
            width: 100%
        }

        .btn-outline-main:hover {
            background: var(--nav);
            color: #fff
        }

        .empty-box {
            border: 1px solid var(--line);
            background: var(--soft);
            border-radius: 24px;
            padding: 60px 20px;
            text-align: center
        }

        @media (max-width:991px) {
            .rooms-title {
                font-size: 42px
            }

            .rooms-desc {
                font-size: 17px
            }

            .section-pad {
                padding: 60px 0
            }

            .filter-box {
                margin-top: 0
            }
        }
    </style>

    <div class="rooms-page">
        <section class="rooms-hero" id="roomsHero">
            <div class="container rooms-hero-content">
                <div class="hero-text-box">
                    <div class="luxury-label">Subali House Room</div>
                    <h1 class="rooms-title">Pilih kamar yang nyaman untuk tinggal lebih tenang.</h1>
                    <p class="rooms-desc">Temukan kamar tersedia dengan akses modern, lingkungan aman, dan fasilitas harian
                        yang mendukung aktivitas Anda.</p>
                </div>
            </div>
        </section>

        <div class="container">
            <div class="filter-box">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">Status</label>
                        <select id="statusFilter" class="form-select">
                            <option value="">Semua</option>
                            <option value="available">Tersedia</option>
                            <option value="occupied">Ditempati</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Cari Kamar</label>
                        <input type="text" id="searchInput" class="form-control" placeholder="Ketik nomor kamar...">
                    </div>

                    <div class="col-md-3">
                        <button type="button" class="btn btn-main w-100" onclick="filterRooms()">
                            <i class="bi bi-search"></i> Cari
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <section class="section-pad">
            <div class="container">
                <div class="mb-5">
                    <div class="section-label">Kamar & Kenyamanan</div>
                    <h2 class="section-title">Daftar Kamar</h2>
                    <p class="section-desc mb-0">Pilih kamar sesuai kebutuhan Anda dan lakukan booking dengan mudah.</p>
                </div>

                <div class="row g-4" id="roomsGrid">
                    @forelse($sortedRooms as $room)
                        @php
                            preg_match('/\d+/', $room->room_number, $match);
                            $roomNumber = isset($match[0]) ? (int) $match[0] : 1;
                            $roomImage = 'images/rooms/kamar' . $roomNumber . '.jpg';
                            $occupied = $isRoomOccupied($room);
                            $displayStatus = $occupied ? 'occupied' : 'available';
                        @endphp

                        <div class="col-md-6 col-lg-3 room-card-wrapper" data-status="{{ $displayStatus }}"
                            data-room="{{ str_replace('Kamar ', '', strtolower($room->room_number)) }}"
                            data-room-full="{{ strtolower($room->room_number) }}">
                            <div class="room-card">
                                <div class="room-image">
                                    <img src="{{ asset('images/rooms/kamar' . $roomNumber . '.jpg') }}" alt="{{ $room->room_number }}">

                                    @if(!$occupied)
                                        <div class="room-badge available">Tersedia</div>
                                    @else
                                        <div class="room-badge occupied">Ditempati</div>
                                    @endif
                                </div>

                                <div class="room-body">
                                    <h5 class="room-name">{{ $room->room_number }}</h5>
                                    <div class="room-price">Rp 500.000/bulan</div>

                                    @if(!$occupied)
                                        <a href="{{ route('booking.create', ['room_id' => $room->id]) }}"
                                            class="btn btn-outline-main">Pesan Kamar</a>
                                    @else
                                        <button class="btn btn-secondary w-100 rounded-pill fw-bold" disabled>Tidak
                                            Tersedia</button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="empty-box">
                                <i class="bi bi-inbox text-muted" style="font-size:4rem;"></i>
                                <h4 class="text-muted mt-3">Belum ada kamar tersedia</h4>
                            </div>
                        </div>
                    @endforelse
                </div>

                <div id="noRoomsMessage" class="empty-box mt-4" style="display:none;">
                    <i class="bi bi-info-circle text-muted" style="font-size:4rem;"></i>
                    <h4 class="text-muted mt-3">Tidak ada kamar</h4>
                    <p class="text-muted mb-0">Silakan pilih filter lain</p>
                </div>
            </div>
        </section>
    </div>

    <script>
        function filterRooms() {
            const status = document.getElementById('statusFilter').value;
            const search = document.getElementById('searchInput').value.trim().toLowerCase();
            const cards = document.querySelectorAll('.room-card-wrapper');
            let visibleCount = 0;

            cards.forEach(card => {
                const statusMatch = status === '' || card.dataset.status === status;
                const searchMatch = search === '' || card.dataset.room === search || card.dataset.roomFull === search;
                card.style.display = statusMatch && searchMatch ? 'block' : 'none';
                if (statusMatch && searchMatch) visibleCount++;
            });

            document.getElementById('noRoomsMessage').style.display = visibleCount === 0 ? 'block' : 'none';
            document.getElementById('roomsGrid').style.display = visibleCount === 0 ? 'none' : 'flex';
        }

        document.getElementById('searchInput').addEventListener('keypress', function (e) {
            if (e.key === 'Enter') filterRooms();
        });

        const heroImages = [
            "{{ asset('images/background/background1.jpg') }}",
            "{{ asset('images/background/background2.jpg') }}"
        ];

        let heroIndex = 0;
        setInterval(() => {
            heroIndex = (heroIndex + 1) % heroImages.length;
            document.getElementById('roomsHero').style.backgroundImage = `url('${heroImages[heroIndex]}')`;
        }, 7000);
    </script>
@endsection