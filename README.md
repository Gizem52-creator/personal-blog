# 🌙 Geceye Yazanlar
### Kişisel Blog ve İçerik Yönetim Sistemi

Geceye Yazanlar, PHP ve MySQL kullanılarak geliştirilmiş dinamik bir kişisel blog uygulamasıdır. Kullanıcıların farklı kategorilerdeki içerikleri keşfedebildiği, blog yazılarını okuyabildiği ve yorumlar aracılığıyla etkileşim kurabildiği bir platform sunar.

Karanlık teması, mor renk paleti ve animasyonlu arka planıyla özgün bir görsel kimliğe sahip olan proje; kullanıcı deneyimini, içerik yönetimini ve veritabanı işlemlerini bir araya getirir.

---

## 📌 İçindekiler

- Proje Hakkında
- Özellikler
- Kullanıcı Rolleri
- Yönetim Paneli
- Kullanılan Teknolojiler
- Veritabanı Yapısı
- Proje Klasör Yapısı
- Kurulum
- Görsel ve Video Kaynakları
- Geliştirme Amacı

## 🌌 Proje Hakkında

Geceye Yazanlar, blog içeriklerinin kategoriler altında düzenlendiği ve ziyaretçilere sunulduğu bir web uygulamasıdır.

Ziyaretçiler yayınlanan yazıları inceleyebilir ve içeriklerin detaylarına ulaşabilir. Kayıtlı kullanıcılar ise oturum açarak yorum yapabilir, yorumlara yanıt verebilir ve beğeni işlemlerini gerçekleştirebilir.

Blog yazılarının oluşturulması, düzenlenmesi ve yayınlanması yönetici paneli üzerinden gerçekleştirilir. Normal kullanıcıların içerik yayınlama yetkisi bulunmamaktadır.

## ✨ Özellikler

### 🏠 Ana Sayfa ve Blog
- Modern ve karanlık temalı arayüz.
- Animasyonlu video arka planı.
- Blog yazılarının listelenmesi ve detaylı görüntülenmesi.
- Kategoriye göre içerik keşfi.
- Yazı kapak görselleri ve görüntülenme bilgileri.

### 👤 Kullanıcı İşlemleri
- Kullanıcı kayıt ve giriş sistemi.
- Oturum yönetimi.
- Kullanıcı ve yönetici rollerinin ayrılması.
- Güvenli parola özeti kullanımı.

### 💬 Etkileşim Sistemi
- Blog yazılarına yorum yapma.
- Yorumlara yanıt verme.
- Beğeni ve beğenmeme işlemleri.

### 🗂️ İçerik Yönetimi
- Blog kategorilerinin yönetimi.
- Yazıların yönetici tarafından oluşturulması ve düzenlenmesi.
- Görsel yükleme ve içerik yönetimi.

## 🔐 Kullanıcı Rolleri

Uygulamada üç farklı erişim düzeyi bulunmaktadır:

- **Ziyaretçiler:** Ana sayfayı ve blog içeriklerini görüntüleyebilir, kayıt ve giriş işlemlerine erişebilir.
- **Kayıtlı Kullanıcılar:** İçerikleri okuyabilir, yorum yapabilir, yorumlara yanıt verebilir ve beğeni işlemlerini kullanabilir.
- **Yöneticiler:** Yönetim paneli üzerinden yazıları, kategorileri, kullanıcıları ve yorumları yönetebilir.

> **Yönetici yetkisi:** Blog yazısı yayınlama yetkisi yalnızca yöneticilere aittir. Sistem en fazla iki yönetici hesabını destekleyecek şekilde sınırlandırılmıştır.

## 🖥️ Yönetim Paneli

Yönetim paneli, blogun içerik ve kullanıcı işlemlerinin merkezi olarak yürütülmesini sağlar.

Panelde bulunan bölümler:

- **Genel Bakış:** Yönetim paneline ve sistem bilgilerine erişim.
- **Yazı Yönetimi:** Blog yazısı ekleme, düzenleme ve silme.
- **Kategori Yönetimi:** Kategorileri oluşturma ve düzenleme.
- **Kullanıcı Yönetimi:** Kayıtlı hesapları görüntüleme ve yönetme.
- **Yorum Yönetimi:** Kullanıcı yorumlarını denetleme.
- **Hesap Ayarları:** Yönetici hesabına ilişkin ayarları yönetme.

