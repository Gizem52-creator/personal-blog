<?php
session_start();
require "db_baglanti.php";

/* ===============================
   TEMA
================================ */
$tema = "dark";

if (isset($_SESSION["kullanici_id"])) {
    $stmt = $conn->prepare("
        SELECT tema
        FROM kullanicilar
        WHERE kullanici_id = ?
    ");
    $stmt->execute([$_SESSION["kullanici_id"]]);
    $tema = $stmt->fetchColumn() ?: "dark";
}

/* ===============================
   YAZI ID
================================ */
if (!isset($_GET["yazi_id"]) || !is_numeric($_GET["yazi_id"])) {
    die("Geçersiz yazı.");
}

$yazi_id = (int) $_GET["yazi_id"];

/* ===============================
   YAZI
================================ */
$stmt = $conn->prepare("
    SELECT
        y.*,
        k.kategori_adi,
        u.kullanici_adi
    FROM yazilar y
    JOIN kategoriler k ON k.kategori_id = y.kategori_id
    JOIN kullanicilar u ON u.kullanici_id = y.kullanici_id
    WHERE y.yazi_id = ?
");

$stmt->execute([$yazi_id]);
$yazi = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$yazi) {
    die("Yazı bulunamadı.");
}

/* ===============================
   KATEGORİLER
================================ */
$kategoriler = $conn->query("
    SELECT *
    FROM kategoriler
    ORDER BY kategori_adi ASC
")->fetchAll(PDO::FETCH_ASSOC);

/* ===============================
   BEĞENİ
================================ */
if (
    isset($_POST["oy"]) &&
    isset($_SESSION["kullanici_id"])
) {
    $tip = $_POST["oy"] === "begen" ? "begen" : "begenme";

    // Kullanıcının önceki beğenisini kaldır.
    $conn->prepare("
        DELETE FROM begeniler
        WHERE kullanici_id = ? AND yazi_id = ?
    ")->execute([
        $_SESSION["kullanici_id"],
        $yazi_id
    ]);

    // Yeni beğeni veya beğenmeme kaydı ekle.
    $conn->prepare("
        INSERT INTO begeniler (kullanici_id, yazi_id, tip)
        VALUES (?, ?, ?)
    ")->execute([
        $_SESSION["kullanici_id"],
        $yazi_id,
        $tip
    ]);

    // Sayfayı beğeni bölümünde aç.
    header("Location: blog-view.php?yazi_id=" . $yazi_id . "#begeni");
    exit;
}

