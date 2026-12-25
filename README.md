# OTS - Otopark Takip Sistemi

Sürücülerin anlaşmalı otoparklardaki boş yerleri görüp ayırabildiği, işletmecilerin doluluk ve kazancı takip ettiği web uygulaması. İnternet Programlama dersi projesidir.

## Özellikler
- Sürücü üyeliği, misafir girişi, işletmeci başvurusu ve admin onayı
- Otopark, kat ve slot bazında yer seçimi; arama ve şehir filtresi
- Haritada anlaşmalı otoparklar (Leaflet, OpenStreetMap)
- Konuma göre yakınlık bildirimi
- E-posta onay kodlu **ödeme simülasyonu** (gerçek tahsilat yapılmaz)
- İşletmeci paneli: doluluk, tarife, kazanç

## Teknolojiler
HTML, Tailwind CSS 3, JavaScript, PHP 8 (PDO), MySQL/MariaDB, Leaflet, Nominatim, Gmail SMTP.

## Kurulum (XAMPP)
1. Projeyi `xampp/htdocs/otopark` klasörüne kopyalayın.
2. Apache ve MySQL'i başlatın.
3. phpMyAdmin'de `sql/schema.sql` dosyasını içe aktarın. 
4. `php/includes/bootstrap.php` içindeki veritabanı portunu kontrol edin .
5. `php/includes/mail_config.example.php` dosyasını `mail_config.php` adıyla kopyalayıp doldurun. `php.ini` içinde `openssl` açık olmalı.
6. Admin oluşturun: `php create_admin.php`
7. Açın: `http://localhost/otopark/html/index.html`
8. `php/includes/mail_config.php` yolundaki php ye mesaj gönderilecek mail ve uygulma şifresini girin.

## Klasör yapısı
`html/` sayfalar, `js/` istemci kodu, `css/` derlenmiş stil, `php/api/` uç noktalar, `php/includes/` ortak kod, `sql/` şema, `storage/` yüklenen belgeler, `docs/` dokümanlar.

## Dokümanlar
[Gereksinim analizi](docs/GAD.md) · [API](docs/API.md) · [Test planı](docs/TEST.md)
