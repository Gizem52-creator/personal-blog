<?php
session_start();
require_once "db_baglanti.php";

if (!isset($_SESSION['kullanici_id'])) {
    header("Location: login.php");
    exit;
}

$yazilar = $conn->query("
    SELECT y.*, k.kategori_adi
    FROM yazilar y
    JOIN kategoriler k ON k.kategori_id = y.kategori_id
    WHERE y.durum='aktif'
    ORDER BY y.tarih DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Blog</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{background:#0b0f1a;color:#fff}
.card{background:#11162a;border:1px solid #00f2ff}
a{text-decoration:none}
</style>
</head>
<body>

<div class="container mt-5">
<h2>📚 Blog Yazıları</h2>

<?php foreach ($yazilar as $y): ?>
<div class="card p-3 mb-3">
    <h4><?= htmlspecialchars($y['baslik']) ?></h4>
    <small><?= $y['kategori_adi'] ?> | <?= $y['tarih'] ?></small>
    <p><?= mb_substr(strip_tags($y['icerik']),0,150) ?>...</p>
    <a href="kullanici-yazi.php?id=<?= $y['yazi_id'] ?>" class="btn btn-info btn-sm">Oku</a>
</div>
<?php endforeach; ?>

</div>
</body>
</html>
