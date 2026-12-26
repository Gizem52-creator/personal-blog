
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
   BİLDİRİMLER
================================ */
$bildirim = $_SESSION["ayar_mesaj"] ?? null;
unset($_SESSION["ayar_mesaj"]);

/* ===============================
   ŞİFRE DEĞİŞTİR
================================ */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["degistir"])) {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        $_SESSION["ayar_mesaj"] = [
            "tip" => "hata",
            "mesaj" => "Güvenlik doğrulaması başarısız oldu."
        ];

        header("Location: admin-ayarlar.php");
        exit;
    }

    $eski_sifre  = $_POST["eski_sifre"] ?? "";
    $yeni_sifre  = $_POST["yeni_sifre"] ?? "";
    $yeni_sifre2 = $_POST["yeni_sifre2"] ?? "";

    $hata = "";

    if (
        $eski_sifre === "" ||
        $yeni_sifre === "" ||
        $yeni_sifre2 === ""
    ) {
        $hata = "Lütfen tüm alanları doldurun.";

    } elseif (strlen($yeni_sifre) < 8) {
        $hata = "Yeni şifre en az 8 karakter olmalıdır.";

    } elseif ($yeni_sifre !== $yeni_sifre2) {
        $hata = "Yeni şifreler birbiriyle uyuşmuyor.";

    } elseif ($eski_sifre === $yeni_sifre) {
        $hata = "Yeni şifreniz mevcut şifrenizden farklı olmalıdır.";

    } else {

        try {
            /* ESKİ ŞİFREYİ KONTROL ET */
            $stmt = $conn->prepare("
                SELECT sifre
                FROM kullanicilar
                WHERE kullanici_id = ?
            ");

            $stmt->execute([$_SESSION["kullanici_id"]]);

            $mevcut_hash = $stmt->fetchColumn();

            if (
                $mevcut_hash === false ||
                !password_verify($eski_sifre, $mevcut_hash)
            ) {
                $hata = "Eski şifre hatalı.";

            } else {

                /* YENİ ŞİFREYİ KAYDET */
                $yeni_hash = password_hash(
                    $yeni_sifre,
                    PASSWORD_DEFAULT
                );

                $stmt = $conn->prepare("
                    UPDATE kullanicilar
                    SET sifre = ?
                    WHERE kullanici_id = ?
                ");

                $stmt->execute([
                    $yeni_hash,
                    $_SESSION["kullanici_id"]
                ]);

                $_SESSION["ayar_mesaj"] = [
                    "tip" => "basari",
                    "mesaj" => "Şifreniz başarıyla güncellendi."
                ];

                header("Location: admin-ayarlar.php");
                exit;
            }

        } catch (PDOException $e) {
            error_log("Admin şifre değiştirme hatası: " . $e->getMessage());

            $hata = "Şifre değiştirilirken bir hata oluştu.";
        }
    }

    if ($hata !== "") {
        $_SESSION["ayar_mesaj"] = [
            "tip" => "hata",
            "mesaj" => $hata
        ];

        header("Location: admin-ayarlar.php");
        exit;
    }
}

/* ===============================
   GÜNCEL BİLDİRİM
================================ */
if (!$bildirim) {
    $bildirim = $_SESSION["ayar_mesaj"] ?? null;
    unset($_SESSION["ayar_mesaj"]);
}

?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin - Ayarlar</title>

<style>
* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    margin: 0;
    background: #0d0f14;
    color: #fff;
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
    color: #4fc3f7;
}

