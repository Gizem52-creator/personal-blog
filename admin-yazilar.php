
<?php
session_start();
require "db_baglanti.php";

/* ===============================
   ADMİN KONTROLÜ
================================ */
if (
    !isset($_SESSION["kullanici_id"]) ||
    ($_SESSION["rol"] ?? "") !== "admin"
) {
    header("Location: admin-login.php");
    exit;
}

/* CSRF TOKEN */
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

/* HTML GÜVENLİ ÇIKTI */
function temizle($deger) {
    return htmlspecialchars((string)$deger, ENT_QUOTES, "UTF-8");
}

/* RESİM YÜKLEME */
function resimYukle($dosya) {

    if (!isset($dosya) || $dosya["error"] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($dosya["error"] !== UPLOAD_ERR_OK) {
        throw new Exception("Resim yüklenirken bir hata oluştu.");
    }

    // En fazla 5 MB
    if ($dosya["size"] > 5 * 1024 * 1024) {
        throw new Exception("Resim boyutu en fazla 5 MB olabilir.");
    }

    // İzin verilen resim türleri
    $izinliTurler = [
        "image/jpeg" => "jpg",
        "image/png"  => "png",
        "image/webp" => "webp"
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($dosya["tmp_name"]);

    if (!isset($izinliTurler[$mime])) {
        throw new Exception("Yalnızca JPG, PNG ve WEBP formatında resim yükleyebilirsiniz.");
    }

    $klasor = __DIR__ . "/upload/";

    if (!is_dir($klasor) || !is_writable($klasor)) {
        throw new Exception("Upload klasörü bulunamadı veya yazılabilir değil.");
    }

    $dosyaAdi = bin2hex(random_bytes(16)) . "." . $izinliTurler[$mime];

    if (!move_uploaded_file($dosya["tmp_name"], $klasor . $dosyaAdi)) {
        throw new Exception("Resim sunucuya kaydedilemedi.");
    }

    return $dosyaAdi;
}

/* ===============================
   FORM İŞLEMLERİ
================================ */
$hata = "";
$formVerisi = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    try {

        // CSRF kontrolü
        if (
            !isset($_POST["csrf_token"]) ||
            !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
        ) {
            throw new Exception("Güvenlik doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.");
        }

        /* ===============================
           YAZI SİL
        ================================ */
        if (isset($_POST["yazi_sil"])) {

            $yazi_id = filter_var($_POST["yazi_id"] ?? null, FILTER_VALIDATE_INT);

            if (!$yazi_id || $yazi_id < 1) {
                throw new Exception("Geçersiz yazı seçildi.");
            }

            $stmt = $conn->prepare("DELETE FROM yazilar WHERE yazi_id = ?");
            $stmt->execute([$yazi_id]);

            header("Location: admin-yazilar.php");
            exit;
        }

        /* ===============================
           YENİ YAZI EKLE
        ================================ */
        if (isset($_POST["yazi_kaydet"])) {

            $kategori_id = filter_var(
                $_POST["kategori_id"] ?? null,
                FILTER_VALIDATE_INT
            );

            $baslik = trim($_POST["baslik"] ?? "");
            $icerik = trim($_POST["icerik"] ?? "");
            $link = trim($_POST["link"] ?? "");

            $formVerisi = $_POST;

            if (!$kategori_id || $kategori_id < 1) {
                throw new Exception("Lütfen geçerli bir kategori seçin.");
            }

            if ($baslik === "") {
                throw new Exception("Yazı başlığı boş bırakılamaz.");
            }

            if ($link !== "" && !filter_var($link, FILTER_VALIDATE_URL)) {
                throw new Exception("Lütfen geçerli bir bağlantı adresi girin.");
            }

            // Kategori gerçekten mevcut mu?
            $kategoriKontrol = $conn->prepare(
                "SELECT kategori_id FROM kategoriler WHERE kategori_id = ?"
            );
            $kategoriKontrol->execute([$kategori_id]);

            if (!$kategoriKontrol->fetch()) {
                throw new Exception("Seçilen kategori bulunamadı.");
            }

            $kapak_resim = resimYukle($_FILES["resim"] ?? null);

            $stmt = $conn->prepare("
                INSERT INTO yazilar
                (kullanici_id, kategori_id, baslik, icerik, link, kapak_resim)
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $_SESSION["kullanici_id"],
                $kategori_id,
                $baslik,
                $icerik,
                $link !== "" ? $link : null,
                $kapak_resim
            ]);

            header("Location: admin-yazilar.php");
            exit;
        }

    } catch (PDOException $e) {

        error_log("Yazı yönetimi veritabanı hatası: " . $e->getMessage());
        $hata = "İşlem sırasında bir veritabanı hatası oluştu.";

    } catch (Exception $e) {

        $hata = $e->getMessage();
    }
}

