@extends('layouts.frontend')

@section('title', 'Daftarkan Wajah - Subali House')

@section('content')
<style>
    :root {
        --nav: #0d3b66;
        --accent: #155f9e;
        --soft: #f4f8fc;
        --line: #dbe7f3;
        --dark: #1f2937;
        --muted: #6b7280;
    }

    .face-card {
        border: 1px solid var(--line);
        border-radius: 24px;
        box-shadow: 0 18px 50px rgba(13, 59, 102, 0.08);
        overflow: hidden;
    }

    .face-header {
        background: linear-gradient(135deg, var(--nav), var(--accent));
        color: white;
        padding: 22px 26px;
    }

    .face-icon {
        color: var(--nav);
        font-size: 3rem;
    }

    .form-control {
        border: 1px solid rgba(13, 59, 102, 0.35);
        border-radius: 14px;
        padding: 12px 14px;
    }

    .form-control:focus {
        border-color: var(--nav);
        box-shadow: 0 0 0 0.2rem rgba(13, 59, 102, 0.14);
    }

    .tips-box {
        background: var(--soft);
        border: 1px solid var(--line);
        border-radius: 18px;
        color: var(--dark);
    }

    .btn-main {
        background: var(--nav);
        border-color: var(--nav);
        color: white;
        border-radius: 999px;
        font-weight: 700;
    }

    .btn-main:hover {
        background: #092c4c;
        border-color: #092c4c;
        color: white;
    }

    .btn-outline-main {
        border: 1px solid var(--nav);
        color: var(--nav);
        border-radius: 999px;
        font-weight: 700;
    }

    .btn-outline-main:hover {
        background: var(--nav);
        color: white;
    }

    #previewImg,
    #cameraPreview {
        width: 100%;
        max-width: 250px;
        border-radius: 16px;
        object-fit: cover;
        border: 3px solid var(--line);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
    }

    #webcam {
        width: 100%;
        max-width: 320px;
        border-radius: 16px;
        background: #000;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
        transform: scaleX(-1);
        /* Efek cermin */
    }

    .nav-pills .nav-link {
        border-radius: 999px;
        color: var(--muted);
        font-weight: 600;
        padding: 10px 24px;
        margin: 0 5px;
    }

    .nav-pills .nav-link.active {
        background-color: var(--nav);
        color: white;
    }
