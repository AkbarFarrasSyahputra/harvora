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
$userName = $_SESSION["user_name"] ?? $_SESSION["name"] ?? "Petani Mitra";
$userRole = strtolower(trim($_SESSION["user_role"] ?? $_SESSION["role"] ?? "farmer"));

$uStmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$uStmt->execute([$userId]);
if ($uRow = $uStmt->fetch(PDO::FETCH_ASSOC)) {
    $userName = $uRow["name"] ?? $userName;
    $userRole = strtolower(trim($uRow["role"] ?? "farmer"));
}

if ($userRole !== "farmer") {
    header("Location: dashboard.php");
    exit;
}

// ====================================================
// AMBIL DATA ANALITIK REAL-TIME DARI TABEL LOTS
// ====================================================
$lots = [];
try {
    $lotColumns = $pdo->query("SHOW COLUMNS FROM lots")->fetchAll(PDO::FETCH_COLUMN);
    $userCol = in_array("user_id", $lotColumns, true) ? "user_id" : (in_array("user_Id", $lotColumns, true) ? "user_Id" : "user_id");
    $orderCol = in_array("created_at", $lotColumns, true) ? "created_at DESC" : "id DESC";

    $stmt = $pdo->prepare("SELECT * FROM `lots` WHERE `$userCol` = ? ORDER BY $orderCol");
    $stmt->execute([$userId]);
    $lots = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $lots = [];
}

$totalLots      = count($lots);
$verifiedLots   = 0;
$totalWeightKg  = 0.0;
$totalMoisture  = 0.0;
$totalValuation = 0.0;

$gradeCounts = [
    "Grade 1 (Specialty)"          => 0,
    "Grade 2 (Commercial Premium)" => 0,
    "Micro-Lot Experimental"       => 0,
];

$processCounts = [];

// 6 bulan terakhir (Jun - Nov 2026)
$months = [
    "2026-06" => ["label" => "Jun", "kg" => 0.0],
    "2026-07" => ["label" => "Jul", "kg" => 0.0],
    "2026-08" => ["label" => "Agu", "kg" => 0.0],
    "2026-09" => ["label" => "Sep", "kg" => 0.0],
    "2026-10" => ["label" => "Okt", "kg" => 0.0],
    "2026-11" => ["label" => "Nov", "kg" => 0.0],
];

foreach ($lots as $l) {
    $w = (float) ($l["weight_kg"] ?? 0);
    $m = isset($l["moisture_pct"]) && (float) $l["moisture_pct"] > 0
        ? (float) $l["moisture_pct"]
        : (float) ($l["moisture"] ?? 0);
    $p = (float) ($l["price_per_kg"] ?? 0);

    $totalWeightKg  += $w;
    $totalMoisture  += $m;
    $totalValuation += ($w * $p);

    $st = strtolower(trim((string) ($l["status"] ?? "")));
    if ($st === "terverifikasi" || $st === "verified" || $st === "approved") {
        $verifiedLots++;
    }

    $g = trim((string) ($l["grade"] ?? "Grade 1 (Specialty)"));
    if ($g === "") {
        $g = "Grade 1 (Specialty)";
    }
    if (!isset($gradeCounts[$g])) {
        $gradeCounts[$g] = 0;
    }
    $gradeCounts[$g]++;

    $proc = trim((string) ($l["process"] ?? "Full Washed"));
    if ($proc === "") {
        $proc = "Full Washed";
    }
    $processCounts[$proc] = ($processCounts[$proc] ?? 0) + 1;

    $dateStr = !empty($l["harvest_date"]) ? $l["harvest_date"] : substr((string) ($l["created_at"] ?? ""), 0, 10);
    $ym = substr($dateStr, 0, 7);
    if (isset($months[$ym])) {
        $months[$ym]["kg"] += $w;
    } else {
        $months["2026-11"]["kg"] += $w;
    }
}

$avgMoisture = $totalLots > 0 ? ($totalMoisture / $totalLots) : 0.0;

// Hitung tinggi bar chart maksimal
$maxKg = 1.0;
foreach ($months as $mData) {
    if ($mData["kg"] > $maxKg) {
        $maxKg = $mData["kg"];
    }
}

