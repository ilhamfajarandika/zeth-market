# TEST_RESULTS — Dokumentasi Hasil Automated Testing

> **Tanggal pengujian:** 2026-11-27  
> **Branch:** `main`  
> **Perintah:** `php artisan test --compact`  
> **Database test:** MySQL (`topup_game_test`)

---

## 1. Ringkasan Hasil

| Metrik | Nilai |
| --- | --- |
| Total test | **136** |
| Lulus (`passed`) | **121** |
| Gagal (`failed`) | **15** |
| Total assertion | **493** |
| Durasi | **104,96 detik** |

---

## 2. Status per File Test (16 File)

| File Test | Status | Catatan |
| --- | :---: | --- |
| `tests/Feature/AccountStockServiceTest.php` | ✅ Lulus | Semua lulus |
| `tests/Feature/DuitkuServiceTest.php` | ✅ Lulus | Semua lulus |
| `tests/Feature/ExampleTest.php` | ✅ Lulus | Semua lulus |
| `tests/Feature/MeloCatalogServiceTest.php` | ✅ Lulus | Semua lulus |
| `tests/Feature/OrderHistoryTest.php` | ✅ Lulus | Semua lulus |
| `tests/Feature/SupplierCallbackTest.php` | ✅ Lulus | Semua lulus |
| `tests/Feature/WebhookSignatureTest.php` | ✅ Lulus | Semua lulus |
| `tests/Unit/ExampleTest.php` | ✅ Lulus | Semua lulus |
| `tests/Feature/AdminCatalogResourceTest.php` | ❌ 2 gagal | Path `/admin` hardcoded (1), validasi `credentials` (1) |
| `tests/Feature/AdminCustomerResourceTest.php` | ❌ 3 gagal | Path `/admin` hardcoded (3) |
| `tests/Feature/AdminPanelAccessTest.php` | ❌ 1 gagal | Path `/admin` hardcoded (1) |
| `tests/Feature/CustomerAuthTest.php` | ❌ 1 gagal | Prop `auth.user` hilang di `HandleInertiaRequests` |
| `tests/Feature/MeloBalanceDashboardTest.php` | ❌ 1 gagal | Path `/admin` hardcoded (1) |
| `tests/Feature/MeloServiceTest.php` | ❌ 1 gagal | Request topup tidak tercatat di fake HTTP |
| `tests/Feature/PaymentCallbackTest.php` | ❌ 1 gagal | Assertion status order akun |
| `tests/Feature/StorefrontTest.php` | ❌ 5 gagal | 3 test halaman `/game/{game}` HTTP 500, prop `order.credentials`, format QRIS SVG |

---

## 3. Rincian 15 Kegagalan & Akar Masalahnya

### A. Path `/admin` Hardcoded di Test Admin (6 kegagalan)
`phpunit.xml` mengatur `ADMIN_PATH=kelola-test`, sehingga route `/admin/*` sengaja mengembalikan `404`. Keenam test berikut masih menembak `/admin` bukan `config('app.admin_path')`:
1. `AdminCatalogResourceTest::test_non_admin_cannot_open_catalog_pages` (`AdminCatalogResourceTest.php:71`) — 404 vs 403
2. `AdminCustomerResourceTest::test_non_admin_cannot_access_customer_pages` (`AdminCustomerResourceTest.php:21`) — 404 vs 403
3. `AdminCustomerResourceTest::test_customer_detail_shows_payment_method_and_fee_per_order` (`AdminCustomerResourceTest.php:58`) — 404 vs 200
4. `AdminCustomerResourceTest::test_admin_record_cannot_be_viewed_and_customers_are_read_only` (`AdminCustomerResourceTest.php:70`) — 404 vs 200
5. `AdminPanelAccessTest::test_admin_can_access_admin_panel_resources` (`AdminPanelAccessTest.php:43`) — 404 vs 200
6. `MeloBalanceDashboardTest::test_dashboard_renders_for_admin` (`MeloBalanceDashboardTest.php:128`) — 404 vs 200

### B. Ketidaksinkronan `StorefrontTest` Pasca-Merge (5 kegagalan)
7. `StorefrontTest::test_game_page_shows_account_stock` (`StorefrontTest.php:98`) — menerima HTTP `500`
8. `StorefrontTest::test_game_page_props_never_expose_internal_product_columns` (`StorefrontTest.php:116`) — menerima HTTP `500`
9. `StorefrontTest::test_game_page_requests_zone_id_only_when_required` (`StorefrontTest.php:131`) — bukan respons Inertia valid
10. `StorefrontTest::test_invoice_hides_account_credentials_until_order_succeeds` (`StorefrontTest.php:144`) — prop `order.credentials` tidak ada
11. `StorefrontTest::test_invoice_shows_own_qris_image_only_while_pending` (`StorefrontTest.php:158`) — test mencari `data:image/svg+xml;base64,`, sedangkan respons mengirim raw `<svg>` di JSON Inertia

### C. Hilangnya Shared Prop `auth.user` (1 kegagalan)
12. `CustomerAuthTest::test_customer_can_login_and_logout` (`CustomerAuthTest.php:77`) — `Property [auth.user.name] does not exist` (`HandleInertiaRequests` saat ini hanya membagikan `errors`, `appName`, `logoUrl`, `links`).

### D. Kegagalan Domain Backend Lainnya (3 kegagalan)
13. `AdminCatalogResourceTest::test_admin_marking_account_sold_fills_sold_at_and_reverting_clears_it` (`AdminCatalogResourceTest.php:329`) — validasi `data.credentials` wajib diisi.
14. `MeloServiceTest::test_topup_sends_authenticated_request_with_invoice_as_buyer_trx_id_and_logs_it` (`MeloServiceTest.php:53`) — expected request tidak terekam.
15. `PaymentCallbackTest::test_account_order_is_ignored` (`PaymentCallbackTest.php:117`) — ketidaksesuaian status order akun.

---

## 4. Rekomendasi Perbaikan Prioritas

1. **Paling cepat (FE/BE):** Pulihkan shared prop `auth` (dan `links.orders/login/register/logout`) di `HandleInertiaRequests.php` agar login/navbar & `CustomerAuthTest` kembali lulus.
2. **Backend (6 test sekaligus):** Ganti hardcoded `/admin` di 4 file test admin menjadi `'/' . config('app.admin_path')`.
3. **Backend (`StorefrontController` + `StorefrontTest`):** Perbaiki penyebab HTTP 500 pada `GET /game/{game}`, lalu selaraskan assertion `StorefrontTest` dengan struktur QRIS & akun terbaru.
4. **Backend (3 test domain):** Perbaiki `AdminCatalogResourceTest:329`, `MeloServiceTest:53`, dan `PaymentCallbackTest:117`.
