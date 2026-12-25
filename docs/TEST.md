# Test Planı ve Sonuçları

Testi yaptıkça Sonuç sütununa Geçti / Kaldı, tarih ve gerekirse not yazın.

| No | Test | Beklenen | Sonuç |
|---|---|---|---|
| T1 | Geçerli bilgilerle sürücü kaydı | 201, giriş sayfasına yönlendirme | |
| T2 | Aynı e-posta ile ikinci kayıt | 422, alan uyarısı | |
| T3 | Geçersiz plaka | 422 | |
| T4 | 7 karakterli şifre | 422 | |
| T5 | Yanlış şifreyle giriş | 422, "Şifre hatalı" | |
| T6 | Misafir girişi | Sürücü paneli açılır | |
| T7 | Üye plakasıyla misafir girişi | 422 | |
| T8 | Boş slot seçimi | Slot dolar, aktif park görünür | |
| T9 | Aktif park varken ikinci slot | 409 | |
| T10 | İki tarayıcıdan aynı slotu seçme | Yalnız biri başarılı | |
| T11 | Onay kodu isteme | E-posta gelir | |
| T12 | Yanlış onay kodu | 422 | |
| T13 | Doğru onay kodu | Ödeme tamamlanır, slot boşalır | |
| T14 | Dolu slotu silme | 409 | |
| T15 | Sürücüyle GET manager_dashboard.php | 403 | |
| T16 | Girişsiz GET driver.php | 401 | |
| T17 | CSRF başlıksız POST logout.php | 419 | |
| T18 | POST session.php | 405 | |
| T19 | Otoparka 500 m içinde takip | Bildirim | |
| T20 | Telefonda ana sayfa | Yatay taşma yok | |
