@extends('layouts.admin')

@section('title', 'Kelola Pembayaran - Admin Subali House')
@section('page-title', 'Kelola Pembayaran')
@section('breadcrumb', 'Pembayaran')

@section('content')
<div class="card">
    <div class="card-header">
        <h4 class="mb-0">Daftar Pembayaran</h4>
    </div>
    <div class="card-body">
        <!-- Filter Form -->
        <form method="GET" class="mb-4">
            <div class="row g-3">
                <div class="col-md-3">
                    <select name="payment_status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="success" {{ request('payment_status') == 'success' ? 'selected' : '' }}>Sukses</option>
                        <option value="pending" {{ request('payment_status') == 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="failed" {{ request('payment_status') == 'failed' ? 'selected' : '' }}>Gagal</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
                </div>
                <div class="col-md-3">
                    <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-secondary">Filter</button>
                </div>
            </div>
        </form>

        <!-- Payments Table -->
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Booking</th>
                        <th>Penghuni</th>
                        <th>Jumlah</th>
                        <th>Metode</th>
                        <th>Status</th>
                        <th>Tanggal Bayar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                    <tr>
                        <td>#{{ $payment->id }}</td>
                        <td>
                            @if($payment->booking)
                                <a href="{{ route('admin.bookings.show', $payment->booking) }}" class="text-decoration-none">
                                    #{{ $payment->booking->id }}
                                </a>
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $payment->booking->tenant->name ?? '-' }}</td>
                        <td class="text-primary fw-bold">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                        <td>
                            @if(str_contains(strtolower($payment->payment_method), 'gopay'))
                                <span class="badge bg-info"><i class="bi bi-wallet"></i> GoPay</span>
                            @elseif(str_contains(strtolower($payment->payment_method), 'ovo'))
                                <span class="badge bg-danger"><i class="bi bi-phone"></i> OVO</span>
                            @elseif(str_contains(strtolower($payment->payment_method), 'dana'))
                                <span class="badge bg-primary"><i class="bi bi-wallet2"></i> DANA</span>
                            @elseif(str_contains(strtolower($payment->payment_method), 'bank'))
                                <span class="badge bg-success"><i class="bi bi-bank"></i> Bank Transfer</span>
                            @else
                                <span class="badge bg-secondary">{{ $payment->payment_method }}</span>
                            @endif
                        </td>
                        <td>
                            @if($payment->payment_status == 'success')
                                <span class="badge bg-success"><i class="bi bi-check-circle"></i> Sukses</span>
                            @elseif($payment->payment_status == 'pending')
                                <span class="badge bg-warning"><i class="bi bi-clock"></i> Pending</span>
                            @elseif($payment->payment_status == 'failed')
                                <span class="badge bg-danger"><i class="bi bi-x-circle"></i> Gagal</span>
                            @else
                                <span class="badge bg-secondary">{{ $payment->payment_status }}</span>
                            @endif
                        </td>
                        <td>
                            @if($payment->paid_at)
                                {{ $payment->paid_at->format('d/m/Y H:i') }}
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('admin.payments.show', $payment) }}" class="btn btn-info" title="Detail">
                                    <i class="bi bi-eye"></i>
                                </a>
                                @if($payment->payment_status == 'pending')
                                    <form action="{{ route('admin.payments.confirm', $payment) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-success" title="Konfirmasi" onclick="return confirm('Konfirmasi pembayaran ini?')">
                                            <i class="bi bi-check"></i>
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.payments.reject', $payment) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-danger" title="Tolak" onclick="return confirm('Tolak pembayaran ini?')">
                                            <i class="bi bi-x"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-4">Belum ada data pembayaran</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="d-flex justify-content-center mt-3">
            {{ $payments->withQueryString()->links() }}
        </div>
    </div>
</div>
@endsection