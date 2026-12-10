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

$uStmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$uStmt->execute([$userId]);
if ($uRow = $uStmt->fetch(PDO::FETCH_ASSOC)) {
    $userName = $uRow["name"] ?? $userName;
    $userRole = strtolower(trim($uRow["role"] ?? $userRole));
}

$isFarmer = ($userRole === "farmer");

// Pastikan tabel transactions tersedia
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
} catch (PDOException $e) {
    // Abaikan jika DDL dibatasi
}

$orderSteps = [
    1 => "RFQ Diajukan Pembeli",
    2 => "Disetujui Petani & Kontrak B2B",
    3 => "Pengiriman Sampel Roasting",
    4 => "Pembayaran DP / Escrow Terverifikasi",
    5 => "Sortasi & Pengemasan Karung GrainPro",
    6 => "Dalam Pengiriman Logistik",
    7 => "Diterima & QC di Gudang Pembeli",
    8 => "Transaksi Selesai & Dana Cair"
];

function getStepNumber(string $status): int {
    $s = strtolower($status);
    if (str_contains($s, "selesai") || str_contains($s, "cair")) return 8;
    if (str_contains($s, "diterima") || str_contains($s, "qc")) return 7;
    if (str_contains($s, "logistik") || str_contains($s, "dikirim")) return 6;
    if (str_contains($s, "sortasi") || str_contains($s, "kemas")) return 5;
    if (str_contains($s, "pembayaran") || str_contains($s, "escrow") || str_contains($s, "dp")) return 4;
    if (str_contains($s, "sampel")) return 3;
    if (str_contains($s, "disetujui") || str_contains($s, "kontrak")) return 2;
    if (str_contains($s, "ditolak") || str_contains($s, "batal")) return 0;
    return 1;
}

$flashMsg  = "";
$flashType = "success";

// ====================================================
// PROSES UPDATE STATUS TRANSAKSI
// ====================================================
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $txId   = (int) ($_POST["tx_id"] ?? 0);
    $action = trim($_POST["action"] ?? "");

    if ($txId > 0) {
        $qTx = $pdo->prepare("SELECT * FROM transactions WHERE id = ? LIMIT 1");
        $qTx->execute([$txId]);
        $txRow = $qTx->fetch(PDO::FETCH_ASSOC);

        if ($txRow) {
            if ($action === "approve_rfq" && $isFarmer) {
                $pdo->prepare("UPDATE transactions SET status = ? WHERE id = ?")
                    ->execute([$orderSteps[2], $txId]);
                $flashMsg = "Penawaran RFQ " . $txRow["tx_code"] . " berhasil disetujui!";
            } elseif ($action === "reject_rfq" && $isFarmer) {
                $pdo->prepare("UPDATE transactions SET status = 'Ditolak Petani' WHERE id = ?")
                    ->execute([$txId]);
                $flashMsg  = "Penawaran RFQ " . $txRow["tx_code"] . " telah ditolak.";
                $flashType = "error";
            } elseif ($action === "advance_step") {
                $nextStep = (int) ($_POST["next_step"] ?? 2);
                if (isset($orderSteps[$nextStep])) {
                    $newStatus = $orderSteps[$nextStep];
                    $pdo->prepare("UPDATE transactions SET status = ? WHERE id = ?")
                        ->execute([$newStatus, $txId]);

                    // Kurangi stok di tabel lots saat transaksi selesai (step 8)
                    if ($nextStep === 8 && getStepNumber($txRow["status"]) < 8) {
                        $qty = (float) ($txRow["quantity_kg"] ?? 0);
                        $lotId = (int) ($txRow["lot_id"] ?? 0);
                        if ($qty > 0 && $lotId > 0) {
                            $pdo->prepare("UPDATE lots SET weight_kg = GREATEST(0, weight_kg - ?) WHERE id = ?")
                                ->execute([$qty, $lotId]);
                        }
                    }

                    $flashMsg = "Status pesanan " . $txRow["tx_code"] . " diperbarui ke: " . $newStatus;
                }
            }
        }
    }
}

