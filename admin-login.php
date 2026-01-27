<?php
session_start();
require "db_baglanti.php";

$hata = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $kadi  = $_POST["kullanici_adi"];
    $sifre = $_POST["sifre"];

    $sql = "
        SELECT k.*, r.rol_adi
        FROM kullanicilar k
        JOIN roller r ON k.rol_id = r.rol_id
        WHERE k.kullanici_adi = ? AND k.aktif = 1
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$kadi]);
    $u = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($u && password_verify($sifre, $u["sifre"])) {

        $_SESSION["kullanici_id"] = $u["kullanici_id"];
        $_SESSION["kullanici_adi"] = $u["kullanici_adi"];
        $_SESSION["rol"] = $u["rol_adi"];

        if ($u["rol_adi"] === "admin") {
            header("Location: admin-panel.php");
        } else {
            header("Location: anasayfa.php");
        }
        exit;

    } else {
        $hata = "Kullanıcı adı veya şifre hatalı";
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Admin Giriş</title>
<style>
body{background:black;color:white;font-family:Arial}
.box{
    width:380px;margin:140px auto;padding:30px;
    border:2px solid #00f;box-shadow:0 0 30px #f00
}
input,button{width:100%;padding:12px;margin:10px 0}
button{
    background:linear-gradient(90deg,#f00,#00f);
    color:white;border:none
}
.error{color:#f55;text-align:center}
</style>
</head>
<body>

<div class="box">
<h2>Admin Giriş</h2>

<?php if($hata): ?>
<p class="error"><?= $hata ?></p>
<?php endif; ?>

<form method="POST">
<input name="kullanici_adi" placeholder="Kullanıcı Adı" required>
<input type="password" name="sifre" placeholder="Şifre" required>
<button>Giriş Yap</button>
</form>
</div>

</body>
</html>
