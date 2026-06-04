@extends('layouts.frontend')

@section('title', 'Dashboard - Subali House')

@section('content')
@php
    $bulan=[1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];

    $tgl=function($d)use($bulan){
        if(!$d)return '-';
        $d=\Carbon\Carbon::parse($d);
        return $d->format('d').' '.$bulan[(int)$d->format('m')].' '.$d->format('Y');
    };

    $tglJam=function($d)use($bulan){
        if(!$d)return '-';
        $d=\Carbon\Carbon::parse($d);
        return $d->format('d').' '.$bulan[(int)$d->format('m')].' '.$d->format('Y').', '.$d->format('H:i');
    };

    $sisaHari=function($d){
        if(!$d)return 0;
        return max(0,(int)floor(now()->diffInDays(\Carbon\Carbon::parse($d),false)));
    };

    $toCollection=function($data){
        if(!$data)return collect();
        return method_exists($data,'items') ? collect($data->items()) : collect($data);
    };

    $isPaid=function($booking){
        return in_array($booking->payment_status ?? null,['paid','success','settlement']);
    };

    $isRoomActive=function($booking)use($isPaid){
        if(!$booking || !$isPaid($booking) || empty($booking->room))return false;
        if(($booking->room->status ?? null) !== 'occupied')return false;
        if($booking->start_date && \Carbon\Carbon::parse($booking->start_date)->startOfDay()->gt(now()))return false;
        if($booking->end_date && \Carbon\Carbon::parse($booking->end_date)->endOfDay()->lt(now()))return false;
        return true;
    };

    $bookingHistory=$toCollection($bookingHistory ?? $bookings ?? collect())
        ->filter(fn($b)=>$isPaid($b) && !in_array($b->payment_status ?? null,['pending','cancelled','canceled','expired','failed','failure','deny']))
        ->values();

    $recentAccess=$toCollection($recentAccess ?? $accessLogs ?? $latestAccessLogs ?? collect());

    $selectedBooking=collect([$currentBooking ?? null,$booking ?? null])
        ->merge($bookingHistory)
        ->first(fn($b)=>$isRoomActive($b));

    // Gunakan rfid_code sebagai identifier utama kartu akses
    $kodeKartu=$tenant->rfid_code ?? $tenant->rfid_uid ?? null;
    // nomorKartu: untuk tampilan nomor kartu fisik (access_card_number)
    // Jika rfid_code ada, anggap kartu sudah terdaftar
    $nomorKartu=$kodeKartu ?? ($tenant->access_card_number ?? null);
    $wajahTerdaftar=!empty($tenant->face_encoding) || !empty($tenant->face_id) || !empty($tenant->face_image);
@endphp

