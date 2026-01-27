<?php
session_start();
require "db_baglanti.php";

/* ===============================
   TEMA + KULLANICI + ROL
================================ */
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

/* ===============================
   SON 3 AKTİF YAZI
================================ */
$yazilar = $conn->query("
    SELECT yazi_id, baslik, icerik
    FROM yazilar
    WHERE durum='aktif'
    ORDER BY olusturma_tarihi DESC
    LIMIT 3
")->fetchAll(PDO::FETCH_ASSOC);

/* ===============================
   EN ÇOK BEĞENİLEN 3 YAZI
================================ */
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
<title>Geceye Yazanlar</title>

<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:Arial}
body.dark{background:black;color:white}
body.light{background:#f4f4f4;color:#111}

/* ARKA PLAN */
.bg-video{
position:fixed;top:0;left:0;width:100%;height:100%;
object-fit:cover;z-index:-2
}
.overlay{
position:fixed;top:0;left:0;width:100%;height:100%;
background:rgba(0,0,0,.55);z-index:-1
}

/* NAVBAR */
.navbar{
display:flex;justify-content:space-between;
align-items:center;padding:20px 40px
}
.logo{font-style:italic;font-size:26px}

.nav-links a{
margin-left:16px;
text-decoration:none;
padding:10px 16px;
border-radius:30px;
border:1px solid;
transition:.3s;
}
body.dark .nav-links a{color:white;border-color:white}
body.dark .nav-links a:hover{background:white;color:black}

.admin-btn{
border:1px solid #ff0033;
color:#ff0033;
box-shadow:0 0 10px #ff0033;
}

/* USER */
.user-box{position:relative;display:inline-block}
.user-btn{
cursor:pointer;
border:1px solid;
padding:10px 16px;
border-radius:30px;
}
.dropdown{
display:none;
position:absolute;
right:0;
top:100%;          /* 🔥 boşluğu kaldırır */
margin-top:6px;    /* küçük ve kontrollü mesafe */
background:#111;
border-radius:10px;
overflow:hidden;
min-width:160px;
z-index:10;
}


.dropdown a{
display:block;
padding:12px;
color:white;
text-decoration:none;
}
.dropdown a:hover{background:#ff073a}
.user-box:hover .dropdown{display:block}

.dropdown:hover{
    display:block;
}


/* dropdown üstüne gelince de açık kalsın */
.dropdown:hover{
    display:block;
}

/* mouse geçiş boşluğunu kapat */
.dropdown{
    margin-top:5px;
}


/* HOŞ GELDİNİZ */
.welcome{
max-width:900px;
margin:120px auto 60px;
text-align:center;
padding:40px;
border-radius:16px;
border:2px solid #ff073a;
box-shadow:0 0 25px #ff073a;
}
.welcome h1{
font-size:42px;
margin-bottom:15px;
color:#ff9aa2;
}
.welcome p{
font-size:20px;
line-height:1.7;
}

/* CONTAINER */
.container{max-width:1000px;margin:auto;padding:20px}

/* MAVİ BLOK */
.section-blue{
border:2px solid #00f;
box-shadow:0 0 15px #00f;
padding:30px;
margin-bottom:40px;
border-radius:10px
}
.section-blue h2{margin-bottom:20px}

/* KIRMIZI BLOK */
.section-red{
border:2px solid #ff073a;
box-shadow:0 0 15px #ff073a;
padding:30px;
border-radius:10px;
margin-bottom:40px;
}
.section-red h2{margin-bottom:20px}

/* POSTLAR */
.posts{
display:grid;
grid-template-columns:repeat(auto-fit,minmax(250px,1fr));
gap:20px
}
.post{
border:1px solid #ff073a;
padding:18px;
border-radius:10px;
transition:.3s;
}
.post:hover{
transform:translateY(-5px);
box-shadow:0 0 15px #ff073a;
}
.post h3{color:#ffd6d6;margin-bottom:10px}
.post p{margin-bottom:10px}
.post a{color:#ff073a;text-decoration:none}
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
            <?php if ($rol_id === 1): ?>
                <a href="admin-panel.php" class="admin-btn">Admin</a>
            <?php endif; ?>

            <div class="user-box">
                <div class="user-btn"><?= htmlspecialchars($kullanici_adi) ?></div>
                <div class="dropdown">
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
    <p> Geceye yazılan düşünceler, sessiz kelimeler ve derin satırlar burada buluşuyor. 🌸🤍</p>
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
    <p><?= mb_substr(strip_tags($y["icerik"]),0,120) ?>...</p>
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
    <p><?= mb_substr(strip_tags($p["icerik"]),0,120) ?>...</p>
    <a href="blog-view.php?yazi_id=<?= (int)$p["yazi_id"] ?>">Devamını Oku →</a>
</div>
<?php endforeach; ?>
</div>
</div>
<?php endif; ?>

</div>
</body>
</html>
