<?php
session_start();
require "db_baglanti.php";

if (!isset($_SESSION["kullanici_id"])) {
    header("Location: login.php");
    exit;
}

$hata = "";
$basari = "";

/* ===============================
   ŞİFRE DEĞİŞTİR
================================ */
if (isset($_POST["sifre_degistir"])) {

    $eski = $_POST["eski_sifre"];
    $yeni = $_POST["yeni_sifre"];
    $yeni2 = $_POST["yeni_sifre2"];

    if ($yeni !== $yeni2) {
        $hata = "Yeni şifreler eşleşmiyor.";
    } else {
        $stmt = $conn->prepare("SELECT sifre FROM kullanicilar WHERE kullanici_id=?");
        $stmt->execute([$_SESSION["kullanici_id"]]);
        $hash = $stmt->fetchColumn();

        if (!password_verify($eski, $hash)) {
            $hata = "Eski şifre yanlış.";
        } else {
            $yeniHash = password_hash($yeni, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE kullanicilar SET sifre=? WHERE kullanici_id=?");
            $stmt->execute([$yeniHash, $_SESSION["kullanici_id"]]);
            $basari = "Şifre başarıyla değiştirildi.";
        }
    }
}

/* ===============================
   HESAP SİL
================================ */
if (isset($_POST["hesap_sil"])) {
    try {
        $conn->beginTransaction();

        $conn->prepare("DELETE FROM begeniler WHERE kullanici_id=?")
             ->execute([$_SESSION["kullanici_id"]]);

        $conn->prepare("DELETE FROM yorumlar WHERE kullanici_id=?")
             ->execute([$_SESSION["kullanici_id"]]);

        $conn->prepare("DELETE FROM yazilar WHERE kullanici_id=?")
             ->execute([$_SESSION["kullanici_id"]]);

        $conn->prepare("DELETE FROM kullanicilar WHERE kullanici_id=?")
             ->execute([$_SESSION["kullanici_id"]]);

        $conn->commit();
        session_destroy();
        header("Location: anasayfa.php");
        exit;

    } catch (Exception $e) {
        $conn->rollBack();
        $hata = "Hesap silinirken hata oluştu.";
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Ayarlar</title>

<style>
*{box-sizing:border-box}
body{
    margin:0;
    font-family:Arial;
    background:#0d0d0d;
    color:#fff;
}

.settings-wrapper{
    min-height:100vh;
    display:flex;
    align-items:center;
    justify-content:center;
}

.settings-card{
    width:100%;
    max-width:520px;
    background:#111;
    padding:35px;
    border-radius:16px;
    box-shadow:0 0 30px rgba(255,0,60,.35);
}

h1{
    text-align:center;
    color:#ff0033;
    margin-bottom:30px;
}

h2{
    margin-top:30px;
    color:#ff4d6d;
    font-size:20px;
}

input, button{
    width:100%;
    padding:14px;
    margin-top:12px;
    border-radius:8px;
    border:none;
    font-size:15px;
}

input{
    background:#1c1c1c;
    color:#fff;
}

button{
    background:#ff0033;
    color:white;
    cursor:pointer;
    font-weight:bold;
}

button:hover{opacity:.9}

button.secondary{
    background:#333;
}

button.danger{
    background:#700;
}

.success{
    color:#00ff9c;
    text-align:center;
    margin-bottom:15px;
}

.error{
    color:#ff6b6b;
    text-align:center;
    margin-bottom:15px;
}

.actions{
    display:grid;
    gap:10px;
    margin-top:20px;
}
</style>
</head>

<body>

<div class="settings-wrapper">
<div class="settings-card">

<h1>Ayarlar</h1>

<?php if($hata): ?><div class="error"><?= $hata ?></div><?php endif; ?>
<?php if($basari): ?><div class="success"><?= $basari ?></div><?php endif; ?>

<h2>🔐 Şifre Değiştir</h2>
<form method="post">
    <input type="password" name="eski_sifre" placeholder="Eski Şifre" required>
    <input type="password" name="yeni_sifre" placeholder="Yeni Şifre" required>
    <input type="password" name="yeni_sifre2" placeholder="Yeni Şifre (Tekrar)" required>
    <button name="sifre_degistir">Şifreyi Güncelle</button>
</form>

<h2>⚠️ Hesap</h2>
<form method="post" onsubmit="return confirm('Hesabını silmek istediğine emin misin?')">
    <button name="hesap_sil" class="danger">Hesabı Kalıcı Olarak Sil</button>
</form>

<div class="actions">
    <form action="logout.php" method="post">
        <button class="secondary">Çıkış Yap</button>
    </form>

    <form action="anasayfa.php" method="get">
        <button class="secondary">Anasayfaya Dön</button>
    </form>
</div>

</div>
</div>

</body>
</html>