$oktKg = $months["2026-10"]["kg"];
$novKg = $months["2026-11"]["kg"];
$growthPct = 0.0;
if ($oktKg > 0) {
    $growthPct = (($novKg - $oktKg) / $oktKg) * 100;
} elseif ($novKg > 0) {
    $growthPct = 100.0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dasbor Analitik | Harvora</title>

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

        .primary-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 18px;
            border-radius: 11px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            background: #173f2e;
            color: #ffffff;
            transition: all 0.18s ease;
        }

        .primary-button:hover {
            background: #21573f;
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
            font-size: 26px;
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

        /* ANALYTICS MAIN GRID */
        .analytics-grid {
            display: grid;
            grid-template-columns: 1.45fr 1fr;
            gap: 20px;
            margin-bottom: 24px;
        }

        .panel-card {
            background: #ffffff;
            border: 1px solid #e2eae5;
            border-radius: 20px;
            padding: 24px 26px;
            box-shadow: 0 10px 28px rgba(23, 63, 46, 0.04);
        }

        .panel-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 22px;
        }

        .panel-header h2 {
            font-family: 'Manrope', sans-serif;
            font-size: 18px;
            font-weight: 800;
            color: #173f2e;
            margin-bottom: 3px;
        }

        .panel-header p {
            font-size: 12px;
            color: #6c7c73;
        }

        .badge-growth {
            padding: 6px 12px;
            border-radius: 99px;
            font-size: 11px;
            font-weight: 800;
            background: #e6f6ec;
            color: #165937;
            white-space: nowrap;
        }

        /* BAR CHART */
        .bar-chart-area {
            height: 230px;
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 16px;
            padding: 20px 12px 10px;
            border-bottom: 1.5px solid #e6eee9;
            background: linear-gradient(to top, rgba(237, 245, 239, 0.35), transparent);
            border-radius: 12px 12px 0 0;
        }

        .bar-col {
            flex: 1;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
        }

        .bar-val {
            font-size: 11px;
            font-weight: 800;
            color: #173f2e;
        }

        .bar-fill {
            width: 100%;
            max-width: 44px;
            min-height: 10px;
            border-radius: 10px 10px 4px 4px;
            background: #9eb989;
            transition: height 0.3s ease;
        }

        .bar-fill.active {
            background: #173f2e;
            box-shadow: 0 8px 18px rgba(23, 63, 46, 0.22);
        }

        .bar-month {
            font-size: 12px;
            font-weight: 700;
            color: #6c7c73;
            margin-top: 8px;
        }

        /* GRADE PROGRESS BARS */
        .grade-list {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .grade-item-top {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            font-weight: 700;
            color: #27362e;
            margin-bottom: 7px;
        }

        .grade-item-top span:last-child {
            color: #6c7c73;
            font-size: 12px;
        }

        .progress-track {
            width: 100%;
            height: 10px;
            background: #eef3ef;
            border-radius: 99px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: #217648;
            border-radius: 99px;
        }

        .progress-fill.lime {
            background: #84a955;
        }

        .progress-fill.dark {
            background: #173f2e;
        }

        /* PROCESS & QUALITY SUMMARY */
        .bottom-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .chip-list {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .process-chip {
            padding: 10px 15px;
            border-radius: 12px;
            background: #f5f8f6;
            border: 1px solid #e1eae4;
            font-size: 13px;
            font-weight: 700;
            color: #173f2e;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .process-chip span {
            background: #d5ec76;
            color: #173f2e;
            padding: 2px 8px;
            border-radius: 99px;
            font-size: 11px;
            font-weight: 800;
        }

        .quality-note {
            background: #f4f8f5;
            border-left: 4px solid #217648;
            padding: 14px 16px;
            border-radius: 0 12px 12px 0;
            font-size: 13px;
            line-height: 1.65;
            color: #34473d;
        }

        @media (max-width: 1100px) {
            .kpi-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .analytics-grid,
            .bottom-grid {
                grid-template-columns: 1fr;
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
        }
    </style>
</head>
<body>

<?php require_once __DIR__ . "/partials/sidebar.php"; ?>

<main class="main-content">

    <header class="dashboard-topbar">
        <div>
            <p class="eyebrow">WAWASAN DARI SELURUH LOT</p>
            <h1>Dasbor Analitik</h1>
            <p class="page-description">
                Pantau tren volume panen, klasifikasi grade mutu, dan rata-rata kadar air dari seluruh lot kopi Anda.
            </p>
        </div>

        <a href="create-lot.php" class="primary-button">
            <i data-lucide="plus"></i>
            Tambah Lot Baru
        </a>
    </header>

    <!-- 4 KARTU KPI UTAMA -->
    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-top">
                <span>Total Berat Panen</span>
                <div class="kpi-icon"><i data-lucide="scale"></i></div>
            </div>
            <div class="kpi-value"><?= number_format($totalWeightKg, 1, ",", ".") ?> kg</div>
            <div class="kpi-foot">Dari <strong><?= $totalLots ?> lot</strong> tercatat</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <span>Estimasi Valuasi Stok</span>
                <div class="kpi-icon"><i data-lucide="banknote"></i></div>
            </div>
            <div class="kpi-value">Rp <?= number_format($totalValuation, 0, ",", ".") ?></div>
            <div class="kpi-foot">Nilai penawaran B2B aktif</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <span>Rata-rata Kadar Air</span>
                <div class="kpi-icon"><i data-lucide="droplets"></i></div>
            </div>
            <div class="kpi-value"><?= number_format($avgMoisture, 1, ",", ".") ?>%</div>
            <div class="kpi-foot">Standar ideal: <strong>10,5% – 12,0%</strong></div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <span>Lot Terverifikasi</span>
                <div class="kpi-icon"><i data-lucide="shield-check"></i></div>
            </div>
            <div class="kpi-value"><?= $verifiedLots ?> / <?= $totalLots ?> Lot</div>
            <div class="kpi-foot">Terhubung Paspor QR Code</div>
        </div>
    </section>

    <!-- GRAFIK TREN PRODUKSI & SEBARAN GRADE -->
    <section class="analytics-grid">
        <!-- GRAFIK BATANG BERAT PANEN 6 BULAN -->
        <div class="panel-card">
            <div class="panel-header">
                <div>
                    <h2>Berat Panen (kg)</h2>
                    <p>Distribusi volume panen 6 bulan terakhir</p>
                </div>
                <span class="badge-growth">
                    <?= ($growthPct >= 0 ? "+" : "") . number_format($growthPct, 1, ",", ".") ?>% dibanding Okt
                </span>
            </div>

            <div class="bar-chart-area">
                <?php foreach ($months as $ym => $mItem): 
                    $pct = $mItem["kg"] > 0 ? max(12, round(($mItem["kg"] / $maxKg) * 85)) : 8;
                    $isCurrent = ($ym === "2026-11");
                ?>
                    <div class="bar-col">
                        <span class="bar-val"><?= number_format($mItem["kg"], 0, ",", ".") ?></span>
                        <div class="bar-fill <?= $isCurrent ? 'active' : '' ?>" style="height: <?= $pct ?>%;"></div>
                        <span class="bar-month"><?= htmlspecialchars($mItem["label"]) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- SEBARAN GRADE MUTU -->
        <div class="panel-card">
            <div class="panel-header">
                <div>
                    <h2>Sebaran Grade</h2>
                    <p><?= $totalLots ?> lot berdasarkan grade mutu</p>
                </div>
            </div>

            <div class="grade-list">
                <?php 
                $barStyles = ["dark", "lime", ""];
                $idx = 0;
                foreach ($gradeCounts as $gradeName => $count): 
                    $share = $totalLots > 0 ? round(($count / $totalLots) * 100) : 0;
                    $styleClass = $barStyles[$idx % count($barStyles)];
                    $idx++;
                ?>
                    <div>
                        <div class="grade-item-top">
                            <span><?= htmlspecialchars($gradeName) ?></span>
                            <span><?= $count ?> lot (<?= $share ?>%)</span>
                        </div>
                        <div class="progress-track">
                            <div class="progress-fill <?= $styleClass ?>" style="width: <?= $share ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- METODE PASCAPANEN & REKOMENDASI KUALITAS -->
    <section class="bottom-grid">
        <div class="panel-card">
            <div class="panel-header">
                <div>
                    <h2>Metode Pascapanen</h2>
                    <p>Komposisi proses pengolahan biji kopi Anda</p>
                </div>
            </div>

            <?php if (empty($processCounts)): ?>
                <p style="font-size:13px; color:#77877e;">Belum ada data proses panen. Tambahkan lot baru untuk melihat statistik.</p>
            <?php else: ?>
                <div class="chip-list">
                    <?php foreach ($processCounts as $procName => $cnt): ?>
                        <div class="process-chip">
                            <?= htmlspecialchars($procName) ?>
                            <span><?= $cnt ?> lot</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="panel-card">
            <div class="panel-header">
                <div>
                    <h2>Ringkasan Standar Mutu</h2>
                    <p>Evaluasi otomatis kesiapan ekspor &amp; roastery B2B</p>
                </div>
            </div>

            <div class="quality-note">
                <?php if ($totalLots === 0): ?>
                    Anda belum mencatat lot panen. Klik tombol <strong>+ Tambah Lot Baru</strong> untuk mulai mencatat kadar air dan menerbitkan Digital Quality Passport.
                <?php elseif ($avgMoisture >= 10.0 && $avgMoisture <= 12.5): ?>
                    Rata-rata kadar air seluruh lot Anda berada di angka <strong><?= number_format($avgMoisture, 1, ",", ".") ?>%</strong> (memenuhi standar ideal specialty green bean 10,5%–12,0%). Lot Anda siap ditawarkan ke pembeli B2B.
                <?php else: ?>
                    Rata-rata kadar air lot tercatat <strong><?= number_format($avgMoisture, 1, ",", ".") ?>%</strong>. Pastikan penjemuran biji kopi mencapai kisaran ideal 10,5%–12,0% sebelum pengiriman.
                <?php endif; ?>
            </div>
        </div>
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