</style>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card face-card">
                <div class="face-header text-center">
                    <h4 class="mb-0"><i class="bi bi-person-bounding-box"></i> Pendaftaran Wajah</h4>
                </div>

                <div class="card-body p-4">
                    @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    @endif

                    @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    @endif

                    @if($errors->any())
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    @if(!$hasValidPayment)
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i>
                        <strong>Anda belum bisa mendaftarkan wajah.</strong>
                        <p class="mb-0">Silakan selesaikan pembayaran terlebih dahulu.</p>
                    </div>
                    @else

                    @if($hasRegisteredFace)
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        <strong>Wajah Anda sudah terdaftar.</strong>
                        <p class="mb-0">Anda dapat mendaftarkan ulang wajah di bawah ini untuk memperbarui data.</p>
                    </div>
                    @endif

                    @if(isset($deepfaceAvailable) && !$deepfaceAvailable)
                    <div class="alert alert-danger">
                        <i class="bi bi-wifi-off"></i>
                        <strong>Layanan Face Recognition tidak tersedia.</strong>
                        <p class="mb-0">Pastikan Python service berjalan di <code>python/service.py</code> dan alamat service sesuai dengan <code>DEEPFACE_SERVICE_URL</code> di file <code>.env</code>.</p>
                    </div>
                    @endif

                    <div class="text-center mb-3">
                        <p class="text-muted">Pilih metode untuk mendaftarkan wajah Anda.</p>
                    </div>

                    <!-- TAB NAVIGASI: KAMERA ATAU UPLOAD -->
                    <ul class="nav nav-pills justify-content-center mb-4" id="face-tabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="tab-camera" data-bs-toggle="pill" data-bs-target="#content-camera" type="button" role="tab">
                                <i class="bi bi-camera-video me-1"></i> Buka Kamera
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-upload" data-bs-toggle="pill" data-bs-target="#content-upload" type="button" role="tab">
                                <i class="bi bi-upload me-1"></i> Upload Foto
                            </button>
                        </li>
                    </ul>

                    <form action="{{ route('face.store') }}" method="POST" enctype="multipart/form-data" id="faceForm">
                        @csrf

                        <div class="tab-content" id="face-tabs-content">

                            <!-- OPSI 1: LIVE KAMERA -->
                            <div class="tab-pane fade show active text-center" id="content-camera" role="tabpanel">
                                <div id="camera-setup" class="mb-3">
                                    <button type="button" id="startCameraBtn" class="btn btn-outline-main py-2 px-4">
                                        <i class="bi bi-camera-video"></i> Izinkan &amp; Mulai Kamera
                                    </button>
                                </div>

                                <div id="camera-live" style="display: none;" class="mb-3">
                                    <div style="position:relative; display:inline-block;">
                                        <video id="webcam" autoplay playsinline style="transform:scaleX(-1);"></video>
                                        <button type="button" id="flipCameraBtn"
                                            style="position:absolute;top:8px;right:8px;background:rgba(0,0,0,.55);border:1px solid rgba(255,255,255,.3);color:#fff;border-radius:50%;width:36px;height:36px;display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:16px;z-index:10;"
                                            title="Ganti Kamera">
                                            <i class="bi bi-arrow-repeat"></i>
                                        </button>
                                    </div>
                                    <canvas id="canvas" style="display: none;"></canvas>
                                    <div class="mt-3">
                                        <button type="button" id="captureBtn" class="btn btn-primary rounded-pill px-4">
                                            <i class="bi bi-camera"></i> Ambil Foto
                                        </button>
                                    </div>
                                </div>

                                <div id="camera-result" style="display: none;" class="mb-3">
                                    <img id="cameraPreview" src="" alt="Hasil Jepretan">
                                    <div class="mt-3">
                                        <button type="button" id="retakeBtn" class="btn btn-outline-secondary rounded-pill px-4">
                                            <i class="bi bi-arrow-counterclockwise"></i> Foto Ulang
                                        </button>
                                    </div>
                                </div>
                                <p class="small text-muted mt-2">Pastikan wajah berada di tengah dan terang.</p>
                            </div>

                            <!-- OPSI 2: UPLOAD FILE -->
                            <div class="tab-pane fade" id="content-upload" role="tabpanel">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Pilih Foto Wajah</label>
                                    <input type="file" name="photo" class="form-control @error('photo') is-invalid @enderror"
                                           accept="image/jpeg,image/png,image/jpg" id="photoInput"
                                           onchange="previewImage(this)">
                                    @error('photo')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="text-muted d-block mt-1">Format: JPG, PNG. Maks 5MB.</small>
                                </div>

                                <div class="mb-3 text-center" id="previewContainer" style="display: none;">
                                    <img id="previewImg" src="" alt="Preview">
                                </div>
                            </div>
                        </div>

                        <div class="tips-box p-3 mb-4 mt-3">
                            <strong class="d-block mb-2"><i class="bi bi-lightbulb text-warning"></i> Tips Agar Wajah Mudah Dikenali:</strong>
                            <ul class="mb-0 ps-3 small">
                                <li>Pastikan pencahayaan terang (jangan membelakangi cahaya)</li>
                                <li>Lepaskan kacamata hitam atau masker</li>
                                <li>Hadap lurus ke depan menghadap kamera</li>
                            </ul>
                        </div>

                        <button type="submit" class="btn btn-main w-100 py-3 shadow-sm" id="submitBtn"
                            {{ isset($deepfaceAvailable) && !$deepfaceAvailable ? 'disabled' : '' }}>
                            <span id="submitText">
                                <i class="bi bi-cloud-arrow-up"></i>
                                {{ $hasRegisteredFace ? 'Perbarui Data Wajah' : 'Daftarkan Wajah Sekarang' }}
                            </span>
                            <span id="submitLoading" style="display:none;">
                                <span class="spinner-border spinner-border-sm me-1"></span> Sedang memproses...
                            </span>
                        </button>
                    </form>
                    @endif

                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const photoInput = document.getElementById('photoInput');
        const submitBtn = document.getElementById('submitBtn');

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

        // MATIKAN KAMERA JIKA BERPINDAH KE TAB UPLOAD
        const tabUpload = document.getElementById('tab-upload');
        tabUpload.addEventListener('shown.bs.tab', function() {
            stopCamera();
        });

        // 1. Preview untuk File Upload biasa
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

        // 2. Start Camera
        let facingMode = 'user';

        startCameraBtn.addEventListener('click', async function() {
            await openCameraWithMode(facingMode);
        });

        async function openCameraWithMode(mode) {
            try {
                if (stream) { stream.getTracks().forEach(t => t.stop()); stream = null; }

                stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: mode }, width: { ideal: 1280 }, height: { ideal: 720 } }
                });
                webcam.srcObject = stream;

                // Mirror hanya untuk kamera depan
                webcam.style.transform = (mode === 'user') ? 'scaleX(-1)' : 'none';

                cameraSetup.style.display = 'none';
                cameraLive.style.display = 'block';
                cameraResult.style.display = 'none';

                photoInput.value = '';
                document.getElementById('previewContainer').style.display = 'none';
            } catch (err) {
                alert("Kamera tidak dapat diakses. Pastikan Anda memberikan izin kamera pada browser.");
                console.error(err);
            }
        }

        // Tombol flip kamera
        document.getElementById('flipCameraBtn').addEventListener('click', async function() {
            facingMode = (facingMode === 'user') ? 'environment' : 'user';
            await openCameraWithMode(facingMode);
        });

        // 3. Ambil Foto dari Video
        captureBtn.addEventListener('click', function() {
            canvas.width = webcam.videoWidth;
            canvas.height = webcam.videoHeight;

            // Membalik (mirror) kembali hasil jepretan agar sesuai aslinya jika menggunakan kamera depan
            const ctx = canvas.getContext('2d');
            if (facingMode === 'user') {
                ctx.translate(canvas.width, 0);
                ctx.scale(-1, 1);
            }
            ctx.drawImage(webcam, 0, 0, canvas.width, canvas.height);

            // Dapatkan gambar format JPEG
            const dataUrl = canvas.toDataURL('image/jpeg', 0.9);
            cameraPreview.src = dataUrl;

            // Masukkan gambar b64 menjadi File Object ke dalam <input type="file">
            let file = dataURLtoFile(dataUrl, 'webcam_capture.jpg');
            let dataTransfer = new DataTransfer();
            dataTransfer.items.add(file);
            photoInput.files = dataTransfer.files;

            // Ganti Tampilan
            cameraLive.style.display = 'none';
            cameraResult.style.display = 'block';
        });

        // 4. Foto Ulang
        retakeBtn.addEventListener('click', function() {
            cameraResult.style.display = 'none';
            cameraLive.style.display = 'block';
            photoInput.value = ''; // Reset file input
        });

        // Validasi + loading state saat form dikirim
        document.getElementById('faceForm').addEventListener('submit', function(e) {
            if (photoInput.files.length === 0) {
                e.preventDefault();
                alert('Silakan ambil foto dari kamera atau upload foto terlebih dahulu!');
                return;
            }
            // Tampilkan loading state
            const btn        = document.getElementById('submitBtn');
            const submitText = document.getElementById('submitText');
            const submitLoad = document.getElementById('submitLoading');
            btn.disabled             = true;
            submitText.style.display = 'none';
            submitLoad.style.display = 'inline';
        });

        // Helper: Konversi Base64 ke File Object
        function dataURLtoFile(dataurl, filename) {
            var arr = dataurl.split(','),
                mime = arr[0].match(/:(.*?);/)[1],
                bstr = atob(arr[1]),
                n = bstr.length,
                u8arr = new Uint8Array(n);

            while (n--) {
                u8arr[n] = bstr.charCodeAt(n);
            }
            return new File([u8arr], filename, {
                type: mime
            });
        }

        // Helper: Stop Camera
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