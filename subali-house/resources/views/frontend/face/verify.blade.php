<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Face Scan - Akses Pintu Subali House</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --nav: #0d3b66;
            --green: #059669;
            --red: #dc2626;
            --yellow: #d97706;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #0d3b66 0%, #1a5276 50%, #0d3b66 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .scan-card {
            background: #fff;
            border-radius: 24px;
            box-shadow: 0 30px 80px rgba(0, 0, 0, .3);
            width: 100%;
            max-width: 520px;
            overflow: hidden;
        }

        .scan-header {
            background: linear-gradient(135deg, var(--nav), #1a5276);
            color: #fff;
            padding: 24px 28px;
            text-align: center;
        }

        .scan-header .logo {
            width: 56px;
            height: 56px;
            background: rgba(255, 255, 255, .15);
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin: 0 auto 12px;
        }

        .scan-header h1 {
            font-size: 20px;
            font-weight: 800;
            margin-bottom: 4px;
        }

        .scan-header p {
            font-size: 13px;
            opacity: .8;
            margin: 0;
        }

        .scan-body {
            padding: 28px;
        }

        /* Status display */
        #statusBox {
            border-radius: 16px;
            padding: 18px 20px;
            margin-bottom: 20px;
            text-align: center;
            transition: all .4s ease;
            border: 2px solid #dbe7f3;
            background: #f4f8fc;
        }

        #statusBox.scanning {
            background: rgba(13, 59, 102, .06);
            border-color: var(--nav);
            animation: pulse-border 1.5s infinite;
        }

        #statusBox.success {
            background: rgba(5, 150, 105, .06);
            border-color: var(--green);
        }

        #statusBox.fail {
            background: rgba(220, 38, 38, .06);
            border-color: var(--red);
        }

        @keyframes pulse-border {

            0%,
            100% {
                box-shadow: 0 0 0 0 rgba(13, 59, 102, .3);
            }

            50% {
                box-shadow: 0 0 0 8px rgba(13, 59, 102, 0);
            }
        }

        #statusIcon {
            font-size: 40px;
            margin-bottom: 8px;
        }

        #statusText {
            font-size: 16px;
            font-weight: 700;
            color: #1f2937;
        }

        #statusSub {
            font-size: 12px;
            color: #6b7280;
            margin-top: 4px;
        }

        /* Camera */
        #cameraWrap {
            position: relative;
            border-radius: 16px;
            overflow: hidden;
            background: #000;
            aspect-ratio: 4/3;
            margin-bottom: 16px;
        }

        #webcam {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transform: scaleX(-1);
            display: block;
        }

        /* Scan overlay */
        #scanOverlay {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
        }

        .scan-ring {
            width: 180px;
            height: 180px;
            border-radius: 50%;
            border: 3px solid rgba(255, 255, 255, .6);
            position: relative;
        }

        .scan-ring::before,
        .scan-ring::after {
            content: '';
            position: absolute;
            inset: -3px;
            border-radius: 50%;
        }

        .scan-ring.scanning::before {
            border: 3px solid transparent;
            border-top-color: #fff;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        .scan-ring.ok::before {
            border: 3px solid var(--green);
            opacity: 1;
            animation: none;
        }

        .scan-ring.fail::before {
            border: 3px solid var(--red);
            opacity: 1;
            animation: none;
        }

        #scanLineWrap {
            position: absolute;
            inset: 12px;
            overflow: hidden;
            border-radius: 50%;
        }

        .scan-line {
            position: absolute;
            width: 100%;
            height: 2px;
            background: linear-gradient(90deg, transparent, #fff, transparent);
            top: 0;
            animation: scan 2s linear infinite;
        }

        @keyframes scan {
            0% {
                top: 0;
                opacity: 1;
            }

            90% {
                top: 100%;
                opacity: 1;
            }

            100% {
                top: 100%;
                opacity: 0;
            }
        }

        /* Result card */
        #resultCard {
            display: none;
            background: #f4f8fc;
            border-radius: 14px;
            padding: 16px;
            margin-bottom: 16px;
            border: 1px solid #dbe7f3;
        }

        #resultCard.success {
            background: rgba(5, 150, 105, .06);
            border-color: rgba(5, 150, 105, .3);
        }

        #resultCard.fail {
            background: rgba(220, 38, 38, .06);
            border-color: rgba(220, 38, 38, .2);
        }

        .result-name {
            font-size: 18px;
            font-weight: 800;
            color: #1f2937;
        }

        .result-room {
            font-size: 13px;
            color: #6b7280;
        }

        .result-badge {
            display: inline-block;
            border-radius: 999px;
            padding: 5px 14px;
            font-size: 12px;
            font-weight: 700;
            margin-top: 8px;
        }

        .result-badge.ok {
            background: var(--green);
            color: #fff;
        }

        .result-badge.fail {
            background: var(--red);
            color: #fff;
        }

        /* Buttons */
        .btn-scan {
            width: 100%;
            padding: 14px;
            border-radius: 14px;
            border: 0;
            font-size: 15px;
            font-weight: 800;
            cursor: pointer;
            transition: .2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-scan.primary {
            background: var(--nav);
            color: #fff;
        }

        .btn-scan.primary:hover {
            background: #092c4c;
        }

        .btn-scan.primary:disabled {
            background: #9ca3af;
            cursor: not-allowed;
        }

        .btn-scan.secondary {
            background: #f4f8fc;
            color: #374151;
            border: 1px solid #dbe7f3;
            margin-top: 10px;
        }

        .btn-scan.secondary:hover {
            background: #e5e7eb;
        }

        /* Cooldown progress */
        #cooldownBar {
            display: none;
            height: 4px;
            background: #dbe7f3;
            border-radius: 2px;
            margin-top: 12px;
            overflow: hidden;
        }

        #cooldownFill {
            height: 100%;
            background: var(--nav);
            width: 0;
            transition: width linear;
        }

        /* Canvas (hidden) */
        #canvas {
            display: none;
        }

        /* Footer */
        .scan-footer {
            text-align: center;
            padding: 16px 28px;
            border-top: 1px solid #f4f8fc;
            font-size: 11px;
            color: #9ca3af;
        }
    </style>
