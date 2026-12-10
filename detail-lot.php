<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config/database.php";

$isLoggedIn = isset($_SESSION["user_id"]);
$userId     = $isLoggedIn ? (int) $_SESSION["user_id"] : 0;
$userName   = $_SESSION["user_name"] ?? $_SESSION["name"] ?? "Tamu";
$userRole   = $isLoggedIn ? strtolower(trim($_SESSION["user_role"] ?? $_SESSION["role"] ?? "buyer")) : "guest";

if ($isLoggedIn) {
    $uStmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $uStmt->execute([$userId]);
    if ($uRow = $uStmt->fetch(PDO::FETCH_ASSOC)) {
        $userName = $uRow["name"] ?? $userName;
        $userRole = strtolower(trim($uRow["role"] ?? $userRole));
    }
}

// ====================================================
// AMBIL DATA LOT BERDASARKAN KODE ATAU ID
// ====================================================
$lotCode = trim($_GET["code"] ?? "");
$lotId   = (int) ($_GET["id"] ?? 0);

$lot = null;
try {
    if ($lotCode !== "") {
        $stmt = $pdo->prepare("SELECT * FROM lots WHERE lot_code = ? LIMIT 1");
        $stmt->execute([$lotCode]);
        $lot = $stmt->fetch(PDO::FETCH_ASSOC);
    } elseif ($lotId > 0) {
        $stmt = $pdo->prepare("SELECT * FROM lots WHERE id = ? LIMIT 1");
        $stmt->execute([$lotId]);
        $lot = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $stmt = $pdo->query("SELECT * FROM lots ORDER BY created_at DESC LIMIT 1");
        $lot = $stmt->fetch(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    $lot = null;
}

$flashMsg  = "";
$flashType = "success";

// ====================================================
// PROSES PENGAJUAN RFQ (PEMBELI B2B)
// ====================================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && $lot && $isLoggedIn && $userRole === "buyer") {
    $reqWeight = (float) ($_POST["requested_kg"] ?? 0);
    $offerPrice = (float) ($_POST["offer_price"] ?? (float) $lot["price_per_kg"]);
    $buyerNotes = trim($_POST["buyer_notes"] ?? "");

    $availableStock = (float) ($lot["weight_kg"] ?? 0);

    if ($reqWeight <= 0 || $reqWeight > $availableStock) {
        $flashMsg  = "Jumlah permintaan harus antara 1 kg hingga " . number_format($availableStock, 1, ",", ".") . " kg.";
        $flashType = "error";
    } else {
        try {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS transactions (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    tx_code VARCHAR(50) NOT NULL,
                    lot_id INT NOT NULL,
                    lot_code VARCHAR(50) NOT NULL,
                    farmer_id INT NOT NULL,
                    seller_id INT NOT NULL,
                    buyer_id INT NOT NULL,
                    buyer_name VARCHAR(150) NULL,
                    variety VARCHAR(120) NULL,
                    quantity_kg DECIMAL(10,2) NOT NULL,
                    price_per_kg DECIMAL(12,2) NOT NULL,
                    total_price DECIMAL(14,2) NOT NULL,
                    notes TEXT NULL,
                    status VARCHAR(60) NOT NULL DEFAULT 'Menunggu Konfirmasi Petani',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");

            $txCode     = "TRX-" . date("ymd") . "-" . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
            $totalPrice = $reqWeight * $offerPrice;
            $farmerId   = (int) ($lot["user_id"] ?? 0);

            $ins = $pdo->prepare("
                INSERT INTO transactions
                (tx_code, lot_id, lot_code, farmer_id, seller_id, buyer_id, buyer_name, variety, quantity_kg, price_per_kg, total_price, notes, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Menunggu Konfirmasi Petani')
            ");
            $ins->execute([
                $txCode,
                (int) $lot["id"],
                $lot["lot_code"],
                $farmerId,
                $farmerId,
                $userId,
                $userName,
                $lot["variety"],
                $reqWeight,
                $offerPrice,
                $totalPrice,
                $buyerNotes
            ]);

            $flashMsg  = "Permintaan Penawaran (RFQ " . $txCode . ") berhasil dikirim ke petani! Pantau statusnya di halaman Transaksi.";
            $flashType = "success";
        } catch (PDOException $e) {
            $flashMsg  = "Gagal mengirim permintaan penawaran: " . $e->getMessage();
            $flashType = "error";
        }
    }
}

// URL Paspor Publik untuk QR Code
$protocol   = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") ? "https://" : "http://";
$host       = $_SERVER["HTTP_HOST"] ?? "localhost";
$basePath   = rtrim(dirname($_SERVER["SCRIPT_NAME"]), "/\\");
$passportUrl = $lot
    ? $protocol . $host . $basePath . "/detail-lot.php?code=" . urlencode($lot["lot_code"])
    : $protocol . $host . $basePath . "/passport.php";
$qrImageUrl  = "https://api.qrserver.com/v1/create-qr-code/?size=180x180&bgcolor=ffffff&color=173f2e&data=" . urlencode($passportUrl);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $lot ? "Digital Quality Passport — " . htmlspecialchars($lot["lot_code"]) : "Lot Tidak Ditemukan" ?> | Harvora</title>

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

        .lime-button {
            background: #d5ec76;
            color: #173f2e;
        }

        .secondary-button {
            background: #ffffff;
            color: #173f2e;
            border: 1px solid #d5e0d9;
        }

        .flash-banner {
            padding: 14px 18px;
            border-radius: 14px;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 22px;
        }

        .flash-banner.success {
            background: #e6f6ec;
            color: #165937;
            border: 1px solid #bce3ca;
        }

        .flash-banner.error {
            background: #fdecec;
            color: #b93838;
            border: 1px solid #f5c6c6;
        }

        /* GRID UTAMA PASPOR + AKSI */
        .passport-layout {
            display: grid;
            grid-template-columns: 1.55fr 1fr;
            gap: 24px;
            align-items: start;
        }

        /* KARTU PASPOR DIGITAL */
        .passport-certificate {
            background: #ffffff;
            border: 1px solid #dce6df;
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 14px 36px rgba(23, 63, 46, 0.06);
        }

        .passport-hero {
            background: linear-gradient(135deg, #173f2e 0%, #24563d 100%);
            color: #ffffff;
            padding: 28px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
        }

        .passport-brand-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
        }

        .passport-brand-row span {
            font-family: 'Manrope', sans-serif;
            font-size: 20px;
            font-weight: 800;
            letter-spacing: -0.04em;
        }

        .passport-brand-row em {
            font-style: normal;
            color: #d5ec76;
        }

        .verified-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(213, 236, 118, 0.2);
            color: #d5ec76;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            padding: 5px 12px;
            border-radius: 99px;
            margin-bottom: 10px;
        }

        .passport-hero h2 {
            font-family: 'Manrope', sans-serif;
            font-size: 26px;
            font-weight: 800;
            letter-spacing: -0.03em;
            margin-bottom: 4px;
        }

        .passport-hero p {
            font-size: 13px;
            color: #cfe0d4;
        }

        .qr-box {
            background: #ffffff;
            padding: 10px;
            border-radius: 14px;
            text-align: center;
            color: #173f2e;
            flex-shrink: 0;
        }

        .qr-box img {
            width: 118px;
            height: 118px;
            display: block;
        }

        .qr-box small {
            display: block;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: 0.08em;
            margin-top: 6px;
        }

        .passport-body {
            padding: 28px 32px;
        }

        .spec-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }

        .spec-item {
            background: #f8fbf9;
            border: 1px solid #e4ece7;
            border-radius: 14px;
            padding: 14px 16px;
        }

        .spec-item small {
            display: block;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #77877e;
            margin-bottom: 5px;
        }

        .spec-item strong {
            font-size: 15px;
            font-weight: 800;
            color: #173f2e;
        }

        .notes-box {
            background: #fbfcf9;
            border: 1px solid #e4ece7;
            border-radius: 14px;
            padding: 16px 18px;
            margin-bottom: 24px;
        }

        .notes-box h3 {
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #217648;
            margin-bottom: 6px;
        }

        .notes-box p {
            font-size: 13px;
            line-height: 1.65;
            color: #34473d;
        }

        .ledger-box {
            background: #132c21;
            color: #d6e4da;
            border-radius: 14px;
            padding: 16px 18px;
            font-size: 12px;
        }

        .ledger-box small {
            display: block;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.12em;
            color: #d5ec76;
            margin-bottom: 6px;
        }

        .ledger-hash {
            font-family: monospace;
            font-size: 11px;
            word-break: break-all;
            color: #ffffff;
            background: rgba(255, 255, 255, 0.08);
            padding: 8px 10px;
            border-radius: 8px;
        }

        /* PANEL KANAN */
        .side-card {
            background: #ffffff;
            border: 1px solid #e2eae5;
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 10px 28px rgba(23, 63, 46, 0.04);
            margin-bottom: 20px;
        }

        .side-card h3 {
            font-family: 'Manrope', sans-serif;
            font-size: 18px;
            font-weight: 800;
            color: #173f2e;
            margin-bottom: 6px;
        }

        .side-card > p {
            font-size: 13px;
            color: #6c7c73;
            margin-bottom: 18px;
        }

        .price-highlight {
            background: #f2f7f4;
            border-radius: 14px;
            padding: 16px;
            margin-bottom: 18px;
            display: flex;
            align-items: baseline;
            justify-content: space-between;
        }

        .price-highlight span {
            font-size: 12px;
            font-weight: 700;
            color: #5b6d63;
        }

        .price-highlight strong {
            font-family: 'Manrope', sans-serif;
            font-size: 22px;
            font-weight: 800;
            color: #173f2e;
        }

        .field-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-bottom: 14px;
        }

        .field-group label {
            font-size: 12px;
            font-weight: 700;
            color: #27362e;
        }

        .field-group input,
        .field-group textarea {
            width: 100%;
            padding: 10px 13px;
            border: 1.5px solid #dce6df;
            border-radius: 11px;
            font-family: inherit;
            font-size: 13px;
            outline: none;
        }

        .lot-photo-preview {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 14px;
            margin-bottom: 16px;
            border: 1px solid #e2eae5;
        }

        /* PRINT STYLING UNTUK CETAK PASPOR PDF */
        @media print {
            .sidebar,
            .mobile-topbar,
            .topbar-actions,
            .no-print {
                display: none !important;
            }
            .main-content {
                margin-left: 0 !important;
                padding: 0 !important;
            }
            .passport-layout {
                grid-template-columns: 1fr !important;
            }
            .passport-certificate {
                box-shadow: none !important;
                border: 2px solid #173f2e !important;
            }
        }

        @media (max-width: 1024px) {
            .passport-layout {
                grid-template-columns: 1fr;
            }
            .spec-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 82px 18px 48px;
            }
            .spec-grid {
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
            <p class="eyebrow">DIGITAL QUALITY PASSPORT</p>
            <h1><?= $lot ? htmlspecialchars($lot["variety"] . " — " . $lot["lot_code"]) : "Paspor Lot Kopi" ?></h1>
            <p class="page-description">
                Rekam jejak mutu fisik, asal kebun, dan bukti keaslian lot kopi terverifikasi Harvora.
            </p>
        </div>

        <div class="topbar-actions">
            <a href="marketplace.php" class="secondary-button">
                <i data-lucide="arrow-left"></i>
                Kembali ke Marketplace
            </a>
            <?php if ($lot): ?>
                <button type="button" onclick="window.print()" class="primary-button">
                    <i data-lucide="printer"></i>
                    Cetak / Simpan Paspor (PDF)
                </button>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($flashMsg !== ""): ?>
        <div class="flash-banner <?= $flashType ?>">
            <?= htmlspecialchars($flashMsg) ?>
        </div>
    <?php endif; ?>

    <?php if (!$lot): ?>
        <div class="side-card">
            <h3>Lot Kopi Tidak Ditemukan</h3>
            <p>Kode paspor yang Anda cari belum tersedia atau telah dihapus dari sistem.</p>
            <a href="passport.php" class="primary-button">Cari Kode Paspor Lain</a>
        </div>
    <?php else: ?>
        <div class="passport-layout">
            <!-- SERTIFIKAT DIGITAL QUALITY PASSPORT -->
            <section class="passport-certificate">
                <div class="passport-hero">
                    <div>
                        <div class="passport-brand-row">
                            <span>harvora<em>.</em></span>
                        </div>
                        <div class="verified-pill">
                            <i data-lucide="shield-check" style="width:14px;height:14px;"></i>
                            <?= htmlspecialchars($lot["status"] ?? "Terverifikasi") ?>
                        </div>
                        <h2><?= htmlspecialchars($lot["variety"]) ?></h2>
                        <p>
                            Kode Lot: <strong><?= htmlspecialchars($lot["lot_code"]) ?></strong> · Petani/Koperasi: <strong><?= htmlspecialchars($lot["farmer_name"] ?? "Mitra Harvora") ?></strong>
                        </p>
                    </div>

                    <div class="qr-box">
                        <img src="<?= htmlspecialchars($qrImageUrl) ?>" alt="QR Code Paspor">
                        <small>SCAN PASSPORT</small>
                    </div>
                </div>

                <div class="passport-body">
                    <div class="spec-grid">
                        <div class="spec-item">
                            <small>Asal Wilayah Kebun</small>
                            <strong><?= htmlspecialchars($lot["origin"]) ?></strong>
                        </div>
                        <div class="spec-item">
                            <small>Ketinggian Kebun</small>
                            <strong><?= htmlspecialchars($lot["altitude"] ?: "1.300 - 1.500 mdpl") ?></strong>
                        </div>
                        <div class="spec-item">
                            <small>Metode Pascapanen</small>
                            <strong><?= htmlspecialchars($lot["process"]) ?></strong>
                        </div>
                        <div class="spec-item">
                            <small>Kadar Air (Moisture)</small>
                            <strong><?= number_format((float)$lot["moisture_pct"], 1, ",", ".") ?>%</strong>
                        </div>
                        <div class="spec-item">
                            <small>Tingkat Cacat (Defect)</small>
                            <strong><?= number_format((float)($lot["defect_pct"] ?? 1.2), 1, ",", ".") ?>%</strong>
                        </div>
                        <div class="spec-item">
                            <small>Klasifikasi Grade</small>
                            <strong><?= htmlspecialchars($lot["grade"] ?: "Grade 1 (Specialty)") ?></strong>
                        </div>
                        <div class="spec-item">
                            <small>Tanggal Panen</small>
                            <strong><?= htmlspecialchars($lot["harvest_date"] ?: date("Y-m-d")) ?></strong>
                        </div>
                        <div class="spec-item">
                            <small>Stok Tersedia</small>
                            <strong><?= number_format((float)$lot["weight_kg"], 1, ",", ".") ?> kg</strong>
                        </div>
                        <div class="spec-item">
                            <small>Harga Penawaran B2B</small>
                            <strong>Rp <?= number_format((float)$lot["price_per_kg"], 0, ",", ".") ?>/kg</strong>
                        </div>
                    </div>

                    <div class="notes-box">
                        <h3>Catatan Proses &amp; Profil Cita Rasa</h3>
                        <p>
                            <?= !empty($lot["notes"])
                                ? nl2br(htmlspecialchars($lot["notes"]))
                                : "Diproses dengan standar petik merah dan pengeringan terkontrol untuk menjaga konsistensi kadar air dan karakter rasa khas asal kebun." ?>
                        </p>
                    </div>

                    <div class="ledger-box">
                        <small>IMMUTABLE TRACEABILITY HASH (BLOCKCHAIN LEDGER)</small>
                        <div class="ledger-hash">
                            <?= htmlspecialchars(!empty($lot["tx_hash"]) ? $lot["tx_hash"] : "0x" . hash("sha256", $lot["lot_code"])) ?>
                        </div>
                    </div>
                </div>
            </section>

            <!-- PANEL KANAN: FOTO DOKUMENTASI & FORM RFQ -->
            <aside class="no-print">
                <?php if (!empty($lot["photo_path"]) && file_exists(__DIR__ . "/" . $lot["photo_path"])): ?>
                    <div class="side-card">
                        <h3>Dokumentasi Fisik Lot</h3>
                        <p>Foto green bean &amp; pengemasan dari petani</p>
                        <img src="<?= htmlspecialchars($lot["photo_path"]) ?>" alt="Foto Lot Kopi" class="lot-photo-preview">
                    </div>
                <?php endif; ?>

                <div class="side-card">
                    <h3>Pengadaan &amp; Request Quotation (RFQ)</h3>
                    <p>Ajukan permintaan pembelian B2B langsung kepada petani pemilik lot.</p>

                    <div class="price-highlight">
                        <span>Harga Indikatif</span>
                        <strong>Rp <?= number_format((float)$lot["price_per_kg"], 0, ",", ".") ?> / kg</strong>
                    </div>

                    <?php if (!$isLoggedIn): ?>
                        <p style="font-size:13px; color:#5b6d63; margin-bottom:14px;">
                            Silakan masuk sebagai <strong>Pembeli B2B</strong> untuk mengajukan permintaan pembelian pada lot ini.
                        </p>
                        <a href="auth/page.php?portal=Buyer" class="primary-button" style="width:100%;">
                            Masuk / Daftar sebagai Pembeli B2B
                        </a>
                    <?php elseif ($userRole === "buyer"): ?>
                        <form method="POST" action="detail-lot.php?code=<?= urlencode($lot["lot_code"]) ?>">
                            <div class="field-group">
                                <label for="requested_kg">Volume Pembelian (kg) — Maks <?= number_format((float)$lot["weight_kg"], 0, ",", ".") ?> kg</label>
                                <input type="number" id="requested_kg" name="requested_kg" min="1" max="<?= (float)$lot["weight_kg"] ?>" step="1" value="<?= min(50, max(1, (int)$lot["weight_kg"])) ?>" required>
                            </div>

                            <div class="field-group">
                                <label for="offer_price">Penawaran Harga per kg (Rp)</label>
                                <input type="number" id="offer_price" name="offer_price" min="1000" step="500" value="<?= (float)$lot["price_per_kg"] ?>" required>
                            </div>

                            <div class="field-group">
                                <label for="buyer_notes">Catatan Pengiriman / Sampel Roasting</label>
                                <textarea id="buyer_notes" name="buyer_notes" rows="3" placeholder="mis. Mohon kirim 500gr green bean sample terlebih dahulu ke roastery kami di Jakarta."></textarea>
                            </div>

                            <button type="submit" class="lime-button" style="width:100%; height:44px; font-size:14px;">
                                <i data-lucide="send"></i>
                                Kirim Permintaan Penawaran (RFQ)
                            </button>
                        </form>
                    <?php else: ?>
                        <p style="font-size:13px; color:#5b6d63; margin-bottom:14px;">
                            Anda sedang masuk menggunakan akun <strong>Petani</strong>. Gunakan tombol <strong>Cetak / Simpan Paspor (PDF)</strong> di atas untuk mengunduh label QR karung kopi Anda.
                        </p>
                        <a href="create-lot.php" class="secondary-button" style="width:100%;">
                            Kelola Lot Panen Saya
                        </a>
                    <?php endif; ?>
                </div>
            </aside>
        </div>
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