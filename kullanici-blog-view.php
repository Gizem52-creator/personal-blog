<?php
session_start();
require "db_baglanti.php";

/* ===============================
   YAZI ID KONTROL
================================ */
if (!isset($_GET["yazi_id"]) || !is_numeric($_GET["yazi_id"])) {
    die("Geçersiz yazı ID.");
}

$yazi_id = (int)$_GET["yazi_id"];

/* ===============================
   YAZIYI ÇEK (DURUM YOK!)
================================ */
$stmt = $conn->prepare("
    SELECT 
        y.yazi_id,
        y.baslik,
        y.icerik,
        y.link,
        y.resim,
        y.goruntulenme_sayisi,
        y.olusturma_tarihi,
        k.kategori_adi,
        u.kullanici_adi
    FROM yazilar y
    JOIN kategoriler k ON k.kategori_id = y.kategori_id
    JOIN kullanicilar u ON u.kullanici_id = y.kullanici_id
    WHERE y.yazi_id = ?
    LIMIT 1
");
$stmt->execute([$yazi_id]);
$yazi = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$yazi) {
    die("Yazı bulunamadı.");
}

/* ===============================
   GÖRÜNTÜLENME +1
================================ */
$conn->prepare("
    UPDATE yazilar 
    SET goruntulenme_sayisi = goruntulenme_sayisi + 1 
    WHERE yazi_id = ?
")->execute([$yazi_id]);

/* ===============================
   BEĞENİ SAYILARI
================================ */
$begen_sayi = $conn->prepare("
    SELECT COUNT(*) FROM begeniler 
    WHERE yazi_id=? AND tip='begen'
");
$begen_sayi->execute([$yazi_id]);
$begen_sayi = $begen_sayi->fetchColumn();

$begenme_sayi = $conn->prepare("
    SELECT COUNT(*) FROM begeniler 
    WHERE yazi_id=? AND tip='begenme'
");
$begenme_sayi->execute([$yazi_id]);
$begenme_sayi = $begenme_sayi->fetchColumn();

/* ===============================
   YORUMLAR
================================ */
$yorumlar = $conn->prepare("
    SELECT y.yorum_metni, y.tarih, k.kullanici_adi
    FROM yorumlar y
    JOIN kullanicilar k ON k.kullanici_id = y.kullanici_id
    WHERE y.yazi_id = ?
    ORDER BY y.tarih DESC
");
$yorumlar->execute([$yazi_id]);
$yorumlar = $yorumlar->fetchAll(PDO::FETCH_ASSOC);

/* ===============================
   YORUM EKLE
================================ */
if (isset($_POST["yorum"]) && isset($_SESSION["kullanici_id"])) {
    $yorum = trim($_POST["yorum"]);
    if ($yorum !== "") {
        $conn->prepare("
            INSERT INTO yorumlar (yazi_id, kullanici_id, yorum_metni)
            VALUES (?, ?, ?)
        ")->execute([$yazi_id, $_SESSION["kullanici_id"], $yorum]);

        header("Location: blog-view.php?yazi_id=".$yazi_id);
        exit;
    }
}

/* ===============================
   BEĞEN / BEĞENME
================================ */
if (isset($_POST["oy"]) && isset($_SESSION["kullanici_id"])) {
    $tip = $_POST["oy"] === "begen" ? "begen" : "begenme";

    $conn->prepare("
        DELETE FROM begeniler 
        WHERE kullanici_id=? AND yazi_id=?
    ")->execute([$_SESSION["kullanici_id"], $yazi_id]);

    $conn->prepare("
        INSERT INTO begeniler (kullanici_id, yazi_id, tip)
        VALUES (?, ?, ?)
    ")->execute([$_SESSION["kullanici_id"], $yazi_id, $tip]);

    header("Location: blog-view.php?yazi_id=".$yazi_id);
    exit;
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($yazi["baslik"]) ?></title>

<style>
body{background:#0b0f1a;color:white;font-family:Arial}
.container{max-width:900px;margin:50px auto}
.card{border:2px solid #ff073a;box-shadow:0 0 20px #ff073a;padding:25px;border-radius:10px}
button{padding:8px 15px;border:none;cursor:pointer}
.like{background:#00ff85}
.dislike{background:#ff073a;color:black}
textarea{width:100%;padding:10px;margin-top:10px}
.comment{border-bottom:1px solid #444;padding:10px 0}
a{color:#00f2ff}
</style>
</head>

<body>
<div class="container">
<div class="card">

<h1><?= htmlspecialchars($yazi["baslik"]) ?></h1>
<p><b>Kategori:</b> <?= htmlspecialchars($yazi["kategori_adi"]) ?></p>
<p><b>Yazar:</b> <?= htmlspecialchars($yazi["kullanici_adi"]) ?></p>

<?php if ($yazi["resim"]): ?>
<img src="<?= htmlspecialchars($yazi["resim"]) ?>" style="max-width:100%;margin:15px 0">
<?php endif; ?>

<p><?= nl2br(htmlspecialchars($yazi["icerik"])) ?></p>

<?php if ($yazi["link"]): ?>
<p>🔗 <a href="<?= htmlspecialchars($yazi["link"]) ?>" target="_blank">Harici Link</a></p>
<?php endif; ?>

<hr>

<form method="post">
    <button name="oy" value="begen" class="like">👍 <?= $begen_sayi ?></button>
    <button name="oy" value="begenme" class="dislike">👎 <?= $begenme_sayi ?></button>
</form>

<hr>

<h3>Yorumlar</h3>

<?php foreach ($yorumlar as $y): ?>
<div class="comment">
<b><?= htmlspecialchars($y["kullanici_adi"]) ?></b>
<small><?= $y["tarih"] ?></small>
<p><?= htmlspecialchars($y["yorum_metni"]) ?></p>
</div>
<?php endforeach; ?>

<?php if (isset($_SESSION["kullanici_id"])): ?>
<form method="post">
    <textarea name="yorum" required placeholder="Yorum yaz..."></textarea>
    <button>Yorum Gönder</button>
</form>
<?php else: ?>
<p>Yorum yapmak için <a href="login.php">giriş yap</a></p>
<?php endif; ?>

</div>
</div>
</body>
</html>
