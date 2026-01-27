<?php
session_start();
require "db_baglanti.php";

$hata = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $kullanici_adi = $_POST["kullanici_adi"] ?? "";
    $sifre = $_POST["sifre"] ?? "";

    $stmt = $conn->prepare("
        SELECT *
        FROM kullanicilar
        WHERE kullanici_adi = ? AND aktif = 1
        LIMIT 1
    ");
    $stmt->execute([$kullanici_adi]);
    $kullanici = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($kullanici && password_verify($sifre, $kullanici["sifre"])) {

        $_SESSION["kullanici_id"]  = $kullanici["kullanici_id"];
        $_SESSION["kullanici_adi"] = $kullanici["kullanici_adi"];
        $_SESSION["rol_id"]        = $kullanici["rol_id"];

        /* =========================
           ROL BAZLI YÖNLENDİRME
        ========================== */
        if ((int)$kullanici["rol_id"] === 1) {
            // ADMIN
            header("Location: admin-panel.php");
        } else {
            // NORMAL KULLANICI
            header("Location: anasayfa.php");
        }
        exit;

    } else {
        $hata = "Kullanıcı adı veya şifre hatalı.";
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Giriş Yap | Geceyi Yazanlar</title>

<style>
body{
    background:black;
    color:white;
    font-family:Arial, sans-serif;
    display:flex;
    justify-content:center;
    align-items:center;
    height:100vh;
}
.box{
    width:360px;
    padding:30px;
    border:2px solid #ff073a;
    box-shadow:0 0 20px #ff073a;
    border-radius:10px;
    background:rgba(0,0,0,0.7);
}
h1{
    text-align:center;
    font-style:italic;
    margin-bottom:25px;
}
.input-group{
    position:relative;
}
input{
    width:100%;
    padding:12px;
    margin-bottom:15px;
    border:none;
    border-radius:5px;
}
.eye{
    position:absolute;
    right:12px;
    top:50%;
    transform:translateY(-50%);
    cursor:pointer;
    font-size:16px;
    color:#555;
}
.eye:hover{color:#ff073a;}
button{
    width:100%;
    padding:12px;
    border:none;
    border-radius:5px;
    background:#ff073a;
    color:black;
    font-weight:bold;
    cursor:pointer;
}
button:hover{background:white;}
.link{text-align:center;margin-top:15px;}
.link a{color:#ff073a;text-decoration:none;}
.error{color:#ff4d4d;text-align:center;margin-bottom:10px;}
.admin-toggle{
    margin-top:20px;
    text-align:center;
    cursor:pointer;
    color:#aaa;
    font-size:14px;
}
.admin-panel{
    display:none;
    margin-top:15px;
    border-top:1px solid #444;
    padding-top:15px;
}
.admin-panel a{
    display:block;
    text-align:center;
    margin-top:8px;
    color:#ff073a;
    text-decoration:none;
}
</style>
</head>

<body>

<div class="box">
    <h1>Geceyi Yazanlar</h1>

    <?php if ($hata): ?>
        <div class="error"><?= htmlspecialchars($hata) ?></div>
    <?php endif; ?>

    <form method="post">
        <input type="text" name="kullanici_adi" placeholder="Kullanıcı Adı" required>

        <div class="input-group">
            <input type="password" name="sifre" id="sifre" placeholder="Şifre" required>
            <span class="eye" onclick="togglePassword()">👁️</span>
        </div>

        <button type="submit">Giriş Yap</button>
    </form>

    <div class="link">
        Hesabın yok mu? <a href="register.php">Kayıt Ol</a>
    </div>

    <div class="admin-toggle" onclick="toggleAdmin()">
        Admin misin? ▼
    </div>

    <div class="admin-panel" id="adminPanel">
        <a href="admin-login.php">Admin Giriş</a>
        <a href="admin-register.php">Admin Kayıt</a>
    </div>
</div>

<script>
function togglePassword(){
    const input = document.getElementById("sifre");
    input.type = input.type === "password" ? "text" : "password";
}
function toggleAdmin(){
    const panel = document.getElementById("adminPanel");
    panel.style.display = panel.style.display === "block" ? "none" : "block";
}
</script>

</body>
</html>
