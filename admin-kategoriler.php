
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

/* GÜVENLİ ÇIKTI */
function temizle($deger) {
    return htmlspecialchars((string)$deger, ENT_QUOTES, "UTF-8");
}

$hata = "";

/* ===============================
   FORM İŞLEMLERİ
================================ */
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
           KATEGORİ SİL
        ================================ */
        if (isset($_POST["sil"])) {

            $kategori_id = filter_var(
                $_POST["kategori_id"] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$kategori_id || $kategori_id < 1) {
                throw new Exception("Geçersiz kategori seçildi.");
            }

            // Kategoriye bağlı yazı var mı?
            $stmt = $conn->prepare(
                "SELECT COUNT(*) FROM yazilar WHERE kategori_id = ?"
            );
            $stmt->execute([$kategori_id]);

            $yazi_sayisi = $stmt->fetchColumn();

            if ($yazi_sayisi > 0) {
                throw new Exception("Bu kategoriye bağlı yazılar olduğu için silinemez.");
            }

            $stmt = $conn->prepare(
                "DELETE FROM kategoriler WHERE kategori_id = ?"
            );
            $stmt->execute([$kategori_id]);

            header("Location: admin-kategoriler.php?durum=silindi");
            exit;
        }

        /* ===============================
           KATEGORİ ADI KONTROLÜ
        ================================ */
        $kategori_adi = trim($_POST["kategori_adi"] ?? "");

        if ($kategori_adi === "") {
            throw new Exception("Kategori adı boş bırakılamaz.");
        }

        /* ===============================
           KATEGORİ EKLE
        ================================ */
        if (isset($_POST["ekle"])) {

            $stmt = $conn->prepare(
                "SELECT COUNT(*) FROM kategoriler WHERE kategori_adi = ?"
            );
            $stmt->execute([$kategori_adi]);

            if ($stmt->fetchColumn() > 0) {
                throw new Exception("Bu kategori zaten mevcut.");
            }

            $stmt = $conn->prepare(
                "INSERT INTO kategoriler (kategori_adi) VALUES (?)"
            );
            $stmt->execute([$kategori_adi]);

            header("Location: admin-kategoriler.php?durum=eklendi");
            exit;
        }

        /* ===============================
           KATEGORİ GÜNCELLE
        ================================ */
        if (isset($_POST["guncelle"])) {

            $kategori_id = filter_var(
                $_POST["kategori_id"] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$kategori_id || $kategori_id < 1) {
                throw new Exception("Geçersiz kategori seçildi.");
            }

            $stmt = $conn->prepare(
                "SELECT kategori_id FROM kategoriler WHERE kategori_id = ?"
            );
            $stmt->execute([$kategori_id]);

            if (!$stmt->fetch()) {
                throw new Exception("Güncellenecek kategori bulunamadı.");
            }

            $stmt = $conn->prepare("
                SELECT COUNT(*)
                FROM kategoriler
                WHERE kategori_adi = ?
                AND kategori_id != ?
            ");
            $stmt->execute([$kategori_adi, $kategori_id]);

            if ($stmt->fetchColumn() > 0) {
                throw new Exception("Bu isimde başka bir kategori zaten mevcut.");
            }

            $stmt = $conn->prepare(
                "UPDATE kategoriler SET kategori_adi = ? WHERE kategori_id = ?"
            );

            $stmt->execute([
                $kategori_adi,
                $kategori_id
            ]);

            header("Location: admin-kategoriler.php?durum=guncellendi");
            exit;
        }

    } catch (Exception $e) {
        $hata = $e->getMessage();

    } catch (PDOException $e) {
        error_log("Kategori yönetimi veritabanı hatası: " . $e->getMessage());
        $hata = "İşlem sırasında bir veritabanı hatası oluştu.";
    }
}

/* ===============================
   DÜZENLENECEK KATEGORİ
================================ */
$duzenle = null;