/* ===============================
   KATEGORİLER VE YAZILAR
================================ */
$kategoriler = $conn->query("
    SELECT * FROM kategoriler
    ORDER BY kategori_adi ASC
")->fetchAll(PDO::FETCH_ASSOC);

$yazilar = $conn->query("
    SELECT y.*, k.kategori_adi
    FROM yazilar y
    LEFT JOIN kategoriler k ON k.kategori_id = y.kategori_id
    ORDER BY y.olusturma_tarihi DESC
")->fetchAll(PDO::FETCH_ASSOC);

$baslikDegeri = $formVerisi["baslik"] ?? "";
$icerikDegeri = $formVerisi["icerik"] ?? "";
$linkDegeri = $formVerisi["link"] ?? "";
$kategoriDegeri = $formVerisi["kategori_id"] ?? "";

?>

<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin - Yazılar</title>

<style>
* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    margin: 0;
    background: #0b0b0b;
    color: white;
}

/* NAVBAR */
.navbar {
    height: 64px;
    background: #000;
    border-bottom: 1px solid #222;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 30px;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 1000;
}

.navbar .title {
    color: #00f2ff;
    font-size: 20px;
    font-weight: bold;
}

.navbar a {
    color: #ff5c5c;
    text-decoration: none;
}

/* SIDEBAR */
.sidebar {
    width: 240px;
    position: fixed;
    top: 64px;
    left: 0;
    bottom: 0;
    background: #000;
    border-right: 1px solid #222;
    padding: 25px 20px;
    overflow-y: auto;
}

.sidebar h3 {
    color: #00f2ff;
    margin-bottom: 20px;
    text-align: center;
}

.sidebar a {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 15px;
    margin-bottom: 10px;
    border-radius: 12px;
    color: white;
    text-decoration: none;
    background: #111;
    transition: .2s;
}

.sidebar a:hover {
    background: #00f2ff;
    color: black;
}

/* CONTENT */
.content {
    margin-left: 240px;
    padding: 100px 40px 40px;
}

/* BOX */
.box {
    background: #111;
    border-radius: 20px;
    padding: 30px;
    margin-bottom: 30px;
    box-shadow: 0 0 30px rgba(0,242,255,.12);
    overflow-x: auto;
}

.box h2 {
    color: #00f2ff;
    margin-top: 0;
}

/* HATA */
.hata {
    background: rgba(255, 70, 70, .12);
    border: 1px solid #ff5c5c;
    color: #ff8585;
    padding: 13px;
    border-radius: 10px;
    margin-bottom: 20px;
}

/* FORM */
input, textarea, select {
    width: 100%;
    padding: 12px 14px;
    margin-top: 12px;
    background: #0b0b0b;
    color: white;
    border: 1px solid #222;
    border-radius: 12px;
}

input:focus, textarea:focus, select:focus {
    outline: none;
    border-color: #00f2ff;
}

input[type="file"] {
    cursor: pointer;
}

button {
    margin-top: 16px;
    padding: 12px 18px;
    background: #00f2ff;
    color: black;
    border: none;
    border-radius: 12px;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    opacity: .85;
}

/* TABLE */
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
    min-width: 550px;
}

th, td {
    padding: 12px;
    border-bottom: 1px solid #222;
    text-align: left;
}

th {
    color: #aaa;
    font-size: 13px;
}

td img {
    max-width: 70px;
    max-height: 70px;
    object-fit: cover;
    border-radius: 10px;
}

.islem-link {
    color: #00f2ff;
    text-decoration: none;
}

.sil-form {
    display: inline;
}

.sil-form button {
    margin: 0;
    padding: 0;
    background: none;
    color: #ff5c5c;
    border: none;
    font-weight: normal;
    cursor: pointer;
}

