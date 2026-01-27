<?php
session_start();
require_once "db_baglanti.php";

/* =================================================
   GİRİŞ KONTROLÜ
   ================================================= */
if (!isset($_SESSION['kullanici_id'])) {
    header("Location: admin-login.php");
    exit;
}

/* =================================================
   AJAX KATEGORİ EKLEME
   ================================================= */
if (isset($_POST['ajax_kategori_ekle'])) {
    $kategori_adi = trim($_POST['kategori_adi']);

    if ($kategori_adi === '') {
        echo json_encode(['durum' => 'hata']);
        exit;
    }

    $kontrol = $conn->prepare("SELECT kategori_id FROM kategoriler WHERE kategori_adi = ?");
    $kontrol->execute([$kategori_adi]);

    if ($kontrol->fetch()) {
        echo json_encode(['durum' => 'var']);
        exit;
    }

    $ekle = $conn->prepare("INSERT INTO kategoriler (kategori_adi) VALUES (?)");
    $ekle->execute([$kategori_adi]);

    echo json_encode([
        'durum' => 'ok',
        'id'    => $conn->lastInsertId(),
        'ad'    => $kategori_adi
    ]);
    exit;
}

/* =================================================
   ID KONTROL
   ================================================= */
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Geçersiz yazı ID");
}

$yazi_id = (int)$_GET['id'];

/* =================================================
   YAZIYI ÇEK
   ================================================= */
$stmt = $conn->prepare("SELECT * FROM yazilar WHERE yazi_id = ?");
$stmt->execute([$yazi_id]);
$yazi = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$yazi) {
    die("Yazı bulunamadı");
}

/* =================================================
   KATEGORİLER
   ================================================= */
$kategoriler = $conn
    ->query("SELECT * FROM kategoriler ORDER BY kategori_adi")
    ->fetchAll(PDO::FETCH_ASSOC);

/* =================================================
   GÜNCELLE
   ================================================= */
if ($_SERVER["REQUEST_METHOD"] === "POST" && !isset($_POST['ajax_kategori_ekle'])) {

    $baslik      = trim($_POST["baslik"]);
    $icerik      = trim($_POST["icerik"]);
    $kategori_id = (int)$_POST["kategori_id"];
    $link        = !empty($_POST["link"])  ? trim($_POST["link"])  : null;
    $resim       = !empty($_POST["resim"]) ? trim($_POST["resim"]) : null;

    $guncelle = $conn->prepare("
        UPDATE yazilar SET
            baslik = ?,
            icerik = ?,
            kategori_id = ?,
            link = ?,
            resim = ?
        WHERE yazi_id = ?
    ");

    $guncelle->execute([
        $baslik,
        $icerik,
        $kategori_id,
        $link,
        $resim,
        $yazi_id
    ]);

    header("Location: admin-yazilar.php?durum=duzenlendi");
    exit;
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Yazıyı Düzenle</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body{
    background:#0b0f1a;
    color:#fff;
}
.card{
    background:#11162a;
    border:1px solid #00f2ff;
    box-shadow:0 0 20px #00f2ff66;
}
label{
    color:#00f2ff;
    font-weight:600;
}
.btn-neon{
    background:linear-gradient(90deg,#00f2ff,#00ff85);
    border:none;
    color:#000;
    font-weight:bold;
}
.btn-neon:hover{
    opacity:.9;
}
</style>
</head>

<body>

<div class="container mt-5">
    <div class="card p-4">
        <h3 class="mb-4">✏️ Yazıyı Düzenle</h3>

        <form method="post">

            <div class="mb-3">
                <label>Başlık</label>
                <input type="text" name="baslik" class="form-control"
                       value="<?= htmlspecialchars($yazi['baslik']) ?>" required>
            </div>

            <div class="mb-3">
                <label>İçerik</label>
                <textarea name="icerik" class="form-control" rows="7" required><?= htmlspecialchars($yazi['icerik']) ?></textarea>
            </div>

            <div class="mb-3">
                <label>Kategori</label>
                <select name="kategori_id" id="kategoriSelect" class="form-select" required>
                    <?php foreach ($kategoriler as $kat): ?>
                        <option value="<?= $kat['kategori_id'] ?>"
                            <?= $kat['kategori_id'] == $yazi['kategori_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($kat['kategori_adi']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label>➕ Yeni Kategori Ekle</label>
                <div class="d-flex gap-2">
                    <input type="text" id="yeniKategori" class="form-control" placeholder="Kategori adı">
                    <button type="button" class="btn btn-neon" onclick="kategoriEkle()">Ekle</button>
                </div>
                <small id="katMesaj" class="text-info mt-1 d-block"></small>
            </div>

            <div class="mb-3">
                <label>Harici Link</label>
                <input type="url" name="link" class="form-control"
                       value="<?= htmlspecialchars($yazi['link']) ?>">
            </div>

            <div class="mb-3">
                <label>Resim URL</label>
                <input type="url" name="resim" class="form-control"
                       value="<?= htmlspecialchars($yazi['resim']) ?>">
            </div>

            <div class="d-flex gap-2">
                <button class="btn btn-neon">💾 Güncelle</button>
                <a href="admin-yazilar.php" class="btn btn-secondary">İptal</a>
            </div>

        </form>
    </div>
</div>

<script>
function kategoriEkle() {
    const ad = document.getElementById('yeniKategori').value.trim();
    const mesaj = document.getElementById('katMesaj');

    if (ad === '') {
        mesaj.innerText = 'Kategori adı boş olamaz.';
        return;
    }

    fetch('', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: new URLSearchParams({
            ajax_kategori_ekle: 1,
            kategori_adi: ad
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.durum === 'ok') {
            const select = document.getElementById('kategoriSelect');
            const opt = document.createElement('option');
            opt.value = data.id;
            opt.textContent = data.ad;
            opt.selected = true;
            select.appendChild(opt);

            document.getElementById('yeniKategori').value = '';
            mesaj.innerText = 'Kategori eklendi ✔';
        } else if (data.durum === 'var') {
            mesaj.innerText = 'Bu kategori zaten var.';
        } else {
            mesaj.innerText = 'Hata oluştu.';
        }
    });
}
</script>

</body>
</html>
