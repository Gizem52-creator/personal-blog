<?php
session_start();
require "db_baglanti.php";
if(!isset($_SESSION["kullanici"])) header("Location: login.php");
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Kullanıcı Paneli</title>
<style>
body{background:black;color:white;font-family:Arial}
.panel{width:500px;margin:120px auto;border:2px solid #fff;padding:30px}
a,button{display:block;margin:10px 0;color:white}
</style>
</head>
<body>

<div class="panel">
<h2><?= $_SESSION["kullanici"]["kullanici_adi"] ?></h2>

<a href="sifre-degistir.php">Şifre Değiştir</a>
<a href="hesap-sil.php">Hesabı Sil</a>
<a href="logout.php">Çıkış Yap</a>

</div>

</body>
</html>
