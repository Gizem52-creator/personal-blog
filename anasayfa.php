
<?php
session_start();
require "db_baglanti.php";

/* TEMA + KULLANICI + ROL */
$tema = "dark";
$kullanici_adi = null;
$rol_id = null;

if (isset($_SESSION["kullanici_id"])) {
    $stmt = $conn->prepare("
        SELECT kullanici_adi, tema, rol_id
        FROM kullanicilar
        WHERE kullanici_id=?
    ");
    $stmt->execute([$_SESSION["kullanici_id"]]);
    $u = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($u) {
        $tema = $u["tema"] ?: "dark";
        $kullanici_adi = $u["kullanici_adi"];
        $rol_id = (int)$u["rol_id"];
    }
}

/* SON 3 AKTİF YAZI */
$yazilar = $conn->query("
    SELECT yazi_id, baslik, icerik
    FROM yazilar
    WHERE durum='aktif'
    ORDER BY olusturma_tarihi DESC
    LIMIT 3
")->fetchAll(PDO::FETCH_ASSOC);

/* EN ÇOK BEĞENİLEN 3 YAZI */
$populer_yazilar = $conn->query("
    SELECT
        y.yazi_id,
        y.baslik,
        y.icerik,
        COUNT(b.yazi_id) AS begeni_sayisi
    FROM yazilar y
    LEFT JOIN begeniler b
        ON b.yazi_id = y.yazi_id
        AND b.tip = 'begen'
    WHERE y.durum='aktif'
    GROUP BY y.yazi_id
    ORDER BY begeni_sayisi DESC
    LIMIT 3
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Geceye Yazanlar</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

html {
    width: 100%;
    overflow-x: hidden;
}

body {
    min-height: 100vh;
    width: 100%;
    overflow-x: hidden;
}

body.dark {
    background: black;
    color: white;
}

body.light {
    background: #f4f4f4;
    color: #111;
}

/* ARKA PLAN */
.bg-video {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    z-index: -2;
}

.overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,.55);
    z-index: -1;
}

/* NAVBAR */
.navbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 40px;
    gap: 20px;
}

.logo {
    font-style: italic;
    font-size: 26px;
    white-space: nowrap;
}

.nav-links {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 16px;
    flex-wrap: wrap;
}

.nav-links > a {
    text-decoration: none;
    padding: 10px 16px;
    border-radius: 30px;
    border: 1px solid;
    transition: .3s;
    white-space: nowrap;
}

body.dark .nav-links > a {
    color: white;
    border-color: white;
}

body.dark .nav-links > a:hover {
    background: white;
    color: black;
}

/* USER */
.user-box {
    position: relative;
    display: inline-block;
    max-width: 100%;
}

.user-btn {
    cursor: pointer;
    border: 1px solid white;
    padding: 10px 16px;
    border-radius: 30px;
    background: transparent;
    color: white;
    font-size: 14px;
    transition: .3s;
    max-width: 100%;
    overflow-wrap: anywhere;
}

.user-btn:hover {
    background: #ff073a;
    border-color: #ff073a;
}

/* AÇILIR MENÜ */
.dropdown {
    display: none;
    position: absolute;
    right: 0;
    top: calc(100% + 8px);
    background: #111;
    border: 1px solid #ff073a;
    border-radius: 10px;
    min-width: 190px;
    max-width: min(260px, calc(100vw - 30px));
    z-index: 100;
    box-shadow: 0 0 15px rgba(255,7,58,.5);
    padding-top: 35px;
}

.dropdown.active {
    display: block;
}

.dropdown-close {
    position: absolute;
    top: 5px;
    right: 8px;
    width: 27px;
    height: 27px;
    border: none;
    border-radius: 50%;
    background: transparent;
    color: #ff073a;
    font-size: 24px;
    line-height: 24px;
    cursor: pointer;
    transition: .3s;
}

.dropdown-close:hover {
    background: #ff073a;
    color: white;
}

.dropdown a {
    display: block;
    padding: 12px;
    color: white;
    text-decoration: none;
    transition: .3s;
    overflow-wrap: anywhere;
}

.dropdown a:hover {
    background: #ff073a;
}

