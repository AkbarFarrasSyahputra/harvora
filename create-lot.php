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
$userOrg = "";
if ($uRow = $uStmt->fetch(PDO::FETCH_ASSOC)) {
    $userName = $uRow["name"] ?? $userName;
    $userRole = strtolower(trim($uRow["role"] ?? "farmer"));
    $userOrg  = $uRow["organization"] ?? $uRow["farm_name"] ?? $uRow["company_name"] ?? "";
}

if ($userRole !== "farmer") {
    header("Location: dashboard.php");
    exit;
}

// ====================================================
// PASTIKAN KOLOM TABEL LOTS LENGKAP
// ====================================================
$lotCols = [];
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS lots (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            lot_code VARCHAR(50) NOT NULL,
            farmer_name VARCHAR(150) NULL,
            origin VARCHAR(150) NOT NULL DEFAULT '',
            altitude VARCHAR(60) NULL,
            variety VARCHAR(100) NOT NULL DEFAULT '',
            process VARCHAR(80) NOT NULL DEFAULT 'Full Washed',
            harvest_date DATE NULL,
            weight_kg DECIMAL(10,2) NOT NULL DEFAULT 0,
            moisture DECIMAL(5,2) NOT NULL DEFAULT 0,
            moisture_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
            defect_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
            grade VARCHAR(50) NULL,
            price_per_kg DECIMAL(12,2) NOT NULL DEFAULT 0,
            notes TEXT NULL,
            photo_path VARCHAR(255) NULL,
            tx_hash VARCHAR(128) NULL,
            admin_notes TEXT NULL,
            verified_by VARCHAR(120) NULL,
            verified_at DATETIME NULL,
            status VARCHAR(50) NOT NULL DEFAULT 'Menunggu Verifikasi',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $lotCols = $pdo->query("SHOW COLUMNS FROM lots")->fetchAll(PDO::FETCH_COLUMN);
    $addCols = [
        "farmer_name"  => "ALTER TABLE lots ADD COLUMN farmer_name VARCHAR(150) NULL",
        "origin"       => "ALTER TABLE lots ADD COLUMN origin VARCHAR(150) NOT NULL DEFAULT ''",
        "altitude"     => "ALTER TABLE lots ADD COLUMN altitude VARCHAR(60) NULL",
        "variety"      => "ALTER TABLE lots ADD COLUMN variety VARCHAR(100) NOT NULL DEFAULT ''",
        "process"      => "ALTER TABLE lots ADD COLUMN process VARCHAR(80) NOT NULL DEFAULT 'Full Washed'",
        "harvest_date" => "ALTER TABLE lots ADD COLUMN harvest_date DATE NULL",
        "weight_kg"    => "ALTER TABLE lots ADD COLUMN weight_kg DECIMAL(10,2) NOT NULL DEFAULT 0",
        "moisture"     => "ALTER TABLE lots ADD COLUMN moisture DECIMAL(5,2) NOT NULL DEFAULT 0",
        "moisture_pct" => "ALTER TABLE lots ADD COLUMN moisture_pct DECIMAL(5,2) NOT NULL DEFAULT 0",
        "defect_pct"   => "ALTER TABLE lots ADD COLUMN defect_pct DECIMAL(5,2) NOT NULL DEFAULT 0",
        "grade"        => "ALTER TABLE lots ADD COLUMN grade VARCHAR(50) NULL",
        "price_per_kg" => "ALTER TABLE lots ADD COLUMN price_per_kg DECIMAL(12,2) NOT NULL DEFAULT 0",
        "notes"        => "ALTER TABLE lots ADD COLUMN notes TEXT NULL",
        "photo_path"   => "ALTER TABLE lots ADD COLUMN photo_path VARCHAR(255) NULL",
        "tx_hash"      => "ALTER TABLE lots ADD COLUMN tx_hash VARCHAR(128) NULL",
        "admin_notes"  => "ALTER TABLE lots ADD COLUMN admin_notes TEXT NULL",
        "verified_by"  => "ALTER TABLE lots ADD COLUMN verified_by VARCHAR(120) NULL",
        "verified_at"  => "ALTER TABLE lots ADD COLUMN verified_at DATETIME NULL",
        "status"       => "ALTER TABLE lots ADD COLUMN status VARCHAR(50) NOT NULL DEFAULT 'Menunggu Verifikasi'"
    ];
    foreach ($addCols as $c => $sql) {
        if (!in_array($c, $lotCols, true)) {
            $pdo->exec($sql);
            $lotCols[] = $c;
        }
    }
} catch (PDOException $e) {
    // Abaikan jika DDL dibatasi
}

