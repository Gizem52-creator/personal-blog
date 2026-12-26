
<?php
session_start();
require_once "db_baglanti.php";

// Giriş yapmış admini panele yönlendir
if (
    isset($_SESSION["kullanici_id"]) &&
    ($_SESSION["rol"] ?? "") === "admin"
) {
    header("Location: admin-panel.php");
    exit;
}

$hata = "";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $kadi = trim($_POST["kullanici_adi"] ?? "");
    $sifre = $_POST["sifre"] ?? "";
    $token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)
    ) {
        $hata = "Geçersiz işlem. Sayfayı yenileyip tekrar deneyin.";

    } elseif ($kadi === "" || $sifre === "") {
        $hata = "Lütfen bütün alanları doldurun.";

    } else {

        $sql = "
            SELECT k.*, r.rol_adi
            FROM kullanicilar k
            JOIN roller r ON k.rol_id = r.rol_id
            WHERE k.kullanici_adi = ?
            AND k.aktif = 1
            LIMIT 1
        ";

        $stmt = $conn->prepare($sql);
        $stmt->execute([$kadi]);
        $u = $stmt->fetch();

        if (
            $u &&
            $u["rol_adi"] === "admin" &&
            password_verify($sifre, $u["sifre"])
        ) {

            session_regenerate_id(true);

            $_SESSION["kullanici_id"] = $u["kullanici_id"];
            $_SESSION["kullanici_adi"] = $u["kullanici_adi"];
            $_SESSION["rol"] = "admin";
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

            header("Location: admin-panel.php");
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

<title>Admin Giriş | Geceyi Yazanlar</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    min-height: 100vh;
    background: #050505;
    color: white;
    font-family: Arial, sans-serif;

    display: flex;
    justify-content: center;
    align-items: center;

    padding: 20px;
}

.box {
    width: 100%;
    max-width: 380px;
    padding: 35px;

    background: #101010;
    border: 2px solid #00f2ff;
    border-radius: 14px;

    /* Kırmızı - mavi neon ışık */
    box-shadow:
        0 0 15px rgba(255, 0, 0, .45),
        0 0 30px rgba(0, 0, 255, .55),
        inset 0 0 15px rgba(0, 0, 255, .12);
}

h2 {
    text-align: center;
    margin-bottom: 25px;
    color: white;
    text-shadow:
        0 0 10px red,
        0 0 15px blue;
}

input, button {
    font-family: Arial, sans-serif;
}

input {
    width: 100%;
    padding: 13px;
    margin: 10px 0;

    background: #1a1a1a;
    color: white;
    border: 1px solid #444;
    border-radius: 6px;
}

input:focus {
    outline: none;
    border-color: #00f2ff;
    box-shadow: 0 0 8px #0066ff;
}

/* Şifre alanı ve göz butonu */
.password-box {
    position: relative;
}

.password-box input {
    padding-right: 48px;
}

.toggle-password {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);

    background: none;
    border: none;
    color: #00f2ff;

    cursor: pointer;
    font-size: 19px;
    padding: 5px;
    width: auto;
    margin: 0;
}

/* Kırmızıdan maviye giriş butonu */
.login-btn {
    width: 100%;
    padding: 13px;
    margin-top: 15px;

    background: linear-gradient(90deg, #ff0000, #0000ff);
    color: white;

    border: none;
    border-radius: 6px;
    font-weight: bold;
    cursor: pointer;

    box-shadow: 0 0 12px rgba(0, 0, 255, .4);
    transition: .3s;
}

.login-btn:hover {
    opacity: .85;
    box-shadow:
        0 0 15px red,
        0 0 20px blue;
}

/* Geri dön butonu - ekranın sol üst köşesi */
.back-btn {
    position: fixed;
    top: 20px;
    left: 20px;

    display: inline-block;
    padding: 12px 20px;

    text-align: center;
    text-decoration: none;

    color: white;
    background: #222;
    border: 1px solid #555;
    border-radius: 6px;

    transition: .3s;
    z-index: 10;
}

.back-btn:hover {
    border-color: #00f2ff;
    box-shadow: 0 0 10px #0066ff;
}

.error {
    color: #ff5555;
    text-align: center;
    margin-bottom: 15px;
}

@media (max-width: 420px) {
    .box {
        padding: 25px;
    }

    .back-btn {
        top: 12px;
        left: 12px;
        padding: 10px 14px;
    }
}
</style>
</head>

<body>

<!-- Geri dön butonu artık kutunun dışında -->
<a href="login.php" class="back-btn">
    ← Geri Dön
</a>

<div class="box">

    <h2>Admin Giriş</h2>

    <?php if ($hata): ?>
        <p class="error">
            <?= htmlspecialchars($hata, ENT_QUOTES, "UTF-8") ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>"
        >

        <input
            type="text"
            name="kullanici_adi"
            placeholder="Kullanıcı Adı"
            autocomplete="username"
            required
        >

        <div class="password-box">

            <input
                type="password"
                name="sifre"
                id="sifre"
                placeholder="Şifre"
                autocomplete="current-password"
                required
            >

            <button
                type="button"
                class="toggle-password"
                onclick="togglePassword()"
                id="eyeButton"
                aria-label="Şifreyi göster"
            >👁</button>

        </div>

        <button type="submit" class="login-btn">
            Giriş Yap
        </button>

    </form>

</div>

<script>
function togglePassword() {

    const password = document.getElementById("sifre");
    const eye = document.getElementById("eyeButton");

    if (password.type === "password") {
        password.type = "text";
        eye.textContent = "🙈";
        eye.setAttribute("aria-label", "Şifreyi gizle");
    } else {
        password.type = "password";
        eye.textContent = "👁";
        eye.setAttribute("aria-label", "Şifreyi göster");
    }
}
</script>

</body>
</html>
