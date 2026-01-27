-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Anamakine: 127.0.0.1
-- Üretim Zamanı: 25 Ara 2025, 17:46:39
-- Sunucu sürümü: 10.4.32-MariaDB
-- PHP Sürümü: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Veritabanı: `blog_proje001_db`
--

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `begeniler`
--

CREATE TABLE `begeniler` (
  `kullanici_id` int(11) NOT NULL,
  `yazi_id` int(11) NOT NULL,
  `tip` enum('begen','begenme') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `begeniler`
--

INSERT INTO `begeniler` (`kullanici_id`, `yazi_id`, `tip`) VALUES
(5, 11, 'begen'),
(5, 12, 'begen'),
(5, 14, 'begen'),
(5, 18, 'begen'),
(9, 11, 'begen'),
(9, 18, 'begen'),
(11, 14, 'begen'),
(11, 18, 'begen'),
(16, 14, 'begen'),
(16, 17, 'begenme'),
(16, 18, 'begen');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `kategoriler`
--

CREATE TABLE `kategoriler` (
  `kategori_id` int(11) NOT NULL,
  `kategori_adi` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `kategoriler`
--

INSERT INTO `kategoriler` (`kategori_id`, `kategori_adi`) VALUES
(13, ':)'),
(6, 'Eğitim'),
(4, 'Hobi'),
(8, 'Kişisel Gelişim'),
(5, 'Kitap / Film'),
(2, 'Seyahat'),
(3, 'Teknoloji'),
(1, 'Yaşam');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `kullanicilar`
--

CREATE TABLE `kullanicilar` (
  `kullanici_id` int(11) NOT NULL,
  `kullanici_adi` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `sifre` varchar(255) NOT NULL,
  `rol_id` int(11) NOT NULL,
  `kayit_tarihi` datetime DEFAULT current_timestamp(),
  `aktif` tinyint(1) DEFAULT 1,
  `tema` enum('dark','light') DEFAULT 'dark'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `kullanicilar`
--

INSERT INTO `kullanicilar` (`kullanici_id`, `kullanici_adi`, `email`, `sifre`, `rol_id`, `kayit_tarihi`, `aktif`, `tema`) VALUES
(4, 'gizem', 'admingzm@gmail.com', '$2y$10$5zp9/j9IUtSP5JIBj/xeNuLeWnxOYzHQ7cxnGR.8cZcUkor2HoM2O', 1, '2025-12-20 19:49:39', 1, 'dark'),
(5, 'hatice ', 'adminhtc@gmail.com', '$2y$10$aDXZdnDS/G/Kaar7Rlz.PemkM872sPFKJN7rQXhqgpTT63yfH0oNG', 1, '2025-12-20 19:59:19', 1, 'dark'),
(8, 'berra', 'berranurdlk@gmail.com', '$2y$10$g4vGa/lh11D/Y2nNiMktH.wMqu6FZvgIFOWEF/OTnI80SlhBQ66ji', 2, '2025-12-21 12:18:26', 1, 'dark'),
(9, 'nisa', 'nisa@gmail.com', '$2y$10$badoXNF5hKI4NL7STmEzv.qWSMrwNm0/bgC7l5h.18JHzpJ87Z9D.', 2, '2025-12-24 19:17:25', 1, 'dark'),
(11, 'ali', 'ali@gmail.com', '$2y$10$4gEq79eK.pih9TdzpoatgerCiT96AKr1gk4JWEq8pPbRRY2u9BNHq', 2, '2025-12-24 19:20:05', 1, 'dark'),
(16, 'leyla', 'leyla@gmail.com', '$2y$10$alxglFYdSNXsb/V4Jn385euJPqKyV8lhscfO9JqVo37/u6rZ5TsNy', 2, '2025-12-25 02:11:24', 1, 'dark');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `roller`
--

CREATE TABLE `roller` (
  `rol_id` int(11) NOT NULL,
  `rol_adi` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `roller`
--

INSERT INTO `roller` (`rol_id`, `rol_adi`) VALUES
(1, 'admin'),
(2, 'kullanici');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `yazilar`
--

CREATE TABLE `yazilar` (
  `yazi_id` int(11) NOT NULL,
  `kullanici_id` int(11) NOT NULL,
  `kategori_id` int(11) NOT NULL,
  `baslik` varchar(255) NOT NULL,
  `icerik` text NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `resim` varchar(255) DEFAULT NULL,
  `goruntulenme_sayisi` int(11) DEFAULT 0,
  `tarih` datetime DEFAULT current_timestamp(),
  `olusturma_tarihi` datetime DEFAULT current_timestamp(),
  `guncelleme_tarihi` datetime DEFAULT NULL,
  `durum` enum('aktif','pasif') DEFAULT 'aktif',
  `kapak_resim` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `yazilar`
--

INSERT INTO `yazilar` (`yazi_id`, `kullanici_id`, `kategori_id`, `baslik`, `icerik`, `link`, `resim`, `goruntulenme_sayisi`, `tarih`, `olusturma_tarihi`, `guncelleme_tarihi`, `durum`, `kapak_resim`) VALUES
(11, 5, 1, '“Günlük Hayatın İçinde Kaybolmak: Küçük Anların Büyüsü”', 'Sabahın erken saatlerinde uyanmak, güne başlamak için ilk adımı atmak her zaman kolay olmaz. Pencereden dışarı bakınca hafif bir sisin sokak lambalarının üzerinde dans ettiğini görmek, insanın içini bir huzurla doldurur. Kahve kokusu mutfağa yayıldığında, küçük ritüellerin günlük yaşamın ne kadar değerli olduğunu hatırlattığını fark edersiniz. Yaşam sadece büyük anlardan ibaret değildir; bazen bir kitabın sayfalarında kaybolmak, bazen eski bir arkadaşla yapılan uzun bir telefon konuşması, bazen de yalnız bir yürüyüşte karşılaşılan kedinin sessizliği bile hayatın dokusunu oluşturur.\r\n\r\nBir sabah yürüyüşünde, parkta koşan insanları ve oynayan çocukları izlemek, farklı hayatların ne kadar paralel ilerlediğini gösterir. İnsanlar koşuyor, kahkahalar atıyor, köpeklerini gezdiriyor… Her biri kendi hikayesini yaşarken, siz sadece gözlemcisiniz. Bu gözlemler, insanın hem kendisini hem de çevresini daha iyi anlamasını sağlar. Yaşam bazen hızlı ve yorucu olabilir, ama küçük detaylarda saklı güzellikleri fark etmek, insanın ruhunu besler ve hayatı daha anlamlı kılar.', '', '17665971031766595903yaşam.png', 0, '2025-12-24 20:25:03', '2025-12-24 20:25:03', NULL, 'aktif', '1766595903yaşam.png'),
(12, 5, 2, '“Bilinmeyen Sokaklarda Kaybolmak: Şehrin Sesi ve Renkleri”', 'Biletimi aldığım o sabah, valizimi hazırlarken kalbim garip bir heyecanla çarpıyordu. Hangi sokakları keşfedeceğim, hangi kafelerde kahve içip insanları izleyeceğim, hangi parkta oturup sadece zamanın akıp gitmesini izleyeceğim… Hedefim küçük bir Avrupa şehriydi, ama şehre ayak bastığım ilk andan itibaren her köşe başında ayrı bir hikaye vardı. Taş kaldırımlarda yankılanan ayak sesleri, kafelerde çalan hafif caz melodileri ve pencerelerden sarkan çiçekler… Hepsi bir tablo gibiydi.\r\n\r\nSokak aralarında kaybolmak, bilmediğiniz bir pastanede sıcak çikolata içmek ve yalnızca yerel insanların arasında olmak, seyahatin en büyülü anlarından biridir. Geceleyin ışıklandırılmış köprülerden yürürken suyun üzerindeki yansımaları izlemek, sadece görsellik değil, bir duygu yolculuğudur. Seyahat, sadece gitmek değil, gözlemlemek, hissetmek ve kendinle baş başa kalmak demektir. Bazen bir şehrin kültürüne karışmak, kendi rutinlerinizden kopmanın en güzel yoludur.', '', '1766607299_seyahat.jpg', 0, '2025-12-24 23:14:59', '2025-12-24 23:14:59', NULL, 'aktif', '1766607299_seyahat.jpg'),
(13, 5, 3, ' Ekranların Ardında: Günlük Hayatın Dijital Ritmi', 'Ekranlar her gün hayatımıza daha fazla nüfuz ediyor. Sabah telefonumu elime aldığımda, e-postalar, haberler ve sosyal medya bildirimleri ardı ardına geliyor. İlk bakışta sadece bir cihaz gibi görünen bu teknolojiler, aslında hayatımızın ritmini belirliyor. Akıllı saatim bana kaç adım attığımı, kalp atışımı ve uyku düzenimi söylerken, laptopum iş planlarımı düzenliyor.\r\n\r\nBir gün, yeni bir uygulamayı denemek için saatlerce uğraşırken fark ettim ki, teknoloji sadece işleri kolaylaştırmakla kalmıyor; aynı zamanda insanın problem çözme yeteneğini de tetikliyor. Algoritmalar, veri analizleri, yapay zekâ tabanlı öneriler… Hepsi bir noktada hayatımızı şekillendiriyor, ama bunu anlamak için bazen durup düşünmek gerekiyor. Ekranın ışığı gözleri yorduğunda, teknolojinin insan hayatındaki dengeyi sağlamak için bir araç olduğunu fark ediyorsunuz. Ve asıl önemli olan, onu nasıl kullandığınız.', '', '1766613319_teknoloji.jpg', 0, '2025-12-25 00:55:19', '2025-12-25 00:55:19', NULL, 'aktif', '1766613319_teknoloji.jpg'),
(14, 5, 4, 'Renkler, İplikler ve Sessizlik: Hobilerin Sakin Dünyası', 'Odanın köşesinde duran eski boyalar, fırçalar ve boş tuval, bana sessizce bekledikleri zamanı hatırlatıyordu. Günün yorgunluğunu atmak için fırçayı elime aldım ve ilk darbenin tuvale değdiği an, tüm stresim bir anda eriyip gitti. Hobi, insanın kendine ayırdığı zamanı anlamlı kılan, ruhu besleyen bir alan. Her fırça darbesi, her notanın tınısı ya da her sayfanın kokusu, kişisel bir terapi gibidir.\r\n\r\nBir arkadaşımın tavsiyesiyle başladığım örgüye dalmak, ilk başta sadece boş zaman değerlendirmesi gibi görünüyordu. Ama ipliklerin parmaklarım arasında dans etmesi, renklerin uyumu ve ortaya çıkan desenler, günlük hayatın monotonluğunu kırıyor, sabırlı olmayı ve sürece odaklanmayı öğretiyordu. Hobiler sadece üretmekle ilgili değildir; aynı zamanda zihinsel bir rahatlama, duygusal bir denge sağlar.\r\n\r\nÖrgü örmeyi öğrenirken kullandığım youtube kanalının linkini de bırakıyorum:)', 'https://www.youtube.com/@lilthingsworld', '1766613632_hobi.jpg', 0, '2025-12-25 01:00:32', '2025-12-25 01:00:32', NULL, 'aktif', '1766613632_hobi.jpg'),
(15, 5, 5, 'Sayfalarda ve Perdede Kaybolmak: Hikâyelerin Gücü', 'Geçen hafta rastgele seçtiğim bir kitabın ilk sayfasını açtığımda, kendimi başka bir dünyanın içinde buldum. Karakterlerin duyguları, mekanların detayları ve olayların akışı öyle sürükleyiciydi ki, dış dünyadan tamamen kopmuştum. Kitaplar, sadece bilgi aktarmakla kalmaz; okuyanı farklı bakış açılarıyla tanıştırır ve empati yeteneğini güçlendirir.\r\n\r\nAynı şekilde, bir film izlerken sadece görsel bir deneyim yaşamazsınız; karakterlerin seçimleri, hikâyenin gidişatı ve müziklerin etkisi, sizi adeta o evrene çeker. Geceyi yalnız geçirirken açtığım bir film, bana hem eğlence hem de hayat hakkında düşündürücü mesajlar verdi. Kitaplar ve filmler, ruhun gıdasıdır ve doğru seçildiklerinde, insanı derinden etkiler.', '', '1766614706_kitap.jpg', 0, '2025-12-25 01:18:26', '2025-12-25 01:18:26', NULL, 'aktif', '1766614706_kitap.jpg'),
(16, 5, 8, 'Kendi İçine Yolculuk: Küçük Adımlar, Büyük Farklar', 'Bir sabah, günlük rutinlerim arasında kendime ayırdığım birkaç dakikada, hayatımı gözden geçirdim. Hangi alışkanlıklarımı sürdürüyordum, hangi hedeflerime yaklaşmakta zorlanıyordum? Kişisel gelişim, sadece büyük projeler veya kariyer planlamasıyla ilgili değildir; günlük alışkanlıklar, düşünce şekilleri ve kendine dair farkındalıkla ilgilidir.\r\n\r\nMeditasyon yaptığım bir öğleden sonra, zihnimin ne kadar karmaşık olduğunu fark ettim. Düşünceler akıp giderken, geçmişin yüklerini bırakmak ve geleceğe dair planlar yapmak, insanın hem ruhsal hem de zihinsel olarak güçlenmesini sağlar. Kitaplar okumak, yeni beceriler öğrenmek ve hedefler belirlemek, kişisel gelişimin somut adımlarıdır. Bu süreçte önemli olan, kendinize karşı dürüst olmak ve küçük adımlarla ilerlemektir.', 'https://youtu.be/KBqACzHHSKU?si=eJQQwFL_tgQFey-m', '1766615132_kisiselGelisim.jpg', 0, '2025-12-25 01:25:32', '2025-12-25 01:25:32', NULL, 'aktif', '1766615132_kisiselGelisim.jpg'),
(17, 5, 6, 'Kütüphaneden Sokağa: Öğrenciliğin Renkli Yüzü', 'Kütüphanenin sessiz köşesinde otururken, önümde açtığım ders kitabı ile bir yandan notlar alıyor, bir yandan düşüncelerimi toparlamaya çalışıyordum. Öğrencilik, sadece sınavlar ve ödevlerden ibaret değildir; aynı zamanda bir keşif yolculuğudur. Farklı fikirleri tanımak, akademik bilgiyi günlük hayata uyarlamak ve sosyal ilişkiler geliştirmek, öğrencilik hayatının önemli parçalarıdır.\r\n\r\nBir arkadaş grubuyla çalışmak, sadece bilgiyi paylaşmak değil, aynı zamanda takım çalışmasını ve farklı bakış açılarını öğrenmek anlamına gelir. Dersler, projeler ve kulüp faaliyetleri, öğrenciyi hem akademik hem de sosyal olarak geliştirir. Kimi zaman geç saatlere kadar çalışmak zorlayıcı olsa da, o anlarda kazanılan deneyimler, hayat boyu değer taşıyan becerilere dönüşür.', '', '1766615288_eğitim.jpg', 0, '2025-12-25 01:28:08', '2025-12-25 01:28:08', NULL, 'aktif', '1766615288_eğitim.jpg'),
(18, 5, 5, 'Orta Dünya’ya Açılan Kapı: Yüzüklerin Efendisi Kitabı ve Filmi Üzerine Zamansız Bir Yolculuk', 'Bazı hikâyeler vardır, insanın hayatına sessizce girer ama bir daha hiç çıkmaz. Yüzüklerin Efendisi benim için tam olarak böyle bir hikâye. İlk kez adını duyduğumda bunun sadece fantastik bir macera olduğunu sanmıştım. Oysa sayfalar ilerledikçe, sahneler gözümün önünden akıp giderken fark ettim ki bu hikâye ejderhalardan, büyücülerden ya da yüzüklerden çok daha fazlasını anlatıyor. İnsanı, insanın içindeki iyilikle kötülük arasındaki bitmeyen savaşı anlatıyor.\r\n\r\nYüzüklerin Efendisi’nin dünyasına girmek, sanki uzun bir yolculuğa çıkmak gibi. Başlangıçta her şey yavaş ilerliyor. Hobbitlerin sakin hayatı, Shire’ın huzuru, çimen kokusu neredeyse sayfalardan taşıyor. Tolkien bu sakinliği bilerek uzatıyor; çünkü birazdan gelecek olan karanlığın ağırlığını daha derinden hissetmemizi istiyor. O huzurlu topraklardan ayrıldığımız anda, artık geri dönüş olmadığını anlıyoruz. Tıpkı hayatta bazı kararları verdiğimiz anlar gibi.\r\n\r\nKitabı okurken beni en çok etkileyen şey, kahramanların “kahraman” gibi görünmemesiydi. Frodo güçlü değil, cesur bir savaşçı hiç değil. Hatta çoğu zaman korkuyor, yoruluyor, vazgeçmek istiyor. Ama belki de onu bu kadar özel yapan tam olarak bu. Çünkü Frodo, yüzüğü taşıma görevini üstlendiğinde aslında hepimizin hayatında taşıdığı yükleri temsil ediyor. Herkesin bir noktada “ben bunu yapamam” dediği ama yine de yürümeye devam ettiği anlar vardır. Frodo’nun yolculuğu bana hep bunu hatırlattı.\r\n\r\nSamwise Gamgee ise hikâyenin sessiz kalbi gibi. Onun sadakati, sevgisi ve dostluğu gösterişsiz ama çok güçlü. Sam’i okurken ya da izlerken insanın içi ısınıyor. Çünkü o, dünyayı kurtarmaya çalışmıyor; sadece sevdiği dostunu yarı yolda bırakmıyor. Belki de Yüzüklerin Efendisi’nin en büyük mesajı burada saklı: Büyük iyilikler bazen büyük güçlerden değil, küçük ama temiz kalpli insanlardan doğar.\r\n\r\nFilmler ise bu dünyayı bambaşka bir boyuta taşıyor. Kitapta hayal ettiğimiz Orta Dünya’yı perdede görmek, insanın içine tuhaf bir heyecan bırakıyor. Müzikler başladığında, dağlar göründüğünde ya da bir savaş sahnesi patladığında, kendini gerçekten o evrende hissediyorsun. Ama filmlerin asıl başarısı sadece görsellik değil. Karakterlerin duygularını, yorgunluklarını, umutlarını izleyiciye geçirebilmesi. Gandalf’ın sözleri, Aragorn’un tereddütleri, Gollum’un iç çatışması… Hepsi bir şekilde izleyenin kalbine dokunuyor.\r\n\r\nGollum belki de bu hikâyenin en acı karakteri. Ne tamamen kötü ne de tamamen masum. Yüzüğün bir insanı nasıl yavaş yavaş ele geçirdiğini, onu nasıl yalnızlaştırdığını onun üzerinden görüyoruz. Gollum’a bakınca insan kendini de sorguluyor. Güç, hırs ya da korku karşısında ben ne kadar dayanabilirdim diye düşünmeden edemiyorsun.\r\n\r\nYüzüklerin Efendisi’nin bu kadar sevilmesinin sebebi bence tam da bu duygusal derinlik. Herkes bu hikâyede kendinden bir parça buluyor. Kimi Frodo’da kendi yüklerini görüyor, kimi Sam’de dostluğu, kimi Aragorn’da sorumluluktan kaçmakla yüzleşmeyi. Hikâye fantastik olabilir ama anlattıkları fazlasıyla gerçek.\r\n\r\nYıllar geçse de Yüzüklerin Efendisi eskimiyor. Çünkü anlattığı şeyler zamana bağlı değil. İyilik ve kötülük arasındaki mücadele, umut, fedakârlık, dostluk… Bunlar her dönemde geçerli. Belki de bu yüzden insanlar defalarca kitabını okuyor, filmlerini tekrar tekrar izliyor. Çünkü her seferinde başka bir yerden yakalıyor insanı.\r\n\r\nBenim için Yüzüklerin Efendisi, sadece bir kitap ya da bir film değil. Yorulduğumda, umudumu kaybettiğimde ya da her şey çok ağır geldiğinde hatırladığım bir hikâye. En karanlık anda bile küçük bir ışığın yol gösterebileceğini anlatıyor. Ve belki de en önemlisi şunu söylüyor: Dünyayı değiştirmek için dev bir güce sahip olmak zorunda değilsin. Bazen tek yapman gereken, doğru olanı yapmaya devam etmek.', '', '1766622617_kitap2.jpg', 0, '2025-12-25 03:26:44', '2025-12-25 03:26:44', NULL, 'aktif', '1766622995_kitap2.jpg');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `yorumlar`
--

CREATE TABLE `yorumlar` (
  `yorum_id` int(11) NOT NULL,
  `yazi_id` int(11) NOT NULL,
  `kullanici_id` int(11) NOT NULL,
  `ust_yorum_id` int(11) DEFAULT NULL,
  `yorum_metni` text NOT NULL,
  `tarih` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `yorumlar`
--

INSERT INTO `yorumlar` (`yorum_id`, `yazi_id`, `kullanici_id`, `ust_yorum_id`, `yorum_metni`, `tarih`) VALUES
(3, 11, 9, NULL, '3\r\n', '2025-12-24 21:12:39'),
(5, 11, 5, NULL, '5', '2025-12-24 22:56:46'),
(7, 12, 5, NULL, 'deneme yorumu', '2025-12-25 00:47:15'),
(11, 15, 5, NULL, 'yüzüklerin efendisi!', '2025-12-25 02:05:21'),
(12, 14, 16, NULL, 'hm', '2025-12-25 02:11:58'),
(13, 18, 5, NULL, 'Çok sevdiğim bir kitap serisi.', '2025-12-25 03:41:44'),
(16, 18, 16, NULL, 'süpper', '2025-12-25 18:37:58'),
(17, 18, 8, 13, 'benim de, güzel zevkin var. aferin', '2025-12-25 19:35:44');

--
-- Dökümü yapılmış tablolar için indeksler
--

--
-- Tablo için indeksler `begeniler`
--
ALTER TABLE `begeniler`
  ADD PRIMARY KEY (`kullanici_id`,`yazi_id`),
  ADD UNIQUE KEY `uniq_begenme` (`kullanici_id`,`yazi_id`),
  ADD KEY `yazi_id` (`yazi_id`);

--
-- Tablo için indeksler `kategoriler`
--
ALTER TABLE `kategoriler`
  ADD PRIMARY KEY (`kategori_id`),
  ADD UNIQUE KEY `kategori_adi` (`kategori_adi`);

--
-- Tablo için indeksler `kullanicilar`
--
ALTER TABLE `kullanicilar`
  ADD PRIMARY KEY (`kullanici_id`),
  ADD UNIQUE KEY `kullanici_adi` (`kullanici_adi`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `rol_id` (`rol_id`);

--
-- Tablo için indeksler `roller`
--
ALTER TABLE `roller`
  ADD PRIMARY KEY (`rol_id`),
  ADD UNIQUE KEY `rol_adi` (`rol_adi`);

--
-- Tablo için indeksler `yazilar`
--
ALTER TABLE `yazilar`
  ADD PRIMARY KEY (`yazi_id`),
  ADD KEY `kullanici_id` (`kullanici_id`),
  ADD KEY `kategori_id` (`kategori_id`);

--
-- Tablo için indeksler `yorumlar`
--
ALTER TABLE `yorumlar`
  ADD PRIMARY KEY (`yorum_id`),
  ADD KEY `yazi_id` (`yazi_id`),
  ADD KEY `kullanici_id` (`kullanici_id`),
  ADD KEY `ust_yorum_id` (`ust_yorum_id`);

--
-- Dökümü yapılmış tablolar için AUTO_INCREMENT değeri
--

--
-- Tablo için AUTO_INCREMENT değeri `kategoriler`
--
ALTER TABLE `kategoriler`
  MODIFY `kategori_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- Tablo için AUTO_INCREMENT değeri `kullanicilar`
--
ALTER TABLE `kullanicilar`
  MODIFY `kullanici_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- Tablo için AUTO_INCREMENT değeri `roller`
--
ALTER TABLE `roller`
  MODIFY `rol_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Tablo için AUTO_INCREMENT değeri `yazilar`
--
ALTER TABLE `yazilar`
  MODIFY `yazi_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- Tablo için AUTO_INCREMENT değeri `yorumlar`
--
ALTER TABLE `yorumlar`
  MODIFY `yorum_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- Dökümü yapılmış tablolar için kısıtlamalar
--

--
-- Tablo kısıtlamaları `begeniler`
--
ALTER TABLE `begeniler`
  ADD CONSTRAINT `begeniler_ibfk_1` FOREIGN KEY (`kullanici_id`) REFERENCES `kullanicilar` (`kullanici_id`),
  ADD CONSTRAINT `begeniler_ibfk_2` FOREIGN KEY (`yazi_id`) REFERENCES `yazilar` (`yazi_id`);

--
-- Tablo kısıtlamaları `kullanicilar`
--
ALTER TABLE `kullanicilar`
  ADD CONSTRAINT `kullanicilar_ibfk_1` FOREIGN KEY (`rol_id`) REFERENCES `roller` (`rol_id`);

--
-- Tablo kısıtlamaları `yazilar`
--
ALTER TABLE `yazilar`
  ADD CONSTRAINT `yazilar_ibfk_1` FOREIGN KEY (`kullanici_id`) REFERENCES `kullanicilar` (`kullanici_id`),
  ADD CONSTRAINT `yazilar_ibfk_2` FOREIGN KEY (`kategori_id`) REFERENCES `kategoriler` (`kategori_id`);

--
-- Tablo kısıtlamaları `yorumlar`
--
ALTER TABLE `yorumlar`
  ADD CONSTRAINT `yorumlar_ibfk_1` FOREIGN KEY (`yazi_id`) REFERENCES `yazilar` (`yazi_id`),
  ADD CONSTRAINT `yorumlar_ibfk_2` FOREIGN KEY (`kullanici_id`) REFERENCES `kullanicilar` (`kullanici_id`),
  ADD CONSTRAINT `yorumlar_ibfk_3` FOREIGN KEY (`ust_yorum_id`) REFERENCES `yorumlar` (`yorum_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
