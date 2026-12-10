<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname(__DIR__) . "/config/database.php";

// ====================================================
// CEK OTORISASI ROLE ADMIN
// ====================================================
$isLoggedIn = isset($_SESSION["user_id"]);
$userId     = $isLoggedIn ? (int) $_SESSION["user_id"] : 0;
$userName   = $_SESSION["user_name"] ?? $_SESSION["name"] ?? "Tim QA Harvora";
$userRole   = $isLoggedIn ? strtolower(trim($_SESSION["user_role"] ?? $_SESSION["role"] ?? "")) : "";

if ($isLoggedIn && $userId !== 9999) {
    try {
        $uStmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $uStmt->execute([$userId]);
        if ($uRow = $uStmt->fetch(PDO::FETCH_ASSOC)) {
            $userName = $uRow["name"] ?? $userName;
            $userRole = strtolower(trim($uRow["role"] ?? $userRole));
        }
    } catch (PDOException $e) {
        // Abaikan jika gagal query
    }
}

$isAuthorizedAdmin = ($isLoggedIn && $userRole === "admin");

if (!$isAuthorizedAdmin) {
    header("Location: admin-login.php");
    exit;
}

// ====================================================
// PASTIKAN KOLOM VERIFIKASI PADA TABEL LOTS TERSEDIA
// ====================================================
try {
    $cols = $pdo->query("SHOW COLUMNS FROM lots")->fetchAll(PDO::FETCH_COLUMN);
    $addCols = [
        "admin_notes" => "ALTER TABLE lots ADD COLUMN admin_notes TEXT NULL",
        "verified_by" => "ALTER TABLE lots ADD COLUMN verified_by VARCHAR(120) NULL",
        "verified_at" => "ALTER TABLE lots ADD COLUMN verified_at DATETIME NULL"
    ];
    foreach ($addCols as $c => $sql) {
        if (!in_array($c, $cols, true)) {
            $pdo->exec($sql);
        }
    }
} catch (PDOException $e) {
    // Abaikan jika DDL dibatasi
}

$flashMsg  = "";
$flashType = "success";

