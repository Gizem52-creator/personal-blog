<?php
session_start();
require_once "db_baglanti.php";

/* =================================================
   GİRİŞ KONTROLÜ
================================================= */
if (!isset($_SESSION["kullanici_id"])) {
    header("Location: admin-login.php");
    exit;
}

/* =================================================
   CSRF TOKEN
================================================= */
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

/* =================================================
   ID KONTROLÜ
================================================= */
if (!isset($_GET["id"]) || !filter_var($_GET["id"], FILTER_VALIDATE_INT)) {
    die("Geçersiz yazı ID.");
}

$yazi_id = (int)$_GET["id"];

/* =================================================
   HTML GÜVENLİ ÇIKTI
================================================= */
function temizle($deger) {
    return htmlspecialchars((string)$deger, ENT_QUOTES, "UTF-8");
}

/* =================================================
   YAZIYI ÇEK
================================================= */
$stmt = $conn->prepare("SELECT * FROM yazilar WHERE yazi_id = ?");
$stmt->execute([$yazi_id]);
$yazi = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$yazi) {
    die("Yazı bulunamadı.");
}

/* =================================================
   AJAX KATEGORİ EKLEME
================================================= */
if (isset($_POST["ajax_kategori_ekle"])) {

    header("Content-Type: application/json; charset=utf-8");

    $kategori_adi = trim($_POST["kategori_adi"] ?? "");

    if ($kategori_adi === "") {
        echo json_encode(["durum" => "hata"]);
        exit;
    }

    $kontrol = $conn->prepare(
        "SELECT kategori_id FROM kategoriler WHERE kategori_adi = ?"
    );
    $kontrol->execute([$kategori_adi]);

    if ($kontrol->fetch()) {
        echo json_encode(["durum" => "var"]);
        exit;
    }

    $ekle = $conn->prepare(
        "INSERT INTO kategoriler (kategori_adi) VALUES (?)"
    );
    $ekle->execute([$kategori_adi]);

    echo json_encode([
        "durum" => "ok",
        "id" => $conn->lastInsertId(),
        "ad" => $kategori_adi
    ]);

    exit;
}

/* =================================================
   GÜNCELLEME
================================================= */
$hata = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        $hata = "Güvenlik doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.";

    } else {

        $baslik = trim($_POST["baslik"] ?? "");
        $icerik = trim($_POST["icerik"] ?? "");
        $kategori_id = (int)($_POST["kategori_id"] ?? 0);
        $link = trim($_POST["link"] ?? "");

        if ($baslik === "" || $icerik === "" || $kategori_id <= 0) {

            $hata = "Lütfen zorunlu alanları doldurun.";

        } else {

            $kategoriKontrol = $conn->prepare(
                "SELECT kategori_id FROM kategoriler WHERE kategori_id = ?"
            );
            $kategoriKontrol->execute([$kategori_id]);

            if (!$kategoriKontrol->fetch()) {

                $hata = "Seçilen kategori bulunamadı.";

            } elseif (
                $link !== "" &&
                !filter_var($link, FILTER_VALIDATE_URL)
            ) {

                $hata = "Lütfen geçerli bir harici bağlantı girin.";

            } else {

                try {

                    /* MEVCUT RESİM */
                    $mevcutResim = !empty($yazi["kapak_resim"])
                        ? $yazi["kapak_resim"]
                        : ($yazi["resim"] ?? null);

                    $yeniResim = $mevcutResim;

                    /* YENİ RESİM SEÇİLDİYSE */
                    if (
                        isset($_FILES["resim"]) &&
                        $_FILES["resim"]["error"] !== UPLOAD_ERR_NO_FILE
                    ) {

                        if ($_FILES["resim"]["error"] !== UPLOAD_ERR_OK) {
                            throw new Exception("Resim yüklenirken bir hata oluştu.");
                        }

                        if ($_FILES["resim"]["size"] > 5 * 1024 * 1024) {
                            throw new Exception("Resim boyutu en fazla 5 MB olabilir.");
                        }

                        $izinliTurler = [
                            "image/jpeg" => "jpg",
                            "image/png" => "png",
                            "image/webp" => "webp"
                        ];

                        $finfo = new finfo(FILEINFO_MIME_TYPE);
                        $mime = $finfo->file($_FILES["resim"]["tmp_name"]);

                        if (!isset($izinliTurler[$mime])) {
                            throw new Exception(
                                "Yalnızca JPG, PNG ve WEBP formatında resim yükleyebilirsiniz."
                            );
                        }

                        $klasor = __DIR__ . "/upload/";

                        if (!is_dir($klasor) || !is_writable($klasor)) {
                            throw new Exception(
                                "Upload klasörü bulunamadı veya yazılabilir değil."
                            );
                        }

                        $dosyaAdi = bin2hex(random_bytes(16))
                            . "." . $izinliTurler[$mime];

                        if (!move_uploaded_file(
                            $_FILES["resim"]["tmp_name"],
                            $klasor . $dosyaAdi
                        )) {
                            throw new Exception("Yeni resim kaydedilemedi.");
                        }

                        $yeniResim = $dosyaAdi;
                    }

                    /* VERİTABANINI GÜNCELLE */
                    $guncelle = $conn->prepare("
                        UPDATE yazilar SET
                            baslik = ?,
                            icerik = ?,
                            kategori_id = ?,
                            link = ?,
                            resim = ?,
                            kapak_resim = ?,
                            guncelleme_tarihi = NOW()
                        WHERE yazi_id = ?
                    ");

                    $guncelle->execute([
                        $baslik,
                        $icerik,
                        $kategori_id,
                        $link !== "" ? $link : null,
                        $yeniResim,
                        $yeniResim,
                        $yazi_id
                    ]);

                    /* AYNI SAYFAYA DÖN */
                    header(
                        "Location: admin-yazi-duzenle.php?id="
                        . $yazi_id . "&durum=duzenlendi"
                    );
                    exit;

                } catch (PDOException $e) {

                    error_log("Yazı güncelleme hatası: " . $e->getMessage());
                    $hata = "Yazı güncellenirken bir veritabanı hatası oluştu.";

                } catch (Exception $e) {

                    $hata = $e->getMessage();
                }
            }
        }

        /* HATA VARSA FORM DEĞERLERİNİ KORU */
        if ($hata !== "") {
            $yazi["baslik"] = $baslik;
            $yazi["icerik"] = $icerik;
            $yazi["kategori_id"] = $kategori_id;
            $yazi["link"] = $link;
        }
    }
}

