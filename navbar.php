<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<style>
.navbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 40px;
    background: rgba(0,0,0,0.85);
}

.logo {
    font-style: italic;
    font-size: 20px;
    color: white;
}

.nav-center a {
    margin: 0 12px;
    color: white;
    text-decoration: none;
    font-weight: bold;
}

.nav-right a {
    color: #ff073a;
    text-decoration: none;
    border: 1px solid #ff073a;
    padding: 6px 12px;
    border-radius: 4px;
}

.logout-btn:hover {
    background: #ff073a;
    color: black;
}

.user {
    color: #aaa;
    margin-right: 10px;
}
</style>

<nav class="navbar">
    <div class="logo">
        <em>Geceyi Yazanlar</em>
    </div>

    <div class="nav-center">
        <a href="anasayfa.php">Anasayfa</a>
        <a href="blog.php">Blog</a>

        <?php if (isset($_SESSION['rol_adi']) && $_SESSION['rol_adi'] === 'yazar'): ?>
            <a href="yazi-ekle.php">Yazı Ekle</a>
        <?php endif; ?>

        <?php if (isset($_SESSION['rol_adi']) && $_SESSION['rol_adi'] === 'admin'): ?>
            <a href="admin-panel.php">Admin Panel</a>
        <?php endif; ?>
    </div>

    <div class="nav-right">
        <?php if (isset($_SESSION['kullanici_id'])): ?>
            <span class="user"><?= htmlspecialchars($_SESSION['kullanici_adi']); ?></span>
            <a href="logout.php" class="logout-btn">Çıkış</a>
        <?php else: ?>
            <a href="login.php">Giriş / Kayıt Ol</a>
        <?php endif; ?>
    </div>
</nav>
