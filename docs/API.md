# API Dokümantasyonu

Taban yol: `/otopark/php/api/`. Yanıtlar JSON'dur (belge görüntüleme hariç). Oturum çerez tabanlıdır. Tüm POST isteklerinde `X-CSRF-Token` başlığı gerekir; belirteç `GET session.php` ile alınır.

Hata biçimi: `{"error": "mesaj", "errors": {"alan": "mesaj"}}`

| Metot ve uç | Rol | Girdi | Yanıt |
|---|---|---|---|
| GET session.php | herkes | - | user, csrf |
| POST register.php | ziyaretçi | form-data: name, email, password, password_confirm, phone, role; sürücü: plate; işletmeci: belge, parking_name, city, district, latitude, longitude | 201 ok, message |
| POST login.php | ziyaretçi | email, password | role, redirect, csrf |
| POST guest.php | ziyaretçi | first_name, last_name, phone, plate | ok |
| POST logout.php | herkes | - | ok |
| GET public_floors.php | herkes | - | floors |
| GET parkings.php | herkes | - | parkings |
| GET slots.php | sürücü | - | has_active, parkings |
| POST select_slot.php | sürücü | slot_id | ok, message |
| GET driver.php | sürücü | - | active, history, empty_total |
| GET proximity.php?lat=&lng= | sürücü | lat, lng | distance_m, near, empty_slots, message |
| GET checkout.php | sürücü | - | session, email |
| POST checkout.php | sürücü | action=send_code: card_name, card_number, expiry, cvv, email (misafir) | email, amount |
| POST checkout.php | sürücü | code | amount, minutes |
| GET manage_slots.php | işletmeci | - | floors, location |
| POST manage_slots.php | işletmeci | action: set_location, add_floor, add_slot, delete_slot, delete_floor | ok, message |
| POST manager_rate.php | işletmeci | floor_id, hourly_rate | ok, message |
| GET manager_dashboard.php | işletmeci | - | floors, active, today_revenue, all_revenue |
| GET admin.php | admin | - | pending, users, logs |
| POST admin.php | admin | action: approve, update, delete; user_id | ok, message |
| GET view_document.php?id= | admin | id | dosya |

## Durum kodları
200 başarılı, 201 oluşturuldu, 400 geçersiz işlem, 401 giriş gerekli, 403 yetkisiz, 404 bulunamadı, 405 yanlış metot, 409 çakışma, 419 CSRF hatası, 422 doğrulama hatası, 429 çok sık istek, 500 sunucu hatası, 502 e-posta gönderilemedi.
