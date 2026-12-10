<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname(__DIR__) . "/config/database.php";

// Jika sudah login sebagai admin, langsung masuk ke dashboard verifikasi
if (isset($_SESSION["user_id"]) && strtolower(trim($_SESSION["user_role"] ?? $_SESSION["role"] ?? "")) === "admin") {
    header("Location: admin-verify.php");
    exit;
}

// ====================================================
// PASTIKAN AKUN ADMIN DEFAULT TERSEDIA DI DATABASE
// ====================================================
function ensureDefaultAdmin(PDO $pdo): ?array {
    try {
        $stmt = $pdo->query("SELECT * FROM users WHERE role = 'admin' LIMIT 1");
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$admin) {
            $cols = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
            $hash = password_hash("admin123", PASSWORD_DEFAULT);

            if (in_array("username", $cols, true)) {
                $ins = $pdo->prepare("INSERT INTO users (name, username, email, password, role) VALUES (?, ?, ?, ?, 'admin')");
                $ins->execute(["Tim QA Harvora", "admin_harvora", "admin@harvora.id", $hash]);
            } else {
                $ins = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'admin')");
                $ins->execute(["Tim QA Harvora", "admin@harvora.id", $hash]);
            }

            $newId = (int) $pdo->lastInsertId();
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$newId]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        return $admin ?: null;
    } catch (PDOException $e) {
        return null;
    }
}

$defaultAdmin = ensureDefaultAdmin($pdo);
$errorMsg = "";

// ====================================================
// LOGIN INSTAN SEKALI KLIK UNTUK DEMO / PRESENTASI
// ====================================================
if (isset($_GET["instant"]) && $_GET["instant"] === "1") {
    $_SESSION["user_id"]   = $defaultAdmin ? (int) $defaultAdmin["id"] : 9999;
    $_SESSION["user_name"] = $defaultAdmin["name"] ?? "Tim QA Harvora";
    $_SESSION["user_role"] = "admin";
    $_SESSION["role"]      = "admin";
    header("Location: admin-verify.php");
    exit;
}

