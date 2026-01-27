<?php
session_start();
require "db_baglanti.php";

/* ADMIN KONTROL */
if (!isset($_SESSION["kullanici_id"]) || $_SESSION["rol"] !== "admin") {
    header("Location: admin-login.php");
    exit;
}

$hata = "";
$basarili = false;

/* ŞİFRE DEĞİŞTİR */
if (isset($_POST["degistir"])) {

    $eski_sifre  = $_POST["eski_sifre"] ?? "";
    $yeni_sifre  = $_POST["yeni_sifre"] ?? "";
    $yeni_sifre2 = $_POST["yeni_sifre2"] ?? "";

    if ($eski_sifre === "" || $yeni_sifre === "" || $yeni_sifre2 === "") {
        $hata = "Tüm alanları doldurun.";
    } elseif ($yeni_sifre !== $yeni_sifre2) {
        $hata = "Yeni şifreler birbiriyle uyuşmuyor.";
    } else {

        /* ESKİ ŞİFRE KONTROL */
        $stmt = $conn->prepare("SELECT sifre FROM kullanicilar WHERE kullanici_id=?");
        $stmt->execute([$_SESSION["kullanici_id"]]);
        $mevcut_hash = $stmt->fetchColumn();

        if (!password_verify($eski_sifre, $mevcut_hash)) {
            $hata = "Eski şifre hatalı.";
        } else {
            /* ŞİFRE GÜNCELLE */
            $stmt = $conn->prepare(
                "UPDATE kullanicilar SET sifre=? WHERE kullanici_id=?"
            );
            $stmt->execute([
                password_hash($yeni_sifre, PASSWORD_DEFAULT),
                $_SESSION["kullanici_id"]
            ]);
            $basarili = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Admin - Ayarlar</title>

<style>
*{box-sizing:border-box;font-family:Arial}
body{margin:0;background:#0d0f14;color:#fff}

/* NAVBAR */
.navbar{
    height:64px;background:#000;border-bottom:1px solid #222;
    display:flex;justify-content:space-between;align-items:center;
    padding:0 30px;position:fixed;top:0;left:0;right:0;z-index:1000;
}
.navbar span{color:#4fc3f7}
.navbar a{color:#ff6b6b;text-decoration:none}

/* SIDEBAR */
.sidebar{
    width:240px;position:fixed;top:64px;left:0;bottom:0;
    background:#000;border-right:1px solid #222;padding:25px 20px;
}
.sidebar a{
    display:flex;gap:10px;padding:12px 15px;margin-bottom:10px;
    border-radius:12px;color:white;text-decoration:none;background:#111;
}
.sidebar a:hover{background:#4fc3f7;color:black}

/* CONTENT */
.content{margin-left:240px;padding:110px 40px}

/* BOX */
.box{
    max-width:500px;background:#111;border-radius:20px;
    padding:30px;box-shadow:0 0 30px rgba(79,195,247,.15);
}
.box h2{margin-top:0;color:#4fc3f7}

/* INPUT + GÖZ */
.input-box{position:relative;margin-top:14px}
.input-box input{
    width:100%;padding:14px 45px 14px 16px;
    background:#0b0b0b;color:white;border:1px solid #222;
    border-radius:12px;font-size:15px;
}
.eye{
    position:absolute;right:14px;top:50%;
    transform:translateY(-50%);
    cursor:pointer;font-size:18px;opacity:.7;
}
.eye:hover{opacity:1}

/* BUTTON */
button{
    width:100%;margin-top:22px;padding:14px;
    background:#4fc3f7;color:#000;border:none;
    border-radius:25px;font-weight:bold;cursor:pointer;
}

/* MESAJ */
.success{margin-top:20px;color:#4ade80;font-weight:bold}
.error{margin-top:20px;color:#ff6b6b;font-weight:bold}
</style>
</head>

<body>

<!-- NAVBAR -->
<div class="navbar">
    <div>ADMIN PANEL</div>
    <div>
        👤 <span><?= htmlspecialchars($_SESSION["kullanici_adi"]) ?></span> |
        <a href="logout.php">Çıkış</a>
    </div>
</div>

<!-- SIDEBAR -->
<?php include "admin-sidebar.php"; ?>

<!-- CONTENT -->
<div class="content">
<div class="box">
<h2>⚙ Şifre Değiştir</h2>

<form method="post">

    <div class="input-box">
        <input type="password" name="eski_sifre" id="eski" placeholder="Eski şifre" required>
        <span class="eye" onclick="toggle('eski')">👁</span>
    </div>

    <div class="input-box">
        <input type="password" name="yeni_sifre" id="yeni1" placeholder="Yeni şifre" required>
        <span class="eye" onclick="toggle('yeni1')">👁</span>
    </div>

    <div class="input-box">
        <input type="password" name="yeni_sifre2" id="yeni2" placeholder="Yeni şifre (tekrar)" required>
        <span class="eye" onclick="toggle('yeni2')">👁</span>
    </div>

    <button name="degistir">Şifreyi Güncelle</button>
</form>

<?php if ($hata): ?>
    <div class="error">❌ <?= htmlspecialchars($hata) ?></div>
<?php endif; ?>

<?php if ($basarili): ?>
    <div class="success">✅ Şifre başarıyla güncellendi.</div>
<?php endif; ?>

</div>
</div>

<script>
function toggle(id){
    const input = document.getElementById(id);
    input.type = input.type === "password" ? "text" : "password";
}
</script>

</body>
</html>