/* =================================================
   KATEGORİLER
================================================= */
$kategoriler = $conn
    ->query("SELECT * FROM kategoriler ORDER BY kategori_adi")
    ->fetchAll(PDO::FETCH_ASSOC);

/* =================================================
   BAŞARI BİLDİRİMİ
================================================= */
$basari = (($_GET["durum"] ?? "") === "duzenlendi");

$resimGoster = !empty($yazi["kapak_resim"])
    ? $yazi["kapak_resim"]
    : ($yazi["resim"] ?? "");

?>

<!DOCTYPE html>
<html lang="tr">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Düzenle</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>

body {
    background: #0b0f1a;
    color: #fff;
}

.card {
    background: #11162a;
    border: 1px solid #00f2ff;
    box-shadow: 0 0 20px #00f2ff66;
}

h3 {
    color: #fff !important;
    font-weight: 700;
    opacity: 1;
}

label {
    color: #00f2ff;
    font-weight: 600;
}

.btn-neon {
    background: linear-gradient(90deg, #00f2ff, #00ff85);
    border: none;
    color: #000;
    font-weight: bold;
}

.btn-neon:hover {
    opacity: .9;
}

.mevcut-resim {
    max-width: 180px;
    max-height: 150px;
    object-fit: cover;
    border-radius: 10px;
    border: 1px solid #00f2ff;
    margin-top: 10px;
}

/* BAŞARI BİLDİRİMİ */

.bildirim-arkaplan {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, .78);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9999;
    padding: 15px;
}

.bildirim-kutu {
    width: 100%;
    max-width: 400px;
    background: #11162a;
    border: 1px solid #00ff85;
    box-shadow: 0 0 25px #00ff8566;
    border-radius: 15px;
    padding: 30px;
    text-align: center;
}

.bildirim-kutu h4 {
    color: #00ff85;
    margin-bottom: 15px;
}

.bildirim-kutu p {
    color: #fff;
    margin-bottom: 25px;
}

.bildirim-kutu button {
    min-width: 110px;
}

</style>
</head>

<body>

