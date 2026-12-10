<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config/database.php";

$isLoggedIn = isset($_SESSION["user_id"]);
$userId     = $isLoggedIn ? (int) $_SESSION["user_id"] : 0;
$userName   = $_SESSION["user_name"] ?? $_SESSION["name"] ?? "Pengguna";
$userRole   = $isLoggedIn ? strtolower(trim($_SESSION["user_role"] ?? $_SESSION["role"] ?? "buyer")) : "guest";

if ($isLoggedIn) {
    $uStmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $uStmt->execute([$userId]);
    if ($uRow = $uStmt->fetch(PDO::FETCH_ASSOC)) {
        $userName = $uRow["name"] ?? $userName;
        $userRole = strtolower(trim($uRow["role"] ?? $userRole));
    }
}

$isFarmer = ($userRole === "farmer");

// ====================================================
// PARAMETER PENCARIAN & FILTER KATALOG
// ====================================================
$keyword       = trim($_GET["q"] ?? "");
$processFilter = trim($_GET["process"] ?? "");
$gradeFilter   = trim($_GET["grade"] ?? "");

// ====================================================
// AMBIL LOT TERVERIFIKASI UNTUK ETALASE MARKETPLACE
// ====================================================
$verifiedLots = [];
try {
    $sql    = "SELECT * FROM lots WHERE status = 'Terverifikasi' AND weight_kg > 0";
    $params = [];

    if ($keyword !== "") {
        $sql .= " AND (variety LIKE ? OR origin LIKE ? OR farmer_name LIKE ? OR lot_code LIKE ?)";
        $like = "%" . $keyword . "%";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    if ($processFilter !== "") {
        $sql .= " AND process = ?";
        $params[] = $processFilter;
    }

    if ($gradeFilter !== "") {
        $sql .= " AND grade = ?";
        $params[] = $gradeFilter;
    }

    $sql .= " ORDER BY created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $verifiedLots = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $verifiedLots = [];
}

// ====================================================
// RINGKASAN SELLER INCOME KHUSUS JIKA LOGIN SEBAGAI PETANI
// ====================================================
$sellerRealizedIncome  = 0.0;
$sellerPotentialIncome = 0.0;
$sellerVerifiedCount   = 0;
$sellerPendingCount    = 0;

if ($isFarmer) {
    try {
        $qMy = $pdo->prepare("SELECT * FROM lots WHERE user_id = ?");
        $qMy->execute([$userId]);
        foreach ($qMy->fetchAll(PDO::FETCH_ASSOC) as $ml) {
            if (($ml["status"] ?? "") === "Terverifikasi") {
                $sellerVerifiedCount++;
                $sellerPotentialIncome += ((float)$ml["weight_kg"] * (float)$ml["price_per_kg"]);
            } elseif (($ml["status"] ?? "") === "Menunggu Verifikasi") {
                $sellerPendingCount++;
            }
        }

        $tblCheck = $pdo->query("SHOW TABLES LIKE 'transactions'")->fetchColumn();
        if ($tblCheck) {
            $qTx = $pdo->prepare("SELECT total_price, status FROM transactions WHERE farmer_id = ? OR seller_id = ?");
            $qTx->execute([$userId, $userId]);
            foreach ($qTx->fetchAll(PDO::FETCH_ASSOC) as $tx) {
                $st = strtolower($tx["status"] ?? "");
                if (str_contains($st, "selesai") || str_contains($st, "cair")) {
                    $sellerRealizedIncome += (float) ($tx["total_price"] ?? 0);
                }
            }
        }
    } catch (PDOException $e) {
        // Tetap tampilkan meski tabel transaksi belum ada
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marketplace Green Bean B2B | Harvora</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'DM Sans', sans-serif; background: #f5f6f2; color: #19251f; -webkit-font-smoothing: antialiased; }
        a { text-decoration: none; color: inherit; }

        .main-content {
            margin-left: <?= $isLoggedIn ? "260px" : "0" ?>;
            padding: 32px 38px 64px;
            min-height: 100vh;
            max-width: <?= $isLoggedIn ? "none" : "1280px" ?>;
            margin-right: <?= $isLoggedIn ? "0" : "auto" ?>;
        }

        .dashboard-topbar {
            display: flex; align-items: flex-end; justify-content: space-between;
            gap: 20px; margin-bottom: 26px; flex-wrap: wrap;
        }
        .eyebrow { font-size: 11px; font-weight: 800; letter-spacing: 0.14em; color: #217648; text-transform: uppercase; margin-bottom: 6px; }
        .dashboard-topbar h1 { font-family: 'Manrope', sans-serif; font-size: 28px; font-weight: 800; letter-spacing: -0.04em; color: #173f2e; margin-bottom: 6px; }
        .page-description { font-size: 14px; color: #64756c; }
        .topbar-actions { display: flex; gap: 10px; flex-wrap: wrap; }

        .primary-button, .lime-button, .secondary-button {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            padding: 11px 18px; border-radius: 11px; font-family: inherit; font-size: 13px;
            font-weight: 700; cursor: pointer; border: none; transition: all 0.18s ease;
        }
        .primary-button { background: #173f2e; color: #ffffff; }
        .primary-button:hover { background: #21573f; }
        .lime-button { background: #d5ec76; color: #173f2e; }
        .secondary-button { background: #ffffff; color: #173f2e; border: 1px solid #d5e0d9; }

        /* SELLER INCOME BANNER (KHUSUS PETANI) */
        .seller-income-panel {
            background: linear-gradient(135deg, #173f2e 0%, #24563d 100%);
            color: #ffffff;
            border-radius: 20px;
            padding: 24px 28px;
            margin-bottom: 24px;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
        }
        .income-item small { display: block; font-size: 11px; color: #c7d8cc; font-weight: 700; margin-bottom: 6px; }
        .income-item strong { font-family: 'Manrope', sans-serif; font-size: 22px; font-weight: 800; color: #ffffff; }
        .income-item strong.lime { color: #d5ec76; }

        /* FILTER BAR */
        .filter-card {
            background: #ffffff; border: 1px solid #e2eae5; border-radius: 18px;
            padding: 18px 20px; margin-bottom: 24px;
            display: grid; grid-template-columns: 1.6fr 1fr 1fr auto; gap: 12px; align-items: center;
        }
        .filter-card input, .filter-card select {
            width: 100%; height: 42px; padding: 0 14px; border: 1.5px solid #dce6df;
            border-radius: 11px; font-family: inherit; font-size: 13px; color: #19251f; background: #fbfdfb; outline: none;
        }

        /* LOT CARDS GRID */
        .catalog-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .lot-card {
            background: #ffffff;
            border: 1px solid #e2eae5;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 28px rgba(23, 63, 46, 0.04);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: transform 0.2s ease, border-color 0.2s ease;
        }
        .lot-card:hover { transform: translateY(-3px); border-color: #217648; }

        .lot-media {
            height: 175px;
            background: linear-gradient(135deg, #d7dfc7, #859c72);
            position: relative;
            padding: 14px;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
        }
        .lot-media img {
            position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover;
        }
        .badge-code, .badge-qa {
            position: relative; z-index: 2;
            padding: 5px 10px; border-radius: 99px; font-size: 10px; font-weight: 800;
        }
        .badge-code { background: rgba(23, 63, 46, 0.9); color: #d5ec76; }
        .badge-qa { background: rgba(255, 255, 255, 0.94); color: #165937; display: inline-flex; align-items: center; gap: 4px; }

        .lot-body { padding: 20px 22px; }
        .lot-origin { font-size: 11px; font-weight: 800; color: #217648; text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 4px; }
        .lot-body h2 { font-family: 'Manrope', sans-serif; font-size: 19px; font-weight: 800; color: #173f2e; margin-bottom: 4px; }
        .lot-farmer { font-size: 12px; color: #6c7c73; margin-bottom: 14px; }

        .spec-row {
            display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px;
            background: #f7faf8; border: 1px solid #e6eee9; border-radius: 12px; padding: 10px 12px;
            margin-bottom: 14px;
        }
        .spec-row div small { display: block; font-size: 10px; color: #77877e; }
        .spec-row div strong { font-size: 12px; color: #173f2e; }

        .lot-foot {
            padding: 16px 22px;
            border-top: 1px solid #edf2ee;
            background: #fbfdfb;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .price-tag small { display: block; font-size: 10px; color: #77877e; }
        .price-tag strong { font-family: 'Manrope', sans-serif; font-size: 18px; font-weight: 800; color: #173f2e; }

        .empty-state {
            background: #ffffff; border: 1px solid #e2eae5; border-radius: 20px;
            padding: 40px 28px; text-align: center;
        }

        @media (max-width: 1100px) {
            .catalog-grid { grid-template-columns: repeat(2, 1fr); }
            .seller-income-panel { grid-template-columns: repeat(2, 1fr); }
            .filter-card { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 768px) {
            .main-content { margin-left: 0; padding: 82px 18px 48px; }
            .catalog-grid, .seller-income-panel, .filter-card { grid-template-columns: 1fr; }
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
            <p class="eyebrow">B2B VERIFIED COFFEE MARKETPLACE</p>
            <h1><?= $isFarmer ? "Marketplace & Seller Income" : "Katalog Green Bean Terverifikasi" ?></h1>
            <p class="page-description">
                Seluruh lot kopi di etalase ini telah lolos pemeriksaan mutu dan memiliki Digital Quality Passport resmi dari Harvora.
            </p>
        </div>

        <div class="topbar-actions">
            <?php if ($isFarmer): ?>
                <a href="create-lot.php" class="lime-button">
                    <i data-lucide="plus"></i>
                    Ajukan Lot Baru
                </a>
            <?php elseif (!$isLoggedIn): ?>
                <a href="index.php" class="secondary-button">Beranda</a>
                <a href="auth/page.php?portal=Buyer" class="primary-button">Masuk / Daftar Pembeli</a>
            <?php else: ?>
                <a href="transaction.php" class="secondary-button">
                    <i data-lucide="file-text"></i>
                    Pesanan &amp; RFQ Saya
                </a>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($isFarmer): ?>
        <section class="seller-income-panel">
            <div class="income-item">
                <small>Pendapatan Terealisasi (Selesai)</small>
                <strong class="lime">Rp <?= number_format($sellerRealizedIncome, 0, ",", ".") ?></strong>
            </div>
            <div class="income-item">
                <small>Valuasi Stok Tayang (Terverifikasi)</small>
                <strong>Rp <?= number_format($sellerPotentialIncome, 0, ",", ".") ?></strong>
            </div>
            <div class="income-item">
                <small>Lot Aktif di Marketplace</small>
                <strong><?= $sellerVerifiedCount ?> Lot</strong>
            </div>
            <div class="income-item">
                <small>Menunggu ACC Tim Harvora</small>
                <strong><?= $sellerPendingCount ?> Lot</strong>
            </div>
        </section>
    <?php endif; ?>

    <!-- FILTER PENCARIAN -->
    <form method="GET" action="marketplace.php" class="filter-card">
        <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>" placeholder="Cari varietas (mis. Arabika Gayo), daerah asal, atau kode lot...">

        <select name="process">
            <option value="">Semua Metode Proses</option>
            <?php foreach (["Full Washed", "Semi Washed", "Natural", "Honey", "Anaerobic Natural"] as $pOpt): ?>
                <option value="<?= $pOpt ?>" <?= $processFilter === $pOpt ? "selected" : "" ?>><?= $pOpt ?></option>
            <?php endforeach; ?>
        </select>

        <select name="grade">
            <option value="">Semua Grade Mutu</option>
            <?php foreach (["Grade 1 (Specialty)", "Grade 2 (Commercial Premium)", "Micro-Lot Experimental"] as $gOpt): ?>
                <option value="<?= $gOpt ?>" <?= $gradeFilter === $gOpt ? "selected" : "" ?>><?= $gOpt ?></option>
            <?php endforeach; ?>
        </select>

        <div style="display:flex; gap:8px;">
            <button type="submit" class="primary-button" style="height:42px;">Filter</button>
            <?php if ($keyword !== "" || $processFilter !== "" || $gradeFilter !== ""): ?>
                <a href="marketplace.php" class="secondary-button" style="height:42px;">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <!-- KATALOG LOT TERVERIFIKASI -->
    <?php if (empty($verifiedLots)): ?>
        <div class="empty-state">
            <h2 style="font-family:'Manrope',sans-serif; font-size:20px; color:#173f2e; margin-bottom:8px;">
                Belum Ada Lot Terverifikasi yang Sesuai
            </h2>
            <p style="font-size:13px; color:#6c7c73; max-width:480px; margin:0 auto 18px;">
                Pastikan lot yang diajukan petani sudah disetujui (ACC) melalui Panel Verifikasi Tim Harvora agar tampil di katalog Marketplace.
            </p>
            <a href="admin-verify.php" class="lime-button">Buka Panel Verifikasi Tim Harvora</a>
        </div>
    <?php else: ?>
        <section class="catalog-grid">
            <?php foreach ($verifiedLots as $lot): ?>
                <article class="lot-card">
                    <div>
                        <div class="lot-media">
                            <?php if (!empty($lot["photo_path"]) && file_exists(__DIR__ . "/" . $lot["photo_path"])): ?>
                                <img src="<?= htmlspecialchars($lot["photo_path"]) ?>" alt="<?= htmlspecialchars($lot["variety"]) ?>">
                            <?php endif; ?>
                            <span class="badge-code"><?= htmlspecialchars($lot["lot_code"]) ?></span>
                            <span class="badge-qa">
                                <i data-lucide="shield-check" style="width:12px;height:12px;"></i>
                                QA Verified
                            </span>
                        </div>

                        <div class="lot-body">
                            <div class="lot-origin"><?= htmlspecialchars($lot["origin"]) ?></div>
                            <h2><?= htmlspecialchars($lot["variety"]) ?></h2>
                            <p class="lot-farmer">
                                Oleh <strong><?= htmlspecialchars($lot["farmer_name"] ?? "Petani Mitra") ?></strong> · <?= htmlspecialchars($lot["grade"] ?: "Specialty") ?>
                            </p>

                            <div class="spec-row">
                                <div>
                                    <small>Proses</small>
                                    <strong><?= htmlspecialchars($lot["process"]) ?></strong>
                                </div>
                                <div>
                                    <small>Kadar Air</small>
                                    <strong><?= number_format((float)$lot["moisture_pct"], 1, ",", ".") ?>%</strong>
                                </div>
                                <div>
                                    <small>Stok Tersedia</small>
                                    <strong><?= number_format((float)$lot["weight_kg"], 0, ",", ".") ?> kg</strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="lot-foot">
                        <div class="price-tag">
                            <small>Harga B2B</small>
                            <strong>Rp <?= number_format((float)$lot["price_per_kg"], 0, ",", ".") ?><span style="font-size:12px;font-weight:600;color:#6c7c73;">/kg</span></strong>
                        </div>

                        <a href="detail-lot.php?code=<?= urlencode($lot["lot_code"]) ?>" class="primary-button" style="padding:10px 15px; font-size:12px;">
                            <?= $isFarmer ? "Lihat Paspor" : "Paspor & RFQ ↗" ?>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
    if (window.lucide) lucide.createIcons();
});
</script>

</body>
</html>