<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config/database.php";

$isLoggedIn = isset($_SESSION["user_id"]);
$userId     = $isLoggedIn ? (int) $_SESSION["user_id"] : 0;
$userName   = $_SESSION["user_name"] ?? $_SESSION["name"] ?? "Pengguna Harvora";
$userRole   = $isLoggedIn ? strtolower(trim($_SESSION["user_role"] ?? $_SESSION["role"] ?? "farmer")) : "guest";

if ($isLoggedIn) {
    $uStmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $uStmt->execute([$userId]);
    if ($uRow = $uStmt->fetch(PDO::FETCH_ASSOC)) {
        $userName = $uRow["name"] ?? $userName;
        $userRole = strtolower(trim($uRow["role"] ?? $userRole));
    }
}

// ====================================================
// PASTIKAN TABEL FORUM KOMUNITAS TERSEDIA
// ====================================================
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS community_posts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            author_name VARCHAR(150) NOT NULL,
            author_role VARCHAR(50) NOT NULL,
            category VARCHAR(80) NOT NULL,
            title VARCHAR(220) NOT NULL,
            content TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS community_comments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            post_id INT NOT NULL,
            user_id INT NOT NULL,
            author_name VARCHAR(150) NOT NULL,
            author_role VARCHAR(50) NOT NULL,
            comment_text TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // Isi 2 diskusi pembuka jika forum masih kosong
    $countPosts = (int) $pdo->query("SELECT COUNT(*) FROM community_posts")->fetchColumn();
    if ($countPosts === 0) {
        $seed = $pdo->prepare("INSERT INTO community_posts (user_id, author_name, author_role, category, title, content) VALUES (?, ?, ?, ?, ?, ?)");
        $seed->execute([
            0,
            "Koperasi Tani Gayo Mandiri",
            "Farmer",
            "Pascapanen & Pengeringan",
            "Tips menjaga kadar air green bean stabil di 11,5% saat musim hujan",
            "Halo rekan-rekan petani, di dataran tinggi Gayo bulan ini curah hujan cukup tinggi. Kami menggunakan rumah jemur UV tertutup dengan rak para-para 2 tingkat serta membalik ceri setiap 3 jam agar fermentasi tetap bersih tanpa jamur."
        ]);
        $seed->execute([
            0,
            "Nusantara Specialty Roastery",
            "Buyer",
            "Permintaan & Tren Pasar B2B",
            "Mencari pasokan Arabika Natural & Honey untuk jadwal roasting Q1 2027",
            "Kami sedang mencari mitra koperasi/petani yang memiliki stok Arabika proses Natural atau Red Honey dengan kadar air di bawah 12% dan defect di bawah 2%. Silakan cantumkan kode paspor lot Anda di kolom komentar."
        ]);
    }
} catch (PDOException $e) {
    // Abaikan jika DDL dibatasi
}

$flashMsg  = "";
$flashType = "success";

// ====================================================
// PROSES BUAT TOPIK BARU & KIRIM KOMENTAR
// ====================================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && $isLoggedIn) {
    $action = trim($_POST["action"] ?? "");

    if ($action === "new_post") {
        $category = trim($_POST["category"] ?? "Diskusi Umum");
        $title    = trim($_POST["title"] ?? "");
        $content  = trim($_POST["content"] ?? "");

        if ($title === "" || $content === "") {
            $flashMsg  = "Judul dan isi diskusi tidak boleh kosong.";
            $flashType = "error";
        } else {
            $roleLabel = ($userRole === "farmer") ? "Farmer" : "Buyer";
            $ins = $pdo->prepare("INSERT INTO community_posts (user_id, author_name, author_role, category, title, content) VALUES (?, ?, ?, ?, ?, ?)");
            $ins->execute([$userId, $userName, $roleLabel, $category, $title, $content]);
            $flashMsg = "Topik diskusi Anda berhasil diterbitkan ke Pusat Komunitas!";
        }
    }

    if ($action === "new_comment") {
        $postId      = (int) ($_POST["post_id"] ?? 0);
        $commentText = trim($_POST["comment_text"] ?? "");
        if ($postId > 0 && $commentText !== "") {
            $roleLabel = ($userRole === "farmer") ? "Farmer" : "Buyer";
            $insC = $pdo->prepare("INSERT INTO community_comments (post_id, user_id, author_name, author_role, comment_text) VALUES (?, ?, ?, ?, ?)");
            $insC->execute([$postId, $userId, $userName, $roleLabel, $commentText]);
            $flashMsg = "Balasan komentar berhasil ditambahkan.";
        }
    }
}

