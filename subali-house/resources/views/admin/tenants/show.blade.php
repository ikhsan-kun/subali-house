@extends('layouts.admin')

@section('title', 'Detail Penghuni - Admin Subali House')
@section('page-title', 'Detail Penghuni')
@section('breadcrumb', 'Penghuni')

@section('content')
<div class="row">
    <!-- Profile Card -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body text-center">
                @if($tenant->photo)
                    <img src="{{ asset('storage/' . $tenant->photo) }}" class="rounded-circle mb-3" width="120" height="120" style="object-fit: cover;">
                @else
                    <div class="bg-secondary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 120px; height: 120px;">
                        <i class="bi bi-person text-white" style="font-size: 4rem;"></i>
                    </div>
                @endif
                <h4>{{ $tenant->name }}</h4>
                <p class="text-muted">{{ $tenant->email }}</p>
                
                @if($tenant->status == 'active')
                    <span class="badge bg-success mb-3">Aktif</span>
                @elseif($tenant->status == 'pending')
                    <span class="badge bg-warning mb-3">Pending</span>
                @else
                    <span class="badge bg-secondary mb-3">Tidak Aktif</span>
                @endif

                <hr>
                
                <div class="text-start">
                    <p><i class="bi bi-telephone me-2"></i> {{ $tenant->phone }}</p>
                    @if($tenant->address)
                        <p><i class="bi bi-geo-alt me-2"></i> {{ $tenant->address }}</p>
                    @endif
                    @if($tenant->room)
                        <p><i class="bi bi-door-open me-2"></i> Kamar {{ $tenant->room->room_number }}</p>
                    @endif
                    @if($tenant->rfid_code)
                        <p><i class="bi bi-credit-card me-2"></i> RFID: {{ $tenant->rfid_code }}</p>
                    @endif
                </div>

                <hr>

                <div class="d-grid gap-2">
                    <a href="{{ route('admin.tenants.access-logs', $tenant) }}" class="btn btn-info btn-sm">
                        <i class="bi bi-shield-lock"></i> Log Akses
                    </a>
                    @if(!$tenant->rfid_code)
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#rfidModal">
                            <i class="bi bi-credit-card"></i> Daftarkan RFID
                        </button>
                    @endif
                    <a href="{{ route('admin.faces.manage', $tenant) }}" class="btn btn-secondary btn-sm">
                        <i class="bi bi-person-badge"></i> Kelola Face
                    </a>
                    <form action="{{ route('admin.tenants.reset-rfid', $tenant) }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100" onclick="return confirm('Reset RFID?')">
                            <i class="bi bi-x-circle"></i> Reset RFID
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Details & History -->
    <div class="col-lg-8">
        <!-- Access Statistics -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h6 class="text-muted mb-2">Total Pemesanan</h6>
                        <h3>{{ $bookingStats['total'] }}</h3>
                        <span class="badge bg-success">{{ $bookingStats['paid'] }} Lunas</span>
                        <span class="badge bg-warning">{{ $bookingStats['pending'] }} Pending</span>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h6 class="text-muted mb-2">Akses Pintu</h6>
                        <h3>{{ $accessStats['total'] }}</h3>
                        <span class="badge bg-success">{{ $accessStats['success'] }} Berhasil</span>
                        <span class="badge bg-danger">{{ $accessStats['denied'] }} Ditolak</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Bookings -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-calendar-check me-2"></i>Riwayat Pemesanan</h5>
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
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($tenant->bookings as $booking)
                            <tr>
                                <td>{{ $booking->room->room_number ?? '-' }}</td>
                                <td>{{ $booking->start_date->format('d/m/Y') }} - {{ $booking->end_date ? $booking->end_date->format('d/m/Y') : '-' }}</td>
                                <td>{{ $booking->duration_months }} bulan</td>
                                <td>Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</td>
                                <td>
                                    @if($booking->payment_status == 'paid')
                                        <span class="badge bg-success">Lunas</span>
                                    @elseif($booking->payment_status == 'pending')
                                        <span class="badge bg-warning">Pending</span>
                                    @else
                                        <span class="badge bg-secondary">{{ $booking->payment_status }}</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-3">Belum ada pemesanan</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Recent Access Logs -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-shield-lock me-2"></i>Akses Terakhir</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Metode</th>
                                <th>Status</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($tenant->accessLogs->take(10) as $log)
                            <tr>
                                <td>{{ $log->created_at->format('d/m/Y H:i') }}</td>
                                <td>
                                    @if($log->access_method == 'rfid')
                                        <span class="badge bg-info">RFID</span>
                                    @elseif($log->access_method == 'face')
                                        <span class="badge bg-primary">Face</span>
                                    @else
                                        <span class="badge bg-secondary">{{ $log->access_method }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($log->access_status == 'success')
                                        <span class="badge bg-success">Berhasil</span>
                                    @else
                                        <span class="badge bg-danger">Ditolak</span>
                                    @endif
                                </td>
                                <td>{{ $log->notes ?? '-' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center py-3">Belum ada akses</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- RFID Registration Modal -->
<div class="modal fade" id="rfidModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('admin.tenants.register-rfid', $tenant) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Daftarkan RFID</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Kode RFID</label>
                        <input type="text" name="rfid_code" class="form-control" placeholder="Masukkan kode RFID" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection