<?php
session_start();
require "db_baglanti.php";

$hata = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $kadi  = $_POST["kullanici_adi"] ?? "";
    $email = $_POST["email"] ?? "";
    $sifre = $_POST["sifre"] ?? "";
    $sifre2 = $_POST["sifre_tekrar"] ?? "";

    // Şifre eşleşme kontrolü
    if ($sifre !== $sifre2) {
        $hata = "Şifreler eşleşmiyor!";
    } else {
        $hashliSifre = password_hash($sifre, PASSWORD_DEFAULT);

        // Kullanıcı rolü
        $rol = $conn
            ->query("SELECT rol_id FROM roller WHERE rol_adi='kullanici'")
            ->fetchColumn();

        $stmt = $conn->prepare("
            INSERT INTO kullanicilar (kullanici_adi, email, sifre, rol_id)
            VALUES (?, ?, ?, ?)
        ");

        $stmt->execute([$kadi, $email, $hashliSifre, $rol]);

        header("Location: login.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Kayıt Ol</title>

<style>
*{
    box-sizing:border-box;
    font-family:Arial;
}

body{
    background:black;
    color:white;
}

.box{
    width:400px;
    margin:120px auto;
    padding:30px;
    border:2px solid #00f;
    box-shadow:0 0 20px #00f;
    border-radius:10px;
}

h2{
    text-align:center;
    color:#00f;
    margin-bottom:20px;
}

input{
    width:100%;
    padding:10px;
    margin:10px 0;
    border:none;
    border-radius:5px;
}

.input-group{
    position:relative;
}

.eye{
    position:absolute;
    right:12px;
    top:50%;
    transform:translateY(-50%);
    cursor:pointer;
    color:#666;
}
.eye:hover{
    color:#00f;
}

button{
    width:100%;
    padding:12px;
    margin-top:10px;
    background:#00f;
    color:white;
    border:none;
    border-radius:5px;
    cursor:pointer;
}
button:hover{
    background:white;
    color:black;
}

.error{
    color:#ff4d4d;
    text-align:center;
    margin-bottom:10px;
}
</style>
</head>

<body>

<div class="box">
    <h2>Kayıt Ol</h2>

    <?php if($hata): ?>
        <div class="error"><?= $hata ?></div>
    <?php endif; ?>

    <form method="POST">

        <input name="kullanici_adi" placeholder="Kullanıcı Adı" required>

        <input name="email" type="email" placeholder="E-posta" required>

        <div class="input-group">
            <input type="password" name="sifre" id="sifre1" placeholder="Şifre" required>
            <span class="eye" onclick="toggle('sifre1')">👁️</span>
        </div>

        <div class="input-group">
            <input type="password" name="sifre_tekrar" id="sifre2" placeholder="Şifre (Tekrar)" required>
            <span class="eye" onclick="toggle('sifre2')">👁️</span>
        </div>

        <button type="submit">Kayıt Ol</button>
    </form>
</div>

<script>
function toggle(id){
    const el = document.getElementById(id);
    el.type = el.type === "password" ? "text" : "password";
}
</script>

</body>
</html>