// ====================================================
// AMBIL SEMUA DISKUSI & KOMENTAR
// ====================================================
$posts = [];
$commentsByPost = [];

try {
    $posts = $pdo->query("SELECT * FROM community_posts ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
    $allComments = $pdo->query("SELECT * FROM community_comments ORDER BY created_at ASC")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($allComments as $c) {
        $pid = (int) $c["post_id"];
        $commentsByPost[$pid][] = $c;
    }
} catch (PDOException $e) {
    $posts = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pusat Komunitas | Harvora</title>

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

        .community-layout {
            display: grid;
            grid-template-columns: 1.55fr 1fr;
            gap: 24px;
            align-items: start;
        }

        /* KARTU DISKUSI */
        .post-card {
            background: #ffffff;
            border: 1px solid #e2eae5;
            border-radius: 20px;
            padding: 24px 26px;
            box-shadow: 0 10px 28px rgba(23, 63, 46, 0.04);
            margin-bottom: 20px;
        }

        .post-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 12px;
            flex-wrap: wrap;
        }

        .author-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .avatar-circle {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #173f2e;
            color: #d5ec76;
            font-weight: 800;
            font-size: 14px;
            display: grid;
            place-items: center;
        }

        .author-info strong {
            display: block;
            font-size: 13px;
            color: #173f2e;
        }

        .author-info span {
            font-size: 11px;
            color: #77877e;
        }

        .cat-pill {
            font-size: 11px;
            font-weight: 800;
            padding: 4px 11px;
            border-radius: 99px;
            background: #edf5ef;
            color: #217648;
        }

        .post-card h2 {
            font-family: 'Manrope', sans-serif;
            font-size: 19px;
            font-weight: 800;
            color: #173f2e;
            margin-bottom: 10px;
            line-height: 1.35;
        }

        .post-body {
            font-size: 14px;
            line-height: 1.75;
            color: #384a40;
            margin-bottom: 18px;
        }

        /* KOMENTAR */
        .comments-box {
            background: #f8fbf9;
            border: 1px solid #e6eee9;
            border-radius: 14px;
            padding: 14px 16px;
        }

        .comment-item {
            padding: 10px 0;
            border-bottom: 1px solid #e9f0ec;
            font-size: 13px;
        }

        .comment-item:last-of-type {
            border-bottom: none;
        }

        .comment-head {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 4px;
        }

        .comment-head strong {
            color: #173f2e;
            font-size: 12px;
        }

        .role-tag {
            font-size: 10px;
            font-weight: 800;
            padding: 2px 7px;
            border-radius: 99px;
            background: #e3eee7;
            color: #173f2e;
        }

        .comment-form {
            display: flex;
            gap: 8px;
            margin-top: 12px;
        }

        .comment-form input {
            flex: 1;
            padding: 9px 12px;
            border: 1.5px solid #dce6df;
            border-radius: 10px;
            font-family: inherit;
            font-size: 12px;
            outline: none;
        }

        /* FORM BUAT TOPIK BARU */
        .compose-card {
            background: #ffffff;
            border: 1px solid #e2eae5;
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 10px 28px rgba(23, 63, 46, 0.04);
        }

        .compose-card h3 {
            font-family: 'Manrope', sans-serif;
            font-size: 18px;
            font-weight: 800;
            color: #173f2e;
            margin-bottom: 6px;
        }

        .compose-card > p {
            font-size: 13px;
            color: #6c7c73;
            margin-bottom: 18px;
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
        .field-group select,
        .field-group textarea {
            width: 100%;
            padding: 10px 13px;
            border: 1.5px solid #dce6df;
            border-radius: 11px;
            font-family: inherit;
            font-size: 13px;
            outline: none;
        }

        @media (max-width: 1024px) {
            .community-layout {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 82px 18px 48px;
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
            <p class="eyebrow">HARVORA COFFEE NETWORK</p>
            <h1>Pusat Komunitas &amp; Forum B2B</h1>
            <p class="page-description">
                Ruang berbagi praktik budidaya, standar pengolahan pascapanen, dan peluang kemitraan langsung antara petani dan roastery.
            </p>
        </div>

        <a href="<?= $isLoggedIn ? 'dashboard.php' : 'index.php' ?>" class="secondary-button">
            <i data-lucide="arrow-left"></i>
            <?= $isLoggedIn ? "Kembali ke Dashboard" : "Kembali ke Beranda" ?>
        </a>
    </header>

    <?php if ($flashMsg !== ""): ?>
        <div class="flash-banner <?= $flashType ?>">
            <?= htmlspecialchars($flashMsg) ?>
        </div>
    <?php endif; ?>

    <div class="community-layout">
        <!-- DAFTAR DISKUSI -->
        <div>
            <?php foreach ($posts as $p): 
                $pid = (int) $p["id"];
                $pComments = $commentsByPost[$pid] ?? [];
                $initial = strtoupper(substr(trim($p["author_name"]), 0, 1));
            ?>
                <article class="post-card">
                    <div class="post-meta">
                        <div class="author-info">
                            <div class="avatar-circle"><?= htmlspecialchars($initial) ?></div>
                            <div>
                                <strong><?= htmlspecialchars($p["author_name"]) ?></strong>
                                <span><?= htmlspecialchars($p["author_role"] === "Farmer" ? "Petani / Koperasi" : "Pembeli / Roastery B2B") ?></span>
                            </div>
                        </div>
                        <span class="cat-pill"><?= htmlspecialchars($p["category"]) ?></span>
                    </div>

                    <h2><?= htmlspecialchars($p["title"]) ?></h2>
                    <div class="post-body">
                        <?= nl2br(htmlspecialchars($p["content"])) ?>
                    </div>

                    <div class="comments-box">
                        <div style="font-size:11px; font-weight:800; color:#6c7c73; margin-bottom:8px;">
                            BALASAN DISKUSI (<?= count($pComments) ?>)
                        </div>

                        <?php foreach ($pComments as $cm): ?>
                            <div class="comment-item">
                                <div class="comment-head">
                                    <strong><?= htmlspecialchars($cm["author_name"]) ?></strong>
                                    <span class="role-tag"><?= htmlspecialchars($cm["author_role"]) ?></span>
                                </div>
                                <p style="color:#34473d; line-height:1.55;"><?= htmlspecialchars($cm["comment_text"]) ?></p>
                            </div>
                        <?php endforeach; ?>

                        <?php if ($isLoggedIn): ?>
                            <form method="POST" action="community.php" class="comment-form">
                                <input type="hidden" name="action" value="new_comment">
                                <input type="hidden" name="post_id" value="<?= $pid ?>">
                                <input type="text" name="comment_text" placeholder="Tulis tanggapan atau cantumkan kode paspor lot..." required>
                                <button type="submit" class="primary-button" style="padding:8px 14px; font-size:12px;">Kirim</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <!-- SIDEBAR BUAT DISKUSI BARU -->
        <aside>
            <div class="compose-card">
                <h3>Mulai Topik Diskusi</h3>
                <p>Bagikan pengalaman panen atau ajukan kebutuhan pasokan kopi Anda ke komunitas.</p>

                <?php if (!$isLoggedIn): ?>
                    <p style="font-size:13px; color:#5b6d63; margin-bottom:14px;">
                        Silakan masuk ke akun Harvora terlebih dahulu untuk membuat topik diskusi baru atau membalas komentar.
                    </p>
                    <a href="auth/page.php?portal=Farmer" class="primary-button" style="width:100%;">
                        Masuk / Daftar Akun
                    </a>
                <?php else: ?>
                    <form method="POST" action="community.php">
                        <input type="hidden" name="action" value="new_post">

                        <div class="field-group">
                            <label for="category">Kategori Topik</label>
                            <select id="category" name="category">
                                <option value="Pascapanen & Pengeringan">Pascapanen &amp; Pengeringan</option>
                                <option value="Permintaan & Tren Pasar B2B">Permintaan &amp; Tren Pasar B2B</option>
                                <option value="Budidaya & Varietas Kopi">Budidaya &amp; Varietas Kopi</option>
                                <option value="Standar Mutu & Cupping">Standar Mutu &amp; Cupping</option>
                            </select>
                        </div>

                        <div class="field-group">
                            <label for="title">Judul Diskusi</label>
                            <input type="text" id="title" name="title" placeholder="mis. Perbandingan fermentasi 24 jam vs 48 jam pada Arabika" required>
                        </div>

                        <div class="field-group">
                            <label for="content">Isi Pesan</label>
                            <textarea id="content" name="content" rows="5" placeholder="Tuliskan detail pengalaman, pertanyaan, atau spesifikasi kopi yang dicari..." required></textarea>
                        </div>

                        <button type="submit" class="lime-button" style="width:100%; height:44px; font-size:13px;">
                            <i data-lucide="message-square-plus"></i>
                            Terbitkan Diskusi
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </aside>
    </div>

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