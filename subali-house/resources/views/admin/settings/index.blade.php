@extends('layouts.admin')

@section('title', 'Pengaturan - Admin Subali House')
@section('page-title', 'Pengaturan')
@section('breadcrumb', 'Pengaturan')

@section('content')
<div class="row">
    <!-- General Settings -->
    <div class="col-lg-6">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-gear me-2"></i>Pengaturan Umum</h5>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.settings.update') }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="mb-3">
                        <label class="form-label">Nama Aplikasi</label>
                        <input type="text" name="app_name" class="form-control" 
                               value="{{ $settings['app_name'] ?? 'Subali House' }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">URL Aplikasi</label>
                        <input type="url" name="app_url" class="form-control" 
                               value="{{ $settings['app_url'] ?? '' }}" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check"></i> Simpan Perubahan
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Midtrans Settings -->
    <div class="col-lg-6">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-credit-card me-2"></i>Pengaturan Midtrans</h5>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.settings.updateMidtrans') }}" method="POST">
                    @csrf
                    
                    <div class="mb-3">
                        <label class="form-label">Merchant ID</label>
                        <input type="text" name="merchant_id" class="form-control" 
                               value="{{ $settings['midtrans_merchant_id'] ?? '' }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Client Key</label>
                        <input type="text" name="client_key" class="form-control" 
                               value="{{ $settings['midtrans_client_key'] ?? '' }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Server Key</label>
                        <input type="password" name="server_key" class="form-control" placeholder="Masukkan server key">
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" name="is_production" id="is_production" class="form-check-input"
                               {{ ($settings['midtrans_production'] ?? false) ? 'checked' : '' }}>
                        <label class="form-check-label" for="is_production">
                            Mode Production
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check"></i> Simpan Midtrans
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- IoT Settings -->
    <div class="col-lg-6">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-cpu me-2"></i>Pengaturan IoT Device</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Door Controller URL</label>
                    <input type="text" class="form-control" 
                           value="{{ $settings['iot_url'] ?? 'http://192.168.1.100' }}" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <div>
                        @if($settings['iot_enabled'] ?? false)
                            <span class="badge bg-success"><i class="bi bi-check-circle"></i> Enabled</span>
                        @else
                            <span class="badge bg-secondary"><i class="bi bi-x-circle"></i> Disabled</span>
                        @endif
                    </div>
                </div>
                <hr>
                <div class="d-grid gap-2">
                    <button class="btn btn-success" onclick="testIotConnection()">
                        <i class="bi bi-wifi"></i> Test Koneksi
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- System Info -->
    <div class="col-lg-6">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Informasi Sistem</h5>
            </div>
            <div class="card-body">
                <table class="table table-sm">
                    <tr>
                        <td>Laravel Version</td>
                        <td><code>{{ app()->version() }}</code></td>
                    </tr>
                    <tr>
                        <td>PHP Version</td>
                        <td><code>{{ phpversion() }}</code></td>
                    </tr>
                    <tr>
                        <td>Environment</td>
                        <td><span class="badge bg-{{ app()->environment() == 'production' ? 'danger' : 'info' }}">
                            {{ app()->environment() }}
                        </span></td>
                    </tr>
                    <tr>
                        <td>Debug Mode</td>
                        <td>
                            @if($settings['debug_mode'] ?? false)
                                <span class="badge bg-warning">ON</span>
                            @else
                                <span class="badge bg-success">OFF</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td>Database</td>
                        <td><code>{{ config('database.default') }}</code></td>
                    </tr>
                </table>
                <hr>
                <div class="d-grid gap-2">
                    <form action="{{ route('admin.settings') }}" method="POST">
                        @csrf
                        <input type="hidden" name="action" value="clear_cache">
                        <button type="submit" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-clockwise"></i> Clear Cache
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function testIotConnection() {
    fetch('{{ route('api.iot.status') }}')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Koneksi IoT berhasil! Device: ' + (data.device_id || 'Unknown'));
            } else {
                alert('Gagal terhubung ke IoT device');
            }
        })
        .catch(error => {
            alert('Error: ' + error.message);
        });
}
</script>
@endpush