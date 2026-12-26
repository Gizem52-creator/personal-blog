
<?php
session_start();
require_once "db_baglanti.php";

$hata = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $kullanici_adi = trim($_POST["kullanici_adi"] ?? "");
    $sifre = $_POST["sifre"] ?? "";

    if ($kullanici_adi === "" || $sifre === "") {
        $hata = "Lütfen kullanıcı adı ve şifrenizi girin.";
    } else {

        $stmt = $conn->prepare("
            SELECT *
            FROM kullanicilar
            WHERE kullanici_adi = ? AND aktif = 1
            LIMIT 1
        ");

        $stmt->execute([$kullanici_adi]);
        $kullanici = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($kullanici && password_verify($sifre, $kullanici["sifre"])) {

            session_regenerate_id(true);

            $_SESSION["kullanici_id"]  = $kullanici["kullanici_id"];
            $_SESSION["kullanici_adi"] = $kullanici["kullanici_adi"];
            $_SESSION["rol_id"]        = $kullanici["rol_id"];

            if ((int)$kullanici["rol_id"] === 1) {
                header("Location: admin-panel.php");
            } else {
                header("Location: anasayfa.php");
            }

            exit;

        } else {
            $hata = "Kullanıcı adı veya şifre hatalı.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Giriş Yap | Geceyi Yazanlar</title>

<style>
* {
    box-sizing: border-box;
}

body {
    background: #050505;
    color: white;
    font-family: Arial, sans-serif;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    margin: 0;
    padding: 20px;
}

.box {
    width: 100%;
    max-width: 390px;
    padding: 35px 30px;
    border: 1px solid #ff073a;
    box-shadow:
        0 0 12px rgba(255, 7, 58, 0.5),
        0 0 30px rgba(255, 7, 58, 0.15);
    border-radius: 12px;
    background: rgba(12, 12, 12, 0.95);
}

h1 {
    text-align: center;
    font-style: italic;
    margin: 0 0 30px;
    font-size: 28px;
    color: white;
    text-shadow: 0 0 10px rgba(255, 7, 58, 0.5);
}

.input-group {
    position: relative;
    width: 100%;
}

input {
    display: block;
    width: 100%;
    padding: 13px 42px 13px 13px;
    margin-bottom: 18px;
    border: 1px solid #333;
    border-radius: 6px;
    outline: none;
    background: #181818;
    color: white;
    font-size: 14px;
    transition: 0.3s;
}

input:focus {
    border-color: #ff073a;
    box-shadow: 0 0 8px rgba(255, 7, 58, 0.35);
}

input::placeholder {
    color: #999;
}

.eye {
    position: absolute;
    right: 13px;
    top: 13px;
    cursor: pointer;
    font-size: 17px;
    color: #999;
    user-select: none;
    transition: 0.3s;
}

.eye:hover {
    color: #ff073a;
}

button {
    width: 100%;
    padding: 13px;
    border: none;
    border-radius: 6px;
    background: #ff073a;
    color: black;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.3s;
}

button:hover {
    background: white;
    box-shadow: 0 0 15px rgba(255, 7, 58, 0.5);
    transform: translateY(-2px);
}

.link {
    text-align: center;
    margin-top: 20px;
    color: #aaa;
    font-size: 14px;
}

.link a {
    color: #ff073a;
    text-decoration: none;
    font-weight: bold;
    transition: 0.3s;
}

.link a:hover {
    color: white;
    text-shadow: 0 0 8px #ff073a;
}

.error {
    color: #ff6666;
    text-align: center;
    margin-bottom: 18px;
    padding: 10px;
    background: rgba(255, 0, 0, 0.08);
    border: 1px solid rgba(255, 70, 70, 0.3);
    border-radius: 6px;
    font-size: 14px;
}

.admin-toggle {
    margin-top: 25px;
    text-align: center;
    cursor: pointer;
    color: #999;
    font-size: 14px;
    transition: 0.3s;
    user-select: none;
}

.admin-toggle:hover {
    color: #ff073a;
}

.admin-panel {
    display: none;
    margin-top: 15px;
    border-top: 1px solid #333;
    padding-top: 15px;
}

.admin-panel a {
    display: block;
    text-align: center;
    padding: 10px;
    color: #ff073a;
    text-decoration: none;
    border: 1px solid transparent;
    border-radius: 5px;
    transition: 0.3s;
}

.admin-panel a:hover {
    color: white;
    border-color: #ff073a;
    box-shadow: 0 0 10px rgba(255, 7, 58, 0.3);
}

/* Ana sayfaya dönüş butonu */
.back-btn {
    position: fixed;
    top: 20px;
    left: 20px;
    padding: 11px 17px;
    background: #222;
    color: white;
    border: 1px solid #555;
    border-radius: 6px;
    text-decoration: none;
    font-size: 14px;
    transition: 0.3s;
    z-index: 10;
}

.back-btn:hover {
    border-color: #ff073a;
    box-shadow: 0 0 10px rgba(255, 7, 58, 0.5);
    color: #ff073a;
}

@media (max-width: 450px) {
    .box {
        padding: 28px 22px;
    }

    h1 {
        font-size: 24px;
    }

    .back-btn {
        top: 12px;
        left: 12px;
        padding: 9px 12px;
    }
}
</style>
</head>

<body>

<a href="anasayfa.php" class="back-btn">← Ana Sayfaya Dön</a>

<div class="box">

    <h1>Geceyi Yazanlar</h1>

    <?php if ($hata): ?>
        <div class="error">
            <?= htmlspecialchars($hata, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <form method="post" action="">

        <input
            type="text"
            name="kullanici_adi"
            placeholder="Kullanıcı Adı"
            autocomplete="username"
            required
        >

        <div class="input-group">

            <input
                type="password"
                name="sifre"
                id="sifre"
                placeholder="Şifre"
                autocomplete="current-password"
                required
            >

            <span
                class="eye"
                id="eye"
                onclick="togglePassword()"
                role="button"
                tabindex="0"
                aria-label="Şifreyi göster"
            >👁️</span>

        </div>

        <button type="submit">Giriş Yap</button>

    </form>

    <div class="link">
        Hesabın yok mu?
        <a href="register.php">Kayıt Ol</a>
    </div>

    <div
        class="admin-toggle"
        onclick="toggleAdmin()"
        role="button"
        tabindex="0"
    >
        Admin misin? ▼
    </div>

    <div class="admin-panel" id="adminPanel">
        <a href="admin-login.php">Admin Giriş</a>
    </div>

</div>

<script>
function togglePassword() {

    const input = document.getElementById("sifre");
    const eye = document.getElementById("eye");

    if (input.type === "password") {
        input.type = "text";
        eye.textContent = "🙈";
        eye.setAttribute("aria-label", "Şifreyi gizle");
    } else {
        input.type = "password";
        eye.textContent = "👁️";
        eye.setAttribute("aria-label", "Şifreyi göster");
    }
}

function toggleAdmin() {

    const panel = document.getElementById("adminPanel");
    const toggle = document.querySelector(".admin-toggle");

    if (panel.style.display === "block") {
        panel.style.display = "none";
        toggle.textContent = "Admin misin? ▼";
    } else {
        panel.style.display = "block";
        toggle.textContent = "Admin misin? ▲";
    }
}
</script>

</body>
</html>
