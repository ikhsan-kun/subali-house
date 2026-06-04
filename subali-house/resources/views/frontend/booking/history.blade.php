@extends('layouts.frontend')

@section('title', 'Pemesanan Saya - Subali House')

@section('content')
@php
    $bulan=[1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
    $tgl=fn($d)=>$d?$d->format('d').' '.$bulan[(int)$d->format('m')].' '.$d->format('Y'):'-';

    // Check if user has active booking
    $tenant = \App\Models\Tenant::where('email', Auth::user()->email)->first();
    $hasActiveBooking = $tenant
        ? \App\Models\Booking::where('tenant_id', $tenant->id)->active()->exists()
        : false;
@endphp

<style>
    :root{--nav:#0d3b66;--accent:#155f9e;--line:#dbe7f3;--soft:#f4f8fc;--green:#059669;--red:#dc2626;--amber:#d97706}
    .page-title{color:var(--nav);font-weight:800}
    .booking-card{border:1px solid var(--line);border-radius:22px;box-shadow:0 16px 45px rgba(13,59,102,.08);overflow:hidden;transition:.2s}
    .booking-card:hover{box-shadow:0 20px 55px rgba(13,59,102,.14);transform:translateY(-2px)}

    .booking-card.status-pending{border-left:5px solid var(--amber)}
    .booking-card.status-paid{border-left:5px solid var(--green)}
    .booking-card.status-failed{border-left:5px solid var(--red)}
    .booking-card.status-expired{border-left:5px solid #9ca3af}

    .btn-main{background:var(--nav);border-color:var(--nav);color:white;border-radius:999px;font-weight:700}
    .btn-main:hover{background:#092c4c;color:white}
    .btn-outline-main{border:1px solid var(--nav);color:var(--nav);border-radius:999px;font-weight:700}
    .btn-outline-main:hover{background:var(--nav);color:white}
    .price-text{color:var(--accent);font-weight:800}

    .badge-pending{background:rgba(217,119,6,.12);color:var(--amber);font-weight:700;border:1px solid rgba(217,119,6,.3)}
    .badge-paid{background:rgba(5,150,105,.12);color:var(--green);font-weight:700;border:1px solid rgba(5,150,105,.3)}
    .badge-failed{background:rgba(220,38,38,.12);color:var(--red);font-weight:700;border:1px solid rgba(220,38,38,.3)}
    .badge-expired{background:rgba(107,114,128,.12);color:#6b7280;font-weight:700;border:1px solid rgba(107,114,128,.3)}
    .badge-settlement{background:rgba(5,150,105,.12);color:var(--green);font-weight:700;border:1px solid rgba(5,150,105,.3)}

    .btn-pay-now{background:var(--amber);border-color:var(--amber);color:white;border-radius:999px;font-weight:700;animation:pulse 2s infinite}
    .btn-pay-now:hover{background:#b45309;border-color:#b45309;color:white}
    @keyframes pulse{0%,100%{box-shadow:0 0 0 0 rgba(217,119,6,.4)}70%{box-shadow:0 0 0 8px rgba(217,119,6,0)}}

    .pending-alert{background:rgba(217,119,6,.08);border:1px solid rgba(217,119,6,.25);border-radius:16px;padding:16px 20px;margin-bottom:20px}
    .pending-alert i{color:var(--amber);font-size:1.2rem}

    .filter-pills .nav-link{border-radius:999px;color:#6b7280;font-weight:600;padding:8px 20px;margin:0 4px;font-size:.9rem}
    .filter-pills .nav-link.active{background:var(--nav);color:white}
</style>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="page-title"><i class="bi bi-calendar-check"></i> Pemesanan Saya</h2>
        @if(!$hasActiveBooking)
            <a href="{{ route('booking.create') }}" class="btn btn-main"><i class="bi bi-plus"></i> Booking Baru</a>
        @else
            <span class="badge bg-success rounded-pill px-3 py-2" style="font-size:.85rem;">
                <i class="bi bi-house-check-fill"></i> Kamar Aktif
            </span>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success"><i class="bi bi-check-circle"></i> {{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> {{ session('error') }}</div>
    @endif

    @if(session('info'))
        <div class="alert alert-info"><i class="bi bi-info-circle"></i> {{ session('info') }}</div>
    @endif

    {{-- Notifikasi jika ada booking pending --}}
    @php
        $pendingCount = $bookings->where('payment_status', 'pending')->count();
    @endphp

    @if($pendingCount > 0)
        <div class="pending-alert d-flex align-items-center gap-3">
            <i class="bi bi-exclamation-circle-fill"></i>
            <div>
                <strong>Anda memiliki {{ $pendingCount }} pembayaran yang belum diselesaikan.</strong>
                <p class="mb-0 small text-muted">Segera lakukan pembayaran agar kamar Anda bisa diaktifkan.</p>
            </div>
        </div>
    @endif

    {{-- Filter Tabs --}}
    <ul class="nav filter-pills mb-4" id="statusFilter">
        <li class="nav-item">
            <a class="nav-link active" href="#" data-filter="all">Semua</a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="#" data-filter="pending">
                <i class="bi bi-clock"></i> Pending
                @if($pendingCount > 0)<span class="badge bg-warning text-dark ms-1">{{ $pendingCount }}</span>@endif
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="#" data-filter="paid">
                <i class="bi bi-check-circle"></i> Lunas
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="#" data-filter="failed">
                <i class="bi bi-x-circle"></i> Gagal/Expired
            </a>
        </li>
    </ul>

    @forelse($bookings as $booking)
        @php
            $status = $booking->payment_status;
            $filterClass = in_array($status, ['failed', 'deny', 'cancel', 'expire', 'expired']) ? 'failed' : $status;
            $cardClass = match(true) {
                in_array($status, ['paid', 'success', 'settlement', 'capture']) => 'status-paid',
                $status === 'pending' => 'status-pending',
                in_array($status, ['failed', 'deny', 'cancel']) => 'status-failed',
                in_array($status, ['expire', 'expired']) => 'status-expired',
                default => '',
            };
        @endphp

        <div class="card booking-card {{ $cardClass }} mb-3" data-status="{{ $filterClass }}">
            <div class="card-body">
                <div class="row align-items-center g-3">
                    {{-- Nomor Kamar --}}
                    <div class="col-md-2">
                        <small class="text-muted d-block">Kamar</small>
                        <h4 class="mb-0">{{ $booking->room->room_number ?? '-' }}</h4>
                    </div>

                    {{-- Periode --}}
                    <div class="col-md-3">
                        <small class="text-muted d-block">Periode</small>
                        <span>{{ $tgl($booking->start_date) }}</span>
                        @if($booking->end_date)
                            <br><small class="text-muted">s/d {{ $tgl($booking->end_date) }}</small>
                        @endif
                    </div>

                    {{-- Durasi --}}
                    <div class="col-md-1">
                        <small class="text-muted d-block">Durasi</small>
                        <span>{{ $booking->duration_months }} bln</span>
                    </div>

                    {{-- Total --}}
                    <div class="col-md-2">
                        <small class="text-muted d-block">Total</small>
                        <span class="price-text">Rp {{ number_format($booking->total_amount,0,',','.') }}</span>
                    </div>

                    {{-- Status Badge --}}
                    <div class="col-md-2">
                        <small class="text-muted d-block">Status</small>
                        @if(in_array($status, ['paid', 'success', 'settlement', 'capture']))
                            <span class="badge badge-paid rounded-pill px-3 py-2">
                                <i class="bi bi-check-circle-fill"></i> Lunas
                            </span>
                        @elseif($status === 'pending')
                            <span class="badge badge-pending rounded-pill px-3 py-2">
                                <i class="bi bi-clock-fill"></i> Menunggu
                            </span>
                        @elseif(in_array($status, ['failed', 'deny', 'cancel']))
                            <span class="badge badge-failed rounded-pill px-3 py-2">
                                <i class="bi bi-x-circle-fill"></i> Gagal
                            </span>
                        @elseif(in_array($status, ['expire', 'expired']))
                            <span class="badge badge-expired rounded-pill px-3 py-2">
                                <i class="bi bi-clock-history"></i> Expired
                            </span>
                        @else
                            <span class="badge bg-secondary rounded-pill px-3 py-2">{{ ucfirst($status) }}</span>
                        @endif
                    </div>

                    {{-- Action Buttons --}}
                    <div class="col-md-2 text-end">
                        @if($status === 'pending')
                            <a href="{{ route('payment.show', $booking) }}" class="btn btn-sm btn-pay-now mb-1">
                                <i class="bi bi-credit-card"></i> Bayar
                            </a>
                        @endif
                        <a href="{{ route('my.booking.detail', $booking) }}" class="btn btn-sm btn-outline-main">
                            <i class="bi bi-eye"></i> Detail
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="card booking-card">
            <div class="card-body text-center py-5">
                <i class="bi bi-inbox text-muted" style="font-size:4rem"></i>
                <h4 class="text-muted mt-3">Belum ada pemesanan</h4>
                <p class="text-muted">Ayo booking kamar kost Anda sekarang!</p>
                <a href="{{ route('booking.create') }}" class="btn btn-main"><i class="bi bi-calendar-plus"></i> Booking Sekarang</a>
            </div>
        </div>
    @endforelse

    @if($bookings->hasPages())
        <div class="d-flex justify-content-center mt-4">{{ $bookings->links() }}</div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const filterLinks = document.querySelectorAll('#statusFilter .nav-link');
    const cards = document.querySelectorAll('.booking-card[data-status]');

    filterLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();

            // Toggle active class
            filterLinks.forEach(l => l.classList.remove('active'));
            this.classList.add('active');

            const filter = this.dataset.filter;

            cards.forEach(card => {
                if (filter === 'all') {
                    card.style.display = '';
                } else {
                    card.style.display = card.dataset.status === filter ? '' : 'none';
                }
            });
        });
    });
});
</script>
@endpush