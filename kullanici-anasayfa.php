<?php
session_start();
require "db_baglanti.php";

/* GİRİŞ ZORUNLU */
if (!isset($_SESSION["kullanici_id"])) {
    header("Location: login.php");
    exit;
}

/* KULLANICI + TEMA */
$stmt = $conn->prepare("
    SELECT kullanici_adi, tema 
    FROM kullanicilar 
    WHERE kullanici_id = ?
");
$stmt->execute([$_SESSION["kullanici_id"]]);
$kullanici = $stmt->fetch(PDO::FETCH_ASSOC);

$kullanici_adi = $kullanici["kullanici_adi"];
$tema = $kullanici["tema"] ?? "dark";

/* SON 3 YAZI (SADECE LİSTE) */
$yazilar = $conn->query("
    SELECT yazi_id, baslik, icerik
    FROM yazilar
    WHERE durum = 'aktif'
    ORDER BY olusturma_tarihi DESC
    LIMIT 3
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Geceyi Yazanlar</title>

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
background:rgba(0,0,0,.5);z-index:-1
}

/* NAVBAR */
.navbar{
display:flex;
justify-content:space-between;
align-items:center;
padding:20px 40px
}
.logo{font-style:italic;font-size:26px}

/* ORTA MENÜ */
.nav-center a{
margin:0 15px;
text-decoration:none;
padding:8px 16px;
border:1px solid
}
body.dark .nav-center a{color:white;border-color:white}
body.light .nav-center a{color:black;border-color:black}

/* USER */
.user-box{position:relative}
.user-btn{
border:1px solid;
padding:8px 14px;
cursor:pointer
}
.dropdown{
display:none;
position:absolute;
right:0;
top:45px;
background:#111;
border:1px solid #444;
min-width:160px
}
.dropdown a{
display:block;
padding:10px;
color:white;
text-decoration:none
}
.user-box:hover .dropdown{display:block}

/* CONTENT */
.container{
max-width:1000px;
margin:120px auto;
padding:20px
}

/* BÖLÜMLER */
.section-blue{
border:2px solid #00f;
box-shadow:0 0 15px #00f;
padding:30px;
margin-bottom:40px;
border-radius:10px
}
.section-red{
border:2px solid #ff073a;
box-shadow:0 0 15px #ff073a;
padding:30px;
border-radius:10px
}
.posts{
display:grid;
grid-template-columns:repeat(auto-fit,minmax(250px,1fr));
gap:20px
}
.post{
border:1px solid #ff073a;
padding:15px;
border-radius:8px
}
.post a{
color:#ff073a;
text-decoration:none
}
</style>
</head>

<body class="<?= $tema ?>">

<video class="bg-video" autoplay muted loop>
    <source src="video/galaxy.mp4" type="video/mp4">
</video>
<div class="overlay"></div>

<header class="navbar">
    <div class="logo">Geceyi Yazanlar</div>

    <div class="nav-center">
        <a href="kullanici-anasayfa.php">Anasayfa</a>
        <a href="kullanici-blog.php">Blog</a>
    </div>

    <div class="user-box">
        <div class="user-btn"><?= htmlspecialchars($kullanici_adi) ?></div>
        <div class="dropdown">
            <a href="ayarlar.php">Ayarlar</a>
            <a href="logout.php">Çıkış Yap</a>
        </div>
    </div>
</header>

<div class="container">

<div class="section-blue">
<h2>Vizyon</h2>
<p>
Geceyi Yazanlar, düşüncelerin paylaşıldığı, yazıların okunduğu
ve etkileşimin ön planda olduğu bir blog platformudur.
</p>
</div>

<div class="section-red">
<h2>Son Yazılar</h2>

<?php if(!$yazilar): ?>
<p>Henüz yazı eklenmedi.</p>
<?php else: ?>

<div class="posts">
<?php foreach($yazilar as $y): ?>
<div class="post">
<h3><?= htmlspecialchars($y["baslik"]) ?></h3>
<p><?= mb_substr(strip_tags($y["icerik"]),0,120) ?>...</p>

<a href="blog-view.php?yazi_id=<?= (int)$yazi_id ?>">
Devamını Oku →
</a>
</div>
<?php endforeach; ?>
</div>

<?php endif; ?>

</div>
</div>
</body>
</html>
