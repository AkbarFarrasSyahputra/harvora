<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config/database.php";

$isLoggedIn = isset($_SESSION["user_id"]);
$userRole   = strtolower(trim($_SESSION["user_role"] ?? $_SESSION["role"] ?? "guest"));
$userName   = $_SESSION["user_name"] ?? $_SESSION["name"] ?? "Pengunjung";

if ($isLoggedIn) {
    $uStmt = $pdo->prepare("SELECT name, role FROM users WHERE id = ? LIMIT 1");
    $uStmt->execute([(int) $_SESSION["user_id"]]);
    $uRow = $uStmt->fetch(PDO::FETCH_ASSOC);
    if ($uRow) {
        $userName = $uRow["name"];
        $userRole = strtolower(trim($uRow["role"] ?? "buyer"));
        $_SESSION["user_name"] = $userName;
        $_SESSION["user_role"] = $uRow["role"];
    }
}

$isFarmer = ($isLoggedIn && $userRole === "farmer");

// Ambil daftar seluruh petani mitra beserta ringkasan produksi & lot aktif mereka
try {
    $stmt = $pdo->query("
        SELECT
            u.id AS user_id,
            u.name AS account_name,
            u.position,
            MAX(l.farmer_name) AS farmer_display_name,
            MAX(l.cooperative) AS cooperative,
            MAX(l.city) AS city,
            MAX(l.province) AS province,
            MAX(l.phone) AS phone,
            COUNT(l.id) AS total_lots,
            SUM(CASE WHEN l.status = 'Terverifikasi' AND l.weight_kg > 0 THEN 1 ELSE 0 END) AS active_lots,
            COALESCE(SUM(CASE WHEN l.status = 'Terverifikasi' THEN l.weight_kg ELSE 0 END), 0) AS active_weight_kg,
            GROUP_CONCAT(DISTINCT l.variety ORDER BY l.variety SEPARATOR ', ') AS varieties
        FROM users u
        LEFT JOIN lots l ON l.user_id = u.id
        WHERE LOWER(u.role) = 'farmer'
        GROUP BY u.id, u.name, u.position
        ORDER BY active_lots DESC, active_weight_kg DESC, u.name ASC
    ");
    $farmers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $farmers = [];
}

$totalPartners    = count($farmers);
$totalActiveLots  = 0;
$totalStockWeight = 0.0;

foreach ($farmers as $f) {
    $totalActiveLots  += (int) $f["active_lots"];
    $totalStockWeight += (float) $f["active_weight_kg"];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Direktori Petani Mitra | Harvora</title>

    <link rel="stylesheet" href="assets/css/style.css?v=14">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>

<?php require_once __DIR__ . "/partials/sidebar.php"; ?>

<main class="main-content">

    <!-- TOPBAR -->
    <header class="dashboard-topbar">
        <div>
            <p class="eyebrow">FARMER DIRECTORY · HARVORA</p>
            <h1>Petani &amp; Koperasi Mitra</h1>
            <p class="page-description">
                Telusuri profil petani kopi terverifikasi, cek varietas unggulan mereka, dan lihat lot panen yang tersedia.
            </p>
        </div>

        <div class="topbar-actions">
            <?php if ($isLoggedIn): ?>
                <a href="marketplace.php" class="secondary-button">
                    <i data-lucide="store"></i>
                    Semua Lot Marketplace
                </a>
                <?php if (!$isFarmer): ?>
                    <a href="transactions.php" class="primary-button">
                        <i data-lucide="handshake"></i>
                        Ajukan RFQ
                    </a>
                <?php endif; ?>
            <?php else: ?>
                <a href="auth/page.php?portal=Buyer" class="primary-button">
                    Masuk Pembeli
                </a>
            <?php endif; ?>
        </div>
    </header>

    <!-- BANNER PENCARIAN PETANI -->
    <section class="welcome-banner <?= !$isFarmer ? 'buyer-banner' : '' ?>">
        <div class="welcome-content">
            <span class="welcome-tag">DIRECT ORIGIN SOURCING</span>
            <h2>Kenali Langsung Petani di Balik Setiap Biji Kopi.</h2>
            <p>
                Pilih petani atau koperasi mitra berdasarkan wilayah kebun, spesialisasi varietas, maupun ketersediaan stok panen.
            </p>

            <form class="marketplace-search-box" id="farmerSearchForm">
                <i data-lucide="search"></i>
                <input
                    type="text"
                    id="farmerSearchInput"
                    placeholder="Cari nama petani, koperasi, kabupaten/provinsi, atau varietas..."
                >
                <button type="submit" class="primary-button">Cari Petani</button>
            </form>
        </div>

        <div class="welcome-decoration">
            <i data-lucide="sprout"></i>
        </div>
    </section>

    <!-- METRIK RINGKAS PETANI MITRA -->
    <section class="section-block">
        <div class="stats-grid benefits-grid">
            <article class="stat-card">
                <div class="stat-icon green-icon">
                    <i data-lucide="sprout"></i>
                </div>
                <div class="stat-info">
                    <span>Total Petani Mitra</span>
                    <h3><?= number_format($totalPartners, 0, ",", ".") ?></h3>
                    <small>Produsen kopi tergabung</small>
                </div>
            </article>

            <article class="stat-card">
                <div class="stat-icon gold-icon">
                    <i data-lucide="package"></i>
                </div>
                <div class="stat-info">
                    <span>Lot Aktif Tersedia</span>
                    <h3><?= number_format($totalActiveLots, 0, ",", ".") ?></h3>
                    <small>Siap dipesan pembeli</small>
                </div>
            </article>

            <article class="stat-card">
                <div class="stat-icon blue-icon">
                    <i data-lucide="scale"></i>
                </div>
                <div class="stat-info">
                    <span>Total Stok Panen</span>
                    <h3><?= number_format($totalStockWeight, 1, ",", ".") ?> kg</h3>
                    <small>Biji kopi terverifikasi</small>
                </div>
            </article>
        </div>
    </section>

    <!-- DAFTAR KARTU PETANI -->
    <section class="section-block">
        <div class="section-heading">
            <div>
                <h2>Daftar Petani &amp; Koperasi</h2>
                <p>Klik <strong>Lihat Lot Petani</strong> untuk menelusuri seluruh hasil panen dari petani yang dipilih.</p>
            </div>

            <span class="lot-count-badge"><?= $totalPartners ?> Petani</span>
        </div>

        <div class="filter-bar">
            <button type="button" class="filter-btn active" data-filter="all">Semua Petani</button>
            <button type="button" class="filter-btn" data-filter="available">Punya Stok Aktif</button>
            <button type="button" class="filter-btn" data-filter="Arabika">Penghasil Arabika</button>
            <button type="button" class="filter-btn" data-filter="Robusta">Penghasil Robusta</button>
        </div>

        <div class="lot-grid" id="farmerGrid">
            <?php if (empty($farmers)): ?>
                <div class="empty-state lot-empty-full">
                    <div class="empty-icon">
                        <i data-lucide="sprout"></i>
                    </div>
                    <h3>Belum Ada Petani Terdaftar</h3>
                    <p>Petani mitra yang mendaftar dan mempublikasikan lot panen akan tampil di direktori ini.</p>
                </div>
            <?php else: ?>
                <?php foreach ($farmers as $farmer):
                    $displayName = trim($farmer["farmer_display_name"] ?: $farmer["account_name"]);
                    $coopName    = trim($farmer["cooperative"] ?: ($farmer["position"] ?: "Petani Mandiri Harvora"));
                    $regionParts = array_filter([$farmer["city"] ?? "", $farmer["province"] ?? ""]);
                    $regionText  = !empty($regionParts) ? implode(", ", $regionParts) : "Indonesia";
                    $varieties   = trim($farmer["varieties"] ?: "Belum ada lot");
                    $activeLots  = (int) $farmer["active_lots"];
                    $activeKg    = (float) $farmer["active_weight_kg"];

                    $searchIndex = strtolower(
                        $displayName . " " .
                        $coopName . " " .
                        $regionText . " " .
                        $varieties
                    );
                ?>
                <article
                    class="lot-card farmer-card-item"
                    data-search="<?= htmlspecialchars($searchIndex, ENT_QUOTES, 'UTF-8') ?>"
                    data-active="<?= $activeLots > 0 ? '1' : '0' ?>"
                    data-varieties="<?= htmlspecialchars($varieties, ENT_QUOTES, 'UTF-8') ?>"
                >
                    <div class="lot-body" style="padding:24px;">
                        <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:16px;">
                            <div style="display:flex; align-items:center; gap:12px;">
                                <div class="farmer-avatar" style="width:46px; height:46px; font-size:17px;">
                                    <?= htmlspecialchars(strtoupper(substr($displayName, 0, 1))) ?>
                                </div>
                                <div>
                                    <h3 style="margin:0 0 2px; font-size:17px;"><?= htmlspecialchars($displayName) ?></h3>
                                    <small style="color:var(--muted); font-size:12px; display:block;">
                                        <?= htmlspecialchars($coopName) ?>
                                    </small>
                                </div>
                            </div>

                            <span class="status-badge <?= $activeLots > 0 ? 'status-verified' : 'status-pending' ?>">
                                <?= $activeLots > 0 ? $activeLots . " Lot Aktif" : "Stok Kosong" ?>
                            </span>
                        </div>

                        <p class="lot-location" style="margin-bottom:14px;">
                            <i data-lucide="map-pin"></i>
                            <?= htmlspecialchars($regionText) ?>
                        </p>

                        <div class="lot-details" style="margin-bottom:18px;">
                            <div class="lot-detail">
                                <small>Stok Tersedia</small>
                                <strong><?= number_format($activeKg, 1, ",", ".") ?> kg</strong>
                            </div>
                            <div class="lot-detail">
                                <small>Total Riwayat Lot</small>
                                <strong><?= (int) $farmer["total_lots"] ?> Lot</strong>
                            </div>
                            <div class="lot-detail" style="grid-column: span 2;">
                                <small>Varietas Diproduksi</small>
                                <strong><?= htmlspecialchars($varieties) ?></strong>
                            </div>
                        </div>

                        <div class="lot-actions">
                            <?php if ($isLoggedIn): ?>
                                <a href="marketplace.php?farmer=<?= urlencode($farmer["user_id"]) ?>&farmer_name=<?= urlencode($displayName) ?>#marketplace"
                                   class="primary-button btn-flex">
                                    <i data-lucide="store" style="width:14px; height:14px;"></i>
                                    Lihat Lot Petani
                                </a>
                            <?php else: ?>
                                <a href="auth/page.php?portal=Buyer"
                                   class="primary-button btn-flex">
                                    Masuk untuk Lihat Lot
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            <?php endif; ?>

            <div class="empty-state lot-empty-full" id="noFarmerMatch" style="display:none;">
                <div class="empty-icon">
                    <i data-lucide="search-x"></i>
                </div>
                <h3>Petani Tidak Ditemukan</h3>
                <p>Coba gunakan kata kunci nama petani, daerah, atau varietas yang berbeda.</p>
            </div>
        </div>
    </section>

    <footer class="dashboard-footer">
        <span>© <?= date("Y") ?> Harvora</span>
        <span>Membangun ekosistem rantai pasok kopi yang transparan.</span>
    </footer>

</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
    if (window.lucide) {
        lucide.createIcons();
    }

    const form        = document.getElementById("farmerSearchForm");
    const input       = document.getElementById("farmerSearchInput");
    const cards       = [...document.querySelectorAll(".farmer-card-item")];
    const emptyNotice = document.getElementById("noFarmerMatch");

    let activeFilter = "all";

    function applyFilter() {
        const keyword = (input?.value || "").toLowerCase().trim();
        let shown = 0;

        cards.forEach(card => {
            const searchData = card.dataset.search || "";
            const hasStock   = card.dataset.active === "1";
            const varieties  = (card.dataset.varieties || "").toLowerCase();

            const matchSearch = searchData.includes(keyword);
            let matchTab = true;

            if (activeFilter === "available") {
                matchTab = hasStock;
            } else if (activeFilter === "Arabika" || activeFilter === "Robusta") {
                matchTab = varieties.includes(activeFilter.toLowerCase());
            }

            const visible = matchSearch && matchTab;
            card.style.display = visible ? "" : "none";
            if (visible) shown++;
        });

        if (emptyNotice && cards.length > 0) {
            emptyNotice.style.display = shown === 0 ? "block" : "none";
        }
    }

    form?.addEventListener("submit", function (e) {
        e.preventDefault();
        applyFilter();
    });

    input?.addEventListener("input", applyFilter);

    document.querySelectorAll(".filter-btn").forEach(btn => {
        btn.addEventListener("click", function () {
            document.querySelectorAll(".filter-btn").forEach(b => b.classList.remove("active"));
            this.classList.add("active");
            activeFilter = this.dataset.filter;
            applyFilter();
        });
    });
});
</script>

</body>
</html>