.navbar a {
    color: #ff6b6b;
    text-decoration: none;
    margin-left: 8px;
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

.sidebar a {
    display: flex;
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
    background: #4fc3f7;
    color: black;
}

/* CONTENT */
.content {
    margin-left: 240px;
    padding: 110px 40px;
}

/* BOX */
.box {
    max-width: 500px;
    background: #111;
    border-radius: 20px;
    padding: 30px;
    box-shadow: 0 0 30px rgba(79,195,247,.15);
}

.box h2 {
    margin-top: 0;
    color: #4fc3f7;
}

/* INPUT + GÖZ */
.input-box {
    position: relative;
    margin-top: 14px;
}

.input-box input {
    width: 100%;
    padding: 14px 45px 14px 16px;
    background: #0b0b0b;
    color: white;
    border: 1px solid #222;
    border-radius: 12px;
    font-size: 15px;
}

.input-box input:focus {
    outline: none;
    border-color: #4fc3f7;
}

.eye {
    position: absolute;
    right: 14px;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    font-size: 18px;
    opacity: .7;
    user-select: none;
}

.eye:hover {
    opacity: 1;
}

/* BUTTON */
button {
    width: 100%;
    margin-top: 22px;
    padding: 14px;
    background: #4fc3f7;
    color: #000;
    border: none;
    border-radius: 25px;
    font-weight: bold;
    cursor: pointer;
    transition: .2s;
}

button:hover {
    opacity: .85;
}

/* MESAJ */
.mesaj {
    margin-top: 20px;
    padding: 13px 15px;
    border-radius: 10px;
    opacity: 1;
    transition: opacity .5s ease;
}

.mesaj.basari {
    color: #4ade80;
    background: rgba(74,222,128,.1);
    border: 1px solid #4ade80;
}

.mesaj.hata {
    color: #ff6b6b;
    background: rgba(255,107,107,.1);
    border: 1px solid #ff6b6b;
}

.mesaj.kaybol {
    opacity: 0;
}

/* MOBİL */
@media (max-width: 900px) {
    .sidebar {
        width: 200px;
    }

    .content {
        margin-left: 200px;
        padding: 100px 20px;
    }
}

@media (max-width: 650px) {
    .navbar {
        padding: 0 15px;
        font-size: 13px;
    }

    .navbar > div:first-child {
        font-size: 15px;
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

    .content {
        margin-left: 0;
        padding: 85px 15px 30px;
    }

    .box {
        padding: 22px;
    }
}
</style>
</head>

<body>

<!-- NAVBAR -->
<div class="navbar">
    <div>ADMIN PANEL</div>

    <div>
        👤
        <span>
            <?= htmlspecialchars($_SESSION["kullanici_adi"] ?? "Admin", ENT_QUOTES, "UTF-8") ?>
        </span>
        |
        <a href="logout.php">Çıkış</a>
    </div>
</div>

<!-- SIDEBAR -->
<?php include "admin-sidebar.php"; ?>

<!-- CONTENT -->
<div class="content">

    <div class="box">

        <h2>⚙ Şifre Değiştir</h2>

        <form method="post">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, "UTF-8") ?>">

            <div class="input-box">
                <input
                    type="password"
                    name="eski_sifre"
                    id="eski"
                    placeholder="Eski şifre"
                    required
                    autocomplete="current-password"
                >
                <span class="eye" onclick="toggle('eski')">👁</span>
            </div>

            <div class="input-box">
                <input
                    type="password"
                    name="yeni_sifre"
                    id="yeni1"
                    placeholder="Yeni şifre (En az 8 karakter)"
                    minlength="8"
                    required
                    autocomplete="new-password"
                >
                <span class="eye" onclick="toggle('yeni1')">👁</span>
            </div>

            <div class="input-box">
                <input
                    type="password"
                    name="yeni_sifre2"
                    id="yeni2"
                    placeholder="Yeni şifre (tekrar)"
                    minlength="8"
                    required
                    autocomplete="new-password"
                >
                <span class="eye" onclick="toggle('yeni2')">👁</span>
            </div>

            <button type="submit" name="degistir">
                Şifreyi Güncelle
            </button>

        </form>

        <?php if ($bildirim): ?>

            <div class="mesaj <?= $bildirim["tip"] === "basari" ? "basari" : "hata" ?>">
                <?= htmlspecialchars($bildirim["mesaj"], ENT_QUOTES, "UTF-8") ?>
            </div>

        <?php endif; ?>

    </div>

</div>

<script>
function toggle(id) {
    const input = document.getElementById(id);

    input.type = input.type === "password" ? "text" : "password";
}

/* MESAJLARI 3 SANİYE SONRA KALDIR */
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
