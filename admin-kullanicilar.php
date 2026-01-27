<?php
session_start();
require "db_baglanti.php";

/* ADMIN KONTROL */
if (!isset($_SESSION["kullanici_id"]) || $_SESSION["rol"] !== "admin") {
    header("Location: admin-login.php");
    exit;
}

/* ===============================
   KULLANICI EKLE
================================ */
if (isset($_POST["ekle"])) {
    $rol_id = ($_POST["rol"] === "admin") ? 1 : 2;

    $stmt = $conn->prepare("
        INSERT INTO kullanicilar (kullanici_adi, email, sifre, rol_id)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([
        trim($_POST["kullanici_adi"]),
        trim($_POST["email"]),
        password_hash($_POST["sifre"], PASSWORD_DEFAULT),
        $rol_id
    ]);
}

/* ===============================
   KULLANICI SİL (ADMIN SİLİNEMEZ)
================================ */
if (isset($_GET["sil"]) && is_numeric($_GET["sil"])) {
    $kontrol = $conn->prepare(
        "SELECT rol_id FROM kullanicilar WHERE kullanici_id=?"
    );
    $kontrol->execute([$_GET["sil"]]);

    if ($kontrol->fetchColumn() != 1) {
        $conn->prepare(
            "DELETE FROM kullanicilar WHERE kullanici_id=?"
        )->execute([$_GET["sil"]]);
    }

    header("Location: admin-kullanicilar.php");
    exit;
}

/* ===============================
   KULLANICILAR
================================ */
$users = $conn->query("
    SELECT k.*, r.rol_adi
    FROM kullanicilar k
    JOIN roller r ON k.rol_id = r.rol_id
    ORDER BY k.kullanici_id DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Admin - Kullanıcılar</title>

<style>
*{box-sizing:border-box;font-family:Arial}
body{
    margin:0;
    background:#0b0b0b;
    color:white;
}

/* NAVBAR */
.navbar{
    height:64px;
    background:#000;
    border-bottom:1px solid #222;
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:0 30px;
    position:fixed;
    top:0;left:0;right:0;
    z-index:1000;
}
.navbar .title{
    font-size:20px;
    font-weight:bold;
    color:#00f2ff;
}
.navbar .user a{
    color:#ff5c5c;
    text-decoration:none;
    margin-left:10px;
}

/* SIDEBAR (DİĞER SAYFALARLA AYNI) */
.sidebar{
    width:240px;
    position:fixed;
    top:64px;
    left:0;
    bottom:0;
    background:#000;
    border-right:1px solid #222;
    padding:25px 20px;
}
.sidebar h3{
    color:#00f2ff;
    margin-bottom:20px;
    text-align:center;
}
.sidebar a{
    display:flex;
    align-items:center;
    gap:10px;
    padding:12px 15px;
    margin-bottom:10px;
    border-radius:12px;
    color:white;
    text-decoration:none;
    background:#111;
    transition:.2s;
}
.sidebar a:hover{
    background:#00f2ff;
    color:black;
}

/* CONTENT */
.content{
    margin-left:240px;
    padding:100px 40px 40px;
}

/* BOX */
.box{
    background:#111;
    border-radius:20px;
    padding:30px;
    box-shadow:0 0 30px rgba(0,242,255,.15);
    margin-bottom:30px;
}
.box h2{
    color:#00f2ff;
    margin-bottom:15px;
}

/* FORM */
input,select{
    width:100%;
    padding:12px 14px;
    margin-top:12px;
    background:#0b0b0b;
    color:white;
    border:1px solid #222;
    border-radius:10px;
}
input:focus,select:focus{
    outline:none;
    border-color:#00f2ff;
}
button{
    margin-top:16px;
    padding:12px;
    background:#00f2ff;
    color:black;
    border:none;
    border-radius:12px;
    font-weight:bold;
    cursor:pointer;
}
button:hover{opacity:.9}

/* USER LIST */
.user{
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:14px 0;
    border-bottom:1px solid #222;
}
.user span{
    font-size:15px;
}
.user a{
    color:#ff6b6b;
    text-decoration:none;
    font-size:14px;
}
.user a:hover{text-decoration:underline}
</style>
</head>

<body>

<!-- NAVBAR -->
<div class="navbar">
    <div class="title">ADMIN PANEL</div>
    <div class="user">
        👤 <?= htmlspecialchars($_SESSION["kullanici_adi"]) ?>
        <a href="logout.php">Çıkış</a>
    </div>
</div>

<!-- SIDEBAR -->
<?php include "admin-sidebar.php"; ?>

<!-- CONTENT -->
<div class="content">

    <div class="box">
        <h2>👤 Kullanıcı / Admin Ekle</h2>

        <form method="post">
            <input name="kullanici_adi" placeholder="Kullanıcı adı" required>
            <input name="email" placeholder="Email" required>
            <input type="password" name="sifre" placeholder="Şifre" required>

            <select name="rol">
                <option value="kullanici">Kullanıcı</option>
                <option value="admin">Admin</option>
            </select>

            <button name="ekle">Ekle</button>
        </form>
    </div>

    <div class="box">
        <h2>👥 Mevcut Kullanıcılar</h2>

        <?php foreach ($users as $u): ?>
            <div class="user">
                <span>
                    <?= htmlspecialchars($u["kullanici_adi"]) ?>
                    (<?= $u["rol_adi"] ?>)
                </span>

                <?php if ($u["rol_adi"] !== "admin"): ?>
                    <a href="?sil=<?= $u["kullanici_id"] ?>"
                       onclick="return confirm('Kullanıcı silinsin mi?')">
                        Sil
                    </a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <?php if (empty($users)): ?>
            <p>Kayıtlı kullanıcı yok.</p>
        <?php endif; ?>
    </div>

</div>

</body>
</html>
