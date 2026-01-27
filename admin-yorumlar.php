<?php
session_start();
require "db_baglanti.php";

if (!isset($_SESSION["kullanici_id"]) || $_SESSION["rol"] !== "admin") {
    header("Location: admin-login.php");
    exit;
}

/* YORUM SİL */
/* YORUM SİL (ALT YORUMLARLA BİRLİKTE) */
if (isset($_GET["sil"]) && is_numeric($_GET["sil"])) {
    $yorum_id = (int)$_GET["sil"];

    // 1️⃣ Önce bu yoruma ait yanıtları sil
    $conn->prepare("DELETE FROM yorumlar WHERE ust_yorum_id=?")
         ->execute([$yorum_id]);

    // 2️⃣ Sonra ana yorumu sil
    $conn->prepare("DELETE FROM yorumlar WHERE yorum_id=?")
         ->execute([$yorum_id]);

    header("Location: admin-yorumlar.php");
    exit;
}


/* YORUMLARI ÇEK */
$yorumlar = $conn->query("
    SELECT
        y.yorum_id,
        y.yorum_metni,
        y.tarih,
        u.kullanici_adi,
        z.baslik
    FROM yorumlar y
    JOIN kullanicilar u ON u.kullanici_id = y.kullanici_id
    JOIN yazilar z ON z.yazi_id = y.yazi_id
    ORDER BY y.tarih DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Admin | Yorumlar</title>

<style>
*{box-sizing:border-box;font-family:Arial}

body{
    margin:0;
    background:#0b0b0b;
    color:white;
}

/* NAVBAR */
.navbar{
    height:64px;
    background:#000;
    border-bottom:1px solid #222;
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:0 30px;
    position:fixed;
    top:0;
    left:0;
    right:0;
    z-index:1000;
}
.navbar .title{
    font-size:20px;
    font-weight:bold;
    color:#00f2ff;
}
.navbar .user a{
    color:#ff5c5c;
    text-decoration:none;
    margin-left:10px;
}

/* SIDEBAR – DİĞER SAYFALARLA AYNI */
.sidebar{
    width:240px;
    position:fixed;
    top:64px;
    left:0;
    bottom:0;
    background:#000;
    border-right:1px solid #222;
    padding:25px 20px;
}
.sidebar h3{
    color:#00f2ff;
    margin-bottom:20px;
    text-align:center;
}
.sidebar a{
    display:flex;
    align-items:center;
    gap:10px;
    padding:12px 15px;
    margin-bottom:10px;
    border-radius:12px;
    color:white;
    text-decoration:none;
    background:#111;
    transition:.2s;
}
.sidebar a:hover{
    background:#00f2ff;
    color:black;
}

/* CONTENT */
.content{
    margin-left:240px;
    padding:100px 40px 40px;
}

/* BOX */
.box{
    background:#111;
    border-radius:20px;
    padding:30px;
    box-shadow:0 0 30px rgba(0,242,255,.15);
}
.box h2{
    color:#00f2ff;
    margin-bottom:20px;
}

/* COMMENT */
.comment{
    background:#000;
    border:1px solid #222;
    border-radius:16px;
    padding:20px;
    margin-bottom:20px;
}
.comment b{
    color:#00f2ff;
}
.comment small{
    opacity:.7;
}
.comment p{
    margin:10px 0;
    line-height:1.5;
}

/* DELETE */
.delete{
    display:inline-block;
    margin-top:10px;
    color:#ff5c5c;
    text-decoration:none;
    font-weight:bold;
}
.delete:hover{
    text-decoration:underline;
}
</style>
</head>

<body>

<!-- NAVBAR -->
<div class="navbar">
    <div class="title">ADMIN PANEL</div>
    <div class="user">
        👤 <?= htmlspecialchars($_SESSION["kullanici_adi"]) ?>
        <a href="logout.php">Çıkış</a>
    </div>
</div>

<!-- SIDEBAR -->
<?php include "admin-sidebar.php"; ?>

<!-- CONTENT -->
<div class="content">

    <div class="box">
        <h2>💬 Yorumlar</h2>

        <?php if (!$yorumlar): ?>
            <p>Henüz yorum yok.</p>
        <?php endif; ?>

        <?php foreach ($yorumlar as $y): ?>
            <div class="comment">
                <b><?= htmlspecialchars($y["kullanici_adi"]) ?></b>
                <small> | <?= htmlspecialchars($y["tarih"]) ?></small>

                <p><?= htmlspecialchars($y["yorum_metni"]) ?></p>

                <small>📝 Yazı: <?= htmlspecialchars($y["baslik"]) ?></small><br>

                <a class="delete"
                   href="?sil=<?= $y["yorum_id"] ?>"
                   onclick="return confirm('Yorumu silmek istiyor musun?')">
                   ❌ Yorumu Sil
                </a>
            </div>
        <?php endforeach; ?>
    </div>

</div>

</body>
</html>
