
<?php
session_start();
require "db_baglanti.php";

/* ===============================
   ADMIN KONTROL
================================ */
if (
    !isset($_SESSION["kullanici_id"]) ||
    ($_SESSION["rol"] ?? "") !== "admin"
) {
    header("Location: admin-login.php");
    exit;
}

/* ===============================
   CSRF TOKEN
================================ */
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION["csrf_token"];

/* ===============================
   BİLDİRİM FONKSİYONU
================================ */
function yorumMesaji($tip, $mesaj)
{
    $_SESSION["yorum_mesaj"] = [
        "tip" => $tip,
        "mesaj" => $mesaj
    ];
}

/* ===============================
   YORUM SİL
   ALT YORUMLAR DAHİL
================================ */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["sil"])) {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        yorumMesaji("hata", "Güvenlik doğrulaması başarısız oldu.");
        header("Location: admin-yorumlar.php");
        exit;
    }

    $yorum_id = filter_var(
        $_POST["yorum_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$yorum_id || $yorum_id <= 0) {
        yorumMesaji("hata", "Geçersiz yorum seçildi.");
        header("Location: admin-yorumlar.php");
        exit;
    }

    try {
        $conn->beginTransaction();

        /* Ana yorumun varlığını kontrol et */
        $kontrol = $conn->prepare("
            SELECT yorum_id
            FROM yorumlar
            WHERE yorum_id = ?
        ");
        $kontrol->execute([$yorum_id]);

        if (!$kontrol->fetchColumn()) {
            throw new Exception("Yorum bulunamadı.");
        }

        /*
         * Ana yorumun tüm alt yanıtlarını bul.
         * Birden fazla yanıt seviyesi desteklenir.
         */
        $silinecekler = [$yorum_id];
        $aranacaklar = [$yorum_id];

        while (!empty($aranacaklar)) {

            $placeholders = implode(
                ",",
                array_fill(0, count($aranacaklar), "?")
            );

            $stmt = $conn->prepare("
                SELECT yorum_id
                FROM yorumlar
                WHERE ust_yorum_id IN ($placeholders)
            ");

            $stmt->execute($aranacaklar);

            $altYorumlar = $stmt->fetchAll(PDO::FETCH_COLUMN);

            $aranacaklar = [];

            foreach ($altYorumlar as $alt_id) {
                $alt_id = (int)$alt_id;

                if (!in_array($alt_id, $silinecekler, true)) {
                    $silinecekler[] = $alt_id;
                    $aranacaklar[] = $alt_id;
                }
            }
        }

        /* Bulunan bütün yorumları sil */
        $placeholders = implode(
            ",",
            array_fill(0, count($silinecekler), "?")
        );

        $sil = $conn->prepare("
            DELETE FROM yorumlar
            WHERE yorum_id IN ($placeholders)
        ");

        $sil->execute($silinecekler);

        $conn->commit();

        yorumMesaji(
            "basari",
            "Yorum ve ona bağlı tüm yanıtlar başarıyla silindi."
        );

    } catch (Exception $e) {

        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        error_log("Yorum silme hatası: " . $e->getMessage());

        yorumMesaji(
            "hata",
            "Yorum silinirken bir hata oluştu."
        );

    } catch (PDOException $e) {

        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        error_log("Yorum veritabanı hatası: " . $e->getMessage());

        yorumMesaji(
            "hata",
            "Yorum silinirken bir veritabanı hatası oluştu."
        );
    }

    header("Location: admin-yorumlar.php");
    exit;
}

/* ===============================
   BİLDİRİMİ AL
================================ */
$bildirim = $_SESSION["yorum_mesaj"] ?? null;
unset($_SESSION["yorum_mesaj"]);

/* ===============================
   YORUMLARI ÇEK
================================ */
$yorumlar = $conn->query("
    SELECT
        y.yorum_id,
        y.yorum_metni,
        y.tarih,
        u.kullanici_adi,
        z.baslik
    FROM yorumlar y
    JOIN kullanicilar u
        ON u.kullanici_id = y.kullanici_id
    JOIN yazilar z
        ON z.yazi_id = y.yazi_id
    ORDER BY y.tarih DESC
")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin | Yorumlar</title>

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
    font-size: 20px;
    font-weight: bold;
    color: #00f2ff;
}

.navbar .user a {
    color: #ff5c5c;
    text-decoration: none;
    margin-left: 10px;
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
    box-shadow: 0 0 30px rgba(0,242,255,.15);
}

.box h2 {
    color: #00f2ff;
    margin-bottom: 20px;
}

/* BİLDİRİMLER */
.mesaj {
    padding: 14px 18px;
    border-radius: 10px;
    margin-bottom: 20px;
    opacity: 1;
    transition: opacity .5s ease;
}

.mesaj.basari {
    background: rgba(0,242,255,.12);
    border: 1px solid #00f2ff;
    color: #00f2ff;
}

.mesaj.hata {
    background: rgba(255,80,80,.12);
    border: 1px solid #ff5c5c;
    color: #ff7777;
}

.mesaj.kaybol {
    opacity: 0;
}

/* COMMENT */
.comment {
    background: #000;
    border: 1px solid #222;
    border-radius: 16px;
    padding: 20px;
    margin-bottom: 20px;
    overflow-wrap: anywhere;
}

.comment b {
    color: #00f2ff;
}

.comment small {
    opacity: .7;
}

.comment p {
    margin: 10px 0;
    line-height: 1.6;
    white-space: pre-wrap;
}

/* DELETE */
.delete-form {
    margin: 0;
}

.delete {
    display: inline-block;
    margin-top: 10px;
    padding: 9px 14px;
    background: #ff5c5c;
    color: white;
    text-decoration: none;
    font-weight: bold;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    transition: .2s;
}

.delete:hover {
    background: #d93636;
}

/* MOBİL */
@media (max-width: 900px) {
    .sidebar {
        width: 200px;
    }

    .content {
        margin-left: 200px;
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

    .navbar .user {
        font-size: 13px;
    }

    .sidebar {
        position: relative;
        top: 64px;
        width: 100%;
        height: auto;
        padding: 15px;
        border-right: none;
        border-bottom: 1px solid #222;
    }

    .sidebar h3 {
        margin-top: 5px;
    }

    .content {
        margin-left: 0;
        padding: 85px 15px 25px;
    }

    .box {
        padding: 20px;
    }

    .comment {
        padding: 15px;
    }
}
</style>
</head>

<body>

<!-- NAVBAR -->
<div class="navbar">
    <div class="title">ADMIN PANEL</div>

    <div class="user">
        👤 <?= htmlspecialchars($_SESSION["kullanici_adi"] ?? "Admin", ENT_QUOTES, "UTF-8") ?>
        <a href="logout.php">Çıkış</a>
    </div>
</div>

<!-- SIDEBAR -->
<?php include "admin-sidebar.php"; ?>

<!-- CONTENT -->
<div class="content">

    <?php if ($bildirim): ?>
        <div class="mesaj <?= $bildirim["tip"] === "basari" ? "basari" : "hata" ?>">
            <?= htmlspecialchars($bildirim["mesaj"], ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <div class="box">

        <h2>💬 Yorumlar</h2>

        <?php if (empty($yorumlar)): ?>
            <p>Henüz yorum yok.</p>
        <?php endif; ?>

        <?php foreach ($yorumlar as $y): ?>

            <div class="comment">

                <b>
                    <?= htmlspecialchars($y["kullanici_adi"], ENT_QUOTES, "UTF-8") ?>
                </b>

                <small>
                    | <?= htmlspecialchars($y["tarih"], ENT_QUOTES, "UTF-8") ?>
                </small>

                <p>
                    <?= htmlspecialchars($y["yorum_metni"], ENT_QUOTES, "UTF-8") ?>
                </p>

                <small>
                    📝 Yazı:
                    <?= htmlspecialchars($y["baslik"], ENT_QUOTES, "UTF-8") ?>
                </small>

                <form method="post" class="delete-form"
                      onsubmit="return confirm('Bu yorumu ve ona bağlı tüm yanıtları silmek istiyor musun?')">

                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, "UTF-8") ?>">

                    <input type="hidden" name="yorum_id"
                           value="<?= (int)$y["yorum_id"] ?>">

                    <button type="submit" name="sil" class="delete">
                        ❌ Yorumu Sil
                    </button>

                </form>

            </div>

        <?php endforeach; ?>

    </div>

</div>

<script>
const mesajlar = document.querySelectorAll(".mesaj");

mesajlar.forEach(function(mesaj) {
    setTimeout(function() {
        mesaj.classList.add("kaybol");

        setTimeout(function() {
            mesaj.remove();
        }, 500);

    }, 3000);
});
</script>

</body>
</html>
