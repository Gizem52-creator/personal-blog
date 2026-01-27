<?php
session_start();
require "db_baglanti.php";

if (!isset($_SESSION["kullanici_id"]) || $_SESSION["rol"] !== "admin") {
    header("Location: admin-login.php");
    exit;
}

/* ===============================
   YAZI EKLE
================================ */
if (isset($_POST["yazi_kaydet"])) {

    $kapak_resim = null;
    if (!empty($_FILES["resim"]["name"])) {
        $kapak_resim = time() . "_" . $_FILES["resim"]["name"];
        move_uploaded_file($_FILES["resim"]["tmp_name"], "upload/" . $kapak_resim);
    }

    $conn->prepare("
        INSERT INTO yazilar
        (kullanici_id, kategori_id, baslik, icerik, link, kapak_resim)
        VALUES (?,?,?,?,?,?)
    ")->execute([
        $_SESSION["kullanici_id"],
        $_POST["kategori_id"],
        $_POST["baslik"],
        $_POST["icerik"],
        $_POST["link"],
        $kapak_resim
    ]);

    header("Location: admin-yazilar.php");
    exit;
}

/* ===============================
   YAZI GÜNCELLE
================================ */
if (isset($_POST["yazi_guncelle"])) {

    $params = [
        $_POST["kategori_id"],
        $_POST["baslik"],
        $_POST["icerik"],
        $_POST["link"]
    ];

    $resim_sql = "";
    if (!empty($_FILES["resim"]["name"])) {
        $kapak_resim = time() . "_" . $_FILES["resim"]["name"];
        move_uploaded_file($_FILES["resim"]["tmp_name"], "upload/" . $kapak_resim);
        $resim_sql = ", kapak_resim=?";
        $params[] = $kapak_resim;
    }

    $params[] = $_POST["yazi_id"];

    $conn->prepare("
        UPDATE yazilar SET
            kategori_id=?,
            baslik=?,
            icerik=?,
            link=?
            $resim_sql
        WHERE yazi_id=?
    ")->execute($params);

    header("Location: admin-yazilar.php");
    exit;
}

/* ===============================
   YAZI SİL
================================ */
if (isset($_GET["sil"])) {
    $conn->prepare("DELETE FROM yazilar WHERE yazi_id=?")
         ->execute([$_GET["sil"]]);
    header("Location: admin-yazilar.php");
    exit;
}

/* ===============================
   VERİLER
================================ */
$duzenle = null;
if (isset($_GET["duzenle"])) {
    $stmt = $conn->prepare("SELECT * FROM yazilar WHERE yazi_id=?");
    $stmt->execute([$_GET["duzenle"]]);
    $duzenle = $stmt->fetch(PDO::FETCH_ASSOC);
}

$kategoriler = $conn->query("SELECT * FROM kategoriler")->fetchAll(PDO::FETCH_ASSOC);

$yazilar = $conn->query("
    SELECT y.*, k.kategori_adi
    FROM yazilar y
    JOIN kategoriler k ON k.kategori_id = y.kategori_id
    ORDER BY y.olusturma_tarihi DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Admin - Yazılar</title>

<style>
*{box-sizing:border-box;font-family:Arial}
body{margin:0;background:#0b0b0b;color:white}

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
    top:0;left:0;right:0;
    z-index:1000;
}
.navbar .title{color:#00f2ff;font-size:20px;font-weight:bold}
.navbar a{color:#ff5c5c;text-decoration:none}

/* SIDEBAR (AYNEN KORUNDU) */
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
    margin-bottom:30px;
    box-shadow:0 0 30px rgba(0,242,255,.12);
}
.box h2{color:#00f2ff;margin-top:0}

/* FORM */
input,textarea,select{
    width:100%;
    padding:12px 14px;
    margin-top:12px;
    background:#0b0b0b;
    color:white;
    border:1px solid #222;
    border-radius:12px;
}
button{
    margin-top:16px;
    padding:12px;
    background:#00f2ff;
    color:black;
    border:none;
    border-radius:12px;
    font-weight:bold;
    cursor:pointer;
}

/* TABLE */
table{width:100%;border-collapse:collapse;margin-top:15px}
th,td{padding:12px;border-bottom:1px solid #222}
th{color:#aaa;font-size:13px;text-align:left}
img{max-width:70px;border-radius:10px}
</style>
</head>

<body>

<div class="navbar">
    <div class="title">ADMIN PANEL</div>
    <div>
        👤 <?= htmlspecialchars($_SESSION["kullanici_adi"]) ?> |
        <a href="logout.php">Çıkış</a>
    </div>
</div>

<div class="sidebar">
    <h3>Yönetim</h3>
    <a href="anasayfa.php">🏠 Anasayfa</a>
    <a href="admin-panel.php">📊 Dashboard</a>
    <a href="admin-kategoriler.php">📂 Kategoriler</a>
    <a href="admin-yazilar.php">📝 Yazılar</a>
    <a href="admin-kullanicilar.php">👥 Kullanıcılar</a>
    <a href="admin-yorumlar.php">💬 Yorumlar</a>
    <a href="admin-ayarlar.php">⚙ Ayarlar</a>
</div>

<div class="content">

<div class="box">
<h2><?= $duzenle ? "✏ Yazıyı Düzenle" : "📝 Yazı Ekle" ?></h2>

<form method="post" enctype="multipart/form-data">
<?php if($duzenle): ?>
<input type="hidden" name="yazi_id" value="<?= $duzenle["yazi_id"] ?>">
<?php endif; ?>

<input name="baslik" placeholder="Başlık"
value="<?= htmlspecialchars($duzenle["baslik"] ?? "") ?>" required>

<select name="kategori_id" required>
<option value="">Kategori Seç</option>
<?php foreach($kategoriler as $k): ?>
<option value="<?= $k["kategori_id"] ?>"
<?= isset($duzenle) && $duzenle["kategori_id"]==$k["kategori_id"] ? "selected":"" ?>>
<?= htmlspecialchars($k["kategori_adi"]) ?>
</option>
<?php endforeach; ?>
</select>

<textarea name="icerik" rows="6" placeholder="İçerik"><?= htmlspecialchars($duzenle["icerik"] ?? "") ?></textarea>

<input name="link" placeholder="Harici link" value="<?= htmlspecialchars($duzenle["link"] ?? "") ?>">

<input type="file" name="resim">

<button name="<?= $duzenle ? "yazi_guncelle" : "yazi_kaydet" ?>">
<?= $duzenle ? "Güncelle" : "Kaydet" ?>
</button>
</form>
</div>

<div class="box">
<h2>📚 Yazılar</h2>

<table>
<tr>
<th>Başlık</th>
<th>Kategori</th>
<th>Resim</th>
<th>İşlem</th>
</tr>

<?php foreach($yazilar as $y): ?>
<tr>
<td><?= htmlspecialchars($y["baslik"]) ?></td>
<td><?= htmlspecialchars($y["kategori_adi"]) ?></td>
<td><?php if($y["kapak_resim"]): ?><img src="upload/<?= $y["kapak_resim"] ?>"><?php endif; ?></td>
<td>
<a href="?duzenle=<?= $y["yazi_id"] ?>">Düzenle</a> |
<a href="?sil=<?= $y["yazi_id"] ?>" onclick="return confirm('Silinsin mi?')">Sil</a>
</td>
</tr>
<?php endforeach; ?>
</table>

</div>
</div>
</body>
</html>
