<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>ESP32-CAM Test Portal - Subali House</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: #f4f8fc;
            font-family: 'Segoe UI', sans-serif;
            color: #0d3b66;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .test-card {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(13,59,102,.08);
            border: 1px solid #dbe7f3;
            max-width: 580px;
            width: 100%;
            overflow: hidden;
        }
        .test-header {
            background: linear-gradient(135deg, #0d3b66, #1a5276);
            color: #fff;
            padding: 24px;
            text-align: center;
        }
        .test-header h3 { font-weight: 800; margin: 0; }
        .test-header p { font-size: 13px; opacity: .8; margin: 5px 0 0 0; }
        .test-body { padding: 30px; }
        .camera-stream-box {
            background: #000;
            border-radius: 12px;
            overflow: hidden;
            aspect-ratio: 4/3;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            position: relative;
            margin-bottom: 20px;
            border: 2px solid #dbe7f3;
        }
        .camera-stream-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: none;
        }
        .status-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            background: rgba(0,0,0,.6);
            color: #fff;
            border: 1px solid rgba(255,255,255,.2);
        }
        .btn-action {
            font-weight: 700;
            border-radius: 10px;
            padding: 12px;
            transition: .2s;
        }
        .result-box {
            display: none;
            border-radius: 12px;
            padding: 16px;
            margin-top: 20px;
            border: 1px solid transparent;
        }
        .result-box.success {
            background: rgba(5,150,105,.05);
            border-color: rgba(5,150,105,.2);
            color: #059669;
        }
        .result-box.fail {
            background: rgba(220,38,38,.05);
            border-color: rgba(220,38,38,.2);
            color: #dc2626;
        }
    </style>
</head>
<body>

<div class="test-card">
    <div class="test-header">
        <h3><i class="bi bi-camera-video-fill"></i> Portal Tes ESP32-CAM</h3>
        <p>Gunakan portal ini untuk menguji tangkapan kamera ESP32-CAM ke database Laravel</p>
    </div>

    <div class="test-body">
        <!-- IP Input -->
        <div class="mb-4">
            <label class="form-label fw-bold small">Masukkan IP Address ESP32-CAM Anda:</label>
            <div class="input-group">
                <span class="input-group-text bg-light text-muted"><i class="bi bi-link-45deg"></i> http://</span>
                <input type="text" id="espIp" class="form-control" placeholder="192.168.1.15" value="192.168.1.15">
                <button class="btn btn-outline-primary" type="button" onclick="connectCamera()">
                    <i class="bi bi-arrow-repeat"></i> Hubungkan
                </button>
            </div>
            <div class="form-text text-muted small">Pastikan laptop/HP Anda berada dalam satu jaringan WiFi dengan ESP32-CAM.</div>
        </div>

        <!-- Camera Frame -->
        <div class="camera-stream-box">
            <span class="status-badge" id="cameraStatus">OFFLINE</span>
            <div id="loadingText" class="text-center">
                <i class="bi bi-camera-fill" style="font-size: 3rem; opacity: .3; display: block; margin-bottom: 8px;"></i>
                Hubungkan kamera untuk memuat live stream
            </div>
            <img id="streamImg" alt="ESP32-CAM Stream">
        </div>

        <!-- Action Button -->
        <button id="btnVerify" class="btn btn-primary w-100 btn-action" disabled onclick="verifySnapshot()">
            <i class="bi bi-person-bounding-box"></i> Ambil Foto & Verifikasi Sekarang
        </button>

        <!-- Result -->
        <div id="resultBox" class="result-box">
            <h5 class="fw-bold m-0" id="resultTitle">-</h5>
            <p class="m-0 mt-1 small" id="resultDesc">-</p>
        </div>
    </div>
</div>

<script>
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const streamImg = document.getElementById('streamImg');
    const loadingText = document.getElementById('loadingText');
    const cameraStatus = document.getElementById('cameraStatus');
    const btnVerify = document.getElementById('btnVerify');
    const resultBox = document.getElementById('resultBox');
    const resultTitle = document.getElementById('resultTitle');
    const resultDesc = document.getElementById('resultDesc');

    let espIp = '';
    let intervalId = null;

    function connectCamera() {
        espIp = document.getElementById('espIp').value.trim();
        if(!espIp) return alert('IP Address wajib diisi!');

        // Hentikan interval lama jika ada
        if(intervalId) clearInterval(intervalId);

        loadingText.innerHTML = '<div class="spinner-border spinner-border-sm text-light mb-2"></div><br>Menghubungkan ke http://' + espIp + '...';
        streamImg.style.display = 'none';

        // Lakukan pengujian memuat gambar
        const testImg = new Image();
        testImg.onload = function() {
            cameraStatus.textContent = 'CONNECTED';
            cameraStatus.className = 'status-badge bg-success';
            loadingText.style.display = 'none';
            streamImg.style.display = 'block';
            streamImg.src = 'http://' + espIp + '/capture?t=' + Date.now();
            btnVerify.disabled = false;

            // Refresh frame setiap 2.5 detik untuk simulasi streaming
            intervalId = setInterval(() => {
                streamImg.src = 'http://' + espIp + '/capture?t=' + Date.now();
            }, 2500);
        };

        testImg.onerror = function() {
            cameraStatus.textContent = 'OFFLINE';
            cameraStatus.className = 'status-badge bg-danger';
            loadingText.innerHTML = '<i class="bi bi-exclamation-triangle-fill text-danger" style="font-size: 2rem; display:block; margin-bottom: 8px;"></i>Gagal terhubung. Pastikan IP benar dan server ESP32-CAM aktif.';
            btnVerify.disabled = true;
            if(intervalId) clearInterval(intervalId);
        };

        testImg.src = 'http://' + espIp + '/capture?t=' + Date.now();
    }

    async function verifySnapshot() {
        btnVerify.disabled = true;
        btnVerify.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Memproses wajah di Laravel...';
        resultBox.style.display = 'none';

        try {
            const response = await fetch('{{ route("face.test-iot.verify") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ esp32_ip: espIp })
            });

            const data = await response.json();

            resultBox.style.display = 'block';
            if (data.success && data.found) {
                resultBox.className = 'result-box success';
                resultTitle.innerHTML = '<i class="bi bi-check-circle-fill"></i> Akses Diizinkan!';
                resultDesc.innerHTML = 'Selamat datang, <strong>' + data.tenant_name + '</strong> (Kamar ' + data.room_number + '). Solenoid pintu terbuka!';
            } else {
                resultBox.className = 'result-box fail';
                resultTitle.innerHTML = '<i class="bi bi-x-circle-fill"></i> Akses Ditolak';
                resultDesc.textContent = data.message || 'Wajah tidak cocok / Belum melunasi pembayaran.';
            }
        } catch(err) {
            resultBox.style.display = 'block';
            resultBox.className = 'result-box fail';
            resultTitle.innerHTML = '<i class="bi bi-exclamation-octagon-fill"></i> Koneksi Gagal';
            resultDesc.textContent = 'Gagal mengirim data verifikasi ke Laravel.';
            console.error(err);
        } finally {
            btnVerify.disabled = false;
            btnVerify.innerHTML = '<i class="bi bi-person-bounding-box"></i> Ambil Foto & Verifikasi Sekarang';
        }
    }
</script>

</body>
</html>
