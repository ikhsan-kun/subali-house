@extends('layouts.admin')

@section('title', 'Kelola Face - ' . ($tenant->name ?? ''))
@section('page-title', 'Kelola Face Recognition')
@section('breadcrumb', 'Face Recognition')

@section('content')
<div class="row">
    <!-- Profile Card -->
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-body text-center">
                @if($tenant->photo)
                    <img src="{{ asset('storage/' . $tenant->photo) }}" class="rounded-circle mb-3" 
                         width="150" height="150" style="object-fit: cover;">
                @else
                    <div class="bg-secondary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" 
                         style="width: 150px; height: 150px;">
                        <i class="bi bi-person text-white" style="font-size: 5rem;"></i>
                    </div>
                @endif
                <h4>{{ $tenant->name }}</h4>
                <p class="text-muted">{{ $tenant->email }}</p>
                
                @if($tenant->room)
                    <span class="badge bg-primary mb-2">Kamar {{ $tenant->room->room_number }}</span>
                @endif
                
                <hr>
                
                <div class="text-start">
                    @if($tenant->face_encoding)
                        <div class="alert alert-success mb-2">
                            <i class="bi bi-check-circle"></i> Face Recognition Aktif
                        </div>
                    @else
                        <div class="alert alert-warning mb-2">
                            <i class="bi bi-exclamation-triangle"></i> Face belum terdaftar
                        </div>
                    @endif
                    
                    @if($tenant->rfid_code)
                        <p class="mb-1"><i class="bi bi-credit-card me-2"></i>RFID: {{ $tenant->rfid_code }}</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Face Management -->
    <div class="col-lg-8">
        <!-- Register/Update Face -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-camera me-2"></i>{{ $tenant->face_encoding ? 'Perbarui' : 'Daftarkan' }} Wajah</h5>
            </div>
            <div class="card-body">
                <!-- TABS UNTUK KAMERA ATAU UPLOAD -->
                <ul class="nav nav-pills mb-3" id="admin-face-tabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tab-camera" data-bs-toggle="pill" data-bs-target="#content-camera" type="button" role="tab">
                            <i class="bi bi-camera-video"></i> Buka Kamera
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-upload" data-bs-toggle="pill" data-bs-target="#content-upload" type="button" role="tab">
                            <i class="bi bi-upload"></i> Upload Foto
                        </button>
                    </li>
                </ul>

                <form action="{{ route('admin.faces.retrain', $tenant) }}" method="POST" 
                      enctype="multipart/form-data" id="faceForm">
                    @csrf

                    <div class="tab-content" id="admin-face-tabs-content">
                        
                        <!-- TAB KAMERA -->
                        <div class="tab-pane fade show active text-center" id="content-camera" role="tabpanel">
                            <div id="camera-setup" class="mb-3">
                                <button type="button" id="startCameraBtn" class="btn btn-outline-primary">
                                    <i class="bi bi-camera-video"></i> Mulai Kamera
                                </button>
                            </div>

                            <div id="camera-live" style="display: none;" class="mb-3">
                                <video id="webcam" autoplay playsinline style="width: 100%; max-width: 320px; border-radius: 12px; background: #000; transform: scaleX(-1);"></video>
                                <canvas id="canvas" style="display: none;"></canvas>
                                <div class="mt-2">
                                    <button type="button" id="captureBtn" class="btn btn-primary">
                                        <i class="bi bi-camera"></i> Ambil Foto
                                    </button>
                                </div>
                            </div>

                            <div id="camera-result" style="display: none;" class="mb-3">
                                <img id="cameraPreview" src="" alt="Preview" style="width: 100%; max-width: 320px; border-radius: 12px; border: 2px solid #ddd;">
                                <div class="mt-2">
                                    <button type="button" id="retakeBtn" class="btn btn-outline-secondary">
                                        <i class="bi bi-arrow-counterclockwise"></i> Foto Ulang
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- TAB UPLOAD -->
                        <div class="tab-pane fade" id="content-upload" role="tabpanel">
                            <div class="mb-3">
                                <label class="form-label">Upload Foto Wajah</label>
                                <input type="file" name="photo" class="form-control" accept="image/*" id="photoInput" onchange="previewImage(this)">
                                <small class="text-muted d-block mt-1">Format: JPG, PNG. Maks 2MB. Pastikan wajah terlihat jelas.</small>
                            </div>
                            <div class="mb-3 text-center" id="previewContainer" style="display: none;">
                                <img id="previewImg" src="" alt="Preview" style="max-width: 200px; border-radius: 8px; border: 2px solid #ddd;">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 mt-3" id="submitBtn">
                        <i class="bi bi-check-circle"></i> {{ $tenant->face_encoding ? 'Perbarui' : 'Daftarkan' }} Wajah
                    </button>
                </form>
            </div>
        </div>

        <!-- Access Logs -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-shield-lock me-2"></i>Log Akses Terakhir</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Metode</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($accessLogs as $log)
                            <tr>
                                <td>{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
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
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="text-center py-3">Belum ada akses</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Delete Face -->
        @if($tenant->face_encoding)
        <div class="card mt-4">
            <div class="card-header bg-danger text-white">
                <h5 class="mb-0"><i class="bi bi-exclamation-triangle me-2"></i>Zona Berbahaya</h5>
            </div>
            <div class="card-body">
                <p>Hapus data wajah akan membuat penghuni tidak bisa mengakses pintu dengan face recognition.</p>
                <form action="{{ route('admin.faces.destroy', $tenant) }}" method="POST" class="d-inline"
                      onsubmit="return confirm('Yakin hapus data wajah? Penghuni tidak bisa akses pintu dengan wajah.')">
                    @csrf
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash"></i> Hapus Data Wajah
                    </button>
                </form>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const photoInput = document.getElementById('photoInput');
    
    // Elements for Webcam
    const startCameraBtn = document.getElementById('startCameraBtn');
    const captureBtn = document.getElementById('captureBtn');
    const retakeBtn = document.getElementById('retakeBtn');
    const webcam = document.getElementById('webcam');
    const canvas = document.getElementById('canvas');
    const cameraPreview = document.getElementById('cameraPreview');
    
    const cameraSetup = document.getElementById('camera-setup');
    const cameraLive = document.getElementById('camera-live');
    const cameraResult = document.getElementById('camera-result');
    
    let stream = null;

    // Matikan kamera jika pindah ke tab upload
    const tabUpload = document.getElementById('tab-upload');
    tabUpload.addEventListener('shown.bs.tab', function () {
        stopCamera();
    });

    window.previewImage = function(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('previewImg').src = e.target.result;
                document.getElementById('previewContainer').style.display = 'block';
            }
            reader.readAsDataURL(input.files[0]);
        } else {
            document.getElementById('previewContainer').style.display = 'none';
        }
    }

    startCameraBtn.addEventListener('click', async function() {
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: "user" } });
            webcam.srcObject = stream;
            
            cameraSetup.style.display = 'none';
            cameraLive.style.display = 'block';
            cameraResult.style.display = 'none';
            
            photoInput.value = '';
            document.getElementById('previewContainer').style.display = 'none';
        } catch (err) {
            alert("Kamera tidak dapat diakses.");
            console.error(err);
        }
    });

    captureBtn.addEventListener('click', function() {
        canvas.width = webcam.videoWidth;
        canvas.height = webcam.videoHeight;
        
        const ctx = canvas.getContext('2d');
        ctx.translate(canvas.width, 0);
        ctx.scale(-1, 1);
        ctx.drawImage(webcam, 0, 0, canvas.width, canvas.height);
        
        const dataUrl = canvas.toDataURL('image/jpeg', 0.9);
        cameraPreview.src = dataUrl;
        
        let file = dataURLtoFile(dataUrl, 'webcam_capture.jpg');
        let dataTransfer = new DataTransfer();
        dataTransfer.items.add(file);
        photoInput.files = dataTransfer.files;

        cameraLive.style.display = 'none';
        cameraResult.style.display = 'block';
    });

    retakeBtn.addEventListener('click', function() {
        cameraResult.style.display = 'none';
        cameraLive.style.display = 'block';
        photoInput.value = '';
    });

    document.getElementById('faceForm').addEventListener('submit', function(e) {
        if(photoInput.files.length === 0) {
            e.preventDefault();
            alert("Silakan ambil foto dari kamera atau upload foto terlebih dahulu!");
        }
    });

    function dataURLtoFile(dataurl, filename) {
        var arr = dataurl.split(','),
            mime = arr[0].match(/:(.*?);/)[1],
            bstr = atob(arr[1]), 
            n = bstr.length, 
            u8arr = new Uint8Array(n);
            
        while(n--){
            u8arr[n] = bstr.charCodeAt(n);
        }
        return new File([u8arr], filename, {type:mime});
    }

    function stopCamera() {
        if (stream) {
            stream.getTracks().forEach(track => track.stop());
            stream = null;
        }
        cameraSetup.style.display = 'block';
        cameraLive.style.display = 'none';
        cameraResult.style.display = 'none';
    }
});
</script>
@endpush