<style>
    :root{--nav:#0d3b66;--accent:#155f9e;--soft:#f4f8fc;--line:#dbe7f3;--dark:#1f2937;--muted:#6b7280}
    .dashboard-title,.stat-icon{color:var(--nav)!important}
    .dashboard-card,.quick-card,.access-info-card{border:1px solid var(--line);border-radius:20px;box-shadow:0 16px 45px rgba(13,59,102,.08);overflow:hidden}
    .dashboard-header{background:linear-gradient(135deg,var(--nav),var(--accent));color:white}
    .dashboard-header h5{color:white;font-weight:800}
    .card-header{background:var(--soft);border-bottom:1px solid var(--line)}
    .card-header h5{color:var(--nav);font-weight:800}
    .btn-main,.badge-main{background:var(--nav);border-color:var(--nav);color:white}
    .btn-main{border-radius:999px;font-weight:700}
    .btn-main:hover{background:#092c4c;color:white}
    .btn-outline-main{border:1px solid var(--nav);color:var(--nav);border-radius:999px;font-weight:700}
    .btn-outline-main:hover{background:var(--nav);color:white}
    .quick-card{transition:.3s}
    .quick-card:hover{transform:translateY(-5px)}
    .table th{color:var(--nav);font-size:13px;text-transform:uppercase}
    .room-click{color:var(--nav);font-weight:800;cursor:pointer;text-decoration:none}
    .room-click:hover,.link-main:hover{color:var(--accent)}
    .link-main{color:var(--nav);font-weight:700;text-decoration:none}
    .form-control{border:1px solid rgba(13,59,102,.35);border-radius:12px}
    .form-control:focus{border-color:var(--nav);box-shadow:0 0 0 .2rem rgba(13,59,102,.14)}
    .modal-content{border:0;border-radius:22px;box-shadow:0 25px 80px rgba(13,59,102,.22)}
    .modal-header{background:linear-gradient(135deg,var(--nav),var(--accent));color:white;border:0}
    .modal-title{font-weight:800}
    .access-info-card{background:#fff;margin-bottom:24px}
    .access-info-head{background:var(--soft);border-bottom:1px solid var(--line);padding:16px 18px}
    .access-info-head h5{color:var(--nav);font-weight:850;margin:0}
    .access-info-body{padding:18px}
    .access-box{border:1px solid var(--line);background:#fff;border-radius:16px;padding:16px;height:100%}
    .access-box-icon{width:42px;height:42px;border-radius:14px;background:var(--soft);color:var(--nav);display:flex;align-items:center;justify-content:center;font-size:20px;margin-bottom:10px}
    .access-box-title{font-weight:850;color:var(--dark);margin-bottom:5px}
    .access-box-text{color:var(--muted);font-size:13px;margin-bottom:12px}
    .card-number{display:inline-block;background:var(--nav);color:#fff;border-radius:999px;padding:7px 13px;font-weight:800;font-size:13px}
</style>

<div class="container py-4">
    <div class="row align-items-center mb-4">
        <div class="col-md-8">
            <h2 class="dashboard-title"><i class="bi bi-house-door"></i> Selamat Datang, {{ Auth::user()->name }}!</h2>
            <p class="text-muted mb-0">Kelola akun dan pemesanan kost Anda di Subali House</p>
        </div>
        <div class="col-md-4 text-md-end">
            <a href="{{ route('booking.create') }}" class="btn btn-main px-4">
                <i class="bi bi-calendar-plus"></i> Booking Kamar Baru
            </a>
        </div>
    </div>

    @if($selectedBooking)
        <div class="card dashboard-card mb-4">
            <div class="card-header dashboard-header">
                <h5 class="mb-0"><i class="bi bi-check-circle"></i> Status Penghuni Aktif</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <p class="text-muted mb-1">Kamar</p>
                        <h4 id="detailKamar">{{ $selectedBooking->room->room_number ?? '-' }}</h4>
                    </div>
                    <div class="col-md-3">
                        <p class="text-muted mb-1">Periode</p>
                        <h5 id="detailMulai">{{ $tgl($selectedBooking->start_date) }}</h5>
                        <small id="detailSelesai">s/d {{ $selectedBooking->end_date ? $tgl($selectedBooking->end_date) : 'Tidak terbatas' }}</small>
                    </div>
                    <div class="col-md-3">
                        <p class="text-muted mb-1">Sisa Hari</p>
                        <h4 id="detailSisa">{{ $sisaHari($selectedBooking->end_date) }} hari</h4>
                    </div>
                    <div class="col-md-3">
                        <p class="text-muted mb-1">Status Bayar</p>
                        <span id="detailStatus" class="badge bg-success fs-6">LUNAS</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="access-info-card" id="accessInfoCard">
            <div class="access-info-head d-flex justify-content-between align-items-center">
                <h5><i class="bi bi-shield-lock"></i> Akses Kamar Anda</h5>
                <span class="badge bg-success">Pembayaran Berhasil</span>
            </div>

            <div class="access-info-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="access-box">
                            <div class="access-box-icon"><i class="bi bi-credit-card"></i></div>
                            <div class="access-box-title">Nomor Kartu Anda</div>

                            @if($kodeKartu)
                                <p class="access-box-text">Kartu RFID Anda sudah terdaftar dan siap digunakan untuk akses masuk.</p>
                                <div class="card-number mb-2">
                                    <i class="bi bi-credit-card-fill me-1"></i>
                                    {{ $kodeKartu }}
                                </div>
                                @if($tenant->access_card_number && $tenant->access_card_number !== $kodeKartu)
                                    <p class="small text-muted mb-0">Nomor Kartu: {{ $tenant->access_card_number }}</p>
                                @endif
                                <span class="badge bg-success mt-1"><i class="bi bi-check-circle-fill"></i> RFID Aktif</span>
                            @else
                                <p class="access-box-text">Kartu RFID belum tersedia. Admin akan segera menetapkan RFID untuk akses pintu Anda.</p>
                                <span class="badge bg-warning text-dark"><i class="bi bi-clock"></i> Menunggu RFID dari Admin</span>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="access-box">
                            <div class="access-box-icon"><i class="bi bi-person-bounding-box"></i></div>
                            <div class="access-box-title">Daftarkan Wajah Anda</div>

                            @if($wajahTerdaftar)
                                <p class="access-box-text">Wajah Anda sudah terdaftar untuk akses masuk.</p>
                                <span class="badge bg-success">Akses Wajah Aktif</span>
                            @else
                                <p class="access-box-text">Daftarkan wajah agar bisa akses masuk menggunakan scan wajah.</p>
                                <div class="d-flex gap-2 flex-wrap">
                                    <a href="{{ route('face.register') }}" class="btn btn-sm btn-main">
                                        <i class="bi bi-person-bounding-box"></i> Daftarkan Wajah
                                    </a>

                                    <button type="button" class="btn btn-sm btn-outline-main" id="btnNantiWajah">
                                        Nanti
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="alert alert-warning mb-4">
            <i class="bi bi-exclamation-triangle"></i>
            <strong>Belum ada kamar aktif.</strong>
            <a href="{{ route('booking.create') }}" class="alert-link">Booking kamar sekarang!</a>
        </div>
    @endif

    <div class="row mb-4 g-3">
        <div class="col-md-3">
            <div class="card quick-card text-center h-100">
                <div class="card-body">
                    <i class="bi bi-credit-card stat-icon" style="font-size:2.5rem"></i>
                    <h5 class="mt-2">Akses Kartu</h5>
                    @if($kodeKartu)
                        <span class="badge bg-success mb-2"><i class="bi bi-check-circle-fill"></i> Terdaftar</span>
                        <p class="small text-muted mb-0 fw-bold" style="letter-spacing:1px;">{{ $kodeKartu }}</p>
                    @else
                        <span class="badge bg-secondary mb-2">Belum Terdaftar</span>
                        <div><small class="text-muted">Tunggu admin assign RFID</small></div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card quick-card text-center h-100">
                <div class="card-body">
                    <i class="bi bi-person-badge stat-icon" style="font-size:2.5rem"></i>
                    <h5 class="mt-2">Akses Wajah</h5>
                    @if($wajahTerdaftar)
                        <span class="badge bg-success mb-2">Aktif</span>
                        <p class="small text-muted mb-0">Wajah terdaftar</p>
                    @else
                        <span class="badge bg-secondary mb-2">Belum</span>
                        <div class="mt-2"><a href="{{ route('face.register') }}" class="small link-main">Daftarkan wajah</a></div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card quick-card text-center h-100">
                <div class="card-body">
                    <i class="bi bi-calendar-check stat-icon" style="font-size:2.5rem"></i>
                    <h5 class="mt-2">Pemesanan</h5>
                    <span class="badge badge-main mb-2">{{ $bookingHistory->count() }}</span>
                    <p class="small text-muted mb-0">Total pemesanan lunas</p>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card quick-card text-center h-100">
                <div class="card-body">
                    <i class="bi bi-shield-lock stat-icon" style="font-size:2.5rem"></i>
                    <h5 class="mt-2">Akses Pintu</h5>
                    <span class="badge badge-main mb-2">{{ $recentAccess->count() }}</span>
                    <p class="small text-muted mb-0">Akses terakhir</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card dashboard-card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-calendar-check"></i> Riwayat Pemesanan</h5>
            <a href="{{ route('my.bookings') }}" class="btn btn-sm btn-outline-main">Lihat Semua</a>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Kamar</th>
                            <th>Tanggal</th>
                            <th>Durasi</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Perpanjang Bulan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($bookingHistory as $booking)
                            <tr>
                                <td>
                                    <span class="room-click"
                                          data-room="{{ $booking->room->room_number ?? '-' }}"
                                          data-start="{{ $tgl($booking->start_date) }}"
                                          data-end="s/d {{ $booking->end_date ? $tgl($booking->end_date) : 'Tidak terbatas' }}"
                                          data-days="{{ $sisaHari($booking->end_date) }} hari"
                                          data-status="LUNAS">
                                        {{ $booking->room->room_number ?? '-' }}
                                    </span>
                                </td>
                                <td>{{ $tgl($booking->start_date) }}</td>
                                <td>{{ $booking->duration_months }} bulan</td>
                                <td>Rp {{ number_format($booking->total_amount,0,',','.') }}</td>
                                <td><span class="badge bg-success">Lunas</span></td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline-main" data-bs-toggle="modal" data-bs-target="#extendModal{{ $booking->id }}">
                                        Tambah
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-4">Belum ada pemesanan lunas</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @foreach($bookingHistory as $booking)
        <div class="modal fade" id="extendModal{{ $booking->id }}" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form action="{{ route('my.booking.extend',$booking) }}" method="POST" class="extend-form">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title">Tambah Bulan - {{ $booking->room->room_number ?? '-' }}</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>

                        <div class="modal-body">
                            <label class="form-label fw-bold">Tambah Bulan</label>
                            <input type="number" name="duration_months" class="form-control extend-month mb-3" value="1" min="1" max="12" data-price="{{ $booking->room->price ?? 500000 }}" required>

                            <label class="form-label fw-bold">Total Tambahan</label>
                            <div class="fs-5 fw-bold extend-total" style="color:var(--nav)">
                                Rp {{ number_format($booking->room->price ?? 500000,0,',','.') }}
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-main px-4">Tambah Bulan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach

    <div class="card dashboard-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-shield-lock"></i> Akses Pintu Terakhir</h5>
            <a href="{{ route('access.logs') }}" class="btn btn-sm btn-outline-main">Lihat Semua</a>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Tanggal & Waktu</th>
                            <th>Metode</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentAccess as $log)
                            <tr>
                                <td>{{ $tglJam($log->created_at) }}</td>
                                <td>
                                    @if($log->access_method=='rfid')
                                        <span class="badge badge-main"><i class="bi bi-credit-card"></i> Kartu</span>
                                    @elseif($log->access_method=='face')
                                        <span class="badge badge-main"><i class="bi bi-person-badge"></i> Wajah</span>
                                    @else
                                        <span class="badge bg-secondary">{{ $log->access_method }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($log->access_status=='success')
                                        <span class="badge bg-success"><i class="bi bi-check"></i> Berhasil</span>
                                    @else
                                        <span class="badge bg-danger"><i class="bi bi-x"></i> Ditolak</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center py-4">Belum ada akses</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    function formatRupiah(value){
        return 'Rp '+value.toLocaleString('id-ID');
    }

    document.querySelectorAll('.extend-month').forEach(input=>{
        const update=()=>{
            const form=input.closest('.extend-form');
            const total=form.querySelector('.extend-total');
            const bulan=parseInt(input.value)||1;
            const harga=parseInt(input.dataset.price)||500000;
            total.textContent=formatRupiah(bulan*harga);
        };

        ['input','keyup','change'].forEach(e=>input.addEventListener(e,update));
        update();
    });

    document.querySelectorAll('.room-click').forEach(item=>{
        item.addEventListener('click',function(){
            const detailKamar=document.getElementById('detailKamar');
            const detailMulai=document.getElementById('detailMulai');
            const detailSelesai=document.getElementById('detailSelesai');
            const detailSisa=document.getElementById('detailSisa');
            const detailStatus=document.getElementById('detailStatus');

            if(!detailKamar || !detailMulai || !detailSelesai || !detailSisa || !detailStatus)return;

            detailKamar.textContent=this.dataset.room;
            detailMulai.textContent=this.dataset.start;
            detailSelesai.textContent=this.dataset.end;
            detailSisa.textContent=this.dataset.days;
            detailStatus.textContent=this.dataset.status;
        });
    });

    const btnNanti=document.getElementById('btnNantiWajah');
    if(btnNanti){
        btnNanti.addEventListener('click',function(){
            const card=document.getElementById('accessInfoCard');
            if(card)card.style.display='none';
        });
    }
</script>
@endsection