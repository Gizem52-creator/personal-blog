<?php
$host = "localhost";
$dbname = "blog_proje001_db";
$username = "root";
$password = "";

try {

    $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";

    $conn = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);

} catch (PDOException $e) {

    error_log("Veritabanı bağlantı hatası: " . $e->getMessage());

    die("Veritabanına bağlanılamadı. Lütfen daha sonra tekrar deneyin.");

}

?>
