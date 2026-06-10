[🇹🇷 Türkçe (Turkish)](README-tr.md) | [🇬🇧 English](README.md)

# Ultimate 410 Addon

Ultimate 410 eklentisine Post ID sütunu ve arama özellikleri ekleyen bir WordPress eklenti uzantısı.

## 🚀 Özellikler

* **Post ID Sütunu:** Her 410 URL'si için ilişkili WordPress Post ID'sini gösterir
* **Tıklanabilir Post Linkleri:** Post ID'ye tıklayarak ilgili yazıyı doğrudan düzenleyebilirsiniz
* **Post Type Gösterimi:** Her URL için post tipini (yazı, sayfa, özel post tipi) gösterir
* **Arama Fonksiyonu:** 410 URL'lerini URL slug'ına göre filtreleyin
* **Sorunsuz Entegrasyon:** Ultimate 410 eklentisiyle birlikte çalışır, ana dosyaları değiştirmez

## ⚙️ Kurulum

1. `ultimate-410-addon` klasörünü `/wp-content/plugins/` dizinine yükleyin
2. Eklentiyi WordPress'teki **Eklentiler** menüsünden etkinleştirin
3. Addon otomatik olarak Ultimate 410 ile entegre olacaktır

## 🔧 Nasıl Çalışır

Etkinleştirildikten sonra eklenti, Ultimate 410 URL tablosuna "Post ID" sütunu ekler. Her URL için eşleşen WordPress post'unu birden fazla yöntemle bulmaya çalışır:

- WordPress `url_to_postid()` fonksiyonu
- Post slug'ına göre veritabanı sorgusu
- Karmaşık URL'ler için path ayrıştırma

Tablonun üstündeki arama kutusunu kullanarak URL'leri slug'a göre filtreleyin (örn: `music/leona`).

Yeni sütunu ve özellikleri görmek için **Ayarlar > Ultimate 410** sayfasına gidin.

## 📁 Dosya Yapısı

```
ultimate-410-addon/
├── ultimate-410-addon.php          # Ana eklenti dosyası
├── includes/
│   └── class-url-table-addon.php   # Genişletilmiş UrlTable sınıfı
└── README.md                       # Dokümantasyon
```

## 🛠️ Gereksinimler

- WordPress 5.0 veya üzeri
- PHP 7.4 veya üzeri
- Ultimate 410 eklentisinin kurulu ve aktif olması

## 🤝 Katkı

Pull request'ler memnuniyetle karşılanır. Büyük değişiklikler için lütfen önce bir issue açarak ne yapmak istediğinizi tartışın!

---
Built by [Özlem Çimen](https://www.linkedin.com/in/ozlemcimen/) — 
Enterprise WordPress consulting at [Wolinka](https://wolinka.com.tr)