</head>

<body>
    <div class="scan-card">
        {{-- Header --}}
        <div class="scan-header">
            <div class="logo"><i class="bi bi-person-bounding-box"></i></div>
            <h1>Akses Pintu — Face Scan</h1>
            <p>Subali House · Sistem Kontrol Akses</p>
        </div>

        {{-- Body --}}
        <div class="scan-body">

            {{-- Status --}}
            <div id="statusBox">
                <div id="statusIcon">📷</div>
                <div id="statusText">Siapkan kamera</div>
                <div id="statusSub">Klik tombol mulai, lalu hadapkan wajah ke kamera</div>
            </div>

            {{-- Camera --}}
            <div id="cameraWrap" style="display:none;">
                <video id="webcam" autoplay playsinline muted></video>
                <canvas id="canvas"></canvas>
                <div id="scanOverlay">
                    <div class="scan-ring" id="scanRing">
                        <div id="scanLineWrap">
                            <div class="scan-line" id="scanLine"></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Result --}}
            <div id="resultCard">
                <div class="result-name" id="resultName">-</div>
                <div class="result-room" id="resultRoom">-</div>
                <span class="result-badge" id="resultBadge">-</span>
            </div>

            {{-- Buttons --}}
            <button id="btnStart" class="btn-scan primary" onclick="startCamera()">
                <i class="bi bi-camera-video-fill"></i> Mulai Kamera
            </button>

            <button id="btnCapture" class="btn-scan primary" style="display:none;" onclick="captureScan()">
                <i class="bi bi-person-bounding-box"></i> Scan Wajah Sekarang
            </button>

            <button id="btnRetry" class="btn-scan secondary" style="display:none;" onclick="resetScan()">
                <i class="bi bi-arrow-counterclockwise"></i> Coba Lagi
            </button>

            <div id="cooldownBar">
                <div id="cooldownFill"></div>
            </div>
        </div>

        @if(isset($deepfaceAvailable) && !$deepfaceAvailable)
        <div class="scan-footer" style="background:#fee2e2;color:#991b1b;border-radius:0 0 16px 16px;">
            <strong>Layanan face recognition tidak tersedia.</strong>
            <div>Pastikan Python service berjalan di <code>python/service.py</code> dan alamat service sesuai dengan <code>DEEPFACE_SERVICE_URL</code> di .env.</div>
        </div>
        @else
        <div class="scan-footer">
            &copy; {{ date('Y') }} Subali House · Face Recognition Door Access
        </div>
        @endif
    </div>

    <script>
        const CSRF = document.querySelector('meta[name="csrf-token"]').content;
        const ENDPOINT = '{{ route("face.capture") }}';
        const DEEPFACE_AVAILABLE = {{ isset($deepfaceAvailable) && $deepfaceAvailable ? 'true' : 'false' }};

        let stream = null;
        let isScanning = false;
        let cooldownTimer = null;

        const webcam = document.getElementById('webcam');
        const canvas = document.getElementById('canvas');
        const cameraWrap = document.getElementById('cameraWrap');
        const statusBox = document.getElementById('statusBox');
        const statusIcon = document.getElementById('statusIcon');
        const statusText = document.getElementById('statusText');
        const statusSub = document.getElementById('statusSub');
        const scanRing = document.getElementById('scanRing');
        const scanLine = document.getElementById('scanLine');
        const resultCard = document.getElementById('resultCard');
        const resultName = document.getElementById('resultName');
        const resultRoom = document.getElementById('resultRoom');
        const resultBadge = document.getElementById('resultBadge');
        const btnStart = document.getElementById('btnStart');
        const btnCapture = document.getElementById('btnCapture');
        const btnRetry = document.getElementById('btnRetry');
        const cooldownBar = document.getElementById('cooldownBar');
        const cooldownFill = document.getElementById('cooldownFill');

        if (!DEEPFACE_AVAILABLE) {
            btnStart.disabled = true;
            setStatus('⚠️', 'Layanan tidak tersedia', 'Pastikan Python service berjalan terlebih dahulu.', 'fail');
        }

        function setStatus(icon, text, sub, type = '') {
            statusIcon.textContent = icon;
            statusText.textContent = text;
            statusSub.textContent = sub;
            statusBox.className = type ? `scanning ${type}` : '';
            if (type === 'scanning') statusBox.className = 'scanning';
            if (type === 'success') statusBox.className = 'success';
            if (type === 'fail') statusBox.className = 'fail';
        }

        async function startCamera() {
            if (!DEEPFACE_AVAILABLE) {
                setStatus('⚠️', 'Layanan tidak tersedia', 'Pastikan Python service berjalan dan muat ulang halaman.', 'fail');
                return;
            }

            try {
                stream = await navigator.mediaDevices.getUserMedia({
                    video: {
                        facingMode: 'user',
                        width: 640,
                        height: 480
                    }
                });
                webcam.srcObject = stream;

                cameraWrap.style.display = 'block';
                btnStart.style.display = 'none';
                btnCapture.style.display = 'flex';
                resultCard.style.display = 'none';
                btnRetry.style.display = 'none';

                setStatus('👤', 'Posisikan wajah Anda', 'Pastikan wajah terlihat jelas di dalam lingkaran', 'scanning');

            } catch (err) {
                setStatus('❌', 'Kamera tidak dapat diakses', err.message, 'fail');
                console.error(err);
            }
        }

        async function captureScan() {
            if (isScanning) return;
            isScanning = true;

            // Capture frame
            canvas.width = webcam.videoWidth;
            canvas.height = webcam.videoHeight;
            const ctx = canvas.getContext('2d');
            ctx.translate(canvas.width, 0);
            ctx.scale(-1, 1);
            ctx.drawImage(webcam, 0, 0);

            setStatus('🔍', 'Memindai wajah...', 'Harap tetap diam, proses sedang berlangsung', 'scanning');
            scanRing.className = 'scan-ring scanning';
            btnCapture.disabled = true;

            const imageData = canvas.toDataURL('image/jpeg', 0.85);

            try {
                const response = await fetch(ENDPOINT, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        image: imageData
                    }),
                });

                const data = await response.json();

                if (data.success && data.found) {
                    // SUCCESS
                    setStatus('✅', 'Akses Diizinkan!', `Selamat datang, ${data.tenant_name ?? ''}`, 'success');
                    scanRing.className = 'scan-ring ok';
                    scanLine.style.animation = 'none';

                    resultCard.style.display = 'block';
                    resultCard.className = 'success';
                    resultName.textContent = data.tenant_name ?? '-';
                    resultRoom.textContent = 'Kamar ' + (data.room_number ?? '-');
                    resultBadge.className = 'result-badge ok';
                    resultBadge.innerHTML = '<i class="bi bi-door-open-fill"></i> Pintu Dibuka';

                    btnCapture.style.display = 'none';
                    btnRetry.style.display = 'flex';

                    // Auto reset after 8s
                    startCooldown(8);

                } else {
                    // FAIL
                    const msg = data.message ?? 'Wajah tidak dikenali';
                    setStatus('❌', 'Akses Ditolak', msg, 'fail');
                    scanRing.className = 'scan-ring fail';
                    scanLine.style.animation = 'none';

                    resultCard.style.display = 'block';
                    resultCard.className = 'fail';
                    resultName.textContent = 'Tidak Dikenali';
                    resultRoom.textContent = msg;
                    resultBadge.className = 'result-badge fail';
                    resultBadge.innerHTML = '<i class="bi bi-x-circle-fill"></i> Akses Ditolak';

                    btnCapture.style.display = 'none';
                    btnRetry.style.display = 'flex';

                    startCooldown(5);
                }

            } catch (err) {
                setStatus('⚠️', 'Koneksi Gagal', 'Periksa koneksi jaringan dan Python service', 'fail');
                btnCapture.disabled = false;
                isScanning = false;
                console.error(err);
            }
        }

        function startCooldown(seconds) {
            cooldownBar.style.display = 'block';
            cooldownFill.style.width = '0%';
            cooldownFill.style.transition = `width ${seconds}s linear`;

            setTimeout(() => {
                cooldownFill.style.width = '100%';
            }, 50);

            cooldownTimer = setTimeout(() => {
                resetScan();
            }, seconds * 1000);
        }

        function resetScan() {
            clearTimeout(cooldownTimer);
            isScanning = false;

            resultCard.style.display = 'none';
            btnCapture.style.display = 'flex';
            btnCapture.disabled = false;
            btnRetry.style.display = 'none';
            cooldownBar.style.display = 'none';
            cooldownFill.style.width = '0';

            scanRing.className = 'scan-ring';
            scanLine.style.animation = 'scan 2s linear infinite';

            setStatus('👤', 'Posisikan wajah Anda', 'Pastikan wajah terlihat jelas di dalam lingkaran', 'scanning');
        }
    </script>
</body>

</html>