$flashMsg  = "";
$flashType = "success";

// Tangkap hasil deteksi otomatis dari grade-scanner.php (jika ada)
$preselectedGrade  = trim($_GET["detected_grade"] ?? "Grade 1 (Specialty)");
$preselectedDefect = isset($_GET["detected_defect"]) ? (float) $_GET["detected_defect"] : 1.2;
if (isset($_GET["detected_grade"])) {
    $flashMsg  = "Hasil pemindaian kamera AI diterapkan: " . $preselectedGrade . " (Estimasi Defect: " . $preselectedDefect . "%).";
    $flashType = "success";
}

// ====================================================
// PROSES SIMPAN LOT BARU (STATUS: MENUNGGU VERIFIKASI)
// ====================================================
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = trim($_POST["action"] ?? "create_lot");

    if ($action === "create_lot") {
        $farmerName  = trim($_POST["farmer_name"] ?? $userName);
        $origin      = trim($_POST["origin"] ?? "");
        $altitude    = trim($_POST["altitude"] ?? "");
        $variety     = trim($_POST["variety"] ?? "");
        $process     = trim($_POST["process"] ?? "Full Washed");
        $harvestDate = trim($_POST["harvest_date"] ?? date("Y-m-d"));
        $weightKg    = (float) ($_POST["weight_kg"] ?? 0);
        $moisturePct = (float) ($_POST["moisture_pct"] ?? 0);
        $defectPct   = (float) ($_POST["defect_pct"] ?? 0);
        $grade       = trim($_POST["grade"] ?? "Grade 1 (Specialty)");
        $pricePerKg  = (float) ($_POST["price_per_kg"] ?? 0);
        $notes       = trim($_POST["notes"] ?? "");

        if ($origin === "" || $variety === "" || $weightKg <= 0 || $pricePerKg <= 0) {
            $flashMsg  = "Harap lengkapi asal kebun, varietas kopi, berat volume (kg), dan harga jual per kg.";
            $flashType = "error";
        } else {
            $photoPath = null;
            if (!empty($_FILES["lot_photos"]["name"][0])) {
                $uploadDir = __DIR__ . "/uploads/lots/";
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $tmpName  = $_FILES["lot_photos"]["tmp_name"][0];
                $origName = basename($_FILES["lot_photos"]["name"][0]);
                $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                if (in_array($ext, ["jpg", "jpeg", "png", "webp"], true)) {
                    $newFileName = "LOT_" . time() . "_" . bin2hex(random_bytes(3)) . "." . $ext;
                    if (move_uploaded_file($tmpName, $uploadDir . $newFileName)) {
                        $photoPath = "uploads/lots/" . $newFileName;
                    }
                }
            }

            $lotCode = "HV-" . date("ymd") . "-" . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
            $txHash  = "0x" . hash("sha256", $lotCode . $userId . microtime(true));

            // Susun INSERT secara dinamis agar menyesuaikan kolom yang ada di tabel lots
            $candidateData = [
                "user_id"      => $userId,
                "lot_code"     => $lotCode,
                "farmer_name"  => $farmerName !== "" ? $farmerName : $userName,
                "origin"       => $origin,
                "altitude"     => $altitude,
                "variety"      => $variety,
                "process"      => $process,
                "harvest_date" => $harvestDate,
                "weight_kg"    => $weightKg,
                "moisture"     => $moisturePct,
                "moisture_pct" => $moisturePct,
                "defect_pct"   => $defectPct,
                "grade"        => $grade,
                "price_per_kg" => $pricePerKg,
                "notes"        => $notes,
                "photo_path"   => $photoPath,
                "tx_hash"      => $txHash,
                "status"       => "Menunggu Verifikasi"
            ];

            $insertCols = [];
            $placeholders = [];
            $params = [];
            foreach ($candidateData as $colName => $val) {
                if (empty($lotCols) || in_array($colName, $lotCols, true)) {
                    $insertCols[]   = "`" . $colName . "`";
                    $placeholders[] = "?";
                    $params[]       = $val;
                }
            }

            $sql = "INSERT INTO `lots` (" . implode(", ", $insertCols) . ") VALUES (" . implode(", ", $placeholders) . ")";
            $ins = $pdo->prepare($sql);
            $ins->execute($params);

            $flashMsg  = "Lot panen (" . $lotCode . ") berhasil dikirim! Status saat ini: Menunggu Verifikasi oleh tim Quality Assurance Harvora sebelum tayang di Marketplace.";
            $flashType = "success";
        }
    }

    if ($action === "delete_lot") {
        $delId = (int) ($_POST["lot_id"] ?? 0);
        if ($delId > 0) {
            $pdo->prepare("DELETE FROM lots WHERE id = ? AND user_id = ?")->execute([$delId, $userId]);
            $flashMsg  = "Lot panen berhasil dihapus.";
            $flashType = "success";
        }
    }
}

