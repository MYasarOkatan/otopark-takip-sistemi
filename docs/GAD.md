# Gereksinim Analizi Dokümanı

## 1. Amaç
Sürücülerin boş park yeri arama süresini azaltmak; otopark işletmecilerinin doluluk, tarife ve gelirini tek panelden yönetmesini sağlamak.

## 2. Hedef kullanıcılar
Şehir içinde park yeri arayan sürücüler, özel otopark işletmecileri ve sistem yöneticisi.

## 3. Roller
| Rol | Yetkiler |
|---|---|
| Ziyaretçi | Otoparkları ve boş yer sayılarını görür, kayıt olur |
| Misafir sürücü | Ad, soyad, telefon, plaka ile girer; yer seçer, öder |
| Üye sürücü | Misafir yetkileri ve e-posta/şifre ile giriş |
| İşletmeci | Konum, kat, slot, tarife yönetimi; doluluk ve kazanç |
| Admin | İşletmeci onayı, kullanıcı güncelleme/silme, loglar |

## 4. İşlevsel gereksinimler
| No | Gereksinim | Uygulama |
|---|---|---|
| FR-01 | Kayıt, giriş, çıkış, misafir girişi | register, login, logout, guest |
| FR-02 | İşletmeci başvurusu belge ile alınır ve admin onaylar | register, admin |
| FR-03 | Boş slot seçimi; aynı slot iki kişiye verilmez | slots, select_slot |
| FR-04 | Kat ve slot yönetimi | manage_slots, manager_rate |
| FR-05 | Süreye göre ücret ve onay kodlu ödeme | checkout |
| FR-06 | Haritada anlaşmalı otoparklar | parkings |
| FR-07 | Yakınlık bildirimi (varsayılan 500 m) | proximity |
| FR-08 | İşletmeci paneli | manager_dashboard |

## 5. İş kuralları
- Bir sürücünün aynı anda tek aktif parkı olabilir.
- Ücret = (dakika / 60) x saatlik tarife; en az 1 dakika.
- Onay kodu 6 hanelidir, 5 dakika geçerlidir, 5 deneme hakkı vardır.
- Dolu slot veya içinde dolu slot olan kat silinemez.
- Şifre en az 8 karakterdir, harf ve rakam içerir.

## 6. İşlevsel olmayan gereksinimler
Mobil uyumlu arayüz; şifrelerin hash'lenmesi; hazır sorgular; CSRF koruması; 30 dakika hareketsizlikte oturum kapanması.

## 7. Kısıtlar ve kapsam dışı
Gerçek ödeme, SMS doğrulama, mobil uygulama ve donanım sensörü kapsam dışıdır. Harita ve e-posta için internet gerekir; bildirim yalnızca sayfa açıkken çalışır.