if (isset($_GET["duzenle"])) {

    $duzenle_id = filter_var(
        $_GET["duzenle"],
        FILTER_VALIDATE_INT
    );

    if ($duzenle_id && $duzenle_id > 0) {

        $stmt = $conn->prepare(
            "SELECT * FROM kategoriler WHERE kategori_id = ?"
        );

        $stmt->execute([$duzenle_id]);
        $duzenle = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

/* ===============================
   KATEGORİLER
================================ */
$kategoriler = $conn->query("
    SELECT *
    FROM kategoriler
    ORDER BY kategori_id DESC
")->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin - Kategoriler</title>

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

.navbar span {
    color: #00f2ff;
}

.navbar a {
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
    text-align: center;
    margin-bottom: 20px;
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
    border-radius: 18px;
    padding: 30px;
    margin-bottom: 30px;
    box-shadow: 0 0 30px rgba(0,242,255,.12);
}

.box h2 {
    margin-top: 0;
    color: #00f2ff;
}

/* MESAJLAR */
.mesaj {
    padding: 13px 16px;
    border-radius: 10px;
    margin-bottom: 20px;
    opacity: 1;
    transition: opacity .5s ease, transform .5s ease;
}

.mesaj.kaybol {
    opacity: 0;
    transform: translateY(-10px);
}

.hata {
    color: #ff8585;
    background: rgba(255,70,70,.12);
    border: 1px solid #ff5c5c;
}

.basarili {
    color: #00f2ff;
    background: rgba(0,242,255,.08);
    border: 1px solid #00f2ff;
}

/* FORM */
input {
    width: 100%;
    padding: 12px 14px;
    margin-top: 12px;
    background: #0d1018;
    color: white;
    border: 1px solid #2a2f3f;
    border-radius: 10px;
}

input:focus {
    outline: none;
    border-color: #00f2ff;
}

button {
    margin-top: 14px;
    padding: 12px 22px;
    background: #00f2ff;
    color: #000;
    border: none;
    border-radius: 25px;
    cursor: pointer;
    font-weight: bold;
}

button:hover {
    opacity: .9;
}

/* KATEGORİ LİSTE */
.kategori {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    padding: 14px 0;
    border-bottom: 1px solid #222;
}

.kategori:last-child {
    border-bottom: none;
}

.actions {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-shrink: 0;
}

.actions a {
    font-size: 14px;
    text-decoration: none;
    color: #00f2ff;
}

.actions a:last-child {
    color: #ff5c5c;
}

.actions a:hover {
    text-decoration: underline;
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
    border-radius: 0;
    font-size: 14px;
    font-weight: normal;
}

.sil-form button:hover {
    text-decoration: underline;
    opacity: 1;
}

/* MOBİL */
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
        font-size: 13px;
    }

    .sidebar {
        position: static;
        width: 100%;
        margin-top: 64px;
        padding: 12px;
        border-right: none;
        border-bottom: 1px solid #222;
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

    .kategori {
        align-items: flex-start;
        flex-direction: column;
    }

    .actions {
        margin-top: 5px;
    }
}
</style>
</head>

<body>

<!-- NAVBAR -->
<div class="navbar">
    <div>ADMIN PANEL</div>

    <div>
        👤 <span><?= temizle($_SESSION["kullanici_adi"] ?? "Admin") ?></span> |
        <a href="logout.php" style="color:#ff5c5c">Çıkış</a>
    </div>
</div>

<!-- SIDEBAR -->
<?php include "admin-sidebar.php"; ?>

<!-- CONTENT -->
<div class="content">

    <?php if ($hata !== ""): ?>
        <div class="mesaj hata" id="hataMesaji">
            ❌ <?= temizle($hata) ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET["durum"])): ?>

        <?php if ($_GET["durum"] === "eklendi"): ?>
            <div class="mesaj basarili" id="basariMesaji">
                ✓ Kategori başarıyla eklendi.
            </div>

        <?php elseif ($_GET["durum"] === "guncellendi"): ?>
            <div class="mesaj basarili" id="basariMesaji">
                ✓ Kategori başarıyla güncellendi.
            </div>

        <?php elseif ($_GET["durum"] === "silindi"): ?>
            <div class="mesaj basarili" id="basariMesaji">
                ✓ Kategori başarıyla silindi.
            </div>
        <?php endif; ?>

    <?php endif; ?>

    <!-- KATEGORİ EKLE -->
    <div class="box">

        <h2>📁 Kategori Ekle</h2>

        <form method="post">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= temizle($_SESSION["csrf_token"]) ?>"
            >

            <input
                name="kategori_adi"
                placeholder="Kategori adı"
                required
                maxlength="150"
            >

            <button type="submit" name="ekle">Ekle</button>

        </form>

    </div>

    <!-- KATEGORİLER -->
    <div class="box">

        <h2>Mevcut Kategoriler</h2>

        <?php foreach ($kategoriler as $k): ?>

            <?php if (
                isset($_GET["duzenle"]) &&
                (int)$_GET["duzenle"] === (int)$k["kategori_id"]
            ): ?>

                <form method="post" class="kategori">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= temizle($_SESSION["csrf_token"]) ?>"
                    >

                    <input
                        type="hidden"
                        name="kategori_id"
                        value="<?= (int)$k["kategori_id"] ?>"
                    >

                    <input
                        name="kategori_adi"
                        value="<?= temizle($k["kategori_adi"]) ?>"
                        required
                        maxlength="150"
                    >

                    <div class="actions">

                        <button type="submit" name="guncelle">
                            Kaydet
                        </button>

                        <a href="admin-kategoriler.php">İptal</a>

                    </div>

                </form>

            <?php else: ?>

                <div class="kategori">

                    <span><?= temizle($k["kategori_adi"]) ?></span>

                    <div class="actions">

                        <a href="?duzenle=<?= (int)$k["kategori_id"] ?>">
                            Düzenle
                        </a>

                        <form
                            method="post"
                            class="sil-form"
                            onsubmit="return confirm('Bu kategoriyi silmek istiyor musun?');"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= temizle($_SESSION["csrf_token"]) ?>"
                            >

                            <input
                                type="hidden"
                                name="kategori_id"
                                value="<?= (int)$k["kategori_id"] ?>"
                            >

                            <button type="submit" name="sil">
                                Sil
                            </button>

                        </form>

                    </div>

                </div>

            <?php endif; ?>

        <?php endforeach; ?>

        <?php if (empty($kategoriler)): ?>
            <p>Henüz kategori yok.</p>
        <?php endif; ?>

    </div>

</div>

<script>
// Başarı ve hata mesajlarını 3 saniye sonra kaldır
const mesajlar = document.querySelectorAll(".mesaj");

mesajlar.forEach(function(mesaj) {

    setTimeout(function() {

        mesaj.classList.add("kaybol");

        setTimeout(function() {
            mesaj.remove();
        }, 500);

    }, 3000);

});

// Başarı mesajı varsa adres çubuğundaki durum bilgisini temizle
const basariMesaji = document.getElementById("basariMesaji");

if (basariMesaji) {

    const yeniAdres = new URL(window.location.href);

    yeniAdres.searchParams.delete("durum");

    window.history.replaceState(
        {},
        document.title,
        yeniAdres.pathname + yeniAdres.search + yeniAdres.hash
    );
}
</script>

</body>
</html>