// ====================================================
// PROSES AKSI VERIFIKASI OLEH ADMIN
// ====================================================
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $lotId      = (int) ($_POST["lot_id"] ?? 0);
    $decision   = trim($_POST["decision"] ?? "");
    $adminNotes = trim($_POST["admin_notes"] ?? "");

    if ($lotId > 0) {
        if ($decision === "approve") {
            $noteFinal = $adminNotes !== "" ? $adminNotes : "Lolos pemeriksaan fisik & standar kadar air Harvora QA.";
            $upd = $pdo->prepare("
                UPDATE lots
                SET status = 'Terverifikasi',
                    admin_notes = ?,
                    verified_by = ?,
                    verified_at = NOW()
                WHERE id = ?
            ");
            $upd->execute([$noteFinal, $userName, $lotId]);
            $flashMsg  = "Lot berhasil di-ACC! Digital Quality Passport resmi aktif dan lot sudah tayang di Marketplace.";
            $flashType = "success";
        } elseif ($decision === "reject") {
            $noteFinal = $adminNotes !== "" ? $adminNotes : "Mohon periksa kembali data kadar air atau unggah foto bukti fisik lot yang lebih jelas.";
            $upd = $pdo->prepare("
                UPDATE lots
                SET status = 'Perlu Revisi',
                    admin_notes = ?,
                    verified_by = ?,
                    verified_at = NOW()
                WHERE id = ?
            ");
            $upd->execute([$noteFinal, $userName, $lotId]);
            $flashMsg  = "Lot dikembalikan ke petani dengan status Perlu Revisi.";
            $flashType = "error";
        } elseif ($decision === "reset_pending") {
            $upd = $pdo->prepare("
                UPDATE lots
                SET status = 'Menunggu Verifikasi',
                    verified_by = NULL,
                    verified_at = NULL
                WHERE id = ?
            ");
            $upd->execute([$lotId]);
            $flashMsg  = "Status lot dikembalikan ke antrean Menunggu Verifikasi.";
            $flashType = "success";
        }
    }
}

// ====================================================
// AMBIL DATA UNTUK DASHBOARD ADMIN
// ====================================================
$activeTab    = trim($_GET["tab"] ?? "verification");
$pendingLots  = [];
$reviewedLots = [];
$allUsers     = [];
$allTx        = [];

try {
    $allLots = $pdo->query("SELECT * FROM lots ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($allLots as $l) {
        if (($l["status"] ?? "Menunggu Verifikasi") === "Menunggu Verifikasi") {
            $pendingLots[] = $l;
        } else {
            $reviewedLots[] = $l;
        }
    }
} catch (PDOException $e) {
    $pendingLots = [];
}

try {
    $allUsers = $pdo->query("SELECT * FROM users ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $allUsers = [];
}

try {
    $tblCheck = $pdo->query("SHOW TABLES LIKE 'transactions'")->fetchColumn();
    if ($tblCheck) {
        $allTx = $pdo->query("SELECT * FROM transactions ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    $allTx = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin &amp; Quality Assurance Portal | Harvora</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'DM Sans', sans-serif; background: #f5f6f2; color: #19251f; -webkit-font-smoothing: antialiased; }
        a { text-decoration: none; color: inherit; }

        .admin-sidebar {
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            width: 260px;
            background: #133527;
            color: #ffffff;
            padding: 24px 18px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            z-index: 50;
        }
        .brand-box {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 4px 10px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.12);
            margin-bottom: 18px;
        }
        .brand-box strong {
            font-family: 'Manrope', sans-serif;
            font-size: 22px;
            font-weight: 800;
            letter-spacing: -0.04em;
        }
        .brand-box em { font-style: normal; color: #d5ec76; }
        .admin-role-tag {
            background: rgba(213, 236, 118, 0.18);
            color: #d5ec76;
            font-size: 10px;
            font-weight: 800;
            padding: 4px 9px;
            border-radius: 99px;
        }

        .nav-label {
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.12em;
            color: #8fb09c;
            padding: 0 12px;
            margin-bottom: 8px;
        }
        .admin-nav-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 11px 14px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 700;
            color: #d5e4da;
            margin-bottom: 6px;
            transition: background 0.15s ease;
        }
        .admin-nav-link:hover, .admin-nav-link.active {
            background: rgba(213, 236, 118, 0.16);
            color: #d5ec76;
        }
        .count-pill {
            background: #d5ec76;
            color: #173f2e;
            font-size: 11px;
            font-weight: 800;
            padding: 2px 8px;
            border-radius: 99px;
        }

        .main-content {
            margin-left: 260px;
            padding: 32px 38px 64px;
            min-height: 100vh;
        }

        .topbar {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 26px;
            flex-wrap: wrap;
        }
        .eyebrow { font-size: 11px; font-weight: 800; letter-spacing: 0.14em; color: #217648; text-transform: uppercase; margin-bottom: 6px; }
        .topbar h1 { font-family: 'Manrope', sans-serif; font-size: 28px; font-weight: 800; letter-spacing: -0.04em; color: #173f2e; margin-bottom: 4px; }
        .topbar p { font-size: 14px; color: #64756c; }

        .flash-banner { padding: 14px 18px; border-radius: 14px; font-size: 13px; font-weight: 700; margin-bottom: 22px; }
        .flash-banner.success { background: #e6f6ec; color: #165937; border: 1px solid #bce3ca; }
        .flash-banner.error { background: #fdecec; color: #b93838; border: 1px solid #f5c6c6; }

        .kpi-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 26px; }
        .kpi-box { background: #ffffff; border: 1px solid #e2eae5; border-radius: 18px; padding: 18px 22px; }
        .kpi-box small { display: block; font-size: 12px; font-weight: 700; color: #6c7c73; margin-bottom: 6px; }
        .kpi-box strong { font-family: 'Manrope', sans-serif; font-size: 24px; font-weight: 800; color: #173f2e; }

        .verify-card {
            background: #ffffff;
            border: 1.5px solid #dce6df;
            border-radius: 20px;
            padding: 24px 26px;
            margin-bottom: 18px;
            display: grid;
            grid-template-columns: 1.45fr 1fr;
            gap: 24px;
            box-shadow: 0 10px 28px rgba(23, 63, 46, 0.04);
        }

        .code-pill { display: inline-block; font-size: 11px; font-weight: 800; background: #fef6df; color: #946300; padding: 4px 10px; border-radius: 99px; margin-bottom: 8px; }
        .verify-card h3 { font-family: 'Manrope', sans-serif; font-size: 20px; font-weight: 800; color: #173f2e; margin-bottom: 4px; }
        .verify-card .sub { font-size: 13px; color: #5b6d63; margin-bottom: 14px; }

        .spec-pills { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
        .spec-pills span { background: #f3f7f4; border: 1px solid #e1eae4; padding: 6px 11px; border-radius: 10px; font-size: 12px; font-weight: 700; color: #27362e; }

        .lot-thumb { width: 100%; max-height: 165px; object-fit: cover; border-radius: 12px; border: 1px solid #e2eae5; margin-top: 10px; }

        .decision-box { background: #f8fbf9; border: 1px solid #e4ece7; border-radius: 16px; padding: 18px; display: flex; flex-direction: column; justify-content: space-between; }
        .decision-box label { display: block; font-size: 12px; font-weight: 700; color: #27362e; margin-bottom: 6px; }
        .decision-box textarea {
            width: 100%; padding: 10px 12px; border: 1.5px solid #dce6df; border-radius: 10px;
            font-family: inherit; font-size: 12px; margin-bottom: 12px; resize: vertical;
        }
        .btn-group { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .btn-approve, .btn-reject, .btn-xs {
            padding: 11px 14px; border-radius: 10px; font-family: inherit; font-size: 12px; font-weight: 800;
            cursor: pointer; border: none; display: inline-flex; align-items: center; justify-content: center; gap: 6px;
        }
        .btn-approve { background: #173f2e; color: #d5ec76; }
        .btn-reject { background: #fdecec; color: #b93838; border: 1px solid #f5c6c6; }
        .btn-xs { padding: 6px 10px; font-size: 11px; background: #ffffff; color: #173f2e; border: 1px solid #d5e0d9; }

        .table-card { background: #ffffff; border: 1px solid #e2eae5; border-radius: 20px; padding: 24px; margin-top: 22px; overflow-x: auto; }
        .table-card h2 { font-family: 'Manrope', sans-serif; font-size: 18px; font-weight: 800; color: #173f2e; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th { text-align: left; font-size: 11px; font-weight: 800; text-transform: uppercase; color: #77877e; padding: 11px; border-bottom: 1px solid #e6eee9; }
        td { padding: 13px 11px; border-bottom: 1px solid #f0f4f1; }

        @media (max-width: 960px) {
            .admin-sidebar { position: static; width: 100%; }
            .main-content { margin-left: 0; padding: 24px 18px 48px; }
            .kpi-row { grid-template-columns: repeat(2, 1fr); }
            .verify-card { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

    <aside class="admin-sidebar">
        <div>
            <div class="brand-box">
                <strong>harvora<em>.</em></strong>
                <span class="admin-role-tag">ADMIN QA</span>
            </div>

            <div class="nav-label">PANEL KONTROL</div>
            <a href="admin-verify.php?tab=verification" class="admin-nav-link <?= $activeTab === 'verification' ? 'active' : '' ?>">
                <span>Verifikasi Lot</span>
                <?php if (count($pendingLots) > 0): ?>
                    <span class="count-pill"><?= count($pendingLots) ?></span>
                <?php endif; ?>
            </a>
            <a href="admin-verify.php?tab=users" class="admin-nav-link <?= $activeTab === 'users' ? 'active' : '' ?>">
                <span>Data Pengguna</span>
            </a>
            <a href="admin-verify.php?tab=transactions" class="admin-nav-link <?= $activeTab === 'transactions' ? 'active' : '' ?>">
                <span>Monitoring Transaksi</span>
            </a>

            <div class="nav-label" style="margin-top:20px;">NAVIGASI EKOSISTEM</div>
            <a href="../marketplace.php" class="admin-nav-link">
                <span>Lihat Marketplace ↗</span>
            </a>
            <a href="../passport.php" class="admin-nav-link">
                <span>Cek Paspor QR ↗</span>
            </a>
        </div>

        <div style="border-top:1px solid rgba(255,255,255,0.12); padding-top:14px;">
            <div style="font-size:12px; color:#b7cbbd; margin-bottom:10px; padding:0 6px;">
                Verifikator: <strong style="color:#ffffff;"><?= htmlspecialchars($userName) ?></strong>
            </div>
            <a href="../auth/logout.php" class="admin-nav-link" style="color:#ffb4b4;">
                <span>Keluar Sesi Admin</span>
            </a>
        </div>
    </aside>

    <main class="main-content">
        <div class="topbar">
            <div>
                <p class="eyebrow">HARVORA QUALITY CONTROL</p>
                <h1>
                    <?php
                    if ($activeTab === "users") echo "Manajemen Pengguna Terdaftar";
                    elseif ($activeTab === "transactions") echo "Monitoring Transaksi & RFQ B2B";
                    else echo "Verifikasi Lot & Penerbitan Paspor";
                    ?>
                </h1>
                <p>Pusat kendali mutu dan tata kelola transaksi ekosistem kopi Harvora.</p>
            </div>
        </div>

        <?php if ($flashMsg !== ""): ?>
            <div class="flash-banner <?= $flashType ?>">
                <?= htmlspecialchars($flashMsg) ?>
            </div>
        <?php endif; ?>

        <div class="kpi-row">
            <div class="kpi-box">
                <small>Antrean Menunggu ACC</small>
                <strong><?= count($pendingLots) ?> Lot</strong>
            </div>
            <div class="kpi-box">
                <small>Lot Sudah Diverifikasi</small>
                <strong><?= count($reviewedLots) ?> Lot</strong>
            </div>
            <div class="kpi-box">
                <small>Total Akun Terdaftar</small>
                <strong><?= count($allUsers) ?> Akun</strong>
            </div>
            <div class="kpi-box">
                <small>Total Transaksi B2B</small>
                <strong><?= count($allTx) ?> Order</strong>
            </div>
        </div>

        <?php if ($activeTab === "users"): ?>
            <div class="table-card">
                <h2>Daftar Petani &amp; Pembeli B2B</h2>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama Lengkap</th>
                            <th>Email</th>
                            <th>Peran (Role)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($allUsers as $u): ?>
                            <tr>
                                <td>#<?= (int)$u["id"] ?></td>
                                <td><strong><?= htmlspecialchars($u["name"] ?? "-") ?></strong></td>
                                <td><?= htmlspecialchars($u["email"] ?? "-") ?></td>
                                <td><span class="code-pill" style="background:#edf5ef;color:#173f2e;"><?= strtoupper(htmlspecialchars($u["role"] ?? "-")) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($activeTab === "transactions"): ?>
            <div class="table-card">
                <h2>Seluruh Transaksi &amp; RFQ B2B</h2>
                <?php if (empty($allTx)): ?>
                    <p style="font-size:13px; color:#6c7c73;">Belum ada transaksi RFQ yang tercatat.</p>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Kode Transaksi</th>
                                <th>Kode Lot</th>
                                <th>Pembeli</th>
                                <th>Volume</th>
                                <th>Total Nilai</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allTx as $tx): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($tx["tx_code"]) ?></strong></td>
                                    <td><?= htmlspecialchars($tx["lot_code"]) ?></td>
                                    <td><?= htmlspecialchars($tx["buyer_name"] ?? "-") ?></td>
                                    <td><?= number_format((float)$tx["quantity_kg"], 1, ",", ".") ?> kg</td>
                                    <td>Rp <?= number_format((float)$tx["total_price"], 0, ",", ".") ?></td>
                                    <td><strong><?= htmlspecialchars($tx["status"]) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

        <?php else: ?>
            <h2 style="font-family:'Manrope',sans-serif; font-size:18px; color:#173f2e; margin-bottom:14px;">
                Antrean Lot Menunggu ACC Tim Harvora (<?= count($pendingLots) ?>)
            </h2>

            <?php if (empty($pendingLots)): ?>
                <div class="kpi-box" style="margin-bottom:24px;">
                    <p style="font-size:13px; color:#6c7c73;">Semua pengajuan lot sudah ditinjau. Belum ada antrean baru.</p>
                </div>
            <?php else: ?>
                <?php foreach ($pendingLots as $lot): ?>
                    <article class="verify-card">
                        <div>
                            <span class="code-pill">MENUNGGU VERIFIKASI · <?= htmlspecialchars($lot["lot_code"]) ?></span>
                            <h3><?= htmlspecialchars($lot["variety"]) ?> — <?= htmlspecialchars($lot["origin"]) ?></h3>
                            <p class="sub">
                                Petani/Koperasi: <strong><?= htmlspecialchars($lot["farmer_name"] ?? "Petani Mitra") ?></strong> ·
                                Panen: <?= htmlspecialchars($lot["harvest_date"] ?? "-") ?>
                            </p>

                            <div class="spec-pills">
                                <span>Proses: <?= htmlspecialchars($lot["process"]) ?></span>
                                <span>Stok: <?= number_format((float)$lot["weight_kg"], 1, ",", ".") ?> kg</span>
                                <span>Kadar Air: <?= number_format((float)$lot["moisture_pct"], 1, ",", ".") ?>%</span>
                                <span>Defect: <?= number_format((float)($lot["defect_pct"] ?? 0), 1, ",", ".") ?>%</span>
                                <span>Harga: Rp <?= number_format((float)$lot["price_per_kg"], 0, ",", ".") ?>/kg</span>
                            </div>

                            <?php if (!empty($lot["notes"])): ?>
                                <p style="font-size:12px; color:#384a40; background:#f8fbf9; padding:10px 12px; border-radius:10px; border:1px solid #e6eee9;">
                                    <strong>Catatan Petani:</strong> <?= htmlspecialchars($lot["notes"]) ?>
                                </p>
                            <?php endif; ?>

                            <?php if (!empty($lot["photo_path"]) && file_exists(dirname(__DIR__) . "/" . $lot["photo_path"])): ?>
                                <img src="../<?= htmlspecialchars($lot["photo_path"]) ?>" alt="Foto Bukti Lot" class="lot-thumb">
                            <?php endif; ?>
                        </div>

                        <form method="POST" action="admin-verify.php" class="decision-box">
                            <input type="hidden" name="lot_id" value="<?= (int)$lot["id"] ?>">

                            <div>
                                <label for="notes_<?= (int)$lot["id"] ?>">Catatan Hasil Pemeriksaan Tim QA</label>
                                <textarea id="notes_<?= (int)$lot["id"] ?>" name="admin_notes" rows="4" placeholder="mis. Parameter kadar air & bukti fisik green bean sesuai standar. Disetujui terbit ke Marketplace."></textarea>
                            </div>

                            <div class="btn-group">
                                <button type="submit" name="decision" value="approve" class="btn-approve">
                                    <i data-lucide="check-circle-2" style="width:15px;height:15px;"></i>
                                    ACC &amp; Terbitkan
                                </button>
                                <button type="submit" name="decision" value="reject" class="btn-reject">
                                    <i data-lucide="x-circle" style="width:15px;height:15px;"></i>
                                    Minta Revisi
                                </button>
                            </div>
                        </form>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>

            <div class="table-card">
                <h2>Riwayat Lot yang Sudah Ditinjau</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Kode Lot</th>
                            <th>Varietas &amp; Asal</th>
                            <th>Petani</th>
                            <th>Status</th>
                            <th>Catatan QA</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reviewedLots as $r): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($r["lot_code"]) ?></strong></td>
                                <td><?= htmlspecialchars($r["variety"] . " — " . $r["origin"]) ?></td>
                                <td><?= htmlspecialchars($r["farmer_name"] ?? "-") ?></td>
                                <td>
                                    <strong style="color:<?= $r['status'] === 'Terverifikasi' ? '#165937' : '#b93838' ?>;">
                                        <?= htmlspecialchars($r["status"]) ?>
                                    </strong>
                                </td>
                                <td><?= htmlspecialchars($r["admin_notes"] ?? "-") ?></td>
                                <td style="display:flex; gap:6px; align-items:center;">
                                    <a href="../detail-lot.php?code=<?= urlencode($r["lot_code"]) ?>" class="btn-xs">Paspor ↗</a>
                                    <form method="POST" action="admin-verify.php" style="display:inline;">
                                        <input type="hidden" name="lot_id" value="<?= (int)$r["id"] ?>">
                                        <button type="submit" name="decision" value="reset_pending" class="btn-xs">Tinjau Ulang</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>

<script>
document.addEventListener("DOMContentLoaded", function () {
    if (window.lucide) lucide.createIcons();
});
</script>

</body>
</html>