@media (max-width: 900px) {
    .sidebar {
        width: 190px;
        padding: 20px 12px;
    }

    .content {
        margin-left: 190px;
        padding: 90px 20px 30px;
    }
}

@media (max-width: 650px) {
    .navbar {
        padding: 0 15px;
    }

    .navbar .title {
        font-size: 16px;
    }

    .sidebar {
        position: static;
        width: 100%;
        margin-top: 64px;
        padding: 12px;
        border-right: none;
        border-bottom: 1px solid #222;
    }

    .sidebar h3 {
        margin: 5px 0 12px;
    }

    .sidebar a {
        display: inline-flex;
        padding: 9px 12px;
        margin: 3px;
        font-size: 13px;
    }

    .content {
        margin-left: 0;
        padding: 25px 12px;
    }

    .box {
        padding: 20px 15px;
    }
}
</style>
</head>

<body>

<div class="navbar">
    <div class="title">ADMIN PANEL</div>

    <div>
        👤 <?= temizle($_SESSION["kullanici_adi"] ?? "Admin") ?> |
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

    <!-- YAZI EKLEME -->
    <div class="box">

        <h2>📝 Yeni Yazı Ekle</h2>

        <?php if ($hata !== ""): ?>
            <div class="hata"><?= temizle($hata) ?></div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= temizle($_SESSION["csrf_token"]) ?>"
            >

            <input
                name="baslik"
                placeholder="Başlık"
                value="<?= temizle($baslikDegeri) ?>"
                required
            >

            <select name="kategori_id" required>
                <option value="">Kategori Seç</option>

                <?php foreach ($kategoriler as $k): ?>
                    <option
                        value="<?= temizle($k["kategori_id"]) ?>"
                        <?= (string)$kategoriDegeri === (string)$k["kategori_id"] ? "selected" : "" ?>
                    >
                        <?= temizle($k["kategori_adi"]) ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <textarea
                name="icerik"
                rows="6"
                placeholder="İçerik"
            ><?= temizle($icerikDegeri) ?></textarea>

            <input
                name="link"
                type="url"
                placeholder="Harici link"
                value="<?= temizle($linkDegeri) ?>"
            >

            <label for="resim">
                Kapak Resmi (JPG, PNG veya WEBP - En fazla 5 MB)
            </label>

            <input
                type="file"
                name="resim"
                id="resim"
                accept=".jpg,.jpeg,.png,.webp"
            >

            <button type="submit" name="yazi_kaydet">
                Kaydet
            </button>

        </form>

    </div>

    <!-- YAZI LİSTESİ -->
    <div class="box">

        <h2>📚 Yazılar</h2>

        <table>
            <tr>
                <th>Başlık</th>
                <th>Kategori</th>
                <th>Resim</th>
                <th>İşlem</th>
            </tr>

            <?php foreach ($yazilar as $y): ?>
                <tr>

                    <td><?= temizle($y["baslik"]) ?></td>

                    <td>
                        <?= temizle($y["kategori_adi"] ?? "Kategori bulunamadı") ?>
                    </td>

                    <td>
                        <?php if (!empty($y["kapak_resim"])): ?>
                            <img
                                src="upload/<?= temizle(rawurlencode($y["kapak_resim"])) ?>"
                                alt="Yazı kapak resmi"
                            >
                        <?php endif; ?>
                    </td>

                    <td>
                        <a
                            class="islem-link"
                            href="admin-yazi-duzenle.php?id=<?= (int)$y["yazi_id"] ?>"
                        >Düzenle</a>

                        |

                        <form
                            method="post"
                            class="sil-form"
                            onsubmit="return confirm('Bu yazıyı silmek istediğine emin misin?');"
                        >
                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= temizle($_SESSION["csrf_token"]) ?>"
                            >

                            <input
                                type="hidden"
                                name="yazi_id"
                                value="<?= (int)$y["yazi_id"] ?>"
                            >

                            <button type="submit" name="yazi_sil">Sil</button>
                        </form>
                    </td>

                </tr>
            <?php endforeach; ?>

            <?php if (empty($yazilar)): ?>
                <tr>
                    <td colspan="4">Henüz eklenmiş bir yazı bulunmuyor.</td>
                </tr>
            <?php endif; ?>

        </table>

    </div>

</div>

</body>
</html>
