
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isLoggedIn = isset($_SESSION["user_id"]);
$userName   = $_SESSION["user_name"] ?? $_SESSION["name"] ?? "Pengguna";
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f4f2e9">
  <meta name="description" content="Harvora menghubungkan kualitas kopi, asal-usul, dan pasar melalui satu ekosistem yang lebih transparan.">
  <title>Harvora — Every Bean Has a Story</title>
  <link rel="stylesheet" href="assets/css/editorial.css?v=4">
</head>
<body>

  <!-- HEADER -->
  <header class="site-header">
    <a class="brand" href="#home" aria-label="Harvora home">
      <svg class="brand-mark" viewBox="0 0 64 74" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <path d="M10 10V64H18V41H46V64H54V10H46V33H18V10H10Z" fill="#173f2e"/>
        <path d="M32 21C25.5 21 21 26.2 21 33.5C21 40.8 25.5 46 32 46C38.5 46 43 40.8 43 33.5C43 26.2 38.5 21 32 21ZM32 26C33.4 29.8 33.4 37.2 32 41C30.6 37.2 30.6 29.8 32 26Z" fill="#a2b85b"/>
      </svg>
      <span class="brand-name">harvora<span class="brand-dot">.</span></span>
    </a>

    <div class="header-actions">
      <a href="marketplace.php" class="nav-text-link">Marketplace</a>
      <a href="passport.php" class="nav-text-link">Cek Paspor</a>

      <div class="language-switch" aria-label="Language selector">
        <button class="lang-btn active" type="button" data-lang="id" aria-pressed="true">ID</button>
        <span class="lang-divider">/</span>
        <button class="lang-btn" type="button" data-lang="en" aria-pressed="false">EN</button>
      </div>

      <?php if ($isLoggedIn): ?>
        <a href="dashboard.php" class="button button-dark button-small">
          Buka Workspace (<?= htmlspecialchars(explode(" ", $userName)[0]) ?>)
        </a>
      <?php else: ?>
        <a href="auth/page.php?portal=Farmer" class="text-button" data-i18n="login">Masuk</a>
        <a href="auth/page.php?portal=Farmer" class="button button-dark button-small" data-i18n="signup">Daftar</a>
      <?php endif; ?>
    </div>
  </header>

  <main id="home">

    <!-- HERO -->
    <section class="hero">
      <div class="hero-copy">
        <p class="eyebrow">
          <span class="eyebrow-line"></span>
          <span data-i18n="heroEyebrow">PERSPEKTIF BARU UNTUK KOPI INDONESIA</span>
        </p>

        <h1 data-i18n="heroTitle">Every bean<br>has a <em>story.</em></h1>

        <p class="hero-description" data-i18n="heroDescription">
          Mengenal kopi lebih jauh dari sekadar rasa. Menelusuri asal-usul,
          memahami kualitas, dan membuka peluang yang lebih baik bagi setiap
          pelaku di dalamnya.
        </p>

        <div class="hero-actions">
          <a class="button button-lime" href="#story" data-i18n="discover">
            Jelajahi Harvora <span aria-hidden="true">↘</span>
          </a>
          <a class="button button-dark" href="marketplace.php">Lihat Katalog Kopi</a>
        </div>
      </div>

      <div class="hero-art" role="img" aria-label="Ilustrasi editorial buah kopi, daun, dan biji kopi">
        <div class="hero-art-label label-top">INDONESIA <span>—</span> COFFEE ORIGIN</div>
        <div class="sun-disc"></div>
        <div class="leaf leaf-one"></div>
        <div class="leaf leaf-two"></div>
        <div class="branch branch-one"></div>
        <div class="cherry cherry-one"></div>
        <div class="cherry cherry-two"></div>
        <div class="cherry cherry-three"></div>
        <div class="bean bean-one"></div>
        <div class="bean bean-two"></div>
        <div class="bean bean-three"></div>
        <div class="bean bean-four"></div>
        <div class="hero-art-stamp"><span>H</span><small>TRACE<br>THE ORIGIN</small></div>
        <div class="hero-art-label label-bottom">01 / THE BEGINNING</div>
      </div>

      <div class="hero-bottom">
        <span data-i18n="scroll">GULIR UNTUK MENJELAJAH</span>
        <span class="scroll-line"></span>
        <span>01 — 04</span>
      </div>
    </section>

    <!-- CINEMATIC COFFEE JOURNEY -->
    <section class="coffee-journey" id="coffee-journey">
      <div class="journey-sticky">

        <div class="journey-background"></div>

        <div class="journey-heading">
          <p class="journey-eyebrow">FROM ORIGIN TO EXPERIENCE</p>
          <h2 id="journey-title">It starts with<br><em>a single tree.</em></h2>
          <p id="journey-description">
            Setiap perjalanan kopi dimulai dari alam, tumbuh melalui proses,
            dan membawa cerita hingga ke tangan penikmatnya.
          </p>
        </div>

        <div class="journey-scene">

          <div class="journey-sun"></div>

          <!-- POHON KOPI -->
          <div class="journey-tree" id="journey-tree">
            <div class="tree-trunk"></div>
            <div class="tree-branch branch-left"></div>
            <div class="tree-branch branch-right"></div>

            <div class="tree-leaf leaf-a"></div>
            <div class="tree-leaf leaf-b"></div>
            <div class="tree-leaf leaf-c"></div>
            <div class="tree-leaf leaf-d"></div>
            <div class="tree-leaf leaf-e"></div>
            <div class="tree-leaf leaf-f"></div>
          </div>

          <!-- BUAH CERI KOPI -->
          <div class="journey-cherries" id="journey-cherries">
            <span class="tree-cherry cherry-a"></span>
            <span class="tree-cherry cherry-b"></span>
            <span class="tree-cherry cherry-c"></span>
            <span class="tree-cherry cherry-d"></span>
            <span class="tree-cherry cherry-e"></span>
            <span class="tree-cherry cherry-f"></span>
          </div>

          <!-- GREEN BEANS -->
          <div class="journey-beans green-beans" id="green-beans">
            <span class="journey-bean"></span>
            <span class="journey-bean"></span>
            <span class="journey-bean"></span>
            <span class="journey-bean"></span>
            <span class="journey-bean"></span>
            <span class="journey-bean"></span>
          </div>

          <!-- ROASTED BEANS -->
          <div class="journey-beans roasted-beans" id="roasted-beans">
            <span class="journey-bean"></span>
            <span class="journey-bean"></span>
            <span class="journey-bean"></span>
            <span class="journey-bean"></span>
            <span class="journey-bean"></span>
            <span class="journey-bean"></span>
          </div>

          <!-- PRODUK AKHIR -->
          <div class="journey-product" id="journey-product">
            <div class="product-package">
              <div class="package-top"></div>
              <div class="package-logo">H.</div>
              <div class="package-line"></div>
              <div class="package-name">HARVORA</div>
              <div class="package-subtitle">SINGLE ORIGIN COFFEE</div>
              <div class="package-origin">INDONESIA · 100% ARABICA</div>
              <div class="package-bottom"></div>
            </div>
          </div>

        </div>

        <div class="journey-footer">
          <span id="journey-step">01 / THE ORIGIN</span>
          <div class="journey-progress">
            <span id="journey-progress-bar"></span>
          </div>
          <span>05 / THE EXPERIENCE</span>
        </div>

      </div>
    </section>

    <!-- 01 / THE CONTEXT -->
    <section class="intro section-pad" id="story">
      <div class="section-index">01 <span>/ THE CONTEXT</span></div>

      <div class="intro-grid">
        <div>
          <p class="eyebrow dark-eyebrow" data-i18n="contextEyebrow">CERITA KOPI INDONESIA</p>
          <h2 data-i18n="contextTitle">
            Kopi Indonesia punya potensi besar.
            <em>Tapi potensinya belum selalu terlihat.</em>
          </h2>
        </div>

        <div class="intro-body">
          <p data-i18n="contextBody">
            Indonesia dikenal sebagai salah satu negara penghasil kopi.
            Namun, potensi tersebut belum selalu tercermin pada nilai yang
            diterima petani dan kepercayaan pembeli. Informasi kualitas,
            asal-usul, dan perjalanan setiap lot masih dapat tersebar atau
            tidak tercatat secara konsisten.
          </p>
          <p class="small-note" data-i18n="contextNote">
            Tantangannya bukan sekadar menghasilkan kopi, tetapi memastikan
            kualitasnya dapat diukur, dibuktikan, dan dikenali oleh pasar.
          </p>
        </div>
      </div>
    </section>

    <!-- 02 / THE CHALLENGE -->
    <section class="problem" id="problem">
      <div class="problem-heading section-pad">
        <div class="section-index light-index">02 <span>/ THE CHALLENGE — MASALAH</span></div>
        <p class="eyebrow light-eyebrow" data-i18n="problemEyebrow">KESENJANGAN ANTARA POTENSI DAN NILAI</p>
        <h2 data-i18n="problemTitle">Good coffee deserves<br><em>to be understood.</em></h2>
        <p class="problem-lead" data-i18n="problemLead">
          Di balik potensi kopi Indonesia, ada tantangan yang membuat kualitas
          dan nilai kopi belum selalu tersampaikan secara utuh.
        </p>
      </div>

      <div class="problem-cards section-pad">
        <article class="problem-card">
          <div class="problem-visual visual-quality">
            <div class="visual-number">01</div>
            <div class="sack sack-a"></div><div class="sack sack-b"></div>
            <div class="scatter-beans"></div>
            <span class="visual-tag" data-i18n="visualQuality">VARIASI KUALITAS</span>
          </div>
          <div class="problem-card-copy">
            <span class="card-kicker" data-i18n="problemOneKicker">KUALITAS</span>
            <h3 data-i18n="problemOneTitle">Kualitas belum terstandarisasi.</h3>
            <p data-i18n="problemOneBody">
              Pengukuran dan pencatatan kualitas belum selalu dilakukan dengan
              cara yang seragam. Akibatnya, karakter setiap lot kopi lebih
              sulit dibandingkan secara objektif.
            </p>
          </div>
        </article>

        <article class="problem-card">
          <div class="problem-visual visual-origin">
            <div class="visual-number">02</div>
            <div class="origin-map">
              <span class="map-pin pin-a"></span>
              <span class="map-pin pin-b"></span>
              <span class="map-path"></span>
            </div>
            <div class="origin-ticket">
              <b>LOT / 024</b>
              <span>ORIGIN UNKNOWN</span>
              <i></i><i></i><i></i>
            </div>
            <span class="visual-tag" data-i18n="visualOrigin">CELAH KETERTELUSURAN</span>
          </div>
          <div class="problem-card-copy">
            <span class="card-kicker" data-i18n="problemTwoKicker">KETERTELUSURAN</span>
            <h3 data-i18n="problemTwoTitle">Asal-usul belum terlacak optimal.</h3>
            <p data-i18n="problemTwoBody">
              Informasi perjalanan kopi dari kebun hingga pembeli dapat
              terpisah di banyak pihak. Riwayat lot pun belum selalu mudah
              ditelusuri.
            </p>
          </div>
        </article>

        <article class="problem-card">
          <div class="problem-visual visual-market">
            <div class="visual-number">03</div>
            <div class="market-sun"></div>
            <div class="market-hill hill-one"></div>
            <div class="market-hill hill-two"></div>
            <div class="market-route"></div>
            <span class="visual-tag" data-i18n="visualMarket">AKSES PASAR</span>
          </div>
          <div class="problem-card-copy">
            <span class="card-kicker" data-i18n="problemThreeKicker">AKSES PASAR</span>
            <h3 data-i18n="problemThreeTitle">Akses pasar masih terbatas.</h3>
            <p data-i18n="problemThreeBody">
              Ketika bukti kualitas dan informasi produk belum kuat, petani
              dan koperasi lebih sulit menunjukkan nilai kopi kepada calon
              pembeli.
            </p>
          </div>
        </article>
      </div>

      <div class="problem-foot section-pad">
        <span data-i18n="problemFoot">MASALAHNYA BUKAN KURANGNYA POTENSI.</span>
        <strong data-i18n="problemFootStrong">TETAPI KONEKSI YANG BELUM TERBANGUN.</strong>
      </div>
    </section>

    <!-- 03 / THE ANSWER -->
    <section class="solution section-pad" id="solution">
      <div class="section-index">03 <span>/ THE ANSWER — SOLUSI</span></div>

      <div class="solution-top">
        <div>
          <p class="eyebrow dark-eyebrow" data-i18n="solutionEyebrow">MEMPERKENALKAN SOLUSI</p>
          <h2 data-i18n="solutionTitle">Meet <em>Harvora.</em></h2>
        </div>
        <p class="solution-lead" data-i18n="solutionLead">
          Satu ekosistem digital untuk membantu kualitas kopi tercatat,
          terverifikasi, dan terhubung dengan pasar.
        </p>
      </div>

      <div class="solution-feature">
        <div class="solution-brand-panel">
          <svg class="solution-logo" viewBox="0 0 64 74" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M10 10V64H18V41H46V64H54V10H46V33H18V10H10Z" fill="#f4f2e9"/>
            <path d="M32 21C25.5 21 21 26.2 21 33.5C21 40.8 25.5 46 32 46C38.5 46 43 40.8 43 33.5C43 26.2 38.5 21 32 21ZM32 26C33.4 29.8 33.4 37.2 32 41C30.6 37.2 30.6 29.8 32 26Z" fill="#d5ec76"/>
          </svg>

          <span class="solution-wordmark">harvora<span>.</span></span>
          <span class="brand-manifesto" data-i18n="manifesto">
            KUALITAS YANG DAPAT DITELUSURI.<br>ASAL-USUL YANG DAPAT DIPERCAYA.
          </span>
          <span class="brand-coordinate">INDONESIA · COFFEE ECOSYSTEM</span>
        </div>

        <div class="solution-copy">
          <p class="eyebrow light-eyebrow" data-i18n="whatIsHarvora">APA ITU HARVORA?</p>
          <h3 data-i18n="solutionStatement">Membawa transparansi ke setiap perjalanan kopi.</h3>
          <p data-i18n="solutionBody">
            Harvora adalah platform yang mengintegrasikan pencatatan data
            kualitas, penerbitan Digital Quality Passport berbasis QR Code
            &amp; Blockchain, serta koneksi langsung antara petani dengan
            pembeli B2B.
          </p>

          <?php if ($isLoggedIn): ?>
            <a class="button button-lime" href="dashboard.php">
              Masuk ke Dashboard <span>↗</span>
            </a>
          <?php else: ?>
            <a class="button button-lime" href="auth/page.php?portal=Farmer">
              <span data-i18n="joinHarvora">Bergabung dengan Harvora</span>
              <span aria-hidden="true">↗</span>
            </a>
          <?php endif; ?>
        </div>
      </div>

      <div class="pillars-heading">
        <p class="eyebrow dark-eyebrow" data-i18n="pillarsEyebrow">CARA KERJA HARVORA</p>
        <h3 data-i18n="pillarsTitle">Tiga langkah. Satu perjalanan yang terhubung.</h3>
      </div>

      <div class="pillars">
        <article class="pillar">
          <span class="pillar-number">01</span>
          <div class="pillar-icon icon-measure"><span></span><i></i><b></b></div>
          <h4 data-i18n="measureTitle">Measure</h4>
          <p data-i18n="measureBody">
            Data kualitas (kadar air, defect, varietas, dan proses) dicatat
            secara terstruktur untuk setiap lot kopi.
          </p>
          <span class="pillar-caption" data-i18n="measureCaption">CATAT KUALITAS</span>
        </article>

        <article class="pillar">
          <span class="pillar-number">02</span>
          <div class="pillar-icon icon-verify"><span></span><i></i><b></b></div>
          <h4 data-i18n="verifyTitle">Verify</h4>
          <p data-i18n="verifyBody">
            Informasi diperiksa dan diterbitkan sebagai Digital Quality
            Passport ber-QR Code dengan jejak Blockchain.
          </p>
          <span class="pillar-caption" data-i18n="verifyCaption">BANGUN KEPERCAYAAN</span>
        </article>

        <article class="pillar">
          <span class="pillar-number">03</span>
          <div class="pillar-icon icon-connect"><span></span><i></i><b></b></div>
          <h4 data-i18n="connectTitle">Connect</h4>
          <p data-i18n="connectBody">
            Petani terhubung langsung dengan roastery &amp; buyer B2B melalui
            sistem Request Quotation (RFQ) yang transparan.
          </p>
          <span class="pillar-caption" data-i18n="connectCaption">JANGKAU PASAR</span>
        </article>
      </div>
    </section>

    <!-- 04 / FIELD RESEARCH -->
    <section class="survey-section section-pad" id="survey">
      <div class="section-index">04 <span>/ FIELD RESEARCH — DOKUMENTASI SURVEI KOPI</span></div>

      <div class="survey-head">
        <div>
          <p class="eyebrow dark-eyebrow">TEMUAN LAPANGAN &amp; VALIDASI EKOSISTEM</p>
          <h2>Dokumentasi <em>Survei Kopi.</em></h2>
        </div>
        <p>
          Ringkasan hasil observasi langsung ke kebun petani, unit pengolahan
          pascapanen, serta wawancara pelaku roastery B2B.
        </p>
      </div>

      <div class="survey-grid">
        <article class="survey-card">
          <div>
            <span class="survey-badge">SURVEI 01 · HULU &amp; KEBUN</span>
            <h3>Pencatatan Pascapanen di Tingkat Petani</h3>
            <p>
              Mayoritas petani masih mencatat hasil panen dan kadar air secara
              manual di buku tulis terpisah, sehingga menyulitkan saat
              negosiasi harga dengan pembeli grosir.
            </p>
          </div>
          <div class="survey-metric">
            <span>Temuan Kunci</span>
            <strong>82% Belum Punya Log Digital</strong>
          </div>
        </article>

        <article class="survey-card">
          <div>
            <span class="survey-badge">SURVEI 02 · KOPERASI &amp; PROSESOR</span>
            <h3>Standarisasi Mutu &amp; Kadar Air</h3>
            <p>
              Lot dengan kadar air terukur (10,5%–12%) dan informasi varietas
              yang jelas memiliki nilai tawar 18%–25% lebih tinggi di pasar
              specialty dibandingkan lot curah tanpa identitas.
            </p>
          </div>
          <div class="survey-metric">
            <span>Potensi Kenaikan Nilai</span>
            <strong>+22% Margin Harga Jual</strong>
          </div>
        </article>

        <article class="survey-card">
          <div>
            <span class="survey-badge">SURVEI 03 · ROASTERY &amp; BUYER B2B</span>
            <h3>Kebutuhan Ketertelusuran Pasokan</h3>
            <p>
              Pelaku roastery membutuhkan kepastian tanggal panen, metode
              proses (Natural, Honey, Washed), dan riwayat lot sebelum
              mengajukan pemesanan skala B2B.
            </p>
          </div>
          <div class="survey-metric">
            <span>Prioritas Buyer</span>
            <strong>Paspor Kualitas &amp; QR Code</strong>
          </div>
        </article>
      </div>
    </section>

    <!-- CLOSING -->
    <section class="closing">
      <div class="closing-art" aria-hidden="true">
        <div class="closing-bean bean-x"></div>
        <div class="closing-bean bean-y"></div>
        <div class="closing-leaf"></div>
      </div>

      <div class="closing-content">
        <p class="eyebrow light-eyebrow" data-i18n="closingEyebrow">
          LANGKAH BERIKUTNYA DIMULAI DI SINI
        </p>
        <h2 data-i18n="closingTitle">Let's make every<br>bean <em>count.</em></h2>
        <p data-i18n="closingBody">
          Bergabunglah dalam ekosistem kopi yang lebih transparan dan saling terhubung.
        </p>

        <div class="closing-actions">
          <?php if ($isLoggedIn): ?>
            <a class="button button-lime" href="dashboard.php">
              Buka Dashboard <span>↗</span>
            </a>
          <?php else: ?>
            <a class="button button-lime" href="auth/page.php?portal=Farmer">
              <span data-i18n="signup">Daftar Sekarang</span><span>↗</span>
            </a>
            <a class="button button-outline" href="auth/page.php?portal=Buyer" data-i18n="login">
              Masuk Akun
            </a>
          <?php endif; ?>
        </div>
      </div>

      <!-- FOOTER -->
      <footer class="site-footer">
        <a class="brand brand-footer" href="#home">
          <svg class="brand-mark" viewBox="0 0 64 74" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M10 10V64H18V41H46V64H54V10H46V33H18V10H10Z" fill="#f4f2e9"/>
            <path d="M32 21C25.5 21 21 26.2 21 33.5C21 40.8 25.5 46 32 46C38.5 46 43 40.8 43 33.5C43 26.2 38.5 21 32 21ZM32 26C33.4 29.8 33.4 37.2 32 41C30.6 37.2 30.6 29.8 32 26Z" fill="#d5ec76"/>
          </svg>
          <span class="brand-name">harvora<span class="brand-dot">.</span></span>
        </a>

        <span data-i18n="footerLine">
          Perjalanan yang lebih transparan untuk kopi Indonesia.
        </span>
        <span>© 2026 HARVORA</span>
      </footer>
    </section>

  </main>

  <!-- LANGUAGE SWITCHER -->
  <script>
  document.addEventListener("DOMContentLoaded", function () {
    const i18nEn = {
      heroEyebrow: "A NEW PERSPECTIVE ON INDONESIAN COFFEE",
      heroTitle: "Every bean<br>has a <em>story.</em>",
      heroDescription: "Coffee is more than a taste. Discover its origin, understand its quality, and unlock better opportunities for everyone across the supply chain.",
      discover: "Discover Harvora ↘",
      scroll: "SCROLL TO EXPLORE",
      contextEyebrow: "THE INDONESIAN COFFEE STORY",
      contextTitle: "Indonesian coffee has great potential. <em>But its full value is not always visible.</em>",
      problemEyebrow: "A GAP BETWEEN POTENTIAL & VALUE",
      problemTitle: "Good coffee deserves<br><em>to be understood.</em>",
      solutionEyebrow: "INTRODUCING THE SOLUTION",
      solutionTitle: "Meet <em>Harvora.</em>",
      closingEyebrow: "YOUR NEXT CHAPTER STARTS HERE",
      closingTitle: "Let's make every<br>bean <em>count.</em>"
    };

    const i18nId = {};

    document.querySelectorAll("[data-i18n]").forEach(el => {
      i18nId[el.dataset.i18n] = el.innerHTML;
    });

    document.querySelectorAll(".lang-btn").forEach(btn => {
      btn.addEventListener("click", () => {
        const lang = btn.dataset.lang;

        document.querySelectorAll(".lang-btn").forEach(b => {
          b.classList.toggle("active", b === btn);
          b.setAttribute("aria-pressed", String(b === btn));
        });

        const dict = lang === "en" ? i18nEn : i18nId;

        document.querySelectorAll("[data-i18n]").forEach(el => {
          const key = el.dataset.i18n;
          if (dict[key]) el.innerHTML = dict[key];
        });
      });
    });
  });
  </script>

  <!-- GSAP SCROLL ANIMATION -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.14.2/gsap.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.14.2/ScrollTrigger.min.js"></script>

  <script>
  document.addEventListener("DOMContentLoaded", function () {
    if (typeof gsap === "undefined" || typeof ScrollTrigger === "undefined") {
      console.warn("GSAP atau ScrollTrigger belum berhasil dimuat.");
      return;
    }

    gsap.registerPlugin(ScrollTrigger);

    const section = document.querySelector(".coffee-journey");
    const tree = document.querySelector("#journey-tree");
    const cherries = document.querySelector("#journey-cherries");
    const greenBeans = document.querySelector("#green-beans");
    const roastedBeans = document.querySelector("#roasted-beans");
    const product = document.querySelector("#journey-product");

    const title = document.querySelector("#journey-title");
    const description = document.querySelector("#journey-description");
    const step = document.querySelector("#journey-step");
    const progress = document.querySelector("#journey-progress-bar");

    if (!section || !tree || !cherries || !greenBeans || !roastedBeans || !product) {
      return;
    }

    const stages = [
      {
        title: "It starts with<br><em>a single tree.</em>",
        description: "Setiap perjalanan kopi dimulai dari alam. Pohon kopi tumbuh dan menghasilkan buah yang menyimpan potensi.",
        step: "01 / THE COFFEE TREE"
      },
      {
        title: "A fruit full of<br><em>possibilities.</em>",
        description: "Buah ceri kopi dipanen ketika mencapai kematangan. Setiap buah menjadi awal dari proses berikutnya.",
        step: "02 / COFFEE CHERRIES"
      },
      {
        title: "From fruit<br><em>to green beans.</em>",
        description: "Melalui proses pascapanen, biji kopi dipisahkan, diproses, dan dikeringkan sebelum memasuki tahap berikutnya.",
        step: "03 / GREEN BEANS"
      },
      {
        title: "Heat reveals<br><em>the character.</em>",
        description: "Proses roasting mengembangkan aroma, warna, dan karakter rasa yang menjadi identitas setiap kopi.",
        step: "04 / ROASTED BEANS"
      },
      {
        title: "Every bean has<br><em>a story.</em>",
        description: "Dari kebun hingga menjadi produk, Harvora membantu perjalanan kopi lebih mudah dikenali dan ditelusuri.",
        step: "05 / THE FINAL PRODUCT"
      }
    ];

    function updateStage(index) {
      const stage = stages[index];

      title.innerHTML = stage.title;
      description.textContent = stage.description;
      step.textContent = stage.step;
    }

    gsap.set(tree, { autoAlpha: 1, scale: 1, y: 0 });
    gsap.set(cherries, { autoAlpha: 0, scale: 0.65, y: 35 });
    gsap.set(greenBeans, { autoAlpha: 0, scale: 0.65, y: 35 });
    gsap.set(roastedBeans, { autoAlpha: 0, scale: 0.65, y: 35 });
    gsap.set(product, { autoAlpha: 0, scale: 0.7, y: 45 });

    const timeline = gsap.timeline({
      scrollTrigger: {
        trigger: section,
        start: "top top",
        end: "bottom bottom",
        scrub: 1,
        invalidateOnRefresh: true,
        onUpdate: function (self) {
          const percentage = self.progress * 100;
          progress.style.width = percentage + "%";

          const stageIndex = Math.min(
            4,
            Math.floor(self.progress * 5)
          );

          updateStage(stageIndex);
        }
      }
    });

    // STAGE 1 -> STAGE 2
    timeline
      .to(tree, {
        scale: 0.88,
        y: -20,
        duration: 1
      }, 0.5)
      .to(cherries, {
        autoAlpha: 1,
        scale: 1,
        y: 0,
        duration: 1
      }, 0.6);

    // STAGE 2 -> STAGE 3
    timeline
      .to(tree, {
        autoAlpha: 0,
        scale: 0.7,
        y: -65,
        duration: 0.8
      }, 1.8)
      .to(cherries, {
        autoAlpha: 0,
        scale: 1.35,
        y: -45,
        duration: 0.8
      }, 1.8)
      .to(greenBeans, {
        autoAlpha: 1,
        scale: 1,
        y: 0,
        duration: 1
      }, 2.1);

    // STAGE 3 -> STAGE 4
    timeline
      .to(greenBeans, {
        autoAlpha: 0,
        scale: 0.75,
        y: -30,
        duration: 0.8
      }, 3.2)
      .to(roastedBeans, {
        autoAlpha: 1,
        scale: 1,
        y: 0,
        duration: 1
      }, 3.5);

    // STAGE 4 -> STAGE 5
    timeline
      .to(roastedBeans, {
        autoAlpha: 0,
        scale: 0.7,
        y: -35,
        duration: 0.8
      }, 4.6)
      .to(product, {
        autoAlpha: 1,
        scale: 1,
        y: 0,
        duration: 1.2
      }, 4.9);

    updateStage(0);

    window.addEventListener("load", function () {
      ScrollTrigger.refresh();
    });
  });
  </script>

</body>
</html>
