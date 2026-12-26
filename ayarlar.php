
<?php
session_start();
require "db_baglanti.php";

if (!isset($_SESSION["kullanici_id"])) {
    header("Location: login.php");
    exit;
}

$hata = "";
$basari = "";

$kullanici_id = (int) $_SESSION["kullanici_id"];

/* CSRF TOKEN */
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION["csrf_token"];

/* ===============================
   ŞİFRE DEĞİŞTİR
================================ */
if (isset($_POST["sifre_degistir"])) {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($csrf_token, $_POST["csrf_token"])
    ) {
        $hata = "Güvenlik doğrulaması başarısız. Lütfen tekrar deneyin.";
    } else {

        $eski = $_POST["eski_sifre"] ?? "";
        $yeni = $_POST["yeni_sifre"] ?? "";
        $yeni2 = $_POST["yeni_sifre2"] ?? "";

        if ($eski === "" || $yeni === "" || $yeni2 === "") {
            $hata = "Lütfen tüm şifre alanlarını doldurun.";
        } elseif (strlen($yeni) < 8) {
            $hata = "Yeni şifreniz en az 8 karakter olmalıdır.";
        } elseif ($yeni !== $yeni2) {
            $hata = "Yeni şifreler eşleşmiyor.";
        } elseif ($eski === $yeni) {
            $hata = "Yeni şifreniz eski şifrenizden farklı olmalıdır.";
        } else {

            $stmt = $conn->prepare(
                "SELECT sifre FROM kullanicilar WHERE kullanici_id = ?"
            );
            $stmt->execute([$kullanici_id]);
            $hash = $stmt->fetchColumn();

            if (!$hash || !password_verify($eski, $hash)) {
                $hata = "Eski şifre yanlış.";
            } else {

                $yeniHash = password_hash($yeni, PASSWORD_DEFAULT);

                $stmt = $conn->prepare(
                    "UPDATE kullanicilar SET sifre = ? WHERE kullanici_id = ?"
                );
                $stmt->execute([$yeniHash, $kullanici_id]);

                session_regenerate_id(true);
                $basari = "Şifreniz başarıyla değiştirildi.";
            }
        }
    }
}