// ====================================================
// DAFTAR LOT MILIK PETANI INI
// ====================================================
$myLots = [];
try {
    $qLots = $pdo->prepare("SELECT * FROM lots WHERE user_id = ? ORDER BY created_at DESC");
    $qLots->execute([$userId]);
    $myLots = $qLots->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $myLots = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Lot &amp; Buat Lot Baru | Harvora</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'DM Sans', sans-serif; background: #f5f6f2; color: #19251f; -webkit-font-smoothing: antialiased; }
        a { text-decoration: none; color: inherit; }
        .main-content { margin-left: 260px; padding: 32px 38px 64px; min-height: 100vh; }

        .dashboard-topbar { display: flex; align-items: flex-end; justify-content: space-between; gap: 20px; margin-bottom: 28px; flex-wrap: wrap; }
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
        .lime-button { background: #d5ec76; color: #173f2e; font-weight: 800; }
        .lime-button:hover { background: #c7e25c; }
        .secondary-button { background: #ffffff; color: #173f2e; border: 1px solid #d5e0d9; }
        .secondary-button:hover { background: #eef4f0; }

        .flash-banner { padding: 14px 18px; border-radius: 14px; font-size: 13px; font-weight: 700; margin-bottom: 22px; }
        .flash-banner.success { background: #e6f6ec; color: #165937; border: 1px solid #bce3ca; }
        .flash-banner.error { background: #fdecec; color: #b93838; border: 1px solid #f5c6c6; }

        .lot-form-layout { display: grid; grid-template-columns: 1.5fr 1fr; gap: 22px; align-items: start; margin-bottom: 36px; }
        .form-card { background: #ffffff; border: 1px solid #e2eae5; border-radius: 20px; padding: 26px 28px; box-shadow: 0 10px 28px rgba(23, 63, 46, 0.04); margin-bottom: 20px; }
        .form-card-header { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding-bottom: 16px; border-bottom: 1px solid #edf2ee; margin-bottom: 20px; flex-wrap: wrap; }
        .form-card-title-group { display: flex; align-items: center; gap: 12px; }
        .step-badge { width: 30px; height: 30px; border-radius: 9px; background: #173f2e; color: #d5ec76; font-size: 13px; font-weight: 800; display: grid; place-items: center; flex-shrink: 0; }
        .form-card-header h2 { font-family: 'Manrope', sans-serif; font-size: 17px; font-weight: 800; color: #173f2e; }
        .form-card-header p { font-size: 12px; color: #6c7c73; margin-top: 2px; }

        .fields-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px; }
        .fields-grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; margin-bottom: 15px; }
        .field-group { display: flex; flex-direction: column; gap: 6px; margin-bottom: 14px; }
        .field-group:last-child { margin-bottom: 0; }
        .field-group label { font-size: 12px; font-weight: 700; color: #27362e; }
        .field-group input, .field-group select, .field-group textarea {
            width: 100%; padding: 10px 13px; border: 1.5px solid #dce6df; border-radius: 11px;
            font-family: inherit; font-size: 13px; color: #19251f; background: #fbfdfb; outline: none;
        }
        .field-group input:focus, .field-group select:focus, .field-group textarea:focus { border-color: #217648; background: #ffffff; }
        .field-group textarea { min-height: 92px; resize: vertical; }
        .field-hint { font-size: 11px; color: #77877e; }

        .upload-dropzone { border: 2px dashed #c8d8ce; background: #f8fbf9; border-radius: 14px; padding: 24px 18px; text-align: center; cursor: pointer; display: block; }
        .upload-dropzone:hover { border-color: #217648; background: #f0f7f3; }
        .upload-dropzone i { width: 28px; height: 28px; color: #217648; margin-bottom: 8px; }
        .upload-dropzone p { font-size: 13px; font-weight: 700; color: #173f2e; }
        .upload-dropzone span { display: block; font-size: 11px; color: #77877e; margin-top: 4px; }

        .passport-preview-box { background: linear-gradient(145deg, #173f2e, #24563d); color: #ffffff; border-radius: 20px; padding: 24px; margin-bottom: 18px; }
        .passport-preview-box .tag { display: inline-block; font-size: 10px; font-weight: 800; letter-spacing: 0.14em; color: #173f2e; background: #d5ec76; padding: 4px 10px; border-radius: 99px; margin-bottom: 12px; }
        .passport-preview-box h3 { font-family: 'Manrope', sans-serif; font-size: 18px; margin-bottom: 6px; }
        .passport-preview-box p { font-size: 12px; color: #d2e0d5; line-height: 1.6; margin-bottom: 16px; }
        .preview-metrics { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; padding-top: 14px; border-top: 1px solid rgba(255, 255, 255, 0.18); font-size: 12px; }
        .preview-metrics small { display: block; font-size: 10px; color: #b7cbbd; }

        .table-card { background: #ffffff; border: 1px solid #e2eae5; border-radius: 20px; padding: 24px; box-shadow: 0 10px 28px rgba(23, 63, 46, 0.04); overflow-x: auto; }
        .table-card h2 { font-family: 'Manrope', sans-serif; font-size: 18px; font-weight: 800; color: #173f2e; margin-bottom: 4px; }
        .table-card > p { font-size: 13px; color: #6c7c73; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th { text-align: left; font-size: 11px; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase; color: #77877e; padding: 12px; border-bottom: 1px solid #e6eee9; }
        td { padding: 14px 12px; border-bottom: 1px solid #f0f4f1; color: #27362e; }

        .badge-status { display: inline-block; padding: 4px 10px; border-radius: 99px; font-size: 11px; font-weight: 700; }
        .badge-verified { background: #e6f6ec; color: #165937; }
        .badge-pending { background: #fef6df; color: #946300; }
        .badge-rejected { background: #fdecec; color: #b93838; }

        .action-links { display: flex; align-items: center; gap: 8px; }
        .btn-xs { padding: 6px 11px; border-radius: 8px; font-size: 11px; font-weight: 700; border: 1px solid #d5e0d9; background: #ffffff; color: #173f2e; cursor: pointer; }
        .btn-xs.danger { border-color: #f3c6c6; color: #b93838; }

        @media (max-width: 1080px) { .lot-form-layout { grid-template-columns: 1fr; } }
        @media (max-width: 768px) {
            .main-content { margin-left: 0; padding: 82px 18px 48px; }
            .fields-grid-2, .fields-grid-3 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<?php require_once __DIR__ . "/partials/sidebar.php"; ?>

<main class="main-content">

    <header class="dashboard-topbar">
        <div>
            <p class="eyebrow">SMART LOT MANAGEMENT</p>
            <h1>Manajemen Lot &amp; Buat Lot Baru</h1>
            <p class="page-description">
                Ajukan data lot panen Anda untuk ditinjau dan diverifikasi oleh tim Quality Assurance Harvora sebelum diterbitkan ke Marketplace.
            </p>
        </div>

        <div class="topbar-actions">
            <a href="grade-scanner.php" class="lime-button">
                <i data-lucide="camera"></i>
                Deteksi Grade via Kamera
            </a>
            <a href="admin/admin-verify.php" class="secondary-button">
                <i data-lucide="shield-check"></i>
                Panel Verifikasi Tim Harvora
            </a>
            <a href="marketplace.php" class="secondary-button">
                <i data-lucide="store"></i>
                Lihat Etalase Marketplace
            </a>
        </div>
    </header>

    <?php if ($flashMsg !== ""): ?>
        <div class="flash-banner <?= $flashType ?>">
            <?= htmlspecialchars($flashMsg) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="create-lot.php" enctype="multipart/form-data">
        <input type="hidden" name="action" value="create_lot">

        <div class="lot-form-layout">
            <div>
                <section class="form-card">
                    <div class="form-card-header">
                        <div class="form-card-title-group">
                            <div class="step-badge">1</div>
                            <div>
                                <h2>Identitas Lot &amp; Asal Kebun</h2>
                                <p>Informasi ketertelusuran asal-usul kopi dari kebunnya.</p>
                            </div>
                        </div>
                    </div>

                    <div class="fields-grid-2">
                        <div class="field-group">
                            <label for="farmer_name">Nama Petani / Kelompok Tani</label>
                            <input type="text" id="farmer_name" name="farmer_name"
                                   value="<?= htmlspecialchars($userOrg !== '' ? $userOrg : $userName) ?>" required>
                        </div>

                        <div class="field-group">
                            <label for="origin">Asal Daerah / Wilayah Kebun</label>
                            <input type="text" id="origin" name="origin"
                                   placeholder="mis. Aceh Tengah, Gayo / Pangalengan" required>
                        </div>
                    </div>

                    <div class="fields-grid-3">
                        <div class="field-group">
                            <label for="variety">Varietas Kopi</label>
                            <input type="text" id="variety" name="variety"
                                   placeholder="mis. Arabika Ateng Super" required>
                        </div>

                        <div class="field-group">
                            <label for="process">Metode Pascapanen</label>
                            <select id="process" name="process">
                                <option value="Full Washed">Full Washed</option>
                                <option value="Semi Washed">Semi Washed</option>
                                <option value="Natural">Natural</option>
                                <option value="Honey">Honey</option>
                                <option value="Anaerobic Natural">Anaerobic Natural</option>
                            </select>
                        </div>

                        <div class="field-group">
                            <label for="altitude">Ketinggian Kebun (mdpl)</label>
                            <input type="text" id="altitude" name="altitude" placeholder="mis. 1.450 mdpl">
                        </div>
                    </div>

                    <div class="field-group">
                        <label for="harvest_date">Tanggal Panen</label>
                        <input type="date" id="harvest_date" name="harvest_date" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </section>

                <section class="form-card">
                    <div class="form-card-header">
                        <div class="form-card-title-group">
                            <div class="step-badge">2</div>
                            <div>
                                <h2>Parameter Mutu, Volume &amp; Harga</h2>
                                <p>Data fisik green bean yang akan diperiksa oleh tim verifikator Harvora.</p>
                            </div>
                        </div>

                        <a href="grade-scanner.php" class="btn-xs" style="background:#edf5ef; color:#173f2e; border-color:#c6dbcd;">
                            📷 Pindai Grade Otomatis
                        </a>
                    </div>

                    <div class="fields-grid-3">
                        <div class="field-group">
                            <label for="weight_kg">Total Berat Stok (kg)</label>
                            <input type="number" step="0.5" min="1" id="weight_kg" name="weight_kg" placeholder="mis. 350" required>
                        </div>

                        <div class="field-group">
                            <label for="moisture_pct">Kadar Air (%)</label>
                            <input type="number" step="0.1" min="5" max="25" id="moisture_pct" name="moisture_pct" value="11.5" required>
                            <span class="field-hint">Ideal Specialty: 10.5% – 12.0%</span>
                        </div>

                        <div class="field-group">
                            <label for="defect_pct">Tingkat Cacat / Defect (%)</label>
                            <input type="number" step="0.1" min="0" max="30" id="defect_pct" name="defect_pct" value="<?= htmlspecialchars((string)$preselectedDefect) ?>">
                        </div>
                    </div>

                    <div class="fields-grid-2">
                        <div class="field-group">
                            <label for="grade">Klasifikasi Grade Mutu</label>
                            <select id="grade" name="grade">
                                <?php foreach (["Grade 1 (Specialty)", "Grade 2 (Commercial Premium)", "Micro-Lot Experimental"] as $gOpt): ?>
                                    <option value="<?= $gOpt ?>" <?= $preselectedGrade === $gOpt ? "selected" : "" ?>><?= $gOpt ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="field-group">
                            <label for="price_per_kg">Harga Jual (Rp / kg)</label>
                            <input type="number" step="500" min="1000" id="price_per_kg" name="price_per_kg" placeholder="mis. 92000" required>
                            <span class="field-hint">Masukkan harga jual untuk setiap 1 kg kopi.</span>
                        </div>
                    </div>

                    <div class="field-group">
                        <label for="notes">Catatan Proses &amp; Profil Cita Rasa (Cupping Notes)</label>
                        <textarea id="notes" name="notes" placeholder="mis. Petik merah 100%, fermentasi 36 jam, jemur para-para 14 hari. Notes: brown sugar, citrus, chocolate."></textarea>
                    </div>
                </section>
            </div>

            <div>
                <section class="form-card">
                    <div class="form-card-header">
                        <div class="form-card-title-group">
                            <div class="step-badge">3</div>
                            <div>
                                <h2>Dokumentasi Visual Lot</h2>
                                <p>Unggah foto fisik green bean / karung untuk verifikasi.</p>
                            </div>
                        </div>
                    </div>

                    <label for="lot_photos" class="upload-dropzone">
                        <i data-lucide="image-plus"></i>
                        <p>Klik untuk pilih foto lot kopi</p>
                        <span id="fileSelectedName">Format JPG, PNG, atau WEBP (Maksimal 5 foto)</span>
                    </label>
                    <input type="file" id="lot_photos" name="lot_photos[]" accept=".jpg,.jpeg,.png,.webp" multiple style="display:none;">
                </section>

                <div class="passport-preview-box">
                    <span class="tag">ALUR VERIFIKASI QA</span>
                    <h3>Proses Penerbitan Paspor</h3>
                    <p>
                        Lot yang Anda kirim akan ditinjau terlebih dahulu oleh tim Quality Assurance Harvora. Setelah di-ACC, <strong>Digital Quality Passport (QR Code)</strong> aktif dan lot otomatis tayang di Marketplace.
                    </p>
                    <div class="preview-metrics">
                        <div>
                            <small>Estimasi Nilai Stok</small>
                            <strong id="liveValuation">Rp 0</strong>
                        </div>
                        <div>
                            <small>Status Awal Pengajuan</small>
                            <strong>Menunggu Verifikasi</strong>
                        </div>
                    </div>
                </div>

                <button type="submit" class="primary-button" style="width:100%; height:46px; font-size:14px;">
                    <i data-lucide="send"></i>
                    Ajukan Verifikasi Lot ke Tim Harvora
                </button>
            </div>
        </div>
    </form>

    <!-- DAFTAR LOT YANG SUDAH DIBUAT PETANI -->
    <section class="table-card">
        <h2>Daftar Lot Panen Saya</h2>
        <p>Pantau status verifikasi tim Harvora untuk setiap lot kopi yang telah Anda ajukan.</p>

        <?php if (empty($myLots)): ?>
            <p style="font-size:13px; color:#77877e; padding:16px 0;">Belum ada lot kopi yang dicatat. Silakan isi formulir di atas.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Kode Lot</th>
                        <th>Varietas &amp; Proses</th>
                        <th>Asal</th>
                        <th>Stok</th>
                        <th>Kadar Air</th>
                        <th>Harga / kg</th>
                        <th>Status Verifikasi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($myLots as $row): 
                        $st = $row["status"] ?? "Menunggu Verifikasi";
                        $badgeClass = "badge-pending";
                        if ($st === "Terverifikasi") $badgeClass = "badge-verified";
                        elseif (str_contains(strtolower($st), "tolak") || str_contains(strtolower($st), "revisi")) $badgeClass = "badge-rejected";
                        $mVal = $row["moisture_pct"] ?? $row["moisture"] ?? 0;
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($row["lot_code"]) ?></strong></td>
                        <td><?= htmlspecialchars($row["variety"] . " (" . $row["process"] . ")") ?></td>
                        <td><?= htmlspecialchars($row["origin"]) ?></td>
                        <td><?= number_format((float)$row["weight_kg"], 1, ",", ".") ?> kg</td>
                        <td><?= number_format((float)$mVal, 1, ",", ".") ?>%</td>
                        <td>Rp <?= number_format((float)$row["price_per_kg"], 0, ",", ".") ?></td>
                        <td>
                            <span class="badge-status <?= $badgeClass ?>"><?= htmlspecialchars($st) ?></span>
                            <?php if (!empty($row["admin_notes"])): ?>
                                <div style="font-size:11px; color:#6c7c73; margin-top:4px;">Catatan QA: <?= htmlspecialchars($row["admin_notes"]) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="action-links">
                                <a href="detail-lot.php?code=<?= urlencode($row["lot_code"]) ?>" class="btn-xs">
                                    <?= $st === "Terverifikasi" ? "Paspor QR" : "Pratinjau" ?>
                                </a>
                                <form method="POST" action="create-lot.php" onsubmit="return confirm('Hapus lot ini?');">
                                    <input type="hidden" name="action" value="delete_lot">
                                    <input type="hidden" name="lot_id" value="<?= (int)$row["id"] ?>">
                                    <button type="submit" class="btn-xs danger">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
    if (window.lucide) lucide.createIcons();

    const weightInput = document.getElementById("weight_kg");
    const priceInput  = document.getElementById("price_per_kg");
    const valText     = document.getElementById("liveValuation");

    function updateValuation() {
        const w = parseFloat(weightInput?.value) || 0;
        const p = parseFloat(priceInput?.value) || 0;
        if (valText) valText.textContent = "Rp " + (w * p).toLocaleString("id-ID");
    }
    weightInput?.addEventListener("input", updateValuation);
    priceInput?.addEventListener("input", updateValuation);

    const fileInput = document.getElementById("lot_photos");
    const fileLabel = document.getElementById("fileSelectedName");
    fileInput?.addEventListener("change", function () {
        if (this.files && this.files.length > 0) {
            fileLabel.textContent = this.files.length + " foto dipilih: " + this.files[0].name;
        }
    });
});
</script>

</body>
</html>