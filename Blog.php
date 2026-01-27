<?php
session_start();
require "db_baglanti.php";

/* TEMA */
$tema = "dark";
if (isset($_SESSION["kullanici_id"])) {
    $stmt = $conn->prepare("SELECT tema FROM kullanicilar WHERE kullanici_id=?");
    $stmt->execute([$_SESSION["kullanici_id"]]);
    $tema = $stmt->fetchColumn() ?: "dark";
}

/* KATEGORİLER */
$kategoriler = $conn->query(
    "SELECT * FROM kategoriler ORDER BY kategori_adi ASC"
)->fetchAll(PDO::FETCH_ASSOC);

/* ARAMA */
$aranan = $_GET["ara"] ?? "";

/* SEÇİLİ KATEGORİ */
$kategori_id = $_GET["kategori_id"] ?? null;

/* YAZILAR */
$sql = "
    SELECT
        y.yazi_id,
        y.baslik,
        y.icerik,
        y.olusturma_tarihi,
        y.kapak_resim,
        k.kategori_adi,
        (
            SELECT COUNT(*)
            FROM begeniler b
            WHERE b.yazi_id = y.yazi_id AND b.tip='begen'
        ) AS begeni_sayisi
    FROM yazilar y
    JOIN kategoriler k ON y.kategori_id = k.kategori_id
    WHERE y.durum='aktif'
";

$params = [];

if ($kategori_id) {
    $sql .= " AND y.kategori_id = ?";
    $params[] = $kategori_id;
}

if ($aranan) {
    $sql .= " AND y.baslik LIKE ?";
    $params[] = "%$aranan%";
}

$sql .= " ORDER BY y.olusturma_tarihi DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$yazilar = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Blog</title>

<style>
*{box-sizing:border-box;font-family:Arial}
body.dark{background:black;color:white}

/* ÜST BAR */
.top-bar{
    position:fixed;
    top:0;left:0;
    width:100%;
    height:70px;
    background:rgba(0,0,0,.9);
    display:flex;
    align-items:center;
    gap:15px;
    padding:0 30px;
    z-index:100;
}
.top-bar a,
.top-bar button{
    background:#ff073a;
    color:white;
    border:none;
    padding:10px 18px;
    border-radius:30px;
    cursor:pointer;
    text-decoration:none;
}
.top-bar input{
    padding:10px 16px;
    border-radius:30px;
    border:none;
    width:220px;
}

/* CONTAINER */
.container{
    max-width:1000px;
    margin:120px auto 80px;
    padding:0 20px;
}

/* KATEGORİLER */
.kategoriler a{
    display:inline-block;
    margin:6px;
    padding:10px 18px;
    border-radius:30px;
    border:2px solid #ff073a;
    color:white;
    text-decoration:none;
}
.kategoriler a.aktif{
    background:#ff073a;
    color:black;
}

/* POST */
.post{
    border:1px solid #ff073a;
    padding:22px;
    margin-bottom:30px;
    border-radius:18px;
    background:rgba(0,0,0,.45);
    box-shadow:0 0 20px rgba(255,7,58,.35);
}
.post img{
    width:100%;
    max-height:180px;
    object-fit:cover;
    border-radius:14px;
    margin-bottom:15px;
}
.post h2{color:#ffd6d6}
.post .meta{opacity:.7;margin-bottom:10px}
.post .like{color:#ff073a;font-size:14px;margin:8px 0}
.post a{
    color:#ff073a;
    text-decoration:none;
    font-weight:bold;
}
</style>
</head>

<body class="<?= htmlspecialchars($tema) ?>">

<div class="top-bar">
    <a href="anasayfa.php">← Anasayfa</a>

    <form method="get" style="display:flex;gap:8px">
        <?php if($kategori_id): ?>
            <input type="hidden" name="kategori_id" value="<?= (int)$kategori_id ?>">
        <?php endif; ?>
        <input type="text" name="ara" placeholder="Blogda ara..." value="<?= htmlspecialchars($aranan) ?>">
        <button>🔍</button>
    </form>
</div>

<div class="container">

<h1>Blog Yazıları ✍️</h1>

<div class="kategoriler">
    <a href="blog.php" class="<?= !$kategori_id ? 'aktif' : '' ?>">Tümü</a>
    <?php foreach($kategoriler as $k): ?>
        <a href="blog.php?kategori_id=<?= $k["kategori_id"] ?>"
           class="<?= ($kategori_id == $k["kategori_id"]) ? 'aktif' : '' ?>">
           <?= htmlspecialchars($k["kategori_adi"]) ?>
        </a>
    <?php endforeach; ?>
</div>

<?php if(!$yazilar): ?>
    <p>Sonuç bulunamadı.</p>
<?php endif; ?>

<?php foreach($yazilar as $y): ?>
<div class="post">

    <?php if(!empty($y["kapak_resim"])): ?>
        <img src="upload/<?= htmlspecialchars($y["kapak_resim"]) ?>" alt="Kapak">
    <?php endif; ?>

    <h2><?= htmlspecialchars($y["baslik"]) ?></h2>

    <div class="meta">
        <?= htmlspecialchars($y["kategori_adi"]) ?> • <?= htmlspecialchars($y["olusturma_tarihi"]) ?>
    </div>

    <p><?= mb_substr(strip_tags($y["icerik"]),0,220) ?>...</p>

    <div class="like">❤️ <?= (int)$y["begeni_sayisi"] ?> beğeni</div>

    <a href="blog-view.php?yazi_id=<?= (int)$y["yazi_id"] ?>">Devamını Oku →</a>
</div>
<?php endforeach; ?>

</div>
</body>
</html>
