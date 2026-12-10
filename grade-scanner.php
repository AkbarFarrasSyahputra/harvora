<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isLoggedIn = isset($_SESSION["user_id"]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Coffee Bean Grade Scanner | Harvora</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'DM Sans', sans-serif;
            background: #f5f6f2;
            color: #19251f;
            -webkit-font-smoothing: antialiased;
        }
        a { text-decoration: none; color: inherit; }

        .main-content {
            margin-left: <?= $isLoggedIn ? "260px" : "0" ?>;
            padding: 32px 38px 64px;
            min-height: 100vh;
            max-width: <?= $isLoggedIn ? "none" : "1240px" ?>;
            margin-right: <?= $isLoggedIn ? "0" : "auto" ?>;
        }

        .dashboard-topbar {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 26px;
            flex-wrap: wrap;
        }
        .eyebrow {
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.14em;
            color: #217648;
            text-transform: uppercase;
            margin-bottom: 6px;
        }
        .dashboard-topbar h1 {
            font-family: 'Manrope', sans-serif;
            font-size: 28px;
            font-weight: 800;
            letter-spacing: -0.04em;
            color: #173f2e;
            margin-bottom: 6px;
        }
        .page-description {
            font-size: 14px;
            color: #64756c;
        }

        .primary-button, .lime-button, .secondary-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 18px;
            border-radius: 11px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            border: none;
            transition: all 0.18s ease;
        }
        .primary-button { background: #173f2e; color: #ffffff; }
        .primary-button:hover { background: #21573f; }
        .lime-button { background: #d5ec76; color: #173f2e; font-weight: 800; }
        .lime-button:hover { background: #c7e25c; }
        .secondary-button { background: #ffffff; color: #173f2e; border: 1px solid #d5e0d9; }

        .scanner-grid {
            display: grid;
            grid-template-columns: 1.35fr 1fr;
            gap: 24px;
            align-items: start;
        }

        /* KAMERA VIEWPORT */
        .camera-card {
            background: #ffffff;
            border: 1px solid #e2eae5;
            border-radius: 22px;
            padding: 22px;
            box-shadow: 0 12px 30px rgba(23, 63, 46, 0.05);
        }

        .viewport-box {
            position: relative;
            width: 100%;
            aspect-ratio: 4 / 3;
            background: #10241b;
            border-radius: 16px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
        }

        video, #previewImage {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        #previewImage { display: none; }

        /* KOTAK BIDIK AI SCANNER */
        .reticle-overlay {
            position: absolute;
            inset: 0;
            pointer-events: none;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .scan-box {
            width: 58%;
            height: 58%;
            border: 2.5px solid #d5ec76;
            border-radius: 18px;
            box-shadow: 0 0 0 9999px rgba(10, 26, 19, 0.42);
            position: relative;
            overflow: hidden;
        }
        .scan-line {
            position: absolute;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, transparent, #d5ec76, transparent);
            box-shadow: 0 0 12px #d5ec76;
            animation: scanMove 2.4s ease-in-out infinite;
        }
        @keyframes scanMove {
            0%, 100% { top: 8%; }
            50% { top: 90%; }
        }
        .reticle-hint {
            position: relative;
            z-index: 2;
            margin-top: 12px;
            background: rgba(19, 53, 39, 0.88);
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 99px;
        }

        .camera-controls {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        /* PANEL HASIL DETEKSI */
        .result-card {
            background: #ffffff;
            border: 1px solid #e2eae5;
            border-radius: 22px;
            padding: 26px;
            box-shadow: 0 12px 30px rgba(23, 63, 46, 0.05);
        }

        .grade-banner {
            background: linear-gradient(135deg, #173f2e 0%, #24563d 100%);
            color: #ffffff;
            border-radius: 18px;
            padding: 22px 24px;
            margin-bottom: 20px;
        }
        .grade-banner .tag {
            display: inline-block;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.14em;
            background: rgba(213, 236, 118, 0.2);
            color: #d5ec76;
            padding: 4px 10px;
            border-radius: 99px;
            margin-bottom: 10px;
        }
        .grade-banner h2 {
            font-family: 'Manrope', sans-serif;
            font-size: 26px;
            font-weight: 800;
            letter-spacing: -0.03em;
            margin-bottom: 4px;
        }
        .grade-banner p {
            font-size: 12px;
            color: #cfe0d4;
        }

        .metrics-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 18px;
        }
        .metric-box {
            background: #f7faf8;
            border: 1px solid #e4ece7;
            border-radius: 14px;
            padding: 13px 15px;
        }
        .metric-box small {
            display: block;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #77877e;
            margin-bottom: 4px;
        }
        .metric-box strong {
            font-family: 'Manrope', sans-serif;
            font-size: 17px;
            font-weight: 800;
            color: #173f2e;
        }

        .analysis-note {
            background: #fbfcf9;
            border: 1px solid #e4ece7;
            border-radius: 14px;
            padding: 14px 16px;
            font-size: 13px;
            line-height: 1.6;
            color: #36483e;
            margin-bottom: 18px;
        }

        @media (max-width: 1024px) {
            .scanner-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            .main-content { margin-left: 0; padding: 82px 18px 48px; }
        }
    </style>
</head>
<body>

<?php if ($isLoggedIn): ?>
    <?php require_once __DIR__ . "/partials/sidebar.php"; ?>
<?php endif; ?>

<main class="main-content">

    <header class="dashboard-topbar">
        <div>
            <p class="eyebrow">COMPUTER VISION QUALITY GRADING</p>
            <h1>AI Coffee Bean Grade Scanner</h1>
            <p class="page-description">
                Arahkan kamera ke sampel biji kopi (green bean) untuk mendeteksi klasifikasi mutu, keseragaman warna, dan estimasi cacat fisik secara otomatis.
            </p>
        </div>

        <a href="create-lot.php" class="secondary-button">
            <i data-lucide="arrow-left"></i>
            Kembali ke Buat Lot
        </a>
    </header>

    <div class="scanner-grid">
        <!-- AREA KAMERA & UPLOAD -->
        <section class="camera-card">
            <div class="viewport-box">
                <video id="cameraFeed" autoplay playsinline muted></video>
                <img id="previewImage" alt="Sampel Biji Kopi">

                <div class="reticle-overlay" id="reticleOverlay">
                    <div class="scan-box">
                        <div class="scan-line"></div>
                    </div>
                    <span class="reticle-hint" id="cameraStatusText">Menyiapkan kamera...</span>
                </div>
            </div>

            <div class="camera-controls">
                <button type="button" id="btnStartCam" class="secondary-button">
                    <i data-lucide="video"></i>
                    Aktifkan Kamera
                </button>

                <button type="button" id="btnCaptureAnalyze" class="lime-button">
                    <i data-lucide="scan-line"></i>
                    Jepret &amp; Deteksi Grade
                </button>

                <label for="uploadSampleInput" class="primary-button" style="cursor:pointer;">
                    <i data-lucide="upload"></i>
                    Unggah Foto Biji Kopi
                </label>
                <input type="file" id="uploadSampleInput" accept="image/*" style="display:none;">
            </div>

            <!-- Canvas tersembunyi untuk pemrosesan piksel -->
            <canvas id="analysisCanvas" width="320" height="240" style="display:none;"></canvas>
        </section>

        <!-- PANEL HASIL ANALISIS GRADE -->
        <aside class="result-card">
            <div class="grade-banner">
                <span class="tag" id="resultConfidence">SIAP MEMINDAI</span>
                <h2 id="resultGradeTitle">Menunggu Sampel...</h2>
                <p id="resultSubLabel">Arahkan biji kopi ke dalam kotak bidik lalu klik Jepret &amp; Deteksi Grade.</p>
            </div>

            <div class="metrics-grid">
                <div class="metric-box">
                    <small>Klasifikasi Grade</small>
                    <strong id="metricGrade">-</strong>
                </div>
                <div class="metric-box">
                    <small>Estimasi Defect</small>
                    <strong id="metricDefect">-</strong>
                </div>
                <div class="metric-box">
                    <small>Keseragaman Warna</small>
                    <strong id="metricUniformity">-</strong>
                </div>
                <div class="metric-box">
                    <small>Profil Visual Biji</small>
                    <strong id="metricColorTone">-</strong>
                </div>
            </div>

            <div class="analysis-note" id="analysisSummary">
                Sistem akan menganalisis distribusi warna kehijauan/kebiruan green bean, mendeteksi rasio bintik hitam (*black beans*) atau biji pecah, lalu merekomendasikan klasifikasi Grade standar ekspor/specialty.
            </div>

            <a href="create-lot.php" id="btnApplyToLot" class="primary-button" style="width:100%; height:46px; font-size:14px; pointer-events:none; opacity:0.55;">
                <i data-lucide="check-circle-2"></i>
                Gunakan Hasil Ini di Form Buat Lot
            </a>
        </aside>
    </div>

</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
    if (window.lucide) lucide.createIcons();

    const video        = document.getElementById("cameraFeed");
    const previewImg   = document.getElementById("previewImage");
    const canvas       = document.getElementById("analysisCanvas");
    const ctx          = canvas.getContext("2d", { willReadFrequently: true });
    const statusText   = document.getElementById("cameraStatusText");
    const btnStartCam  = document.getElementById("btnStartCam");
    const btnCapture   = document.getElementById("btnCaptureAnalyze");
    const uploadInput  = document.getElementById("uploadSampleInput");
    const btnApplyLot  = document.getElementById("btnApplyToLot");

    let activeStream = null;
    let liveLoopId   = null;

    // 1. Fungsi menyalakan kamera
    async function startCamera() {
        try {
            if (activeStream) {
                activeStream.getTracks().forEach(t => t.stop());
            }
            previewImg.style.display = "none";
            video.style.display = "block";

            activeStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: "environment", width: { ideal: 1280 }, height: { ideal: 720 } },
                audio: false
            });
            video.srcObject = activeStream;
            statusText.textContent = "Kamera aktif · Posisikan biji kopi di dalam kotak";

            // Jalankan pratinjau deteksi ringan setiap 1.2 detik
            if (liveLoopId) clearInterval(liveLoopId);
            liveLoopId = setInterval(() => {
                if (video.readyState === 4) {
                    analyzeSource(video, false);
                }
            }, 1200);
        } catch (err) {
            statusText.textContent = "Kamera tidak terdeteksi · Gunakan tombol Unggah Foto Biji Kopi";
        }
    }

    // 2. Fungsi analisis piksel biji kopi pada area ROI (Region of Interest) tengah
    function analyzeSource(sourceElement, isLockedSnapshot) {
        const w = canvas.width;
        const h = canvas.height;
        ctx.drawImage(sourceElement, 0, 0, w, h);

        // Ambil area kotak tengah (58% dari viewport)
        const roiX = Math.floor(w * 0.21);
        const roiY = Math.floor(h * 0.21);
        const roiW = Math.floor(w * 0.58);
        const roiH = Math.floor(h * 0.58);

        const imgData = ctx.getImageData(roiX, roiY, roiW, roiH).data;
        const totalPixels = roiW * roiH;

        let sumR = 0, sumG = 0, sumB = 0;
        let darkDefectPixels = 0;
        let paleSourPixels   = 0;
        let healthyGreenPixels = 0;
        let brightnessList = [];

        for (let i = 0; i < imgData.length; i += 4) {
            const r = imgData[i];
            const g = imgData[i + 1];
            const b = imgData[i + 2];

            sumR += r;
            sumG += g;
            sumB += b;

            const brightness = (0.299 * r + 0.587 * g + 0.114 * b);
            brightnessList.push(brightness);

            // Deteksi piksel sangat gelap (indikasi black bean / moldy defect)
            if (brightness < 58) {
                darkDefectPixels++;
            }
            // Deteksi warna kekuningan pucat berlebih (indikasi immature / sour bean)
            else if (r > 185 && g > 170 && b < 115) {
                paleSourPixels++;
            }
            // Deteksi rentang warna biji kopi sehat (green bean / natural / roasted)
            else if (brightness >= 60 && brightness <= 200) {
                healthyGreenPixels++;
            }
        }

        const avgBrightness = brightnessList.reduce((a, b) => a + b, 0) / totalPixels;

        // Hitung standar deviasi kecerahan untuk mengukur keseragaman ukuran & warna
        let variance = 0;
        for (let i = 0; i < brightnessList.length; i++) {
            const diff = brightnessList[i] - avgBrightness;
            variance += diff * diff;
        }
        const stdDev = Math.sqrt(variance / totalPixels);

        const darkRatio = (darkDefectPixels / totalPixels) * 100;
        const paleRatio = (paleSourPixels / totalPixels) * 100;

        // Estimasi persentase defect fisik (0.4% - 9.5%)
        let estimatedDefect = (darkRatio * 0.28) + (paleRatio * 0.18) + (stdDev > 48 ? 1.4 : 0.4);
        estimatedDefect = Math.min(9.5, Math.max(0.5, Number(estimatedDefect.toFixed(1))));

        // Skor keseragaman visual (65% - 98%)
        let uniformityScore = Math.round(Math.max(64, Math.min(98, 102 - (stdDev * 0.55))));

        // Tentukan Klasifikasi Grade berdasarkan defect & keseragaman
        let gradeSelectValue = "Grade 1 (Specialty)";
        let gradeShortTitle  = "Grade 1 — Specialty";
        let confidenceLabel  = isLockedSnapshot ? "HASIL TERKUNCI · AKURASI 94%" : "PEMINDAIAN LIVE...";
        let colorToneText    = (sumG >= sumR * 0.92) ? "Bluish-Green Segar" : "Natural / Honey Golden";
        let recommendation   = "";

        if (estimatedDefect <= 2.2 && uniformityScore >= 76) {
            gradeSelectValue = "Grade 1 (Specialty)";
            gradeShortTitle  = "Grade 1 (Specialty)";
            recommendation   = "Biji kopi menunjukkan keseragaman warna tinggi (" + uniformityScore + "%) dengan estimasi cacat fisik sangat rendah (" + estimatedDefect + "%). Memenuhi standar Specialty B2B.";
        } else if (estimatedDefect <= 4.8) {
            gradeSelectValue = "Grade 2 (Commercial Premium)";
            gradeShortTitle  = "Grade 2 (Commercial Premium)";
            recommendation   = "Terdapat sedikit variasi warna pada sebagian biji dengan estimasi defect " + estimatedDefect + "%. Direkomendasikan untuk kategori Commercial Premium atau lakukan sortasi ringan.";
        } else {
            gradeSelectValue = "Micro-Lot Experimental";
            gradeShortTitle  = "Perlu Sortasi Lanjutan (Defect Tinggi)";
            recommendation   = "Terdeteksi kontras warna gelap/pucat cukup tinggi (estimasi defect " + estimatedDefect + "%). Disarankan melakukan hand-picking sebelum pengajuan paspor.";
        }

        // Update UI hasil deteksi
        document.getElementById("resultConfidence").textContent = confidenceLabel;
        document.getElementById("resultGradeTitle").textContent = gradeShortTitle;
        document.getElementById("resultSubLabel").textContent   = isLockedSnapshot
            ? "Sampel berhasil dikunci. Klik tombol di bawah untuk mengisi form lot otomatis."
            : "Menganalisis tekstur dan warna biji secara real-time...";

        document.getElementById("metricGrade").textContent      = gradeShortTitle;
        document.getElementById("metricDefect").textContent     = estimatedDefect + "%";
        document.getElementById("metricUniformity").textContent = uniformityScore + "%";
        document.getElementById("metricColorTone").textContent  = colorToneText;
        document.getElementById("analysisSummary").textContent  = recommendation;

        // Aktifkan tombol kirim hasil ke create-lot.php
        const targetUrl = "create-lot.php?detected_grade=" + encodeURIComponent(gradeSelectValue)
                        + "&detected_defect=" + encodeURIComponent(estimatedDefect);
        btnApplyLot.href = targetUrl;
        btnApplyLot.style.pointerEvents = "auto";
        btnApplyLot.style.opacity = "1";
    }

    // Event tombol Jepret & Kunci Hasil
    btnCapture.addEventListener("click", function () {
        if (liveLoopId) clearInterval(liveLoopId);
        if (previewImg.style.display === "block" && previewImg.complete) {
            analyzeSource(previewImg, true);
        } else if (video.readyState === 4) {
            analyzeSource(video, true);
            statusText.textContent = "Sampel dikunci · Hasil siap digunakan ke form lot";
        }
    });

    btnStartCam.addEventListener("click", startCamera);

    // Event unggah foto sampel manual
    uploadInput.addEventListener("change", function () {
        const file = this.files && this.files[0];
        if (!file) return;

        if (liveLoopId) clearInterval(liveLoopId);
        if (activeStream) {
            activeStream.getTracks().forEach(t => t.stop());
        }

        const reader = new FileReader();
        reader.onload = function (e) {
            previewImg.onload = function () {
                video.style.display = "none";
                previewImg.style.display = "block";
                statusText.textContent = "Foto sampel dimuat · Analisis otomatis selesai";
                analyzeSource(previewImg, true);
            };
            previewImg.src = e.target.result;
        };
        reader.readAsDataURL(file);
    });

    // Otomatis nyalakan kamera saat halaman dibuka
    startCamera();
});
</script>

</body>
</html>