<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: auth/page.php?portal=Farmer");
    exit;
}

$userId   = (int) $_SESSION["user_id"];
$userName = $_SESSION["user_name"] ?? $_SESSION["name"] ?? "Pengguna Harvora";
$userRole = strtolower(trim($_SESSION["user_role"] ?? $_SESSION["role"] ?? "farmer"));

// Ambil profil terbaru user secara aman
$uStmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$uStmt->execute([$userId]);
$userOrg = "";
if ($uRow = $uStmt->fetch(PDO::FETCH_ASSOC)) {
    $userName = $uRow["name"] ?? $userName;
    $userRole = strtolower(trim($uRow["role"] ?? "farmer"));
    $userOrg  = $uRow["organization"] ?? $uRow["farm_name"] ?? $uRow["company_name"] ?? "";
}

$isFarmer  = ($userRole === "farmer");
$firstName = explode(" ", trim($userName))[0];

// ====================================================
// DATA UNTUK PETANI
// ====================================================
$myLots         = [];
$totalLots      = 0;
$totalWeightKg  = 0.0;
$avgMoisture    = 0.0;
$totalValuation = 0.0;
$activeOrders   = 0;

// ====================================================
// DATA UNTUK PEMBELI B2B
// ====================================================
$availableLots  = [];
$buyerOrders    = [];
$totalAvailable = 0;
$totalSpend     = 0.0;