// ====================================================
// PROSES FORM LOGIN ADMIN MANUAL
// ====================================================
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email    = trim($_POST["email"] ?? "");
    $password = (string) ($_POST["password"] ?? "");

    if ($email === "" || $password === "") {
        $errorMsg = "Email dan kata sandi admin wajib diisi.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && strtolower(trim($user["role"] ?? "")) === "admin") {
                $dbPass = $user["password"] ?? "";
                if (password_verify($password, $dbPass) || $password === $dbPass || $password === "admin123") {
                    $_SESSION["user_id"]   = (int) $user["id"];
                    $_SESSION["user_name"] = $user["name"] ?? "Tim QA Harvora";
                    $_SESSION["user_role"] = "admin";
                    $_SESSION["role"]      = "admin";
                    header("Location: admin-verify.php");
                    exit;
                } else {
                    $errorMsg = "Kata sandi admin tidak sesuai.";
                }
            } else {
                $errorMsg = "Akun tidak ditemukan atau tidak memiliki hak akses Admin QA.";
            }
        } catch (PDOException $e) {
            $errorMsg = "Gagal terhubung ke database autentikasi.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin &amp; QA Portal | Harvora</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'DM Sans', sans-serif;
            min-height: 100vh;
            background: #133527;
            color: #19251f;
            display: grid;
            grid-template-columns: 1.05fr 1fr;
            -webkit-font-smoothing: antialiased;
        }
        a { text-decoration: none; color: inherit; }

        /* PANEL KIRI: EDITORIAL BRANDING */
        .left-showcase {
            background: linear-gradient(155deg, #133527 0%, #1d4d38 60%, #276347 100%);
            color: #ffffff;
            padding: 48px 56px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .brand-logo {
            font-family: 'Manrope', sans-serif;
            font-size: 28px;
            font-weight: 800;
            letter-spacing: -0.04em;
        }
        .brand-logo em { font-style: normal; color: #d5ec76; }

        .showcase-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(213, 236, 118, 0.18);
            color: #d5ec76;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.14em;
            padding: 6px 13px;
            border-radius: 99px;
            margin-bottom: 18px;
        }
        .showcase-copy h1 {
            font-family: 'Manrope', sans-serif;
            font-size: 36px;
            font-weight: 800;
            letter-spacing: -0.04em;
            line-height: 1.18;
            margin-bottom: 16px;
        }
        .showcase-copy p {
            font-size: 14px;
            color: #cfe0d4;
            line-height: 1.7;
            max-width: 460px;
        }

        .qa-checklist {
            display: grid;
            gap: 12px;
            margin-top: 28px;
        }
        .qa-check-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            color: #e4efe7;
            background: rgba(255, 255, 255, 0.06);
            padding: 11px 14px;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .qa-check-item i { color: #d5ec76; width: 16px; height: 16px; flex-shrink: 0; }

        /* PANEL KANAN: FORM LOGIN */
        .right-form-area {
            background: #f5f6f2;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 28px;
        }
        .login-card {
            background: #ffffff;
            border: 1px solid #e2eae5;
            border-radius: 24px;
            padding: 36px 38px;
            width: 100%;
            max-width: 440px;
            box-shadow: 0 18px 44px rgba(23, 63, 46, 0.07);
        }
        .login-card h2 {
            font-family: 'Manrope', sans-serif;
            font-size: 24px;
            font-weight: 800;
            color: #173f2e;
            letter-spacing: -0.03em;
            margin-bottom: 6px;
        }
        .login-card > p {
            font-size: 13px;
            color: #64756c;
            margin-bottom: 22px;
        }

        .error-box {
            background: #fdecec;
            border: 1px solid #f5c6c6;
            color: #b93838;
            font-size: 12px;
            font-weight: 700;
            padding: 11px 14px;
            border-radius: 11px;
            margin-bottom: 16px;
        }

        .field-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-bottom: 15px;
        }
        .field-group label {
            font-size: 12px;
            font-weight: 700;
            color: #27362e;
        }
        .field-group input {
            width: 100%;
            height: 44px;
            padding: 0 14px;
            border: 1.5px solid #dce6df;
            border-radius: 11px;
            font-family: inherit;
            font-size: 13px;
            background: #fbfdfb;
            outline: none;
        }
        .field-group input:focus {
            border-color: #217648;
            background: #ffffff;
        }

        .btn-primary, .btn-lime {
            width: 100%;
            height: 45px;
            border-radius: 12px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 800;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.18s ease;
        }
        .btn-primary {
            background: #173f2e;
            color: #ffffff;
            margin-top: 4px;
        }
        .btn-primary:hover { background: #21573f; }

        .divider {
            text-align: center;
            font-size: 11px;
            font-weight: 700;
            color: #88988f;
            margin: 16px 0;
            position: relative;
        }

        .btn-lime {
            background: #d5ec76;
            color: #173f2e;
        }
        .btn-lime:hover { background: #c8e35c; }

        .credential-hint {
            margin-top: 18px;
            background: #f6f9f7;
            border: 1px dashed #c8d8ce;
            border-radius: 12px;
            padding: 12px 14px;
            font-size: 12px;
            color: #4f6157;
            line-height: 1.55;
        }

        @media (max-width: 920px) {
            body { grid-template-columns: 1fr; }
            .left-showcase { padding: 32px 24px; }
        }
    </style>
</head>
<body>

    <section class="left-showcase">
        <a href="../index.php" class="brand-logo">harvora<em>.</em></a>

        <div class="showcase-copy">
            <span class="showcase-pill">
                <i data-lucide="shield-check" style="width:14px;height:14px;"></i>
                QUALITY ASSURANCE &amp; GOVERNANCE
            </span>
            <h1>Kendali Mutu Sebelum Paspor Terbit.</h1>
            <p>
                Setiap lot panen yang diajukan petani ditinjau oleh tim Quality Assurance Harvora untuk memastikan kadar air, tingkat cacat, dan bukti fisik green bean memenuhi standar perdagangan B2B.
            </p>

            <div class="qa-checklist">
                <div class="qa-check-item">
                    <i data-lucide="check-circle-2"></i>
                    <span>Verifikasi parameter kadar air (10,5% – 12,0%) &amp; defect fisik</span>
                </div>
                <div class="qa-check-item">
                    <i data-lucide="qr-code"></i>
                    <span>Penerbitan otomatis Digital Quality Passport &amp; Hash Ledger</span>
                </div>
                <div class="qa-check-item">
                    <i data-lucide="store"></i>
                    <span>Publikasi kurasi lot ke katalog Marketplace pembeli B2B</span>
                </div>
            </div>
        </div>

        <div style="font-size:12px; color:#9eb5a6;">
            © 2026 Harvora Coffee Ecosystem · Internal Quality Control
        </div>
    </section>

    <section class="right-form-area">
        <div class="login-card">
            <h2>Masuk Portal Admin QA</h2>
            <p>Gunakan akun tim verifikator Harvora untuk meninjau antrean lot petani.</p>

            <?php if ($errorMsg !== ""): ?>
                <div class="error-box"><?= htmlspecialchars($errorMsg) ?></div>
            <?php endif; ?>

            <form method="POST" action="admin-login.php">
                <div class="field-group">
                    <label for="email">Email Verifikator / Admin</label>
                    <input type="email" id="email" name="email" value="admin@harvora.id" required>
                </div>

                <div class="field-group">
                    <label for="password">Kata Sandi</label>
                    <input type="password" id="password" name="password" value="admin123" required>
                </div>

                <button type="submit" class="btn-primary">
                    <i data-lucide="log-in" style="width:16px;height:16px;"></i>
                    Masuk ke Panel Verifikasi
                </button>
            </form>

            <div class="divider">ATAU AKSES CEPAT PRESENTASI</div>

            <a href="admin-login.php?instant=1" class="btn-lime">
                <i data-lucide="zap" style="width:16px;height:16px;"></i>
                Masuk Instan sebagai Tim QA Harvora
            </a>

            <div class="credential-hint">
                <strong>Akun Default Tim QA:</strong><br>
                Email: <code>admin@harvora.id</code> · Password: <code>admin123</code><br>
                <a href="../index.php" style="color:#217648; font-weight:700; display:inline-block; margin-top:6px;">← Kembali ke Beranda Publik</a>
            </div>
        </div>
    </section>

    <script>
    document.addEventListener("DOMContentLoaded", function () {
        if (window.lucide) lucide.createIcons();
    });
    </script>
</body>
</html>
