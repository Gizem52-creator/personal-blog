<?php
require "db_baglanti.php";

$stmt = $conn->query("
    SELECT COUNT(*) 
    FROM kullanicilar k
    JOIN roller r ON k.rol_id = r.rol_id
    WHERE r.rol_adi = 'admin'
");
$admin_sayisi = $stmt->fetchColumn();

$max_admin = 2;
?>

<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Admin Kayıt</title>

<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:Arial}

body{
    height:100vh;
    color:white;
    display:flex;
    justify-content:center;
    align-items:center;
    background:black;
}

/* VIDEO */
.bg-video{
    position:fixed;
    top:0;left:0;
    width:100%;height:100%;
    object-fit:cover;
    z-index:-2;
}
.overlay{
    position:fixed;
    top:0;left:0;
    width:100%;height:100%;
    background:rgba(0,0,0,0.7);
    z-index:-1;
}

.box{
    max-width:500px;
    padding:40px;
    border:2px solid #ff073a;
    box-shadow:0 0 30px #ff073a;
    border-radius:15px;
    text-align:center;
    background:rgba(0,0,0,0.75);
}

h1{
    color:#ff073a;
    margin-bottom:20px;
    text-shadow:0 0 12px #ff073a;
}

p{
    font-size:18px;
    line-height:1.6;
    margin-bottom:25px;
}

a{
    display:inline-block;
    padding:10px 20px;
    border:1px solid #ff073a;
    color:#ff073a;
    text-decoration:none;
    border-radius:6px;
}
a:hover{
    background:#ff073a;
    color:black;
}
</style>
</head>

<body>

<video class="bg-video" autoplay muted loop>
    <source src="video/ay.mp4" type="video/mp4">
</video>
<div class="overlay"></div>

<div class="box">
    <h1>Yetkisiz Alan</h1>

    <p>
        Sistem şu anda <strong>maksimum admin kapasitesine</strong> ulaşmıştır.<br><br>
        <em>Admin olarak kayıt olamazsınız.</em>
    </p>

    <a href="login.php">Ana Giriş Sayfasına Dön</a>
</div>

</body>
</html>