.dropdown .admin-menu-link {
    color: #ff073a;
    border-bottom: 1px solid #333;
    font-weight: bold;
}

.dropdown .admin-menu-link:hover {
    background: #ff073a;
    color: white;
}

/* HOŞ GELDİNİZ */
.welcome {
    width: calc(100% - 40px);
    max-width: 900px;
    margin: 120px auto 60px;
    text-align: center;
    padding: 40px;
    border-radius: 16px;
    border: 2px solid #ff073a;
    box-shadow: 0 0 25px #ff073a;
}

.welcome h1 {
    font-size: 42px;
    margin-bottom: 15px;
    color: #ff9aa2;
    overflow-wrap: anywhere;
}

.welcome p {
    font-size: 20px;
    line-height: 1.7;
    overflow-wrap: anywhere;
}

/* CONTAINER */
.container {
    width: 100%;
    max-width: 1000px;
    margin: auto;
    padding: 20px;
}

/* MAVİ BLOK */
.section-blue {
    border: 2px solid #00f;
    box-shadow: 0 0 15px #00f;
    padding: 30px;
    margin-bottom: 40px;
    border-radius: 10px;
}

.section-blue h2 {
    margin-bottom: 20px;
}

/* KIRMIZI BLOK */
.section-red {
    border: 2px solid #ff073a;
    box-shadow: 0 0 15px #ff073a;
    padding: 30px;
    border-radius: 10px;
    margin-bottom: 40px;
}

.section-red h2 {
    margin-bottom: 20px;
}

/* POSTLAR */
.posts {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(250px, 100%), 1fr));
    gap: 20px;
}

.post {
    min-width: 0;
    border: 1px solid #ff073a;
    padding: 18px;
    border-radius: 10px;
    transition: .3s;
    overflow-wrap: anywhere;
}

.post:hover {
    transform: translateY(-5px);
    box-shadow: 0 0 15px #ff073a;
}

.post h3 {
    color: #ffd6d6;
    margin-bottom: 10px;
    overflow-wrap: anywhere;
}

.post p {
    margin-bottom: 10px;
    line-height: 1.6;
    overflow-wrap: anywhere;
}

.post a {
    color: #ff073a;
    text-decoration: none;
}

/* TABLET */
@media (max-width: 900px) {
    .navbar {
        padding: 20px 25px;
        flex-wrap: wrap;
    }

    .logo {
        font-size: 24px;
    }

    .nav-links {
        gap: 10px;
    }

    .welcome {
        margin-top: 80px;
    }

    .section-blue,
    .section-red {
        padding: 25px;
    }
}

/* TELEFON */
@media (max-width: 600px) {
    .navbar {
        flex-direction: column;
        align-items: center;
        padding: 18px 15px;
        gap: 18px;
    }

    .logo {
        font-size: 23px;
        white-space: normal;
        text-align: center;
    }

    .nav-links {
        width: 100%;
        justify-content: center;
        gap: 9px;
    }

    .nav-links > a,
    .user-btn {
        padding: 9px 13px;
        font-size: 13px;
    }

    .user-box {
        max-width: 100%;
    }

    .dropdown {
        right: 0;
        min-width: 170px;
    }

    .welcome {
        width: calc(100% - 30px);
        margin: 55px auto 35px;
        padding: 25px 18px;
        border-radius: 13px;
    }

    .welcome h1 {
        font-size: 30px;
    }

    .welcome p {
        font-size: 16px;
        line-height: 1.6;
    }

    .container {
        padding: 15px;
    }

    .section-blue,
    .section-red {
        padding: 20px 16px;
        margin-bottom: 28px;
    }

    .section-blue h2,
    .section-red h2 {
        font-size: 21px;
    }

    .posts {
        grid-template-columns: 1fr;
        gap: 15px;
    }

    .post {
        padding: 16px;
    }

    .post:hover {
        transform: none;
    }
}

/* ÇOK DAR TELEFONLAR */
@media (max-width: 360px) {
    .logo {
        font-size: 21px;
    }

    .nav-links {
        gap: 7px;
    }

    .nav-links > a,
    .user-btn {
        padding: 8px 10px;
        font-size: 12px;
    }

    .welcome h1 {
        font-size: 26px;
    }

    .welcome p {
        font-size: 15px;
    }

    .section-blue,
    .section-red {
        padding: 17px 13px;
    }
}
</style>
</head>

