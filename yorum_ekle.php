<?php
require "db_baglanti.php";
session_start();

if (!isset($_SESSION['kullanici_id'])) {
    header("Location: login.php");
    exit;
}

$yazi_id = (int)$_POST['yazi_id'];
$yorum = trim($_POST['yorum_metni']);
$kullanici_id = $_SESSION['kullanici_id'];

if ($yorum != "") {
    $sql = "
    INSERT INTO yorumlar (yazi_id, kullanici_id, yorum_metni, tarih)
    VALUES (?, ?, ?, NOW())
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$yazi_id, $kullanici_id, $yorum]);
}

header("Location: blog-view.php?yazi_id=".$yazi_id);
exit;
