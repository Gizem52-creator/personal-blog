<?php
session_start();
require "db_baglanti.php";

if (!isset($_SESSION["kullanici_id"]) || $_SESSION["rol"] !== "admin") {
    header("Location: admin-login.php");
    exit;
}

/* ===============================
   KATEGORİ EKLE
================================ */
if (isset($_POST["ekle"])) {
    $kategori_adi = trim($_POST["kategori_adi"]);
    if ($kategori_adi !== "") {
        $conn->prepare(
            "INSERT INTO kategoriler (kategori_adi) VALUES (?)"
        )->execute([$kategori_adi]);
    }
}

/* ===============================
   KATEGORİ GÜNCELLE
================================ */
if (isset($_POST["guncelle"])) {
    $conn->prepare(
        "UPDATE kategoriler SET kategori_adi=? WHERE kategori_id=?"
    )->execute([
        trim($_POST["kategori_adi"]),
        $_POST["kategori_id"]
    ]);

    header("Location: admin-kategoriler.php");
    exit;
}

if (isset($_GET["sil"]) && is_numeric($_GET["sil"])) {

    $kategori_id = (int)$_GET["sil"];

    // Bu kategoriye bağlı yazı var mı?
    $stmt = $conn->prepare(
        "SELECT COUNT(*) FROM yazilar WHERE kategori_id=?"
    );
    $stmt->execute([$kategori_id]);
    $yazi_sayisi = $stmt->fetchColumn();

    if ($yazi_sayisi > 0) {
        // Yazı varsa silme
        header("Location: admin-kategoriler.php?hata=yazivar");
        exit;
    }

    // Yazı yoksa sil
    $conn->prepare(
        "DELETE FROM kategoriler WHERE kategori_id=?"
    )->execute([$kategori_id]);

    header("Location: admin-kategoriler.php");
    exit;
}


/* ===============================
   KATEGORİLER
================================ */
$kategoriler = $conn->query(
    "SELECT * FROM kategoriler ORDER BY kategori_id DESC"
)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Admin - Kategoriler</title>

<style>
*{box-sizing:border-box;font-family:Arial}

body{
    margin:0;
    background:#0b0b0b;
    color:white;
}

/* NAVBAR (AYNI) */
.navbar{
    height:64px;
    background:#000;
    border-bottom:1px solid #222;
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:0 30px;
}
.navbar span{color:#00f2ff}

/* SIDEBAR – DASHBOARD İLE AYNI TASARIM */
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
    border-radius:18px;
    padding:30px;
    margin-bottom:30px;
    box-shadow:0 0 30px rgba(0,242,255,.12);
}
.box h2{
    margin-top:0;
    color:#00f2ff;
}

/* FORM */
input{
    width:100%;
    padding:12px 14px;
    margin-top:12px;
    background:#0d1018;
    color:white;
    border:1px solid #2a2f3f;
    border-radius:10px;
}
input:focus{
    outline:none;
    border-color:#00f2ff;
}

button{
    margin-top:14px;
    padding:12px 22px;
    background:#00f2ff;
    color:#000;
    border:none;
    border-radius:25px;
    cursor:pointer;
    font-weight:bold;
}
button:hover{opacity:.9}

/* KATEGORİ LİSTE */
.kategori{
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:14px 0;
    border-bottom:1px solid #222;
}
.actions a{
    margin-left:12px;
    font-size:14px;
    text-decoration:none;
    color:#00f2ff;
}
.actions a:last-child{color:#ff5c5c}
.actions a:hover{text-decoration:underline}
</style>
</head>

<body>

<!-- NAVBAR -->
<div class="navbar">
    <div>ADMIN PANEL</div>
    <div>
        👤 <span><?= htmlspecialchars($_SESSION["kullanici_adi"]) ?></span> |
        <a href="logout.php" style="color:#ff5c5c">Çıkış</a>
    </div>
</div>

<!-- SIDEBAR -->
<?php include "admin-sidebar.php"; ?>

<!-- CONTENT -->
<div class="content">

    <div class="box">
        <h2>📁 Kategori Ekle</h2>
        <form method="post">
            <input name="kategori_adi" placeholder="Kategori adı" required>
            <button name="ekle">Ekle</button>
        </form>
    </div>

    <div class="box">
        <h2>Mevcut Kategoriler</h2>
        
        <?php if (isset($_GET["hata"]) && $_GET["hata"] === "yazivar"): ?>
    <div style="color:#ff5c5c;margin-bottom:20px;">
        ❌ Bu kategoriye bağlı yazılar olduğu için silinemez.
    </div>
<?php endif; ?>


        <?php foreach ($kategoriler as $k): ?>

        <?php if (isset($_GET["duzenle"]) && $_GET["duzenle"] == $k["kategori_id"]): ?>

        <form method="post" class="kategori">
            <input type="hidden" name="kategori_id" value="<?= $k["kategori_id"] ?>">
            <input name="kategori_adi" value="<?= htmlspecialchars($k["kategori_adi"]) ?>" required>
            <div class="actions">
                <button name="guncelle">Kaydet</button>
                <a href="admin-kategoriler.php">İptal</a>
            </div>
        </form>

        <?php else: ?>

        <div class="kategori">
            <span><?= htmlspecialchars($k["kategori_adi"]) ?></span>
            <div class="actions">
                <a href="?duzenle=<?= $k["kategori_id"] ?>">Düzenle</a>
                <a href="?sil=<?= $k["kategori_id"] ?>" onclick="return confirm('Silmek istiyor musun?')">Sil</a>
            </div>
        </div>

        <?php endif; ?>
        <?php endforeach; ?>

        <?php if (empty($kategoriler)): ?>
            <p>Henüz kategori yok.</p>
        <?php endif; ?>
    </div>

</div>

</body>
</html>
