
<?php
session_start();
require_once "db_baglanti.php";

if (!isset($_SESSION['kullanici_id'])) {
    header("Location: login.php");
    exit;
}

$kullanici_id = $_SESSION['kullanici_id'];
$yazi_id = (int)$_GET['id'];

/* Yazı */
$yazi = $conn->prepare("SELECT * FROM yazilar WHERE yazi_id=?");
$yazi->execute([$yazi_id]);
$yazi = $yazi->fetch(PDO::FETCH_ASSOC);

/* Beğeni */
$oy = $conn->prepare("SELECT tip FROM begeniler WHERE kullanici_id=? AND yazi_id=?");
$oy->execute([$kullanici_id,$yazi_id]);
$oy = $oy->fetchColumn();

/* Yorum ekle */
if ($_POST && isset($_POST['yorum'])) {
    $stmt = $conn->prepare("
        INSERT INTO yorumlar (yazi_id,kullanici_id,yorum_metni)
        VALUES (?,?,?)
    ");
    $stmt->execute([$yazi_id,$kullanici_id,$_POST['yorum']]);
}

/* Beğeni işlemi */
if (isset($_GET['oy'])) {
    $conn->prepare("DELETE FROM begeniler WHERE kullanici_id=? AND yazi_id=?")
         ->execute([$kullanici_id,$yazi_id]);

    $conn->prepare("
        INSERT INTO begeniler (kullanici_id,yazi_id,tip)
        VALUES (?,?,?)
    ")->execute([$kullanici_id,$yazi_id,$_GET['oy']]);

    header("Location: kullanici-yazi.php?id=$yazi_id");
    exit;
}

/* Sayılar */
$begen = $conn->query("SELECT COUNT(*) FROM begeniler WHERE yazi_id=$yazi_id AND tip='begen'")->fetchColumn();
$begenme = $conn->query("SELECT COUNT(*) FROM begeniler WHERE yazi_id=$yazi_id AND tip='begenme'")->fetchColumn();

/* Yorumlar */
$yorumlar = $conn->prepare("
    SELECT y.*, k.kullanici_adi
    FROM yorumlar y
    JOIN kullanicilar k ON k.kullanici_id=y.kullanici_id
    WHERE y.yazi_id=?
    ORDER BY y.tarih DESC
");
$yorumlar->execute([$yazi_id]);
$yorumlar = $yorumlar->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title><?= $yazi['baslik'] ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{background:#0b0f1a;color:#fff}
.card{background:#11162a;border:1px solid #00f2ff}
</style>
</head>
<body>

<div class="container mt-5">

<h2><?= htmlspecialchars($yazi['baslik']) ?></h2>
<p><?= nl2br(htmlspecialchars($yazi['icerik'])) ?></p>

<?php if ($yazi['link']): ?>
<a href="<?= $yazi['link'] ?>" target="_blank">🔗 Harici Link</a>
<?php endif; ?>

<div class="mt-3">
<a href="?id=<?= $yazi_id ?>&oy=begen" class="btn btn-success">👍 <?= $begen ?></a>
<a href="?id=<?= $yazi_id ?>&oy=begenme" class="btn btn-danger">👎 <?= $begenme ?></a>
</div>

<hr>

<h5>💬 Yorum Yap</h5>
<form method="post">
<textarea name="yorum" class="form-control mb-2" required></textarea>
<button class="btn btn-info">Gönder</button>
</form>

<hr>

<h5>Yorumlar</h5>
<?php foreach ($yorumlar as $y): ?>
<div class="card p-2 mb-2">
<strong>@<?= $y['kullanici_adi'] ?></strong><br>
<?= htmlspecialchars($y['yorum_metni']) ?>
</div>
<?php endforeach; ?>

</div>
</body>
</html>
s