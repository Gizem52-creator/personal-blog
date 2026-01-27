<?php
try {
    $dsn = "mysql:host=localhost;dbname=blog_proje001_db;charset=utf8mb4";
    $kullanici = "root";
    $sifre = "";

    $conn = new PDO($dsn, $kullanici, $sifre);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Veritabanı bağlantı hatası: " . $e->getMessage());
}
?>
