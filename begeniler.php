
<?php
session_start();
require "db_baglanti.php";

header("Content-Type: application/json; charset=utf-8");

function cevap($veri, $kod = 200) {
    http_response_code($kod);
    echo json_encode($veri, JSON_UNESCAPED_UNICODE);
    exit;
}

/* POST KONTROLÜ */
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    cevap(["success" => false, "error" => "method_not_allowed"], 405);
}

/* GİRİŞ KONTROLÜ */
if (!isset($_SESSION["kullanici_id"])) {
    cevap(["success" => false, "error" => "login"], 401);
}

$kullanici_id = (int)$_SESSION["kullanici_id"];
$yazi_id = (int)($_POST["yazi_id"] ?? 0);

/* OY TÜRÜNÜ NORMALLEŞTİR */
$gelen_tip = $_POST["tip"] ?? $_POST["oy"] ?? "";

if ($gelen_tip === "1" || $gelen_tip === "begen") {
    $tip = "begen";
} elseif ($gelen_tip === "0" || $gelen_tip === "begenme") {
    $tip = "begenme";
} else {
    cevap(["success" => false, "error" => "invalid_vote"], 400);
}

if ($yazi_id <= 0) {
    cevap(["success" => false, "error" => "invalid_post"], 400);
}

try {

    /* YAZI KONTROLÜ */
    $kontrol = $conn->prepare("
        SELECT yazi_id
        FROM yazilar
        WHERE yazi_id = ?
    ");
    $kontrol->execute([$yazi_id]);

    if (!$kontrol->fetch()) {
        cevap(["success" => false, "error" => "post_not_found"], 404);
    }

    $conn->beginTransaction();

    /* KULLANICININ MEVCUT OYUNU */
    $kontrol = $conn->prepare("
        SELECT tip
        FROM begeniler
        WHERE kullanici_id = ? AND yazi_id = ?
        FOR UPDATE
    ");
    $kontrol->execute([$kullanici_id, $yazi_id]);

    $mevcut = $kontrol->fetch(PDO::FETCH_ASSOC);

    if ($mevcut && $mevcut["tip"] === $tip) {

        /* AYNI OY: KULLANICININ OYUNU TAMAMEN SİL */
        $sil = $conn->prepare("
            DELETE FROM begeniler
            WHERE kullanici_id = ?
              AND yazi_id = ?
              AND tip = ?
        ");
        $sil->execute([$kullanici_id, $yazi_id, $tip]);

        $yeni_oy = null;
        $durum = "removed";

    } elseif ($mevcut) {

        /* FARKLI OY: MEVCUT OYU DEĞİŞTİR */
        $guncelle = $conn->prepare("
            UPDATE begeniler
            SET tip = ?
            WHERE kullanici_id = ?
              AND yazi_id = ?
        ");
        $guncelle->execute([$tip, $kullanici_id, $yazi_id]);

        $yeni_oy = $tip;
        $durum = "changed";

    } else {

        /* İLK OY */
        $ekle = $conn->prepare("
            INSERT INTO begeniler (kullanici_id, yazi_id, tip)
            VALUES (?, ?, ?)
        ");
        $ekle->execute([$kullanici_id, $yazi_id, $tip]);

        $yeni_oy = $tip;
        $durum = "added";
    }

    /* TOPLAM BEĞENİ */
    $like = $conn->prepare("
        SELECT COUNT(*)
        FROM begeniler
        WHERE yazi_id = ? AND tip = 'begen'
    ");
    $like->execute([$yazi_id]);

    /* TOPLAM BEĞENMEME */
    $dislike = $conn->prepare("
        SELECT COUNT(*)
        FROM begeniler
        WHERE yazi_id = ? AND tip = 'begenme'
    ");
    $dislike->execute([$yazi_id]);

    $like_sayi = (int)$like->fetchColumn();
    $dislike_sayi = (int)$dislike->fetchColumn();

    $conn->commit();

    cevap([
        "success" => true,
        "durum" => $durum,
        "like" => $like_sayi,
        "dislike" => $dislike_sayi,
        "user_vote" => $yeni_oy
    ]);

} catch (Throwable $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log("Beğeni işlem hatası: " . $e->getMessage());

    cevap([
        "success" => false,
        "error" => "server_error"
    ], 500);
}
?>
