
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
   MESAJ FONKSİYONU
================================ */
function mesajGoster($tip, $mesaj)
{
    $_SESSION["kullanici_mesaj"] = [
        "tip" => $tip,
        "mesaj" => $mesaj
    ];
}

/* ===============================
   KULLANICI EKLE
================================ */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["ekle"])) {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        mesajGoster("hata", "Güvenlik doğrulaması başarısız oldu.");
        header("Location: admin-kullanicilar.php");
        exit;
    }

    $kullanici_adi = trim($_POST["kullanici_adi"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $sifre = $_POST["sifre"] ?? "";
    $rol = $_POST["rol"] ?? "kullanici";

    if ($kullanici_adi === "" || $email === "" || $sifre === "") {
        mesajGoster("hata", "Lütfen tüm alanları doldurun.");

    } elseif (mb_strlen($kullanici_adi) > 100) {
        mesajGoster("hata", "Kullanıcı adı en fazla 100 karakter olabilir.");

    } elseif (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        mesajGoster("hata", "Geçerli bir e-posta adresi girin.");

    } elseif (strlen($sifre) < 8) {
        mesajGoster("hata", "Şifre en az 8 karakter olmalıdır.");

    } elseif (!in_array($rol, ["admin", "kullanici"], true)) {
        mesajGoster("hata", "Geçersiz kullanıcı rolü.");

    } else {

        try {
            /* Kullanıcı adı kontrolü */
            $kontrol = $conn->prepare("
                SELECT COUNT(*)
                FROM kullanicilar
                WHERE kullanici_adi = ?
            ");
            $kontrol->execute([$kullanici_adi]);

            $kullaniciVar = $kontrol->fetchColumn();

            /* E-posta kontrolü */
            $kontrol = $conn->prepare("
                SELECT COUNT(*)
                FROM kullanicilar
                WHERE email = ?
            ");
            $kontrol->execute([$email]);

            $emailVar = $kontrol->fetchColumn();

            if ($kullaniciVar > 0) {
                mesajGoster("hata", "Bu kullanıcı adı zaten kullanılıyor.");

            } elseif ($emailVar > 0) {
                mesajGoster("hata", "Bu e-posta adresi zaten kayıtlı.");

            } else {
                $rol_id = ($rol === "admin") ? 1 : 2;

                $stmt = $conn->prepare("
                    INSERT INTO kullanicilar
                    (kullanici_adi, email, sifre, rol_id)
                    VALUES (?, ?, ?, ?)
                ");

                $stmt->execute([
                    $kullanici_adi,
                    $email,
                    password_hash($sifre, PASSWORD_DEFAULT),
                    $rol_id
                ]);

                mesajGoster("basari", "Kullanıcı başarıyla eklendi.");
            }

        } catch (PDOException $e) {
            error_log("Kullanıcı ekleme hatası: " . $e->getMessage());
            mesajGoster("hata", "Kullanıcı eklenirken bir hata oluştu.");
        }
    }

    header("Location: admin-kullanicilar.php");
    exit;
}

/* ===============================
   KULLANICI SİL
   ADMIN HESAPLARI SİLİNEMEZ
================================ */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["sil"])) {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        mesajGoster("hata", "Güvenlik doğrulaması başarısız oldu.");
        header("Location: admin-kullanicilar.php");
        exit;
    }

    $silinecek_id = filter_var(
        $_POST["kullanici_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$silinecek_id || $silinecek_id <= 0) {
        mesajGoster("hata", "Geçersiz kullanıcı seçildi.");

    } elseif ($silinecek_id == $_SESSION["kullanici_id"]) {
        mesajGoster("hata", "Kendi hesabınızı silemezsiniz.");

    } else {
        try {
            $kontrol = $conn->prepare("
                SELECT rol_id
                FROM kullanicilar
                WHERE kullanici_id = ?
            ");
            $kontrol->execute([$silinecek_id]);

            $rol_id = $kontrol->fetchColumn();

            if ($rol_id === false) {
                mesajGoster("hata", "Kullanıcı bulunamadı.");

            } elseif ((int)$rol_id === 1) {
                mesajGoster("hata", "Admin hesapları silinemez.");

            } else {
                $sil = $conn->prepare("
                    DELETE FROM kullanicilar
                    WHERE kullanici_id = ?
                    AND rol_id != 1
                ");
                $sil->execute([$silinecek_id]);

                mesajGoster("basari", "Kullanıcı başarıyla silindi.");
            }

        } catch (PDOException $e) {
            error_log("Kullanıcı silme hatası: " . $e->getMessage());
            mesajGoster("hata", "Kullanıcı silinirken bir hata oluştu.");
        }
    }

    header("Location: admin-kullanicilar.php");
    exit;
}

/* ===============================
   MESAJI AL
================================ */
$bildirim = $_SESSION["kullanici_mesaj"] ?? null;
unset($_SESSION["kullanici_mesaj"]);

/* ===============================
   KULLANICILAR
================================ */
$users = $conn->query("
    SELECT k.*, r.rol_adi
    FROM kullanicilar k
    JOIN roller r ON k.rol_id = r.rol_id
    ORDER BY k.kullanici_id DESC
")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin - Kullanıcılar</title>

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
    margin-bottom: 30px;
}

.box h2 {
    color: #00f2ff;
    margin-bottom: 15px;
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

/* FORM */
input, select {
    width: 100%;
    padding: 12px 14px;
    margin-top: 12px;
    background: #0b0b0b;
    color: white;
    border: 1px solid #222;
    border-radius: 10px;
}

input:focus, select:focus {
    outline: none;
    border-color: #00f2ff;
}

button {
    margin-top: 16px;
    padding: 12px;
    background: #00f2ff;
    color: black;
    border: none;
    border-radius: 12px;
    font-weight: bold;
    cursor: pointer;
    transition: .2s;
}

button:hover {
    opacity: .85;
}

/* USER LIST */
.user {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    padding: 14px 0;
    border-bottom: 1px solid #222;
}

.user span {
    font-size: 15px;
    overflow-wrap: anywhere;
}

.user .rol {
    color: #00f2ff;
    font-size: 13px;
}

.sil-form {
    margin: 0;
    flex-shrink: 0;
}

.user .sil-btn {
    margin: 0;
    padding: 8px 14px;
    background: #ff5c5c;
    color: white;
    border-radius: 8px;
}

.user .sil-btn:hover {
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

    .user {
        align-items: flex-start;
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
        <h2>👤 Kullanıcı / Admin Ekle</h2>

        <form method="post">
            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, "UTF-8") ?>">

            <input
                type="text"
                name="kullanici_adi"
                placeholder="Kullanıcı adı"
                maxlength="100"
                required
            >

            <input
                type="email"
                name="email"
                placeholder="Email"
                maxlength="150"
                required
            >

            <input
                type="password"
                name="sifre"
                placeholder="Şifre (En az 8 karakter)"
                minlength="8"
                required
            >

            <select name="rol" required>
                <option value="kullanici">Kullanıcı</option>
                <option value="admin">Admin</option>
            </select>

            <button type="submit" name="ekle">Ekle</button>
        </form>
    </div>

    <div class="box">
        <h2>👥 Mevcut Kullanıcılar</h2>

        <?php foreach ($users as $u): ?>
            <div class="user">

                <span>
                    <?= htmlspecialchars($u["kullanici_adi"], ENT_QUOTES, "UTF-8") ?>
                    <span class="rol">
                        (<?= htmlspecialchars($u["rol_adi"], ENT_QUOTES, "UTF-8") ?>)
                    </span>
                </span>

                <?php if ((int)$u["rol_id"] !== 1): ?>
                    <form method="post" class="sil-form"
                          onsubmit="return confirm('Kullanıcı silinsin mi?')">

                        <input type="hidden" name="csrf_token"
                               value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, "UTF-8") ?>">

                        <input type="hidden" name="kullanici_id"
                               value="<?= (int)$u["kullanici_id"] ?>">

                        <button type="submit" name="sil" class="sil-btn">
                            Sil
                        </button>
                    </form>
                <?php endif; ?>

            </div>
        <?php endforeach; ?>

        <?php if (empty($users)): ?>
            <p>Kayıtlı kullanıcı yok.</p>
        <?php endif; ?>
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
