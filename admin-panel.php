
<?php
session_start();

// Admin yetkisi kontrolü
if (
    !isset($_SESSION["kullanici_id"]) ||
    ($_SESSION["rol"] ?? "") !== "admin"
) {
    header("Location: admin-login.php");
    exit;
}

$admin_adi = $_SESSION["kullanici_adi"] ?? "Yönetici";
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Panel</title>

<style>
* {
    box-sizing: border-box;
    font-family: Arial;
}

body {
    margin: 0;
    background: #0b0b0b;
    color: white;
}

/* NAVBAR */
.navbar {
    height: 64px;
    background: #000;
    border-bottom: 1px solid #222;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 30px;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 1000;
}

.navbar .title {
    font-size: 20px;
    font-weight: bold;
    color: #00f2ff;
}

.navbar .user a {
    color: #ff5c5c;
    text-decoration: none;
    margin-left: 10px;
}

/* SIDEBAR */
.sidebar {
    width: 240px;
    position: fixed;
    top: 64px;
    left: 0;
    bottom: 0;
    background: #000;
    border-right: 1px solid #222;
    padding: 25px 20px;
}

.sidebar h3 {
    color: #00f2ff;
    margin-bottom: 20px;
    text-align: center;
}

.sidebar a {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 15px;
    margin-bottom: 10px;
    border-radius: 12px;
    color: white;
    text-decoration: none;
    background: #111;
    transition: .2s;
}

.sidebar a:hover {
    background: #00f2ff;
    color: black;
}

/* CONTENT */
.content {
    margin-left: 240px;
    padding: 100px 40px 40px;
}

/* BOX */
.box {
    background: #111;
    border-radius: 20px;
    padding: 30px;
    box-shadow: 0 0 30px rgba(0,242,255,.15);
}

.box h2 {
    color: #00f2ff;
    margin-bottom: 10px;
}

.box p {
    opacity: .85;
    font-size: 16px;
}

/* DASHBOARD KARTLAR */
.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 25px;
    margin-top: 30px;
}

/* KART LINK */
.card-link {
    text-decoration: none;
    color: inherit;
}

.card {
    background: #000;
    border: 1px solid #222;
    border-radius: 18px;
    padding: 25px;
    text-align: center;
    transition: .2s;
}

.card:hover {
    transform: translateY(-4px);
    box-shadow: 0 0 20px rgba(0,242,255,.3);
}

.card span {
    font-size: 28px;
}

.card h4 {
    margin: 15px 0 5px;
    color: #00f2ff;
}

.card p {
    opacity: .7;
    font-size: 14px;
}

/* MOBİL UYUMLULUK */
@media (max-width: 768px) {
    .navbar {
        padding: 0 15px;
    }

    .navbar .title {
        font-size: 17px;
    }

    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
        top: 64px;
        padding: 15px;
        border-right: none;
        border-bottom: 1px solid #222;
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 8px;
    }

    .sidebar h3 {
        grid-column: 1 / -1;
        margin: 5px 0 10px;
    }

    .sidebar a {
        justify-content: center;
        margin: 0;
        padding: 10px 5px;
        font-size: 13px;
    }

    .content {
        margin-left: 0;
        padding: 90px 15px 30px;
    }

    .box {
        padding: 20px;
    }

    .cards {
        grid-template-columns: 1fr;
        gap: 15px;
    }
}
</style>
</head>

<body>

<!-- NAVBAR -->
<div class="navbar">
    <div class="title">ADMIN PANEL</div>

    <div class="user">
        👤 <?= htmlspecialchars($admin_adi, ENT_QUOTES, 'UTF-8') ?>
        <a href="logout.php">Çıkış</a>
    </div>
</div>

<!-- SIDEBAR -->
<div class="sidebar">
    <h3>Yönetim</h3>

    <a href="anasayfa.php">🏠 Anasayfa</a>
    <a href="admin-panel.php">📊 Dashboard</a>
    <a href="admin-kategoriler.php">📂 Kategoriler</a>
    <a href="admin-yazilar.php">📝 Yazılar</a>
    <a href="admin-kullanicilar.php">👥 Kullanıcılar</a>
    <a href="admin-yorumlar.php">💬 Yorumlar</a>
    <a href="admin-ayarlar.php">⚙ Ayarlar</a>
</div>

<!-- CONTENT -->
<div class="content">

    <div class="box">

        <h2>Hoş geldin <?= htmlspecialchars($admin_adi, ENT_QUOTES, 'UTF-8') ?></h2>

        <p>
            Admin yetkileri aktif. Yönetim işlemlerini gerçekleştirebilirsin.
        </p>

        <div class="cards">

            <a href="admin-yazilar.php" class="card-link">
                <div class="card">
                    <span>📝</span>
                    <h4>Yazılar</h4>
                    <p>Blog içeriklerini yönet</p>
                </div>
            </a>

            <a href="admin-kategoriler.php" class="card-link">
                <div class="card">
                    <span>📂</span>
                    <h4>Kategoriler</h4>
                    <p>İçerik düzenini kontrol et</p>
                </div>
            </a>

            <a href="admin-kullanicilar.php" class="card-link">
                <div class="card">
                    <span>👥</span>
                    <h4>Kullanıcılar</h4>
                    <p>Yetkileri yönet</p>
                </div>
            </a>

            <a href="admin-yorumlar.php" class="card-link">
                <div class="card">
                    <span>💬</span>
                    <h4>Yorumlar</h4>
                    <p>Yorumları denetle</p>
                </div>
            </a>

        </div>

    </div>

</div>

</body>
</html>