/* ===============================
   HESAP SİL
================================ */
if (isset($_POST["hesap_sil"])) {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($csrf_token, $_POST["csrf_token"])
    ) {
        $hata = "Güvenlik doğrulaması başarısız. Lütfen tekrar deneyin.";
    } else {

        try {
            $conn->beginTransaction();

            /*
             * Kullanıcının kendi yazılarını bul.
             */
            $stmt = $conn->prepare(
                "SELECT yazi_id FROM yazilar WHERE kullanici_id = ?"
            );
            $stmt->execute([$kullanici_id]);
            $yazi_idleri = $stmt->fetchAll(PDO::FETCH_COLUMN);

            /*
             * Kullanıcının yazılarına ait beğenileri sil.
             */
            if (!empty($yazi_idleri)) {

                $yer_tutucular = implode(
                    ",",
                    array_fill(0, count($yazi_idleri), "?")
                );

                $stmt = $conn->prepare(
                    "DELETE FROM begeniler
                     WHERE yazi_id IN ($yer_tutucular)"
                );
                $stmt->execute($yazi_idleri);

                /*
                 * Kullanıcının yazılarındaki bütün yorumları
                 * ve yanıtları, en alt seviyeden başlayarak sil.
                 */
                foreach ($yazi_idleri as $yazi_id) {

                    while (true) {

                        $stmt = $conn->prepare(
                            "SELECT yorum.yorum_id
                             FROM yorumlar AS yorum
                             LEFT JOIN yorumlar AS yanit
                                ON yanit.ust_yorum_id = yorum.yorum_id
                             WHERE yorum.yazi_id = ?
                               AND yanit.yorum_id IS NULL"
                        );

                        $stmt->execute([$yazi_id]);
                        $silinen_yorumlar = $stmt->fetchAll(PDO::FETCH_COLUMN);

                        if (empty($silinen_yorumlar)) {
                            break;
                        }

                        $yorum_yerleri = implode(
                            ",",
                            array_fill(0, count($silinen_yorumlar), "?")
                        );

                        $stmt = $conn->prepare(
                            "DELETE FROM yorumlar
                             WHERE yorum_id IN ($yorum_yerleri)"
                        );

                        $stmt->execute($silinen_yorumlar);
                    }
                }
            }

            /*
             * Kullanıcının başka yazılara yaptığı yorumların
             * yanıtlarını koru. Bu yanıtların üst yorum bağlantısını
             * kaldırarak bağımsız yorum hâline getir.
             */
            $stmt = $conn->prepare(
                "UPDATE yorumlar AS yanit
                 INNER JOIN yorumlar AS ust
                    ON yanit.ust_yorum_id = ust.yorum_id
                 SET yanit.ust_yorum_id = NULL
                 WHERE ust.kullanici_id = ?"
            );
            $stmt->execute([$kullanici_id]);

            /*
             * Kullanıcının diğer yazılara yaptığı yorumları sil.
             */
            $stmt = $conn->prepare(
                "DELETE FROM yorumlar WHERE kullanici_id = ?"
            );
            $stmt->execute([$kullanici_id]);

            /*
             * Kullanıcının kendi beğenilerini sil.
             */
            $stmt = $conn->prepare(
                "DELETE FROM begeniler WHERE kullanici_id = ?"
            );
            $stmt->execute([$kullanici_id]);

            /*
             * Kullanıcının yazılarını sil.
             */
            $stmt = $conn->prepare(
                "DELETE FROM yazilar WHERE kullanici_id = ?"
            );
            $stmt->execute([$kullanici_id]);

            /*
             * Son olarak kullanıcı hesabını sil.
             */
            $stmt = $conn->prepare(
                "DELETE FROM kullanicilar WHERE kullanici_id = ?"
            );
            $stmt->execute([$kullanici_id]);

            $conn->commit();

            /* Oturumu tamamen kapat. */
            $_SESSION = [];

            if (ini_get("session.use_cookies")) {
                $params = session_get_cookie_params();

                setcookie(
                    session_name(),
                    "",
                    time() - 42000,
                    $params["path"],
                    $params["domain"],
                    $params["secure"],
                    $params["httponly"]
                );
            }

            session_destroy();

            header("Location: anasayfa.php");
            exit;

        } catch (Throwable $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            error_log("Hesap silme hatası: " . $e->getMessage());

            $hata = "Hesap silinirken bir hata oluştu. Lütfen tekrar deneyin.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ayarlar</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #0d0d0d;
    color: #fff;
}

.settings-wrapper {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 25px 15px;
}

.settings-card {
    width: 100%;
    max-width: 520px;
    background: #111;
    padding: 35px;
    border-radius: 16px;
    box-shadow: 0 0 30px rgba(255, 0, 60, .35);
}

h1 {
    text-align: center;
    color: #ff0033;
    margin-bottom: 30px;
}

h2 {
    margin-top: 30px;
    color: #ff4d6d;
    font-size: 20px;
}

input, button {
    width: 100%;
    padding: 14px;
    margin-top: 12px;
    border-radius: 8px;
    border: none;
    font-size: 15px;
}

input {
    background: #1c1c1c;
    color: #fff;
    outline: none;
}

input:focus {
    box-shadow: 0 0 0 1px #ff0033;
}

button {
    background: #ff0033;
    color: white;
    cursor: pointer;
    font-weight: bold;
    transition: .2s;
}

button:hover {
    opacity: .9;
    transform: translateY(-1px);
}

button.secondary {
    background: #333;
}

button.danger {
    background: #700;
}

.success {
    color: #00ff9c;
    text-align: center;
    margin-bottom: 15px;
}

.error {
    color: #ff6b6b;
    text-align: center;
    margin-bottom: 15px;
}

.actions {
    display: grid;
    gap: 10px;
    margin-top: 20px;
}

@media (max-width: 480px) {
    .settings-card {
        padding: 25px 20px;
    }

    h1 {
        font-size: 25px;
    }
}
</style>
</head>

<body>

<div class="settings-wrapper">
<div class="settings-card">

<h1>Ayarlar</h1>

<?php if ($hata): ?>
    <div class="error">
        <?= htmlspecialchars($hata, ENT_QUOTES, "UTF-8") ?>
    </div>
<?php endif; ?>

<?php if ($basari): ?>
    <div class="success">
        <?= htmlspecialchars($basari, ENT_QUOTES, "UTF-8") ?>
    </div>
<?php endif; ?>

<h2>🔐 Şifre Değiştir</h2>

<form method="post">
    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, "UTF-8") ?>">

    <input type="password" name="eski_sifre"
           placeholder="Eski Şifre" required>

    <input type="password" name="yeni_sifre"
           placeholder="Yeni Şifre" required>

    <input type="password" name="yeni_sifre2"
           placeholder="Yeni Şifre (Tekrar)" required>

    <button type="submit" name="sifre_degistir">
        Şifreyi Güncelle
    </button>
</form>

<h2>⚠️ Hesap</h2>

<form method="post"
      onsubmit="return confirm('Hesabını kalıcı olarak silmek istediğine emin misin? Bu işlem geri alınamaz.');">

    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, "UTF-8") ?>">

    <button type="submit" name="hesap_sil" class="danger">
        Hesabı Kalıcı Olarak Sil
    </button>
</form>

<div class="actions">

    <form action="logout.php" method="post">
        <button type="submit" class="secondary">
            Çıkış Yap
        </button>
    </form>

    <form action="anasayfa.php" method="get">
        <button type="submit" class="secondary">
            Anasayfaya Dön
        </button>
    </form>

</div>

</div>
</div>

</body>
</html>
