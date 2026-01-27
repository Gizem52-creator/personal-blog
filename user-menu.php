<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<div style="position:absolute; top:20px; left:20px; z-index:9999;">
<?php if (isset($_SESSION["kullanici_id"])): ?>

    <div style="position:relative;">
        <button onclick="toggleMenu()" style="
            background:#ff0033;
            color:white;
            border:none;
            padding:10px 16px;
            border-radius:8px;
            cursor:pointer;
            font-weight:bold;
        ">
            <?= htmlspecialchars($_SESSION["kullanici_adi"]) ?> ▼
        </button>

        <div id="userDropdown" style="
            display:none;
            position:absolute;
            top:45px;
            left:0;
            background:#111;
            border:1px solid #ff0033;
            border-radius:8px;
            width:180px;
            box-shadow:0 0 15px #ff0033;
        ">
            <a href="kullanici-panel.php" style="display:block;padding:10px;color:white;text-decoration:none;">👤 Profil</a>
            <a href="ayarlar.php" style="display:block;padding:10px;color:white;text-decoration:none;">⚙ Ayarlar</a>
            <a href="logout.php" style="display:block;padding:10px;color:#ff0033;text-decoration:none;">🚪 Çıkış Yap</a>
        </div>
    </div>

<?php else: ?>

    <a href="login.php" style="
        background:#ff0033;
        color:white;
        padding:10px 16px;
        border-radius:8px;
        text-decoration:none;
        font-weight:bold;
    ">
        Giriş / Kaydol
    </a>

<?php endif; ?>
</div>

<script>
function toggleMenu() {
    const menu = document.getElementById("userDropdown");
    menu.style.display = (menu.style.display === "block") ? "none" : "block";
}
</script>