## 🛠️ Kullanılan Teknolojiler

| Teknoloji | Kullanım Alanı |
|---|---|
| PHP | Sunucu taraflı uygulama geliştirme |
| MySQL | İlişkisel veritabanı |
| PDO | Veritabanı bağlantısı ve sorgular |
| HTML5 | Sayfa yapısı |
| CSS3 | Görsel tasarım ve duyarlı arayüz |
| JavaScript | İstemci taraflı etkileşimler |
| XAMPP | Yerel geliştirme ortamı |
| Git / GitHub | Sürüm kontrolü ve proje barındırma |
| Git LFS | Video dosyasının saklanması |

## 🗄️ Veritabanı Yapısı

Proje, MySQL üzerinde `blog_proje001_db` adlı veritabanını kullanır.

Temel tablolar:

| Tablo | Açıklama |
|---|---|
| `kullanicilar` | Kullanıcı hesapları |
| `roller` | Kullanıcı rol bilgileri |
| `yazilar` | Blog yazıları |
| `kategoriler` | İçerik kategorileri |
| `yorumlar` | Yorumlar ve yanıtlar |
| `begeniler` | Beğeni ve beğenmeme kayıtları |

Veritabanı yedeği `blog_proje001_db.sql` dosyasında bulunmaktadır.

## 📁 Proje Klasör Yapısı

```text
personal-blog/
│
├── admin-panel.php
├── admin-yazilar.php
├── admin-yazi-duzenle.php
├── admin-kategoriler.php
├── admin-kullanicilar.php
├── admin-yorumlar.php
├── admin-ayarlar.php
├── admin-login.php
├── admin-sidebar.php
│
├── anasayfa.php
├── blog.php
├── blog-view.php
├── login.php
├── register.php
├── logout.php
│
├── db_baglanti.php
├── blog_proje001_db.sql
│
├── logo/
├── upload/
├── video/
└── .gitattributes
```

## ⚙️ Kurulum ve Çalıştırma

### Gereksinimler

- PHP ve MySQL destekli XAMPP
- Git
- Video dosyasını da indirmek için Git LFS

### Kurulum

**1. Projeyi indirin.**

```bash
git lfs install
git clone https://github.com/Gizem52-Creator/personal-blog.git
```

**2. Yerel sunucuya yerleştirin.**

İndirilen `personal-blog` klasörünü XAMPP içerisindeki `htdocs` dizinine taşıyın. Apache ve MySQL servislerini başlatın.

**3. Veritabanını hazırlayın.**

phpMyAdmin üzerinden `blog_proje001_db` adında bir veritabanı oluşturun ve proje içerisindeki `blog_proje001_db.sql` dosyasını içe aktarın.

**4. Bağlantı ayarlarını yapılandırın.**

`db_baglanti.php` dosyasındaki sunucu, veritabanı adı, kullanıcı adı ve parola bilgilerini yerel MySQL ortamınıza göre düzenleyin.

**5. Uygulamayı çalıştırın.**

Tarayıcı üzerinden aşağıdaki adrese erişin:

```text
http://localhost/personal-blog/anasayfa.php
```

Kurulum tamamlandığında uygulama yerel sunucuda kullanılabilir.

## 🎬 Görsel ve Video Kaynakları
Projenin ana sayfasında kullanılan animasyonlu arka plan videosu Pexels platformundan alınmıştır.
- **Platform:** [Pexels](https://www.pexels.com/)
- **Video kaynağı:** [Pexels – Video 36502226](https://www.pexels.com/tr-tr/video/soyut-mor-bulutsu-animasyonunu-aydinlatmak-36502226/)

## 🎯 Geliştirme Amacı
Bu proje, dinamik web uygulaması geliştirme sürecinde PHP ve MySQL teknolojilerinin uygulamalı olarak kullanılmasını amaçlamaktadır.
Geliştirme sürecinde sunucu taraflı programlama, ilişkisel veritabanı yönetimi, kullanıcı kimlik doğrulama, rol tabanlı yetkilendirme, CRUD işlemleri, dosya yükleme ve duyarlı arayüz tasarımı konularına odaklanılmıştır.


**Proje:** Geceye Yazanlar  
**Kategori:** Kişisel Blog Web Uygulaması  
**Teknolojiler:** PHP · MySQL · HTML5 · CSS3 · JavaScript