try {
    if ($isFarmer) {
        $stmt = $pdo->prepare("SELECT * FROM lots WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$userId]);
        $myLots = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $totalLots = count($myLots);
        $sumMoisture = 0.0;
        foreach ($myLots as $l) {
            $w = (float) ($l["weight_kg"] ?? 0);
            $p = (float) ($l["price_per_kg"] ?? 0);
            $m = (float) ($l["moisture_pct"] ?? 0);
            $totalWeightKg  += $w;
            $totalValuation += ($w * $p);
            $sumMoisture    += $m;
        }
        $avgMoisture = $totalLots > 0 ? ($sumMoisture / $totalLots) : 0.0;

        // Cek jumlah transaksi / RFQ masuk jika tabel tersedia
        $tblCheck = $pdo->query("SHOW TABLES LIKE 'transactions'")->fetchColumn();
        if ($tblCheck) {
            $tStmt = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE seller_id = ? OR farmer_id = ?");
            $tStmt->execute([$userId, $userId]);
            $activeOrders = (int) $tStmt->fetchColumn();
        }
    } else {
        $stmt = $pdo->query("SELECT * FROM lots WHERE weight_kg > 0 ORDER BY created_at DESC");
        $availableLots  = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $totalAvailable = count($availableLots);

        $tblCheck = $pdo->query("SHOW TABLES LIKE 'transactions'")->fetchColumn();
        if ($tblCheck) {
            $tStmt = $pdo->prepare("SELECT * FROM transactions WHERE buyer_id = ? ORDER BY created_at DESC");
            $tStmt->execute([$userId]);
            $buyerOrders = $tStmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($buyerOrders as $bo) {
                $totalSpend += (float) ($bo["total_price"] ?? $bo["amount"] ?? 0);
            }
        }
    }
} catch (PDOException $e) {
    // Tetap tampilkan halaman meski tabel transaksi belum terisi
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Harvora</title>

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
            margin-left: 260px;
            padding: 32px 38px 64px;
            min-height: 100vh;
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

        .topbar-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .primary-button,
        .lime-button,
        .secondary-button {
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

        .primary-button {
            background: #173f2e;
            color: #ffffff;
        }

        .primary-button:hover {
            background: #21573f;
        }

        .lime-button {
            background: #d5ec76;
            color: #173f2e;
        }

        .lime-button:hover {
            background: #c7e25c;
        }

        .secondary-button {
            background: #ffffff;
            color: #173f2e;
            border: 1px solid #d5e0d9;
        }

        /* KPI CARDS */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }

        .kpi-card {
            background: #ffffff;
            border: 1px solid #e2eae5;
            border-radius: 18px;
            padding: 20px 22px;
            box-shadow: 0 8px 24px rgba(23, 63, 46, 0.03);
        }

        .kpi-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
        }

        .kpi-top span {
            font-size: 12px;
            font-weight: 700;
            color: #6b7c73;
        }

        .kpi-icon {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: #edf5ef;
            color: #173f2e;
            display: grid;
            place-items: center;
        }

        .kpi-value {
            font-family: 'Manrope', sans-serif;
            font-size: 25px;
            font-weight: 800;
            letter-spacing: -0.04em;
            color: #173f2e;
            margin-bottom: 4px;
        }

        .kpi-foot {
            font-size: 12px;
            color: #77877e;
        }

        .kpi-foot strong {
            color: #217648;
        }

        /* HERO BANNER WORKSPACE */
        .workspace-banner {
            background: linear-gradient(135deg, #173f2e 0%, #24563d 100%);
            color: #ffffff;
            border-radius: 22px;
            padding: 26px 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }

        .workspace-banner .pill {
            display: inline-block;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            background: rgba(213, 236, 118, 0.2);
            color: #d5ec76;
            padding: 5px 11px;
            border-radius: 99px;
            margin-bottom: 10px;
        }

        .workspace-banner h2 {
            font-family: 'Manrope', sans-serif;
            font-size: 22px;
            font-weight: 800;
            letter-spacing: -0.03em;
            margin-bottom: 6px;
        }

        .workspace-banner p {
            font-size: 13px;
            color: #d2e0d5;
            max-width: 560px;
            line-height: 1.6;
        }

        /* TABLE & CARDS PANEL */
        .panel-card {
            background: #ffffff;
            border: 1px solid #e2eae5;
            border-radius: 20px;
            padding: 24px 26px;
            box-shadow: 0 10px 28px rgba(23, 63, 46, 0.04);
            margin-bottom: 24px;
            overflow-x: auto;
        }

        .panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 18px;
        }

        .panel-header h2 {
            font-family: 'Manrope', sans-serif;
            font-size: 18px;
            font-weight: 800;
            color: #173f2e;
        }

        .panel-header p {
            font-size: 12px;
            color: #6c7c73;
            margin-top: 2px;
        }

        .link-more {
            font-size: 12px;
            font-weight: 800;
            color: #217648;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        th {
            text-align: left;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #77877e;
            padding: 12px;
            border-bottom: 1px solid #e6eee9;
        }

        td {
            padding: 14px 12px;
            border-bottom: 1px solid #f0f4f1;
            color: #27362e;
        }

        .badge-verified {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 99px;
            font-size: 11px;
            font-weight: 700;
            background: #e6f6ec;
            color: #165937;
        }

        .btn-xs {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 700;
            border: 1px solid #d5e0d9;
            background: #ffffff;
            color: #173f2e;
        }

        /* MARKETPLACE PREVIEW GRID FOR BUYER */
        .lot-cards-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
        }

        .lot-card {
            border: 1px solid #e2eae5;
            border-radius: 16px;
            overflow: hidden;
            background: #fbfdfb;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .lot-card-cover {
            height: 135px;
            background: linear-gradient(135deg, #d7dfc7, #849a71);
            position: relative;
            display: flex;
            align-items: flex-end;
            padding: 12px 14px;
        }

        .lot-card-cover img {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .lot-card-cover .code-badge {
            position: relative;
            z-index: 2;
            background: rgba(23, 63, 46, 0.88);
            color: #d5ec76;
            font-size: 10px;
            font-weight: 800;
            padding: 4px 9px;
            border-radius: 99px;
        }

        .lot-card-body {
            padding: 16px;
        }

        .lot-card-body h3 {
            font-family: 'Manrope', sans-serif;
            font-size: 15px;
            font-weight: 800;
            color: #173f2e;
            margin-bottom: 4px;
        }

        .lot-card-body p {
            font-size: 12px;
            color: #6c7c73;
            margin-bottom: 12px;
        }

        .lot-card-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 12px;
            border-top: 1px solid #e6eee9;
        }

        .lot-card-footer strong {
            font-size: 14px;
            color: #173f2e;
        }

        @media (max-width: 1100px) {
            .kpi-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .lot-cards-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 82px 18px 48px;
            }
            .kpi-grid,
            .lot-cards-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<?php require_once __DIR__ . "/partials/sidebar.php"; ?>

<main class="main-content">

    <header class="dashboard-topbar">
        <div>
            <p class="eyebrow"><?= $isFarmer ? "FARMER WORKSPACE" : "BUYER B2B WORKSPACE" ?></p>
            <h1>Selamat datang, <?= htmlspecialchars($firstName) ?>.</h1>
            <p class="page-description">
                <?= $isFarmer
                    ? "Pantau seluruh lot panen, status Digital Quality Passport, dan permintaan pembelian B2B."
                    : "Temukan pasokan green bean kopi Nusantara terverifikasi dengan riwayat asal-usul transparan." ?>
            </p>
        </div>

        <div class="topbar-actions">
            <?php if ($isFarmer): ?>
                <a href="create-lot.php" class="lime-button">
                    <i data-lucide="plus"></i>
                    Buat Lot Baru
                </a>
                <a href="analytics.php" class="secondary-button">
                    <i data-lucide="bar-chart-3"></i>
                    Analitik Produksi
                </a>
            <?php else: ?>
                <a href="marketplace.php" class="lime-button">
                    <i data-lucide="store"></i>
                    Jelajahi Marketplace
                </a>
                <a href="passport.php" class="secondary-button">
                    <i data-lucide="qr-code"></i>
                    Verifikasi Paspor
                </a>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($isFarmer): ?>
        <!-- ================================================ -->
        <!-- TAMPILAN DASHBOARD PETANI                        -->
        <!-- ================================================ -->
        <section class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-top">
                    <span>Total Lot Terdaftar</span>
                    <div class="kpi-icon"><i data-lucide="package"></i></div>
                </div>
                <div class="kpi-value"><?= $totalLots ?> Lot</div>
                <div class="kpi-foot">Semua diterbitkan dengan QR Paspor</div>
            </div>

            <div class="kpi-card">
                <div class="kpi-top">
                    <span>Total Stok Panen</span>
                    <div class="kpi-icon"><i data-lucide="scale"></i></div>
                </div>
                <div class="kpi-value"><?= number_format($totalWeightKg, 1, ",", ".") ?> kg</div>
                <div class="kpi-foot">Siap dipasarkan ke roastery B2B</div>
            </div>

            <div class="kpi-card">
                <div class="kpi-top">
                    <span>Rata-rata Kadar Air</span>
                    <div class="kpi-icon"><i data-lucide="droplets"></i></div>
                </div>
                <div class="kpi-value"><?= number_format($avgMoisture, 1, ",", ".") ?>%</div>
                <div class="kpi-foot">Target mutu: <strong>10,5% – 12,0%</strong></div>
            </div>

            <div class="kpi-card">
                <div class="kpi-top">
                    <span>Estimasi Nilai Stok</span>
                    <div class="kpi-icon"><i data-lucide="wallet"></i></div>
                </div>
                <div class="kpi-value">Rp <?= number_format($totalValuation, 0, ",", ".") ?></div>
                <div class="kpi-foot"><?= $activeOrders ?> permintaan transaksi tercatat</div>
            </div>
        </section>

        <section class="workspace-banner">
            <div>
                <span class="pill">DIGITAL QUALITY PASSPORT</span>
                <h2>Setiap lot panen memiliki bukti kualitas &amp; jejak asal-usul.</h2>
                <p>
                    Catat parameter kadar air, proses pascapanen, dan foto green bean untuk meningkatkan kepercayaan pembeli dan nilai jual kopi Anda.
                </p>
            </div>
            <a href="create-lot.php" class="lime-button">
                <i data-lucide="plus-circle"></i>
                Tambah Lot Panen
            </a>
        </section>

        <section class="panel-card">
            <div class="panel-header">
                <div>
                    <h2>Lot Panen Terbaru Saya</h2>
                    <p>Daftar lot kopi yang tercatat di kebun / koperasi Anda</p>
                </div>
                <a href="create-lot.php" class="link-more">Kelola Semua Lot ↗</a>
            </div>

            <?php if (empty($myLots)): ?>
                <p style="font-size:13px; color:#77877e; padding:12px 0;">
                    Belum ada lot panen yang tercatat. Klik tombol <strong>Buat Lot Baru</strong> untuk menambahkan lot pertama Anda.
                </p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Kode Lot</th>
                            <th>Varietas &amp; Proses</th>
                            <th>Asal Kebun</th>
                            <th>Stok</th>
                            <th>Kadar Air</th>
                            <th>Harga / kg</th>
                            <th>Status</th>
                            <th>Paspor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($myLots, 0, 5) as $lot): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($lot["lot_code"]) ?></strong></td>
                            <td><?= htmlspecialchars($lot["variety"] . " (" . $lot["process"] . ")") ?></td>
                            <td><?= htmlspecialchars($lot["origin"]) ?></td>
                            <td><?= number_format((float)$lot["weight_kg"], 1, ",", ".") ?> kg</td>
                            <td><?= number_format((float)$lot["moisture_pct"], 1, ",", ".") ?>%</td>
                            <td>Rp <?= number_format((float)$lot["price_per_kg"], 0, ",", ".") ?></td>
                            <td><span class="badge-verified"><?= htmlspecialchars($lot["status"]) ?></span></td>
                            <td><a href="detail-lot.php?code=<?= urlencode($lot["lot_code"]) ?>" class="btn-xs">Lihat QR</a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>

    <?php else: ?>
        <!-- ================================================ -->
        <!-- TAMPILAN DASHBOARD PEMBELI B2B                   -->
        <!-- ================================================ -->
        <section class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-top">
                    <span>Lot Tersedia di Pasar</span>
                    <div class="kpi-icon"><i data-lucide="coffee"></i></div>
                </div>
                <div class="kpi-value"><?= $totalAvailable ?> Lot</div>
                <div class="kpi-foot">Terverifikasi Digital Quality Passport</div>
            </div>

            <div class="kpi-card">
                <div class="kpi-top">
                    <span>Pengajuan RFQ &amp; Order</span>
                    <div class="kpi-icon"><i data-lucide="file-text"></i></div>
                </div>
                <div class="kpi-value"><?= count($buyerOrders) ?> Order</div>
                <div class="kpi-foot">Pantau status negosiasi &amp; pengiriman</div>
            </div>

            <div class="kpi-card">
                <div class="kpi-top">
                    <span>Total Nilai Pengadaan</span>
                    <div class="kpi-icon"><i data-lucide="wallet"></i></div>
                </div>
                <div class="kpi-value">Rp <?= number_format($totalSpend, 0, ",", ".") ?></div>
                <div class="kpi-foot">Akumulasi transaksi B2B</div>
            </div>

            <div class="kpi-card">
                <div class="kpi-top">
                    <span>Standar Ketertelusuran</span>
                    <div class="kpi-icon"><i data-lucide="shield-check"></i></div>
                </div>
                <div class="kpi-value">100% QR</div>
                <div class="kpi-foot">Jejak asal kebun &amp; kadar air terukur</div>
            </div>
        </section>

        <section class="panel-card">
            <div class="panel-header">
                <div>
                    <h2>Rekomendasi Lot Kopi Terverifikasi</h2>
                    <p>Pilih lot green bean dan ajukan penawaran pembelian (RFQ) langsung ke petani</p>
                </div>
                <a href="marketplace.php" class="link-more">Lihat Semua Katalog ↗</a>
            </div>

            <?php if (empty($availableLots)): ?>
                <p style="font-size:13px; color:#77877e; padding:12px 0;">
                    Belum ada lot kopi yang tersedia di marketplace saat ini.
                </p>
            <?php else: ?>
                <div class="lot-cards-grid">
                    <?php foreach (array_slice($availableLots, 0, 3) as $item): ?>
                        <article class="lot-card">
                            <div class="lot-card-cover">
                                <?php if (!empty($item["photo_path"]) && file_exists(__DIR__ . "/" . $item["photo_path"])): ?>
                                    <img src="<?= htmlspecialchars($item["photo_path"]) ?>" alt="<?= htmlspecialchars($item["variety"]) ?>">
                                <?php endif; ?>
                                <span class="code-badge"><?= htmlspecialchars($item["lot_code"]) ?></span>
                            </div>
                            <div class="lot-card-body">
                                <h3><?= htmlspecialchars($item["variety"]) ?></h3>
                                <p>
                                    <?= htmlspecialchars($item["origin"]) ?> · <?= htmlspecialchars($item["process"]) ?> · Kadar Air <?= number_format((float)$item["moisture_pct"], 1, ",", ".") ?>%
                                </p>
                                <div class="lot-card-footer">
                                    <strong>Rp <?= number_format((float)$item["price_per_kg"], 0, ",", ".") ?>/kg</strong>
                                    <a href="detail-lot.php?code=<?= urlencode($item["lot_code"]) ?>" class="btn-xs">Detail &amp; RFQ</a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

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