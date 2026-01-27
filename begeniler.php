<?php
session_start();
require "db_baglanti.php";

if (!isset($_SESSION['kullanici_id'])) {
    http_response_code(401);
    echo json_encode(["error" => "login"]);
    exit;
}

$kullanici_id = (int)$_SESSION['kullanici_id'];
$yazi_id = (int)($_POST['yazi_id'] ?? 0);
$tip = (int)($_POST['tip'] ?? 1);

if ($yazi_id === 0) exit;

// eski oyu sil
$sil = $conn->prepare("
    DELETE FROM begeniler 
    WHERE kullanici_id = ? AND yazi_id = ?
");
$sil->execute([$kullanici_id, $yazi_id]);

// yeni oy ekle
$ekle = $conn->prepare("
    INSERT INTO begeniler (kullanici_id, yazi_id, tip)
    VALUES (?, ?, ?)
");
$ekle->execute([$kullanici_id, $yazi_id, $tip]);

// sayıları tekrar al
$like = $conn->prepare("SELECT COUNT(*) FROM begeniler WHERE yazi_id=? AND tip=1");
$like->execute([$yazi_id]);

$dis = $conn->prepare("SELECT COUNT(*) FROM begeniler WHERE yazi_id=? AND tip=0");
$dis->execute([$yazi_id]);

echo json_encode([
    "like" => $like->fetchColumn(),
    "dislike" => $dis->fetchColumn()
]);
