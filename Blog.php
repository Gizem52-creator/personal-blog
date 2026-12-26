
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
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Blog</title>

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

/* ÜST BAR */
.top-bar {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    min-height: 70px;
    background: rgba(0,0,0,.95);
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 10px 30px;
    z-index: 100;
}

.top-bar a,
.top-bar button {
    background: #ff073a;
    color: white;
    border: none;
    padding: 10px 18px;
    border-radius: 30px;
    cursor: pointer;
    text-decoration: none;
    white-space: nowrap;
}

.top-bar input {
    padding: 10px 16px;
    border-radius: 30px;
    border: none;
    width: 220px;
    min-width: 0;
}

/* ARAMA FORMU */
.search-form {
    display: flex;
    align-items: center;
    gap: 8px;
}

/* CONTAINER */
.container {
    width: 100%;
    max-width: 1000px;
    margin: 120px auto 80px;
    padding: 0 20px;
}

.container h1 {
    margin-bottom: 22px;
    overflow-wrap: anywhere;
}

/* KATEGORİLER */
.kategoriler {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
    margin-bottom: 30px;
}

.kategoriler a {
    display: inline-block;
    margin: 3px;
    padding: 10px 18px;
    border-radius: 30px;
    border: 2px solid #ff073a;
    color: white;
    text-decoration: none;
    overflow-wrap: anywhere;
    transition: .3s;
}

.kategoriler a:hover {
    background: #ff073a;
    color: black;
}

.kategoriler a.aktif {
    background: #ff073a;
    color: black;
}

/* POST */
.post {
    width: 100%;
    min-width: 0;
    border: 1px solid #ff073a;
    padding: 22px;
    margin-bottom: 30px;
    border-radius: 18px;
    background: rgba(0,0,0,.45);
    box-shadow: 0 0 20px rgba(255,7,58,.35);
    overflow-wrap: anywhere;
}

.post img {
    display: block;
    width: 100%;
    max-height: 180px;
    object-fit: cover;
    border-radius: 14px;
    margin-bottom: 15px;
}

.post h2 {
    color: #ffd6d6;
    margin-bottom: 10px;
    overflow-wrap: anywhere;
}

.post .meta {
    opacity: .7;
    margin-bottom: 10px;
    line-height: 1.5;
    overflow-wrap: anywhere;
}

.post p {
    line-height: 1.6;
    margin-bottom: 10px;
    overflow-wrap: anywhere;
}

.post .like {
    color: #ff073a;
    font-size: 14px;
    margin: 8px 0;
}

.post a {
    color: #ff073a;
    text-decoration: none;
    font-weight: bold;
}

/* TABLET */
@media (max-width: 900px) {
    .top-bar {
        padding: 10px 20px;
        gap: 12px;
    }

    .container {
        max-width: 750px;
    }

    .post {
        padding: 20px;
    }
}

/* TELEFON */
@media (max-width: 600px) {
    .top-bar {
        position: relative;
        min-height: auto;
        flex-direction: column;
        align-items: stretch;
        padding: 15px;
        gap: 12px;
    }

    .top-bar > a {
        align-self: flex-start;
        text-align: center;
    }

    .search-form {
        width: 100%;
    }

    .top-bar input {
        width: 100%;
        flex: 1;
        min-width: 0;
    }

    .top-bar button {
        padding: 10px 15px;
    }

    .container {
        margin: 30px auto 50px;
        padding: 0 15px;
    }

    .container h1 {
        font-size: 26px;
        margin-bottom: 18px;
    }

    .kategoriler {
        gap: 5px;
        margin-bottom: 25px;
    }

    .kategoriler a {
        padding: 9px 13px;
        font-size: 13px;
        margin: 2px;
    }

    .post {
        padding: 17px;
        margin-bottom: 22px;
        border-radius: 14px;
    }

    .post img {
        max-height: 200px;
    }

    .post h2 {
        font-size: 21px;
    }

    .post .meta {
        font-size: 13px;
    }

    .post p {
        font-size: 14px;
    }
}

/* ÇOK DAR TELEFONLAR */
@media (max-width: 360px) {
    .container {
        padding: 0 12px;
    }

    .container h1 {
        font-size: 23px;
    }

    .post {
        padding: 14px;
    }

    .kategoriler a {
        padding: 8px 11px;
        font-size: 12px;
    }

    .top-bar > a {
        font-size: 13px;
    }
}
</style>
</head>

<body class="<?= htmlspecialchars($tema) ?>">

<div class="top-bar">

    <a href="anasayfa.php">← Anasayfa</a>

    <form method="get" class="search-form">

        <?php if($kategori_id): ?>
            <input type="hidden" name="kategori_id" value="<?= (int)$kategori_id ?>">
        <?php endif; ?>

        <input
            type="text"
            name="ara"
            placeholder="Blogda ara..."
            value="<?= htmlspecialchars($aranan) ?>"
        >

        <button type="submit">🔍</button>

    </form>

</div>

<div class="container">

    <h1>Blog Yazıları ✍️</h1>

    <div class="kategoriler">

        <a href="blog.php" class="<?= !$kategori_id ? 'aktif' : '' ?>">
            Tümü
        </a>

        <?php foreach($kategoriler as $k): ?>

            <a
                href="blog.php?kategori_id=<?= (int)$k["kategori_id"] ?>"
                class="<?= ($kategori_id == $k["kategori_id"]) ? 'aktif' : '' ?>"
            >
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
                <img
                    src="upload/<?= htmlspecialchars($y["kapak_resim"]) ?>"
                    alt="Kapak"
                >
            <?php endif; ?>

            <h2><?= htmlspecialchars($y["baslik"]) ?></h2>

            <div class="meta">
                <?= htmlspecialchars($y["kategori_adi"]) ?>
                •
                <?= htmlspecialchars($y["olusturma_tarihi"]) ?>
            </div>

            <p>
                <?= htmlspecialchars(mb_substr(strip_tags($y["icerik"]), 0, 220)) ?>...
            </p>

            <div class="like">
                ❤️ <?= (int)$y["begeni_sayisi"] ?> beğeni
            </div>

            <a href="blog-view.php?yazi_id=<?= (int)$y["yazi_id"] ?>">
                Devamını Oku →
            </a>

        </div>

    <?php endforeach; ?>

</div>

</body>
</html>
