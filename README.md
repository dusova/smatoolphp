
# Social Media Platform (PHP + MySQL)

PHP ve MySQL kullanılarak geliştirilmiş, temel sosyal medya akışını “proje iskeleti + çalışır sayfalar” yaklaşımıyla sunan web uygulaması.  
Amaç: Kimlik doğrulama, profil yönetimi ve (opsiyonel) API uçları gibi sosyal platformların çekirdek parçalarını sade bir mimariyle göstermek.

> Not: Bu repo eğitim/portföy odaklıdır. Üretim ortamına çıkmadan önce güvenlik ve yapılandırma adımları gözden geçirilmelidir.

---

## Özellikler

- **Oturum yönetimi / kimlik doğrulama** (login ekranı üzerinden)
- **Profil sayfası** (kullanıcı bilgileri ve profil akışı için temel yapı)
- **Dosya yükleme altyapısı** (`uploads/` klasörü)
- **API yapısı** için ayrı klasör (`api/`) ve test sayfası (`test_api.php`)
- **Modüler include yaklaşımı** (`includes/`)
- **Konfigürasyon ayrımı** (`config/`)
- **Veritabanı dosyaları** için ayrı klasör (`database/`)

---

## Teknoloji Yığını

- **Backend:** PHP
- **Database:** MySQL
- **Frontend:** HTML/CSS + JavaScript  
> Repo dil dağılımı: ağırlıklı PHP, ardından JavaScript ve CSS. (GitHub “Languages” bölümünden görülebilir.)

---

## Klasör Yapısı (Özet)

- `api/` → API uçları / backend endpoint yapısı  
- `assets/` → CSS/JS görselleri vb. statik dosyalar  
- `config/` → veritabanı ve uygulama ayarları  
- `database/` → tablo şeması / örnek SQL dosyaları  
- `includes/` → tekrar kullanılan bileşenler (header, helper, db bağlantısı vb.)  
- `uploads/` → yüklenen dosyalar (medya/profil görseli vb.)

Kök dizin:
- `index.php` → giriş/ana sayfa akışı
- `login.php` → giriş ekranı / auth işlemleri
- `profile.php` → profil ekranı
- `test_api.php` → API test/deneme sayfası
- `download.php` → indirme/çıktı (uygulamaya özel kullanım)

---

## Kurulum

### 1) Gereksinimler
- PHP (öneri: 8.x)
- MySQL (öneri: 8.x)
- Apache/Nginx veya XAMPP/Laragon gibi yerel sunucu paketi

### 2) Projeyi klonla
```bash
git clone https://github.com/dusova/social-media-platform.git
cd social-media-platform
````

### 3) Veritabanını oluştur ve içeri aktar

1. MySQL içinde yeni bir veritabanı oluştur (ör. `social_media_platform`)
2. `database/` klasöründeki `.sql` dosyasını içeri aktar

> Eğer repo içinde hazır `.sql` yoksa: tabloları kendine göre oluşturup `database/` altına eklemen önerilir.

### 4) Veritabanı ayarlarını yap

`config/` altında bulunan DB ayar dosyasında:

* host
* db name
* username
* password

değerlerini kendi ortamına göre düzenle.

### 5) Çalıştır

Proje klasörünü web sunucunun kök dizinine bağla (ör. `htdocs`).
Tarayıcıdan aç:

* `http://localhost/social-media-platform/`

---

## Güvenlik Notları (Kısa ama önemli)

Üretim ortamına almayı düşünürsen:

* SQL işlemlerinde **prepared statements** (PDO/MySQLi) kullan
* Parola için **password_hash / password_verify**
* Oturum (session) güvenliği: `session_regenerate_id()`, secure cookie ayarları
* Dosya yükleme: uzantı/mime doğrulama + boyut limiti + rastgele isimlendirme

---

## Yol Haritası (Roadmap)

* [ ] Kayıt (register) ekranını ayrı bir sayfa olarak netleştirme
* [ ] Post/akış modeli: gönderi oluşturma, listeleme, silme
* [ ] Like/yorum altyapısı (DB + UI)
* [ ] API endpoint dokümantasyonu (örn. `/api/posts`, `/api/users`)
* [ ] Basit rol yönetimi (admin/user)

---

## Katkı

PR’lar açık. Büyük değişikliklerde önce Issue açman daha iyi olur.

1. Fork’la
2. Branch aç: `feature/xxx`
3. Commit at
4. PR gönder

---

## Lisans

* Bu proje [MIT Lisansı](LICENSE) altında korunmaktadır. 

---

## Geliştirici

**Mustafa Arda Düşova**
GitHub: [https://github.com/dusova](https://github.com/dusova)