<body class="<?= htmlspecialchars($tema) ?>">

<video class="bg-video" autoplay muted loop>
    <source src="video/galaxy.mp4" type="video/mp4">
</video>

<div class="overlay"></div>

<header class="navbar">

    <div class="logo">Geceye Yazanlar</div>

    <div class="nav-links">

        <a href="anasayfa.php">Anasayfa</a>
        <a href="blog.php">Blog</a>

        <?php if ($kullanici_adi): ?>

            <div class="user-box">

                <button
                    type="button"
                    class="user-btn"
                    id="userMenuButton"
                    aria-expanded="false"
                    aria-controls="userDropdown"
                >
                    <?= htmlspecialchars($kullanici_adi) ?> ▾
                </button>

                <div class="dropdown" id="userDropdown">

                    <button
                        type="button"
                        class="dropdown-close"
                        id="closeUserMenu"
                        aria-label="Menüyü kapat"
                    >
                        ×
                    </button>

                    <?php if ($rol_id === 1): ?>
                        <a href="admin-panel.php" class="admin-menu-link">
                            ⚙ Admin Paneli
                        </a>
                    <?php endif; ?>

                    <a href="ayarlar.php">Ayarlar</a>
                    <a href="logout.php">Çıkış Yap</a>

                </div>

            </div>

        <?php else: ?>

            <a href="login.php">Giriş / Kaydol</a>

        <?php endif; ?>

    </div>

</header>

<div class="welcome">
    <h1>Hoş Geldiniz 🌙</h1>
    <p>Geceye yazılan düşünceler, sessiz kelimeler ve derin satırlar burada buluşuyor. 🌸🤍</p>
</div>

<div class="container">

    <!-- VİZYON -->
    <div class="section-blue">
        <h2>Vizyonumuz</h2>
        <p>Bu projede, düşüncelerimizi okuyucularla paylaşabileceğimiz samimi bir blog ortamı oluşturmayı amaçladık.</p>
    </div>

    <!-- SON YAZILAR -->
    <div class="section-red">
        <h2>Son Yazılar</h2>

        <div class="posts">

            <?php foreach ($yazilar as $y): ?>

                <div class="post">
                    <h3><?= htmlspecialchars($y["baslik"]) ?></h3>
                    <p><?= htmlspecialchars(mb_substr(strip_tags($y["icerik"]), 0, 120)) ?>...</p>
                    <a href="blog-view.php?yazi_id=<?= (int)$y["yazi_id"] ?>">Devamını Oku →</a>
                </div>

            <?php endforeach; ?>

        </div>
    </div>

    <!-- EN ÇOK BEĞENİLEN -->
    <?php if ($populer_yazilar): ?>

        <div class="section-blue">
            <h2>🔥 En Popüler Yazılar</h2>

            <div class="posts">

                <?php foreach ($populer_yazilar as $p): ?>

                    <div class="post">
                        <h3><?= htmlspecialchars($p["baslik"]) ?></h3>
                        <p><?= htmlspecialchars(mb_substr(strip_tags($p["icerik"]), 0, 120)) ?>...</p>
                        <a href="blog-view.php?yazi_id=<?= (int)$p["yazi_id"] ?>">Devamını Oku →</a>
                    </div>

                <?php endforeach; ?>

            </div>
        </div>

    <?php endif; ?>

</div>

<script>
/* KULLANICI MENÜSÜ */
const userMenuButton = document.getElementById("userMenuButton");
const userDropdown = document.getElementById("userDropdown");
const closeUserMenu = document.getElementById("closeUserMenu");

if (userMenuButton && userDropdown && closeUserMenu) {

    userMenuButton.addEventListener("click", function () {
        userDropdown.classList.toggle("active");

        const acik = userDropdown.classList.contains("active");
        userMenuButton.setAttribute("aria-expanded", acik);
    });

    closeUserMenu.addEventListener("click", function () {
        userDropdown.classList.remove("active");
        userMenuButton.setAttribute("aria-expanded", "false");
    });
}
</script>

</body>
</html>