/* ===============================
   BEĞENİ SAYILARI
================================ */
$begen = $conn->prepare("
    SELECT COUNT(*)
    FROM begeniler
    WHERE yazi_id = ? AND tip = 'begen'
");
$begen->execute([$yazi_id]);
$begen_sayi = $begen->fetchColumn();

$begenme = $conn->prepare("
    SELECT COUNT(*)
    FROM begeniler
    WHERE yazi_id = ? AND tip = 'begenme'
");
$begenme->execute([$yazi_id]);
$begenme_sayi = $begenme->fetchColumn();

/* ===============================
   YORUM EKLE
================================ */
if (
    isset($_POST["yorum"]) &&
    isset($_SESSION["kullanici_id"])
) {
    $yorum = trim($_POST["yorum"]);

    if ($yorum !== "") {
        $stmt = $conn->prepare("
            INSERT INTO yorumlar
                (yazi_id, kullanici_id, yorum_metni)
            VALUES (?, ?, ?)
        ");

        $stmt->execute([
            $yazi_id,
            $_SESSION["kullanici_id"],
            $yorum
        ]);

        // Yeni eklenen yorumun ID'sini al.
        $yeni_yorum_id = $conn->lastInsertId();

        // Doğrudan yeni yorumun bulunduğu yere git.
        header(
            "Location: blog-view.php?yazi_id=" .
            $yazi_id . "#yorum-" . $yeni_yorum_id
        );
        exit;
    }
}

/* ===============================
   YORUMA YANIT EKLE
================================ */
if (
    isset($_POST["yanit"]) &&
    isset($_SESSION["kullanici_id"])
) {
    $yorum = trim($_POST["yanit"]);
    $ust_yorum_id = isset($_POST["ust_yorum_id"])
        ? (int) $_POST["ust_yorum_id"]
        : 0;

    // Yanıt verilecek yorumun bu yazıya ait olduğunu kontrol et.
    $kontrol = $conn->prepare("
        SELECT yorum_id
        FROM yorumlar
        WHERE yorum_id = ?
          AND yazi_id = ?
          AND ust_yorum_id IS NULL
    ");

    $kontrol->execute([
        $ust_yorum_id,
        $yazi_id
    ]);

    $ust_yorum = $kontrol->fetchColumn();

    if ($yorum !== "" && $ust_yorum) {
        $stmt = $conn->prepare("
            INSERT INTO yorumlar
                (yazi_id, kullanici_id, ust_yorum_id, yorum_metni)
            VALUES (?, ?, ?, ?)
        ");

        $stmt->execute([
            $yazi_id,
            $_SESSION["kullanici_id"],
            $ust_yorum_id,
            $yorum
        ]);

        // Yanıtın ait olduğu ana yoruma dön.
        header(
            "Location: blog-view.php?yazi_id=" .
            $yazi_id . "#yorum-" . $ust_yorum_id
        );
        exit;
    }
}

/* ===============================
   YORUM GÜNCELLE
================================ */
if (
    isset($_POST["yorum_guncelle"]) &&
    isset($_SESSION["kullanici_id"])
) {
    $yorum_metni = trim($_POST["yorum_metni"] ?? "");
    $yorum_id = (int) ($_POST["yorum_id"] ?? 0);

    if ($yorum_metni !== "" && $yorum_id > 0) {
        $stmt = $conn->prepare("
            UPDATE yorumlar
            SET yorum_metni = ?
            WHERE yorum_id = ?
              AND yazi_id = ?
              AND kullanici_id = ?
        ");

        $stmt->execute([
            $yorum_metni,
            $yorum_id,
            $yazi_id,
            $_SESSION["kullanici_id"]
        ]);
    }

    header(
        "Location: blog-view.php?yazi_id=" .
        $yazi_id . "#yorum-" . $yorum_id
    );
    exit;
}

/* ===============================
   YORUM SİL
================================ */
if (
    isset($_GET["yorum_sil"]) &&
    isset($_SESSION["kullanici_id"])
) {
    $yorum_id = (int) $_GET["yorum_sil"];

    $stmt = $conn->prepare("
        DELETE FROM yorumlar
        WHERE yorum_id = ?
          AND yazi_id = ?
          AND kullanici_id = ?
    ");

    $stmt->execute([
        $yorum_id,
        $yazi_id,
        $_SESSION["kullanici_id"]
    ]);

    header(
        "Location: blog-view.php?yazi_id=" .
        $yazi_id . "#yorumlar"
    );
    exit;
}

/* ===============================
   YORUMLAR
================================ */
$yorumlar = $conn->prepare("
    SELECT y.*, k.kullanici_adi
    FROM yorumlar y
    JOIN kullanicilar k
        ON k.kullanici_id = y.kullanici_id
    WHERE y.yazi_id = ?
      AND y.ust_yorum_id IS NULL
    ORDER BY y.tarih DESC
");

$yorumlar->execute([$yazi_id]);
$yorumlar = $yorumlar->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($yazi["baslik"]) ?></title>

<style>
*{box-sizing:border-box;font-family:Arial}

body.dark{
    background:#0b0b0b;
    color:white;
    margin:0;
}

/* GENEL */
.page{
    max-width:1400px;
    margin:110px auto;
    display:grid;
    grid-template-columns:4fr 1fr;
    gap:60px;
    padding:0 30px;
}

/* YAZI */
.article{
    background:rgba(0,0,0,.55);
    border:1px solid #ff073a;
    border-radius:22px;
    padding:45px;
    box-shadow:0 0 35px rgba(255,7,58,.25);
}

.article img{
    width:100%;
    max-height:420px;
    object-fit:cover;
    border-radius:18px;
    margin:30px 0;
}

h1{
    font-size:42px;
    color:#ff073a;
}

.meta{
    opacity:.75;
    margin-bottom:30px;
}

.article p{
    font-size:18px;
    line-height:1.8;
}

/* BEĞENİ */
.like-box{
    display:flex;
    gap:14px;
    margin:35px 0;
}

.like{
    background:#00ff85;
}

.dislike{
    background:#ff073a;
    color:black;
}

/* YORUM */
.comment-box{
    margin-top:60px;
}

.comment{
    background:#111;
    border:1px solid #ff073a;
    border-radius:16px;
    padding:18px;
    margin-bottom:16px;
}

.comment-actions a{
    color:#ff073a;
    margin-right:12px;
    text-decoration:none;
    font-size:14px;
}

textarea{
    width:100%;
    padding:15px;
    border-radius:16px;
    background:#111;
    color:white;
    border:1px solid #ff073a;
    margin-top:12px;
    font-size:16px;
}

button{
    margin-top:12px;
    padding:12px 26px;
    background:#ff073a;
    border:none;
    border-radius:30px;
    cursor:pointer;
}

/* SIDEBAR */
.sidebar{
    position:sticky;
    top:30px;
    align-self:flex-start;
    background:#000;
    border:1px solid #ff073a;
    border-radius:22px;
    padding:30px;
}

.sidebar h3{
    text-align:center;
    color:#ff073a;
}

.sidebar a{
    display:block;
    background:#111;
    padding:12px;
    border-radius:14px;
    margin-bottom:10px;
    text-align:center;
    color:white;
    text-decoration:none;
}

.sidebar a:hover{
    background:#ff073a;
    color:black;
}
</style>
</head>

<body class="<?= htmlspecialchars($tema) ?>">

<div class="page">

<div class="article">

<a href="anasayfa.php" style="color:#ff073a">← Anasayfa</a>

<h1><?= htmlspecialchars($yazi["baslik"]) ?></h1>

<div class="meta">
    <?= htmlspecialchars($yazi["kategori_adi"]) ?> •
    <?= htmlspecialchars($yazi["kullanici_adi"]) ?> •
    <?= htmlspecialchars($yazi["olusturma_tarihi"]) ?>
</div>

<?php if (!empty($yazi["resim"])): ?>
    <img
        src="upload/<?= htmlspecialchars($yazi["resim"]) ?>"
        alt="Yazı görseli"
    >
<?php endif; ?>

<p><?= nl2br(htmlspecialchars($yazi["icerik"])) ?></p>

<?php if (!empty($yazi["link"])): ?>
    <p>
        🔗
        <a
            href="<?= htmlspecialchars($yazi["link"]) ?>"
            target="_blank"
            rel="noopener noreferrer"
        >
            <?= htmlspecialchars($yazi["link"]) ?>
        </a>
    </p>
<?php endif; ?>

<?php if (isset($_SESSION["kullanici_id"])): ?>

<form method="post" class="like-box" id="begeni">
    <button name="oy" value="begen" class="like">
        👍 <?= (int)$begen_sayi ?>
    </button>

    <button name="oy" value="begenme" class="dislike">
        👎 <?= (int)$begenme_sayi ?>
    </button>
</form>

<?php else: ?>

<div class="like-box" id="begeni">

    <a
        href="login.php"
        class="like"
        style="text-decoration:none;padding:12px 20px;border-radius:30px;"
    >
        👍 <?= (int)$begen_sayi ?>
    </a>

    <a
        href="login.php"
        class="dislike"
        style="text-decoration:none;padding:12px 20px;border-radius:30px;"
    >
        👎 <?= (int)$begenme_sayi ?>
    </a>

</div>

<p style="
    margin-top:10px;
    color:#ff073a;
    font-size:15px;
">
    Beğeni yapabilmek için
    <a href="login.php" style="color:#ff073a;font-weight:bold;">
        giriş yapmalısınız
    </a>
</p>

<?php endif; ?>


<div class="comment-box" id="yorumlar">

<h2>Yorumlar</h2>

<?php foreach ($yorumlar as $y): ?>

<div class="comment" id="yorum-<?= (int)$y["yorum_id"] ?>">

    <b><?= htmlspecialchars($y["kullanici_adi"]) ?></b>
    <small><?= htmlspecialchars($y["tarih"]) ?></small>

    <?php if (
        isset($_GET["yorum_duzenle"]) &&
        $_GET["yorum_duzenle"] == $y["yorum_id"] &&
        isset($_SESSION["kullanici_id"]) &&
        $_SESSION["kullanici_id"] == $y["kullanici_id"]
    ): ?>

        <!-- YORUM DÜZENLE FORMU -->
        <form method="post">

            <textarea name="yorum_metni" rows="4" required><?= htmlspecialchars($y["yorum_metni"]) ?></textarea>

            <input
                type="hidden"
                name="yorum_id"
                value="<?= (int)$y["yorum_id"] ?>"
            >

            <button name="yorum_guncelle">Kaydet</button>

        </form>

    <?php else: ?>

        <p><?= htmlspecialchars($y["yorum_metni"]) ?></p>

        <?php if (isset($_SESSION["kullanici_id"])): ?>

            <a
                href="?yazi_id=<?= $yazi_id ?>&yanit=<?= (int)$y["yorum_id"] ?>#yorum-<?= (int)$y["yorum_id"] ?>"
                style="font-size:13px;color:#ff073a;text-decoration:none;"
            >
                ↩ Yanıtla
            </a>

        <?php endif; ?>


        <?php
        /* ALT YORUMLAR */
        $altlar = $conn->prepare("
            SELECT y.*, k.kullanici_adi
            FROM yorumlar y
            JOIN kullanicilar k
                ON k.kullanici_id = y.kullanici_id
            WHERE y.ust_yorum_id = ?
              AND y.yazi_id = ?
            ORDER BY y.tarih ASC
        ");

        $altlar->execute([
            $y["yorum_id"],
            $yazi_id
        ]);

        $alt_yorumlar = $altlar->fetchAll(PDO::FETCH_ASSOC);
        ?>


        <?php foreach ($alt_yorumlar as $a): ?>

        <div
            id="yorum-<?= (int)$a["yorum_id"] ?>"
            style="
                margin-left:40px;
                margin-top:10px;
                padding:12px;
                background:#0f0f0f;
                border-left:3px solid #ff073a;
                border-radius:10px;
            "
        >

            <b><?= htmlspecialchars($a["kullanici_adi"]) ?></b>
            <small><?= htmlspecialchars($a["tarih"]) ?></small>

            <?php if (
                isset($_GET["yorum_duzenle"]) &&
                $_GET["yorum_duzenle"] == $a["yorum_id"] &&
                isset($_SESSION["kullanici_id"]) &&
                $_SESSION["kullanici_id"] == $a["kullanici_id"]
            ): ?>

                <!-- ALT YORUM DÜZENLE -->
                <form method="post">

                    <textarea name="yorum_metni" rows="3" required><?= htmlspecialchars($a["yorum_metni"]) ?></textarea>

                    <input
                        type="hidden"
                        name="yorum_id"
                        value="<?= (int)$a["yorum_id"] ?>"
                    >

                    <button name="yorum_guncelle">Kaydet</button>

                </form>

            <?php else: ?>

                <p><?= htmlspecialchars($a["yorum_metni"]) ?></p>

            <?php endif; ?>


            <?php if (
                isset($_SESSION["kullanici_id"]) &&
                $_SESSION["kullanici_id"] == $a["kullanici_id"]
            ): ?>

                <div class="comment-actions">

                    <a href="?yazi_id=<?= $yazi_id ?>&yorum_duzenle=<?= (int)$a["yorum_id"] ?>#yorum-<?= (int)$a["yorum_id"] ?>">
                        ✏ Düzenle
                    </a>

                    <a
                        href="?yazi_id=<?= $yazi_id ?>&yorum_sil=<?= (int)$a["yorum_id"] ?>#yorumlar"
                        onclick="return confirm('Yanıt silinsin mi?')"
                    >
                        🗑 Sil
                    </a>

                </div>

            <?php endif; ?>

        </div>

        <?php endforeach; ?>


        <?php if (
            isset($_GET["yanit"]) &&
            $_GET["yanit"] == $y["yorum_id"] &&
            isset($_SESSION["kullanici_id"])
        ): ?>

            <form method="post" style="margin-top:10px;">

                <textarea
                    name="yanit"
                    rows="3"
                    placeholder="Yanıt yaz..."
                    required
                ></textarea>

                <input
                    type="hidden"
                    name="ust_yorum_id"
                    value="<?= (int)$y["yorum_id"] ?>"
                >

                <button>Yanıt Gönder</button>

            </form>

        <?php endif; ?>

    <?php endif; ?>


    <?php if (
        isset($_SESSION["kullanici_id"]) &&
        $_SESSION["kullanici_id"] == $y["kullanici_id"]
    ): ?>

        <div class="comment-actions">

            <a href="?yazi_id=<?= $yazi_id ?>&yorum_duzenle=<?= (int)$y["yorum_id"] ?>#yorum-<?= (int)$y["yorum_id"] ?>">
                ✏ Düzenle
            </a>

            <a
                href="?yazi_id=<?= $yazi_id ?>&yorum_sil=<?= (int)$y["yorum_id"] ?>#yorumlar"
                onclick="return confirm('Yorumu silmek istiyor musun?')"
            >
                🗑 Sil
            </a>

        </div>

    <?php endif; ?>

</div>

<?php endforeach; ?>


<?php if (isset($_SESSION["kullanici_id"])): ?>

<form method="post" id="yorum-ekle">

    <textarea
        name="yorum"
        rows="4"
        placeholder="Yorumunuzu yazınız..."
        required
    ></textarea>

    <button>Yorum Gönder</button>

</form>

<?php else: ?>

<div style="
    margin-top:20px;
    padding:18px;
    border:1px dashed #ff073a;
    border-radius:16px;
    text-align:center;
    background:#111;
">

    <span style="font-size:15px;">
        Yorum yapabilmek için
        <a href="login.php" style="color:#ff073a;font-weight:bold;">
            giriş yapmalısınız
        </a>
    </span>

</div>

<?php endif; ?>

</div>
</div>


<div class="sidebar">

    <h3>Kategoriler</h3>

    <?php foreach ($kategoriler as $k): ?>

        <a href="blog.php?kategori_id=<?= (int)$k["kategori_id"] ?>">
            <?= htmlspecialchars($k["kategori_adi"]) ?>
        </a>

    <?php endforeach; ?>

</div>

</div>

</body>
</html>