<div class="container mt-5 mb-5">

    <div class="card p-4">

        <h3 class="mb-4">Düzenle</h3>

        <?php if ($hata !== ""): ?>
            <div class="alert alert-danger">
                <?= temizle($hata) ?>
            </div>
        <?php endif; ?>

        <form
            method="POST"
            enctype="multipart/form-data"
            action="admin-yazi-duzenle.php?id=<?= $yazi_id ?>"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= temizle($_SESSION["csrf_token"]) ?>"
            >

            <div class="mb-3">

                <label>Başlık</label>

                <input
                    type="text"
                    name="baslik"
                    class="form-control"
                    value="<?= temizle($yazi["baslik"]) ?>"
                    required
                >

            </div>

            <div class="mb-3">

                <label>İçerik</label>

                <textarea
                    name="icerik"
                    class="form-control"
                    rows="7"
                    required
                ><?= temizle($yazi["icerik"]) ?></textarea>

            </div>

            <div class="mb-3">

                <label>Kategori</label>

                <select
                    name="kategori_id"
                    id="kategoriSelect"
                    class="form-select"
                    required
                >

                    <?php foreach ($kategoriler as $kat): ?>

                        <option
                            value="<?= (int)$kat["kategori_id"] ?>"
                            <?= $kat["kategori_id"] == $yazi["kategori_id"] ? "selected" : "" ?>
                        >
                            <?= temizle($kat["kategori_adi"]) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="mb-3">

                <label>➕ Yeni Kategori Ekle</label>

                <div class="d-flex gap-2">

                    <input
                        type="text"
                        id="yeniKategori"
                        class="form-control"
                        placeholder="Kategori adı"
                    >

                    <button
                        type="button"
                        class="btn btn-neon"
                        onclick="kategoriEkle()"
                    >
                        Ekle
                    </button>

                </div>

                <small
                    id="katMesaj"
                    class="text-info mt-1 d-block"
                ></small>

            </div>

            <div class="mb-3">

                <label>Harici Link</label>

                <input
                    type="url"
                    name="link"
                    class="form-control"
                    value="<?= temizle($yazi["link"] ?? "") ?>"
                    placeholder="İsteğe bağlı"
                >

            </div>

            <div class="mb-3">

                <label>Kapak Resmi</label>

                <?php if ($resimGoster !== ""): ?>

                    <div>
                        <p class="mb-1">Mevcut resim:</p>

                        <img
                            src="upload/<?= temizle(rawurlencode(basename($resimGoster))) ?>"
                            class="mevcut-resim"
                            alt="Mevcut kapak resmi"
                        >
                    </div>

                <?php endif; ?>

                <input
                    type="file"
                    name="resim"
                    class="form-control mt-2"
                    accept=".jpg,.jpeg,.png,.webp"
                >

                <small class="text-secondary">
                    Yeni resim seçmezsen mevcut resim korunur. En fazla 5 MB.
                </small>

            </div>

            <div class="d-flex gap-2">

                <button type="submit" class="btn btn-neon">
                    💾 Güncelle
                </button>

                <a href="admin-yazilar.php" class="btn btn-secondary">
                    İptal
                </a>

            </div>

        </form>

    </div>

</div>

<script>

function kategoriEkle() {

    const ad = document.getElementById("yeniKategori").value.trim();
    const mesaj = document.getElementById("katMesaj");

    if (ad === "") {
        mesaj.innerText = "Kategori adı boş olamaz.";
        return;
    }

    fetch("admin-yazi-duzenle.php?id=<?= $yazi_id ?>", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: new URLSearchParams({
            ajax_kategori_ekle: 1,
            kategori_adi: ad
        })
    })

    .then(res => res.json())

    .then(data => {

        if (data.durum === "ok") {

            const select = document.getElementById("kategoriSelect");
            const opt = document.createElement("option");

            opt.value = data.id;
            opt.textContent = data.ad;
            opt.selected = true;

            select.appendChild(opt);

            document.getElementById("yeniKategori").value = "";

            mesaj.innerText = "Kategori eklendi ✔";

        } else if (data.durum === "var") {

            mesaj.innerText = "Bu kategori zaten var.";

        } else {

            mesaj.innerText = "Hata oluştu.";
        }

    })

    .catch(() => {
        mesaj.innerText = "Kategori eklenirken bir hata oluştu.";
    });

}

</script>

<?php if ($basari): ?>

<div class="bildirim-arkaplan">

    <div class="bildirim-kutu">

        <h4>✔ Yazı başarıyla güncellendi!</h4>

        <p>
            Değişikliklerin kaydedildi.
            Yazını kontrol edebilirsin.
        </p>

        <button
            type="button"
            class="btn btn-neon"
            onclick="window.location.href='admin-yazilar.php'"
        >
            Tamam
        </button>

    </div>

</div>

<?php endif; ?>

</body>
</html>
