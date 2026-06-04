@extends('layouts.frontend')

@section('title', 'Pemesanan Kamar - Subali House')

@section('content')
@php
    $hargaDefault = 500000;
    $roomList = isset($rooms) ? collect($rooms) : \App\Models\Room::all();
    $selectedRoom = $selectedRoom ?? null;
    $selectedPrice = $selectedRoom->price ?? $hargaDefault;

    $authTenant = \App\Models\Tenant::where('email', Auth::user()->email)->first();

    $bookingName = old('name', Auth::user()->name ?? '');
    $bookingEmail = old('email', Auth::user()->email ?? '');
    $bookingPhone = old('phone', $authTenant->phone ?? Auth::user()->phone ?? 'Belum diisi');

    $activeBooking = $activeBooking ?? null;
@endphp

<style>
    :root{--nav:#0d3b66;--accent:#155f9e;--soft:#f4f8fc;--line:#dbe7f3;--dark:#1f2937;--muted:#6b7280}
    .booking-page{padding:48px 0;background:#f8fbff;min-height:75vh}
    .booking-head{background:#fff;border:1px solid var(--line);border-radius:24px;padding:24px;margin-bottom:24px;box-shadow:0 16px 45px rgba(13,59,102,.08)}
    .booking-title{color:var(--nav);font-weight:900;margin-bottom:6px}
    .booking-desc{color:var(--muted);margin-bottom:0}
    .booking-card{background:#fff;border:1px solid var(--line);border-radius:24px;box-shadow:0 16px 45px rgba(13,59,102,.08);overflow:hidden}
    .booking-card-header{background:var(--nav);color:#fff;padding:18px 22px}
    .booking-card-header h5{margin:0;font-weight:850;color:#fff}
    .booking-card-body{padding:24px}
    .form-label{color:var(--nav);font-size:13px;font-weight:850;margin-bottom:8px}
    .form-control,.form-select{border:1.6px solid rgba(13,59,102,.28);border-radius:14px;padding:12px 14px;font-size:14px;background:#fff}
    .form-control:focus,.form-select:focus{border-color:var(--nav);box-shadow:0 0 0 .18rem rgba(13,59,102,.13)}
    .readonly-room{background:var(--soft);border:1.6px solid rgba(13,59,102,.28);border-radius:14px;padding:12px 14px;font-size:14px;font-weight:800;color:var(--nav)}
    .summary-box{background:#fff3f3;border:1px solid rgba(220,38,38,.18);border-radius:20px;padding:20px;height:100%}
    .summary-title{font-weight:900;color:#b91c1c;margin-bottom:14px}
    .summary-row{display:flex;justify-content:space-between;gap:14px;padding:9px 0;border-bottom:1px dashed rgba(185,28,28,.18);font-size:14px}
    .summary-row span:first-child{color:#6b7280}
    .summary-row span:last-child{font-weight:800;color:#1f2937;text-align:right}
    .summary-total{display:flex;justify-content:space-between;gap:14px;margin-top:16px;padding-top:16px;border-top:2px solid rgba(185,28,28,.22)}
    .summary-total span:first-child{font-weight:900;color:#b91c1c}
    .summary-total span:last-child{font-weight:900;color:#b91c1c;font-size:20px;text-align:right}
    .info-card{background:var(--soft);border:1px solid var(--line);border-radius:18px;padding:16px;color:var(--dark);font-size:13px}
    .btn-main{background:var(--nav);border:1px solid var(--nav);color:#fff;border-radius:999px;font-weight:850;padding:12px 22px}
    .btn-main:hover{background:#092c4c;color:#fff}
    .btn-back{background:#fff;border:1px solid var(--line);color:var(--nav);border-radius:999px;font-weight:850;padding:12px 22px;text-decoration:none}
    .btn-back:hover{background:var(--soft);color:var(--nav)}

    .active-booking-alert{background:linear-gradient(135deg,#fff7ed,#fef3c7);border:2px solid #f59e0b;border-radius:24px;padding:32px;box-shadow:0 16px 45px rgba(245,158,11,.12);text-align:center}
    .active-booking-alert .alert-icon{font-size:4rem;color:#f59e0b;margin-bottom:16px;display:block}
    .active-booking-alert h3{color:#92400e;font-weight:900;margin-bottom:12px}
    .active-booking-alert p{color:#78350f;font-size:15px;margin-bottom:8px}
    .active-booking-alert .room-badge{display:inline-block;background:#f59e0b;color:#fff;border-radius:999px;padding:8px 24px;font-weight:800;font-size:18px;margin:12px 0}
    .active-booking-alert .expiry-info{background:rgba(255,255,255,.7);border-radius:14px;padding:14px 20px;display:inline-block;margin:12px 0;font-weight:700;color:#92400e}
    .active-booking-alert .btn-my-bookings{background:#0d3b66;border:none;color:#fff;border-radius:999px;font-weight:800;padding:12px 28px;text-decoration:none;display:inline-block;margin-top:16px;transition:.2s}
    .active-booking-alert .btn-my-bookings:hover{background:#092c4c;color:#fff;transform:translateY(-1px)}
</style>

<div class="booking-page">
    <div class="container">
        <div class="booking-head">
            <h2 class="booking-title"><i class="bi bi-calendar-plus"></i> Form Pemesanan Kamar</h2>
            <p class="booking-desc">
                @if($activeBooking)
                    Anda sudah memiliki kamar aktif. Tidak bisa memesan kamar lain sampai masa sewa habis.
                @elseif($selectedRoom)
                    Anda sedang memesan <strong>{{ $selectedRoom->room_number }}</strong>. Kamar sudah otomatis terisi dari halaman kamar.
                @else
                    Pilih kamar yang ingin dipesan lalu isi data pemesanan.
                @endif
            </p>
        </div>

        @if($activeBooking)
            <div class="active-booking-alert">
                <i class="bi bi-house-lock-fill alert-icon"></i>
                <h3><i class="bi bi-exclamation-triangle-fill"></i> Anda Sudah Memiliki Kamar Aktif</h3>
                <p>Anda hanya dapat memesan satu kamar pada satu waktu. Silakan tunggu masa sewa berakhir untuk memesan kamar baru.</p>

                <div class="room-badge">
                    <i class="bi bi-door-open-fill"></i> Kamar {{ $activeBooking->room->room_number ?? '-' }}
                </div>

                <div class="expiry-info">
                    <i class="bi bi-calendar-event"></i>
                    Masa sewa berakhir: <strong>{{ $activeBooking->end_date ? $activeBooking->end_date->format('d/m/Y') : 'Tidak terbatas' }}</strong>
                </div>

                <br>

                <a href="{{ route('user.bookings') }}" class="btn-my-bookings">
                    <i class="bi bi-calendar-check"></i> Lihat Pemesanan Saya
                </a>
            </div>
        @else

        @if($errors->any())
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle"></i> {{ $errors->first() }}
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger" style="border-radius:16px;border:1px solid rgba(220,38,38,.2);">
                <i class="bi bi-exclamation-triangle-fill"></i> {{ session('error') }}
            </div>
        @endif

        <form action="{{ route('booking.store') }}" method="POST" id="bookingForm">
            @csrf

            <input type="hidden" name="name" value="{{ $bookingName }}">
            <input type="hidden" name="email" value="{{ $bookingEmail }}">
            <input type="hidden" name="phone" value="{{ $bookingPhone }}">

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="booking-card">
                        <div class="booking-card-header">
                            <h5><i class="bi bi-pencil-square"></i> Data Pemesanan</h5>
                        </div>

                        <div class="booking-card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Kamar</label>

                                    @if($selectedRoom)
                                        <input type="hidden" name="room_id" value="{{ $selectedRoom->id }}">
                                        <div class="readonly-room">
                                            {{ $selectedRoom->room_number }} - Tersedia
                                        </div>
                                    @else
                                        <select name="room_id" id="room_id" class="form-select" required>
                                            <option value="" disabled selected>Pilih kamar</option>
                                            @foreach($roomList as $room)
                                                @php
                                                    $occupied = ($room->status ?? 'available') === 'occupied'
                                                        && \App\Models\Booking::where('room_id', $room->id)
                                                            ->whereIn('payment_status', ['paid', 'success', 'settlement'])
                                                            ->whereDate('start_date', '<=', now())
                                                            ->where(function ($query) {
                                                                $query->whereNull('end_date')->orWhereDate('end_date', '>=', now());
                                                            })
                                                            ->exists();

                                                    $price = $room->price ?? $hargaDefault;
                                                @endphp

                                                @if(!$occupied)
                                                    <option value="{{ $room->id }}" data-room="{{ $room->room_number }}" data-price="{{ $price }}">
                                                        {{ $room->room_number }} - Tersedia
                                                    </option>
                                                @endif
                                            @endforeach
                                        </select>
                                    @endif
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Mulai Tanggal</label>
                                    <input type="date" name="start_date" id="start_date" class="form-control" value="{{ old('start_date', date('Y-m-d')) }}" required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Durasi Sewa</label>
                                    <input type="number" name="duration_months" id="duration_months" class="form-control" value="{{ old('duration_months', 1) }}" min="1" max="12" required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Harga Per Bulan</label>
                                    <input type="text" id="price_display" class="form-control" value="Rp {{ number_format($selectedPrice, 0, ',', '.') }}" readonly>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Metode Pembayaran</label>
                                    <select name="payment_method" id="payment_method" class="form-select" required>
                                        <option value="" disabled selected>Pilih metode pembayaran</option>
                                        <option value="qris" {{ old('payment_method') == 'qris' ? 'selected' : '' }}>QRIS</option>
                                        <option value="dana" {{ old('payment_method') == 'dana' ? 'selected' : '' }}>DANA</option>
                                        <option value="shopeepay" {{ old('payment_method') == 'shopeepay' ? 'selected' : '' }}>ShopeePay</option>
                                        <option value="gopay" {{ old('payment_method') == 'gopay' ? 'selected' : '' }}>GoPay</option>
                                    </select>
                                </div>

                                <div class="col-12">
                                    <div class="info-card">
                                        <i class="bi bi-info-circle"></i>
                                        Setelah pembayaran berhasil, Anda akan mendapatkan kartu akses masuk. Anda juga dapat menambahkan foto wajah di dashboard untuk akses masuk.
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end gap-2 mt-4">
                                <a href="{{ route('rooms') }}" class="btn-back">
                                    <i class="bi bi-arrow-left"></i> Kembali
                                </a>

                                <button type="submit" class="btn btn-main">
                                    <i class="bi bi-credit-card"></i> Bayar Sekarang
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="summary-box">
                        <h5 class="summary-title"><i class="bi bi-receipt"></i> Data Pemesanan</h5>

                        <div class="summary-row">
                            <span>Kamar</span>
                            <span id="summary_room">{{ $selectedRoom->room_number ?? '-' }}</span>
                        </div>

                        <div class="summary-row">
                            <span>Mulai Tanggal</span>
                            <span id="summary_date">{{ old('start_date', date('Y-m-d')) }}</span>
                        </div>

                        <div class="summary-row">
                            <span>Sampai Tanggal</span>
                            <span id="summary_end_date">-</span>
                        </div>

                        <div class="summary-row">
                            <span>Durasi</span>
                            <span id="summary_duration">{{ old('duration_months', 1) }} bulan</span>
                        </div>

                        <div class="summary-row">
                            <span>Harga / Bulan</span>
                            <span id="summary_price">Rp {{ number_format($selectedPrice, 0, ',', '.') }}</span>
                        </div>

                        <div class="summary-row">
                            <span>Metode</span>
                            <span id="summary_method">-</span>
                        </div>

                        <div class="summary-total">
                            <span>Total</span>
                            <span id="summary_total">Rp {{ number_format($selectedPrice * old('duration_months', 1), 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        @endif {{-- end @else (no active booking) --}}
    </div>
</div>

@if(!$activeBooking)
<script>
    const selectedRoomName = @json($selectedRoom->room_number ?? null);
    let roomPrice = {{ (int) $selectedPrice }};

    function formatRupiah(value) {
        return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
    }

    function formatDate(dateValue) {
        if (!dateValue) return '-';

        const date = new Date(dateValue + 'T00:00:00');

        if (isNaN(date.getTime())) return '-';

        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');

        return year + '-' + month + '-' + day;
    }

    function getEndDate(startDate, durationMonths) {
        if (!startDate) return '-';

        const date = new Date(startDate + 'T00:00:00');

        if (isNaN(date.getTime())) return '-';

        date.setMonth(date.getMonth() + durationMonths);

        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');

        return year + '-' + month + '-' + day;
    }

    function updateSummary() {
        const roomSelect = document.getElementById('room_id');
        const durationInput = document.getElementById('duration_months');
        const dateInput = document.getElementById('start_date');
        const methodSelect = document.getElementById('payment_method');

        let roomName = selectedRoomName || '-';

        if (roomSelect && roomSelect.value) {
            const selectedOption = roomSelect.options[roomSelect.selectedIndex];
            roomName = selectedOption.dataset.room || selectedOption.textContent.trim();
            roomPrice = parseInt(selectedOption.dataset.price || 500000);
        }

        const duration = parseInt(durationInput.value || 1);
        const startDate = dateInput.value || '';
        const endDate = getEndDate(startDate, duration);
        const total = roomPrice * duration;

        let methodText = '-';
        if (methodSelect && methodSelect.value) {
            methodText = methodSelect.options[methodSelect.selectedIndex].text;
        }

        document.getElementById('summary_room').textContent = roomName;
        document.getElementById('summary_date').textContent = formatDate(startDate);
        document.getElementById('summary_end_date').textContent = endDate;
        document.getElementById('summary_duration').textContent = duration + ' bulan';
        document.getElementById('summary_price').textContent = formatRupiah(roomPrice);
        document.getElementById('summary_method').textContent = methodText;
        document.getElementById('summary_total').textContent = formatRupiah(total);
        document.getElementById('price_display').value = formatRupiah(roomPrice);
    }

    document.getElementById('duration_months').addEventListener('input', updateSummary);
    document.getElementById('start_date').addEventListener('change', updateSummary);
    document.getElementById('payment_method').addEventListener('change', updateSummary);

    const roomSelect = document.getElementById('room_id');
    if (roomSelect) {
        roomSelect.addEventListener('change', updateSummary);
    }

    updateSummary();
</script>
@endif
@endsection