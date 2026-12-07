# To-Do Frontend

> Aturan: **1 fitur = 1 branch** dari `origin/main` terbaru.

## 1. Bereskan Dulu
- [x] Merge PR `landing-page`, `ui-components`, `brand-logo`, dan `admin-panel` ke `main`.
- [x] Jalankan `composer install && php artisan migrate` di lokal (PR #8 menambah `chillerlan/php-qrcode`, `laravel-debugbar`, & 2 migration baru).
- [x] Pulihkan seeder 17 game + ikon WebP + `BannerSeeder` (tertimpa saat merge PR #8 di `DatabaseSeeder.php`).

## 2. Kerjakan Sekarang (Tanpa Tunggu Backend)
- [x] **`fe/ui-components`** — Buat komponen `ui/*` & migrasikan `AppLayout.vue`, `Game.vue`, `Invoice.vue` ke tema Cyberpunk Dark Gaming (hilangkan warna ungu lama).
- [x] **`fe/brand-logo`** — Satukan logo navbar/footer ke satu komponen `BrandLogo.vue`.
- [x] **`fe/filament-branding`** — Sesuaikan warna (`Color::Violet` → brand), logo, dan font di panel admin Filament.
- [x] **`fe/error-states`** — Buat tampilan halaman error (404) & empty state yang seragam.

## 3. Lanjut Setelah Kontrak Backend Siap
- [ ] **`fe/checkout-form`** — Sambungkan form checkout `Game.vue` (`useForm` ke `checkout.store` + channel Duitku).
- [x] **`fe/auth-pages`** — Buat halaman login & register pelanggan.
- [x] **`fe/order-history`** — Buat halaman riwayat transaksi pelanggan.
- [ ] **`fe/invoice-payment`** — Tampilkan QRIS (pakai `chillerlan/php-qrcode` dari Backend), kode VA/e-wallet, & countdown `expiresAt` di `Invoice.vue`.
- [ ] **`fe/invoice-polling`** — Tambah polling status otomatis di `Invoice.vue` (callback Duitku & Melo sudah punya job di Backend).
- [ ] **`fe/account-delivery`** — Tampilkan detail akun (salin per field) & status gagal/expired.

## 4. Checklist Testing (`filament-branding` → `order-history`)

> Prasyarat: nyalakan **MySQL (Laragon Start All)**, jalankan `npm run build` dan `php artisan serve --host=127.0.0.1 --port=8000`.

- [ ] **Automated Test:** jalankan `php artisan test --compact tests/Feature/CustomerAuthTest.php tests/Feature/OrderHistoryTest.php` (semua harus lulus).
- [ ] **`filament-branding`:** buka `/admin/login`, login (`admin@example.com` / `password`) → cek logo Zeth Market, warna merah brand, tema gelap Zinc, dan font rapi.
- [ ] **`error-states`:** buka `/halaman-tidak-ada` → tampil halaman **404** Cyberpunk; di `/` cari kata acak di katalog → tampil `EmptyState` + tombol **Reset filter**.
- [ ] **`auth-pages`:** buka `/register` → daftar akun baru → cek navbar berubah jadi **Riwayat** & **Keluar**; klik **Keluar**, lalu uji `/login` (password salah → muncul error; password benar → masuk).
- [ ] **`order-history`:** saat logout buka `/orders` → redirect ke `/login`; setelah login buka `/orders` → cek tampilan kosong/daftar transaksi, filter status, pencarian, dan klik **Lihat invoice**.

## 5. Pembaruan Storefront (Frontend — 2026-12-07)

- [x] Hapus tampilan tanggal dipublish (`Diposting ...`) di halaman detail akun (`resources/js/pages/Account.vue`).
- [x] Tambah **Most Searched** (`Top Up Free Fire`, `Top Up Mobile Legends`, `Stok Akun MLBB`) saat kolom pencarian fokus & kosong di `resources/js/components/StoreSearch.vue`, serta strip pintasan **Paling Dicari (Top Game & Stok Akun)** di `resources/js/pages/Home.vue`.
- [x] Detailing kategori **Top Up Game** & **Stok Akun**:
  - [x] Tegaskan label & navigasi **Top Up Game** vs **Stok Akun** di `resources/js/pages/Home.vue`, `resources/js/layouts/LandingLayout.vue`, dan `resources/js/components/SiteFooter.vue`.
  - [x] Tampilkan jumlah item per tab kategori di `Home.vue` serta tab filter per game di section **Stok Akun Game** (prioritas Mobile Legends / MLBB).
  - [x] Tambah tab switcher **Top Up Game** vs **Stok Akun** (merender prop `accounts`) dan filter grup item top up di `resources/js/pages/Game.vue`.
- [ ] **Koordinasi Backend (belum diubah di sesi Frontend):**
  - [ ] Hapus `sold_at` di panel admin (`GameAccountForm`, `GameAccountsTable`) dan hapus prop `postedAt` di `StorefrontController` + `StorefrontTest`.
  - [ ] Tambah field `url` di `StorefrontController::accountCard()` (atau daftarkan `account.show` di `config/ziggy.php`) agar kartu stok akun di `Game.vue` bisa membuka halaman detail akun.
  - [ ] (Opsional) Sediakan prop/endpoint Most Searched dinamis dari DB dan naikkan batas `availableAccounts` (> 8) di beranda jika stok akun semakin banyak.

---

### Cara Mulai Branch Baru
```bash
git fetch origin
git switch -c fe/<nama-fitur> origin/main
```
