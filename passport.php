<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config/database.php";

$isLoggedIn = isset($_SESSION["user_id"]);
$searchCode = trim($_GET["code"] ?? "");
$searchedLot = null;
$searchError = "";

// Cari lot spesifik jika user memasukkan kode paspor
if ($searchCode !== "") {
    try {
        $stmt = $pdo->prepare("SELECT * FROM lots WHERE lot_code = ? LIMIT 1");
        $stmt->execute([$searchCode]);
        $searchedLot = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$searchedLot) {
            $searchError = "Kode paspor \"" . $searchCode . "\" tidak ditemukan dalam database Harvora. Pastikan penulisan kode sudah benar.";
        }
    } catch (PDOException $e) {
        $searchError = "Terjadi kendala saat memeriksa data paspor.";
    }
}

// Ambil 6 lot terverifikasi terbaru sebagai referensi cepat
$recentLots = [];
try {
    $qRecent = $pdo->query("SELECT * FROM lots ORDER BY created_at DESC LIMIT 6");
    $recentLots = $qRecent->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recentLots = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Digital Quality Passport | Harvora</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: #f5f6f2;
            color: #19251f;
            -webkit-font-smoothing: antialiased;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        .main-content {
            margin-left: <?= $isLoggedIn ? "260px" : "0" ?>;
            padding: 32px 38px 64px;
            min-height: 100vh;
            max-width: <?= $isLoggedIn ? "none" : "1200px" ?>;
            margin-right: <?= $isLoggedIn ? "0" : "auto" ?>;
        }

        .dashboard-topbar {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 28px;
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

        .secondary-button,
        .primary-button,
        .lime-button {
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

        .secondary-button {
            background: #ffffff;
            color: #173f2e;
            border: 1px solid #d5e0d9;
        }

        .primary-button {
            background: #173f2e;
            color: #ffffff;
        }

        .lime-button {
            background: #d5ec76;
            color: #173f2e;
        }

        /* HERO VERIFICATION BOX */
        .verify-hero {
            background: linear-gradient(135deg, #173f2e 0%, #24563d 100%);
            color: #ffffff;
            border-radius: 22px;
            padding: 34px 36px;
            margin-bottom: 26px;
        }

        .verify-hero .pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            background: rgba(213, 236, 118, 0.2);
            color: #d5ec76;
            padding: 5px 12px;
            border-radius: 99px;
            margin-bottom: 12px;
        }

        .verify-hero h2 {
            font-family: 'Manrope', sans-serif;
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -0.03em;
            margin-bottom: 8px;
        }

        .verify-hero p {
            font-size: 13px;
            color: #d2e0d5;
            max-width: 600px;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .search-bar-form {
            display: flex;
            gap: 10px;
            max-width: 620px;
            flex-wrap: wrap;
        }

        .search-bar-form input {
            flex: 1;
            min-width: 240px;
            height: 46px;
            padding: 0 16px;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.25);
            background: #ffffff;
            color: #173f2e;
            font-family: inherit;
            font-size: 14px;
            font-weight: 700;
            outline: none;
        }

        .error-alert {
            background: #fdecec;
            border: 1px solid #f5c6c6;
            color: #b93838;
            font-size: 13px;
            font-weight: 700;
            padding: 14px 18px;
            border-radius: 14px;
            margin-bottom: 22px;
        }

        /* HASIL VERIFIKASI */
        .result-card {
            background: #ffffff;
            border: 2px solid #217648;
            border-radius: 20px;
            padding: 24px 28px;
            margin-bottom: 26px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
            box-shadow: 0 12px 30px rgba(23, 63, 46, 0.08);
        }

        .result-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #e6f6ec;
            color: #165937;
            font-size: 11px;
            font-weight: 800;
            padding: 5px 11px;
            border-radius: 99px;
            margin-bottom: 8px;
        }

        .result-card h3 {
            font-family: 'Manrope', sans-serif;
            font-size: 20px;
            font-weight: 800;
            color: #173f2e;
            margin-bottom: 4px;
        }

        .result-card p {
            font-size: 13px;
            color: #5b6d63;
        }

        /* DAFTAR LOT TERVERIFIKASI */
        .panel-card {
            background: #ffffff;
            border: 1px solid #e2eae5;
            border-radius: 20px;
            padding: 24px 26px;
            box-shadow: 0 10px 28px rgba(23, 63, 46, 0.04);
        }

        .panel-card h2 {
            font-family: 'Manrope', sans-serif;
            font-size: 18px;
            font-weight: 800;
            color: #173f2e;
            margin-bottom: 4px;
        }

        .panel-card > p {
            font-size: 13px;
            color: #6c7c73;
            margin-bottom: 20px;
        }

        .passport-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
        }

        .passport-item {
            border: 1px solid #e2eae5;
            border-radius: 16px;
            padding: 18px;
            background: #fbfdfb;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: transform 0.18s ease, border-color 0.18s ease;
        }

        .passport-item:hover {
            transform: translateY(-2px);
            border-color: #217648;
        }

        .code-pill {
            display: inline-block;
            font-size: 11px;
            font-weight: 800;
            background: #edf5ef;
            color: #173f2e;
            padding: 4px 10px;
            border-radius: 99px;
            margin-bottom: 10px;
        }

        .passport-item h3 {
            font-family: 'Manrope', sans-serif;
            font-size: 16px;
            font-weight: 800;
            color: #173f2e;
            margin-bottom: 4px;
        }

        .passport-item p {
            font-size: 12px;
            color: #6c7c73;
            line-height: 1.55;
            margin-bottom: 14px;
        }

        .passport-item-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 12px;
            border-top: 1px solid #e6eee9;
            font-size: 12px;
            font-weight: 700;
            color: #217648;
        }

        @media (max-width: 1024px) {
            .passport-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 82px 18px 48px;
            }
            .passport-grid {
                grid-template-columns: 1fr;
            }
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
            <p class="eyebrow">TRACEABILITY &amp; AUTHENTICITY</p>
            <h1>Verifikasi Digital Quality Passport</h1>
            <p class="page-description">
                Periksa riwayat kebun, kadar air, metode proses, dan hash keaslian setiap lot kopi Harvora.
            </p>
        </div>

        <a href="<?= $isLoggedIn ? 'dashboard.php' : 'index.php' ?>" class="secondary-button">
            <i data-lucide="arrow-left"></i>
            <?= $isLoggedIn ? "Kembali ke Dashboard" : "Kembali ke Beranda" ?>
        </a>
    </header>

    <section class="verify-hero">
        <span class="pill">
            <i data-lucide="shield-check" style="width:14px;height:14px;"></i>
            BLOCKCHAIN &amp; QR VERIFICATION
        </span>
        <h2>Masukkan Kode Lot untuk Melacak Asal-Usul Kopi</h2>
        <p>
            Setiap karung green bean yang diterbitkan melalui Harvora memiliki kode paspor unik (contoh: <strong>HV-261130-A1B2</strong>) yang terhubung ke catatan kualitas panen.
        </p>

        <form method="GET" action="passport.php" class="search-bar-form">
            <input type="text" name="code" value="<?= htmlspecialchars($searchCode) ?>" placeholder="Ketik kode paspor lot (mis. HV-261130-...)" required>
            <button type="submit" class="lime-button" style="height:46px; padding:0 22px;">
                <i data-lucide="search"></i>
                Verifikasi Sekarang
            </button>
        </form>
    </section>

    <?php if ($searchError !== ""): ?>
        <div class="error-alert">
            <?= htmlspecialchars($searchError) ?>
        </div>
    <?php endif; ?>

    <?php if ($searchedLot): ?>
        <div class="result-card">
            <div>
                <div class="result-badge">
                    <i data-lucide="check-circle-2" style="width:14px;height:14px;"></i>
                    PASPOR TERVERIFIKASI RESMI
                </div>
                <h3><?= htmlspecialchars($searchedLot["variety"] . " — " . $searchedLot["lot_code"]) ?></h3>
                <p>
                    Asal: <strong><?= htmlspecialchars($searchedLot["origin"]) ?></strong> ·
                    Proses: <strong><?= htmlspecialchars($searchedLot["process"]) ?></strong> ·
                    Kadar Air: <strong><?= number_format((float)$searchedLot["moisture_pct"], 1, ",", ".") ?>%</strong> ·
                    Petani: <strong><?= htmlspecialchars($searchedLot["farmer_name"] ?? "Mitra Harvora") ?></strong>
                </p>
            </div>

            <a href="detail-lot.php?code=<?= urlencode($searchedLot["lot_code"]) ?>" class="primary-button">
                Buka Sertifikat &amp; QR Lengkap ↗
            </a>
        </div>
    <?php endif; ?>

    <section class="panel-card">
        <h2>Paspor Kualitas Terbit Terbaru</h2>
        <p>Klik salah satu paspor lot di bawah untuk meninjau sertifikat lengkap dan QR Code ketertelusuran.</p>

        <?php if (empty($recentLots)): ?>
            <p style="font-size:13px; color:#77877e;">Belum ada lot kopi yang diterbitkan di sistem.</p>
        <?php else: ?>
            <div class="passport-grid">
                <?php foreach ($recentLots as $item): ?>
                    <a href="detail-lot.php?code=<?= urlencode($item["lot_code"]) ?>" class="passport-item">
                        <div>
                            <span class="code-pill"><?= htmlspecialchars($item["lot_code"]) ?></span>
                            <h3><?= htmlspecialchars($item["variety"]) ?></h3>
                            <p>
                                <?= htmlspecialchars($item["origin"]) ?> · <?= htmlspecialchars($item["process"]) ?> ·
                                Kadar Air <?= number_format((float)$item["moisture_pct"], 1, ",", ".") ?>%
                            </p>
                        </div>
                        <div class="passport-item-foot">
                            <span><?= htmlspecialchars($item["grade"] ?: "Specialty Grade") ?></span>
                            <span>Lihat Paspor ↗</span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
    if (window.lucide) {
        lucide.createIcons();
    }
});
</script>

</body>
</html>