// ====================================================
// AMBIL DAFTAR TRANSAKSI SESUAI PERAN
// ====================================================
$transactions = [];
try {
    if ($isFarmer) {
        $stmt = $pdo->prepare("SELECT * FROM transactions WHERE farmer_id = ? OR seller_id = ? ORDER BY created_at DESC");
        $stmt->execute([$userId, $userId]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM transactions WHERE buyer_id = ? ORDER BY created_at DESC");
        $stmt->execute([$userId]);
    }
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $transactions = [];
}

$totalVolumeKg = 0.0;
$totalNominal  = 0.0;
$completedCnt  = 0;

foreach ($transactions as $t) {
    if (getStepNumber($t["status"]) > 0) {
        $totalVolumeKg += (float) ($t["quantity_kg"] ?? 0);
        $totalNominal  += (float) ($t["total_price"] ?? 0);
    }
    if (getStepNumber($t["status"]) === 8) {
        $completedCnt++;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RFQ &amp; Tracking Transaksi | Harvora</title>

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

        .primary-button,
        .lime-button,
        .secondary-button,
        .danger-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 16px;
            border-radius: 10px;
            font-family: inherit;
            font-size: 12px;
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

        .danger-button {
            background: #fdecec;
            color: #b93838;
            border: 1px solid #f5c6c6;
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

        /* KPI SUMMARY */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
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

        .kpi-card small {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #6b7c73;
            margin-bottom: 8px;
        }

        .kpi-card strong {
            font-family: 'Manrope', sans-serif;
            font-size: 24px;
            font-weight: 800;
            color: #173f2e;
        }

        /* ORDER TRACKING CARD */
        .tx-card {
            background: #ffffff;
            border: 1px solid #e2eae5;
            border-radius: 20px;
            padding: 24px 26px;
            box-shadow: 0 10px 28px rgba(23, 63, 46, 0.04);
            margin-bottom: 20px;
        }

        .tx-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            padding-bottom: 16px;
            border-bottom: 1px solid #edf2ee;
            margin-bottom: 18px;
            flex-wrap: wrap;
        }

        .tx-code-pill {
            display: inline-block;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.08em;
            background: #edf5ef;
            color: #173f2e;
            padding: 4px 10px;
            border-radius: 99px;
            margin-bottom: 6px;
        }

        .tx-header h2 {
            font-family: 'Manrope', sans-serif;
            font-size: 18px;
            font-weight: 800;
            color: #173f2e;
        }

        .tx-header p {
            font-size: 12px;
            color: #6c7c73;
            margin-top: 3px;
        }

        .status-badge {
            padding: 6px 13px;
            border-radius: 99px;
            font-size: 12px;
            font-weight: 800;
            background: #e6f6ec;
            color: #165937;
        }

        .status-badge.rejected {
            background: #fdecec;
            color: #b93838;
        }

        /* 8-STEP PROGRESS BAR */
        .stepper-grid {
            display: grid;
            grid-template-columns: repeat(8, 1fr);
            gap: 8px;
            margin-bottom: 20px;
        }

        .step-node {
            background: #f6f9f7;
            border: 1px solid #e2eae5;
            border-radius: 12px;
            padding: 10px 8px;
            text-align: center;
        }

        .step-node.done {
            background: #173f2e;
            border-color: #173f2e;
            color: #ffffff;
        }

        .step-node.current {
            background: #d5ec76;
            border-color: #b9d54c;
            color: #173f2e;
        }

        .step-node b {
            display: block;
            font-size: 11px;
            margin-bottom: 4px;
        }

        .step-node span {
            display: block;
            font-size: 10px;
            line-height: 1.3;
            font-weight: 700;
        }

        .tx-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }

        .tx-note {
            font-size: 12px;
            color: #5b6d63;
            background: #f8fbf9;
            padding: 9px 13px;
            border-radius: 10px;
            border: 1px solid #e6eee9;
        }

        .tx-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        @media (max-width: 1100px) {
            .stepper-grid {
                grid-template-columns: repeat(4, 1fr);
            }
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 82px 18px 48px;
            }
            .kpi-grid {
                grid-template-columns: 1fr;
            }
            .stepper-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>

<?php require_once __DIR__ . "/partials/sidebar.php"; ?>

<main class="main-content">

    <header class="dashboard-topbar">
        <div>
            <p class="eyebrow">B2B ORDER &amp; ESCROW TRACKING</p>
            <h1>RFQ &amp; Tracking Transaksi</h1>
            <p class="page-description">
                <?= $isFarmer
                    ? "Kelola penawaran pembelian masuk, konfirmasi kontrak B2B, dan perbarui progres pengiriman kopi."
                    : "Pantau status negosiasi RFQ, verifikasi sampel, hingga penerimaan barang di gudang Anda." ?>
            </p>
        </div>

        <a href="marketplace.php" class="primary-button">
            <i data-lucide="store"></i>
            <?= $isFarmer ? "Lihat Etalase Saya" : "Cari Lot di Marketplace" ?>
        </a>
    </header>

    <?php if ($flashMsg !== ""): ?>
        <div class="flash-banner <?= $flashType ?>">
            <?= htmlspecialchars($flashMsg) ?>
        </div>
    <?php endif; ?>

    <!-- KPI RINGKASAN TRANSAKSI -->
    <section class="kpi-grid">
        <div class="kpi-card">
            <small>Total Permintaan &amp; Order</small>
            <strong><?= count($transactions) ?> Transaksi</strong>
        </div>
        <div class="kpi-card">
            <small>Akumulasi Volume Kopi</small>
            <strong><?= number_format($totalVolumeKg, 1, ",", ".") ?> kg</strong>
        </div>
        <div class="kpi-card">
            <small><?= $isFarmer ? "Potensi & Realisasi Pendapatan" : "Total Nilai Pengadaan B2B" ?></small>
            <strong>Rp <?= number_format($totalNominal, 0, ",", ".") ?></strong>
        </div>
    </section>

    <?php if (empty($transactions)): ?>
        <div class="tx-card">
            <h2 style="font-family:'Manrope',sans-serif; font-size:18px; color:#173f2e; margin-bottom:6px;">
                Belum Ada Transaksi Tercatat
            </h2>
            <p style="font-size:13px; color:#6c7c73; margin-bottom:16px;">
                <?= $isFarmer
                    ? "Saat pembeli B2B mengajukan Request Quotation (RFQ) pada lot Anda, detail penawaran akan muncul di sini."
                    : "Buka halaman Marketplace atau Detail Lot untuk mengajukan permintaan pembelian kopi pertama Anda." ?>
            </p>
            <a href="marketplace.php" class="lime-button">Jelajahi Marketplace</a>
        </div>
    <?php else: ?>
        <?php foreach ($transactions as $tx): 
            $currentStep = getStepNumber($tx["status"]);
            $isRejected  = ($currentStep === 0);
        ?>
            <article class="tx-card">
                <div class="tx-header">
                    <div>
                        <span class="tx-code-pill"><?= htmlspecialchars($tx["tx_code"]) ?> · LOT <?= htmlspecialchars($tx["lot_code"]) ?></span>
                        <h2>
                            <?= htmlspecialchars($tx["variety"] ?? "Kopi Nusantara") ?> — <?= number_format((float)$tx["quantity_kg"], 1, ",", ".") ?> kg
                        </h2>
                        <p>
                            Pembeli: <strong><?= htmlspecialchars($tx["buyer_name"] ?? "Mitra Roastery") ?></strong> ·
                            Harga Kesepakatan: <strong>Rp <?= number_format((float)$tx["price_per_kg"], 0, ",", ".") ?>/kg</strong> ·
                            Total Nilai: <strong>Rp <?= number_format((float)$tx["total_price"], 0, ",", ".") ?></strong>
                        </p>
                    </div>

                    <span class="status-badge <?= $isRejected ? 'rejected' : '' ?>">
                        <?= htmlspecialchars($tx["status"]) ?>
                    </span>
                </div>

                <?php if (!$isRejected): ?>
                    <div class="stepper-grid">
                        <?php foreach ($orderSteps as $num => $label): 
                            $cls = "";
                            if ($num < $currentStep) $cls = "done";
                            elseif ($num === $currentStep) $cls = "current";
                        ?>
                            <div class="step-node <?= $cls ?>">
                                <b>Step <?= $num ?></b>
                                <span><?= htmlspecialchars($label) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="tx-footer">
                    <div class="tx-note">
                        <strong>Catatan:</strong>
                        <?= !empty($tx["notes"]) ? htmlspecialchars($tx["notes"]) : "Tidak ada catatan tambahan." ?>
                    </div>

                    <div class="tx-actions">
                        <a href="detail-lot.php?code=<?= urlencode($tx["lot_code"]) ?>" class="secondary-button">
                            Paspor Lot
                        </a>

                        <?php if (!$isRejected && $currentStep === 1 && $isFarmer): ?>
                            <form method="POST" action="transaction.php" style="display:inline;">
                                <input type="hidden" name="tx_id" value="<?= (int)$tx["id"] ?>">
                                <input type="hidden" name="action" value="approve_rfq">
                                <button type="submit" class="lime-button">Setujui RFQ</button>
                            </form>
                            <form method="POST" action="transaction.php" style="display:inline;" onsubmit="return confirm('Tolak penawaran RFQ ini?');">
                                <input type="hidden" name="tx_id" value="<?= (int)$tx["id"] ?>">
                                <input type="hidden" name="action" value="reject_rfq">
                                <button type="submit" class="danger-button">Tolak</button>
                            </form>
                        <?php elseif (!$isRejected && $currentStep >= 2 && $currentStep < 8): ?>
                            <?php
                            $canAdvance = false;
                            // Petani memperbarui tahap 2->3, 4->5, 5->6; Pembeli memperbarui tahap 3->4 (pembayaran) dan 6->7->8 (terima barang & selesai)
                            if ($isFarmer && in_array($currentStep, [2, 4, 5], true)) $canAdvance = true;
                            if (!$isFarmer && in_array($currentStep, [3, 6, 7], true)) $canAdvance = true;
                            $nextNum = $currentStep + 1;
                            ?>
                            <?php if ($canAdvance): ?>
                                <form method="POST" action="transaction.php" style="display:inline;">
                                    <input type="hidden" name="tx_id" value="<?= (int)$tx["id"] ?>">
                                    <input type="hidden" name="action" value="advance_step">
                                    <input type="hidden" name="next_step" value="<?= $nextNum ?>">
                                    <button type="submit" class="primary-button">
                                        Lanjut ke Step <?= $nextNum ?>: <?= htmlspecialchars($orderSteps[$nextNum]) ?>
                                    </button>
                                </form>
                            <?php else: ?>
                                <span style="font-size:12px; font-weight:700; color:#6c7c73;">
                                    Menunggu konfirmasi tahap berikutnya dari <?= $isFarmer ? "Pembeli B2B" : "Petani" ?>
                                </span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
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