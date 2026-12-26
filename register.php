
<?php
session_start();
require_once "db_baglanti.php";

$hata = "";

$kadi = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $kadi = trim($_POST["kullanici_adi"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $sifre = $_POST["sifre"] ?? "";
    $sifre2 = $_POST["sifre_tekrar"] ?? "";

    if ($kadi === "" || $email === "" || $sifre === "" || $sifre2 === "") {

        $hata = "Lütfen bütün alanları doldurun.";

    } elseif (mb_strlen($kadi) > 100) {

        $hata = "Kullanıcı adı en fazla 100 karakter olabilir.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {

        $hata = "Lütfen geçerli bir e-posta adresi girin.";

    } elseif (strlen($sifre) < 8) {

        $hata = "Şifreniz en az 8 karakter olmalıdır.";

    } elseif ($sifre !== $sifre2) {

        $hata = "Şifreler eşleşmiyor!";

    } else {

        try {

            // Kullanıcı adı kontrolü
            $kontrol = $conn->prepare("
                SELECT kullanici_id
                FROM kullanicilar
                WHERE kullanici_adi = ?
                LIMIT 1
            ");

            $kontrol->execute([$kadi]);

            if ($kontrol->fetch()) {

                $hata = "Bu kullanıcı adı zaten kullanılıyor.";

            } else {

                // E-posta kontrolü
                $kontrol = $conn->prepare("
                    SELECT kullanici_id
                    FROM kullanicilar
                    WHERE email = ?
                    LIMIT 1
                ");

                $kontrol->execute([$email]);

                if ($kontrol->fetch()) {

                    $hata = "Bu e-posta adresi zaten kayıtlı.";

                } else {

                    // Normal kullanıcı rolünü bul
                    $rol = $conn->query("
                        SELECT rol_id
                        FROM roller
                        WHERE rol_adi = 'kullanici'
                        LIMIT 1
                    ")->fetchColumn();

                    if (!$rol) {

                        $hata = "Kayıt işlemi şu anda gerçekleştirilemiyor.";

                    } else {

                        // Şifreyi güvenli şekilde hashle
                        $hashliSifre = password_hash(
                            $sifre,
                            PASSWORD_DEFAULT
                        );

                        // Kullanıcıyı kaydet
                        $stmt = $conn->prepare("
                            INSERT INTO kullanicilar
                            (kullanici_adi, email, sifre, rol_id)
                            VALUES (?, ?, ?, ?)
                        ");

                        $stmt->execute([
                            $kadi,
                            $email,
                            $hashliSifre,
                            $rol
                        ]);

                        header("Location: login.php?kayit=basarili");
                        exit;
                    }
                }
            }

        } catch (PDOException $e) {

            error_log("Kayıt hatası: " . $e->getMessage());

            $hata = "Kayıt işlemi sırasında bir hata oluştu. Lütfen tekrar deneyin.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="tr">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Kayıt Ol | Geceyi Yazanlar</title>

<style>

* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #050505;
    color: white;
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    margin: 0;
    padding: 80px 20px 30px;
}

.box {
    width: 100%;
    max-width: 400px;
    padding: 35px 30px;
    border: 1px solid #0066ff;
    box-shadow:
        0 0 12px rgba(0, 102, 255, 0.5),
        0 0 30px rgba(0, 102, 255, 0.15);
    border-radius: 12px;
    background: rgba(12, 12, 12, 0.95);
}

h2 {
    text-align: center;
    color: #1683ff;
    margin: 0 0 25px;
    font-size: 27px;
    text-shadow: 0 0 10px rgba(0, 102, 255, 0.5);
}

input {
    display: block;
    width: 100%;
    padding: 13px;
    margin: 10px 0 17px;
    border: 1px solid #333;
    border-radius: 6px;
    outline: none;
    background: #181818;
    color: white;
    font-size: 14px;
    transition: 0.3s;
}

input:focus {
    border-color: #0066ff;
    box-shadow: 0 0 8px rgba(0, 102, 255, 0.4);
}

input::placeholder {
    color: #999;
}

.input-group {
    position: relative;
}

.input-group input {
    padding-right: 45px;
}

.eye {
    position: absolute;
    right: 13px;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    color: #999;
    font-size: 17px;
    user-select: none;
    transition: 0.3s;
}

.eye:hover {
    color: #1683ff;
}

button {
    width: 100%;
    padding: 13px;
    margin-top: 8px;
    background: #0066ff;
    color: white;
    border: none;
    border-radius: 6px;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.3s;
}

button:hover {
    background: white;
    color: black;
    box-shadow: 0 0 15px rgba(0, 102, 255, 0.5);
    transform: translateY(-2px);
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

/* Geri dönüş butonları */

.back-buttons {
    position: fixed;
    top: 20px;
    left: 20px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    z-index: 10;
}

.back-btn {
    display: inline-block;
    padding: 11px 17px;
    background: #222;
    color: white;
    border: 1px solid #555;
    border-radius: 6px;
    text-decoration: none;
    font-size: 14px;
    transition: 0.3s;
}

.back-btn:hover {
    border-color: #0066ff;
    box-shadow: 0 0 10px #0066ff;
    color: #1683ff;
}

/* Giriş sayfasına bağlantı */

.login-link {
    text-align: center;
    margin-top: 22px;
    color: #aaa;
    font-size: 14px;
}

.login-link a {
    color: #1683ff;
    text-decoration: none;
    font-weight: bold;
    transition: 0.3s;
}

.login-link a:hover {
    color: white;
    text-shadow: 0 0 8px #0066ff;
}

@media (max-width: 450px) {

    .box {
        padding: 28px 22px;
    }

    h2 {
        font-size: 24px;
    }

    .back-buttons {
        top: 12px;
        left: 12px;
        gap: 7px;
    }

    .back-btn {
        padding: 9px 12px;
        font-size: 13px;
    }
}

</style>

</head>

<body>

<div class="back-buttons">

    <a href="anasayfa.php" class="back-btn">
        ← Ana Sayfaya Dön
    </a>

    <a href="login.php" class="back-btn">
        ← Geri Dön
    </a>

</div>

<div class="box">

    <h2>Geceyi Yazanlar</h2>

    <?php if ($hata): ?>
        <div class="error">
            <?= htmlspecialchars($hata, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">

        <input
            type="text"
            name="kullanici_adi"
            placeholder="Kullanıcı Adı"
            maxlength="100"
            autocomplete="username"
            value="<?= htmlspecialchars($kadi, ENT_QUOTES, "UTF-8") ?>"
            required
        >

        <input
            type="email"
            name="email"
            placeholder="E-posta"
            maxlength="150"
            autocomplete="email"
            value="<?= htmlspecialchars($email, ENT_QUOTES, "UTF-8") ?>"
            required
        >

        <div class="input-group">

            <input
                type="password"
                name="sifre"
                id="sifre1"
                placeholder="Şifre (En az 8 karakter)"
                autocomplete="new-password"
                required
            >

            <span
                class="eye"
                onclick="togglePassword('sifre1', 'eye1')"
                id="eye1"
                role="button"
                tabindex="0"
                aria-label="Şifreyi göster"
            >👁️</span>

        </div>

        <div class="input-group">

            <input
                type="password"
                name="sifre_tekrar"
                id="sifre2"
                placeholder="Şifre (Tekrar)"
                autocomplete="new-password"
                required
            >

            <span
                class="eye"
                onclick="togglePassword('sifre2', 'eye2')"
                id="eye2"
                role="button"
                tabindex="0"
                aria-label="Şifreyi göster"
            >👁️</span>

        </div>

        <button type="submit">
            Kayıt Ol
        </button>

    </form>

    <div class="login-link">
        Zaten hesabın var mı?
        <a href="login.php">Giriş Yap</a>
    </div>

</div>

<script>

function togglePassword(inputId, eyeId) {

    const input = document.getElementById(inputId);
    const eye = document.getElementById(eyeId);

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

</script>

</body>
</html>
