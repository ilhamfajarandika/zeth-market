# PROJECT_SPEC — Spesifikasi Produk (Single Source of Truth)

> Dokumen ini adalah acuan utama kebutuhan produk (apa yang **harus** dibuat). Fakta implementasi (apa yang **sudah ada**) mengacu ke kode. Jika ada konflik, hentikan bagian yang terdampak dan laporkan ke PO (lihat [`AGENTS.md`](AGENTS.md) §3).
>
> Label:
> - **[FINAL]** = sudah disepakati
> - **[REKOMENDASI]** = usulan teknis, boleh diubah
> - **[ASUMSI]** = perlu dikonfirmasi
> - **[TBD]** = belum diputuskan

## 1. Deskripsi Proyek

Website untuk membeli **top up game** (diamond, UC, VP, dll.) dan **akun game** milik toko. Top up diproses otomatis lewat supplier Melo. Akun game dijual manual di luar sistem, daftarnya tampil di halaman game dan dikelola admin. Pembayaran dilakukan lewat satu payment gateway.

## 2. Tujuan & Ruang Lingkup

- Pembeli bisa memilih game dan produk, membayar, lalu menerima top up atau akun secara otomatis. [FINAL]
- Admin bisa mengelola katalog, harga, stok akun, pesanan, pelanggan, dan transaksi dari satu panel. [FINAL]
- Selesai dan siap deploy dalam **1 bulan** (rincian di `IMPLEMENTATION_PLAN.md`). [FINAL]

## 3. Pengguna

| Pengguna  | Hak utama                                     | Status  |
| --------- | --------------------------------------------- | ------- |
| Guest     | Melihat katalog & stok, **boleh membeli** (1) | [FINAL] |
| Pelanggan | Registrasi, login, membeli, riwayat transaksi | [FINAL] |
| Admin     | Mengelola seluruh data lewat panel admin (1)  | [FINAL] |

Catatan:
1. Login opsional (keputusan PO 2026-11-12). Guest membeli dengan mengisi email/WhatsApp. Path panel admin diambil dari `ADMIN_PATH` (lihat `SECURITY_RULES.md` §2).
- Guest dapat melihat game, produk, harga, stok akun, dan informasi website.
- Admin mengelola game, produk, harga, stok akun, pesanan, pelanggan, dan transaksi.

## 4. Jenis Produk

Semua produk di `products` adalah top up. Akun game **bukan** produk (keputusan 2026-11-22).

| Jenis       | Tabel          | Sumber pemenuhan                        | Status  |
| ----------- | -------------- | --------------------------------------- | ------- |
| Top up game | `products`     | Dikirim otomatis ke Melo (SKU)          | [FINAL] |
| Akun game   | `game_accounts`| Daftar di halaman game (display), tanpa kredensial di sistem. Dijual manual di luar sistem; admin mengubah status (mis. terjual). Tanpa checkout/order/pembayaran (keputusan 2026-11-17, tabel terpisah 2026-11-22) | [FINAL] |

## 5. Fitur Pelanggan / Guest

| #   | Fitur                                      | Status        |
| --- | ------------------------------------------ | ------------- |
| P1  | Beranda: daftar game per kategori          | [FINAL]       |
| P2  | Halaman game: produk top up, harga, daftar akun tersedia (1) | [FINAL]       |
| P3  | Form order: User ID (+ Zone ID) (2)        | [FINAL]       |
| P4  | Pilih metode bayar & checkout              | [FINAL]       |
| P5  | Halaman invoice (3)                        | [FINAL]       |
| P6  | Cek status order via nomor invoice         | [REKOMENDASI] |
| P7  | Registrasi & login pelanggan (opsional) (6) | [FINAL], login Google disetujui PO 2026-12-09 |
| P8  | Riwayat transaksi pelanggan login          | [FINAL]       |
| P9  | Notifikasi hasil order (email / WA)        | [TBD]         |
| P10 | Checkbox "ID sudah benar"                  | [REKOMENDASI] |
| P11 | Cek nickname pelanggan di halaman game (4) | [FINAL] disetujui PO 2026-11-27, belum dibuat |
| P12 | Flash sale top up & akun game (5)        | [FINAL] disetujui PO 2026-12-04 |

Catatan:
1. Akun game hanya ditampilkan (status `available`) dan tidak bisa dibeli di storefront.
2. Zone/Server ID hanya jika game membutuhkan. Validasi **format** wajib; cek nickname hanya tambahan opsional (P11).
3. Menampilkan status order, instruksi bayar, dan hasil (SN top up / detail akun).
4. P11 disetujui PO 2026-11-27: hasil 200 di-cache 1 hari, hasil 404 tidak di-cache, tanpa batas biaya. Pemetaan game ke `game_code` Melo, batas per IP, dan posisi tombol belum diputuskan (CURRENT_STATUS §5 no. 15–17).
5. P12: saklar on/off per item (`is_flash_sale`, produk dan akun). Item yang dinyalakan tampil di deretan Flash Sale beranda dengan badge "Flash Sale". **Tidak ada harga terpisah**: harga tetap `price` dengan `strike_price` sebagai harga coret. Tanpa jadwal dan tanpa kuota.
6. P7 (keputusan PO 2026-12-09): login juga lewat Google (Socialite). Registrasi form: nama, email, WhatsApp, dan password **wajib semua**. Nomor WhatsApp wajib juga untuk daftar lewat Google (diisi dulu sebelum akun dibuat), unik per akun, disimpan dalam format `08…`. **Cara masuk mengikuti cara daftar:** akun yang daftar lewat form hanya masuk pakai email + password, akun yang daftar lewat Google hanya masuk lewat Google. Email yang sudah terdaftar lewat form tidak disambungkan ke Google. Admin tidak boleh login lewat Google. Akun lama tanpa WA tidak dipaksa mengisi.
- P9: kanal notifikasi dan apakah masuk scope belum diputuskan.

## 6. Fitur Admin

| #   | Fitur                                | Status               |
| --- | ------------------------------------ | -------------------- |
| A1  | Login admin (hanya `role = admin`)   | [FINAL]              |
| A2  | Kelola kategori & game (1)           | [FINAL]              |
| A3  | Kelola produk & harga (2)            | [FINAL]              |
| A4  | Kelola akun game (3)                 | [FINAL]              |
| A5  | Import stok akun massal (CSV)        | [REKOMENDASI]        |
| A6  | Kelola pesanan (5)                   | [FINAL] · aksi [TBD] |
| A7  | Kelola pelanggan                     | [FINAL] · aksi [TBD] |
| A8  | Dashboard ringkas (4)                | [FINAL] · sudah ada  |
| A9  | Sinkron harga modal dari Melo        | [REKOMENDASI]        |
| A10 | Pengaturan markup harga              | [TBD]                |

Catatan:
1. Termasuk label dan regex untuk User ID & Zone ID.
2. Harga modal, harga jual, harga coret, aktif/nonaktif.
3. Tambah, ubah harga, nonaktifkan, tandai terjual. Tanpa kolom kredensial (2026-11-22).
4. Omzet hari ini, order perlu diproses, stok akun.
5. Lihat detail, status, dan log payment/supplier. Status hanya diubah lewat aksi khusus yang disetujui, bukan edit bebas (lihat `SECURITY_RULES.md` §9).
- A7: cakupan aksi belum diputuskan (mis. lihat saja atau bisa blokir).

## 7. Kebutuhan Fungsional Inti

1. Harga & total dihitung di server. Order menyimpan snapshot nama produk dan harga. [FINAL]
2. Satu akun game tidak boleh terjual ke dua order. Akun ditahan (reserved) saat checkout dan dilepas jika tidak dibayar. [FINAL] (bagian akun tidak berlaku sejak 2026-11-17: akun dijual manual, lihat §13)
3. Lama penahanan akun & masa berlaku invoice: **15 menit**. [REKOMENDASI]
4. Pembayaran sukses → top up dikirim otomatis ke Melo / akun langsung ditandai terjual. [FINAL] (bagian akun tidak berlaku sejak 2026-11-17: akun dijual manual, lihat §13)
5. Semua callback payment & supplier diverifikasi signature dan diproses sekali saja (idempotent). [FINAL]
6. Order yang gagal di supplier setelah dibayar → penanganan [TBD]: kirim ulang manual oleh admin, refund manual di luar sistem, atau refund lewat payment gateway (lihat `BUSINESS_FLOW.md` §9). Saldo/deposit pelanggan bukan opsi karena di luar scope (§10).

## 8. Kebutuhan Nonfungsional

| Aspek             | Target                                     | Status        |
| ----------------- | ------------------------------------------ | ------------- |
| Responsif         | Nyaman di HP (mayoritas pembeli mobile)    | [FINAL]       |
| Keamanan          | Lihat `SECURITY_RULES.md`                  | [FINAL]       |
| Performa          | Katalog cepat, tanpa N+1 query             | [REKOMENDASI] |
| Keandalan         | Callback idempotent, retry supplier aman (2) | [FINAL]     |
| Zona waktu        | `Asia/Jakarta` (sudah di `config/app.php`) | [FINAL]       |
| Bahasa UI         | Indonesia                                  | [ASUMSI]      |
| Desain storefront | Bebas sesuai brand klien (1)               | [REKOMENDASI] |

Catatan:
1. Storefront memakai Tailwind dan desainnya bebas. Admin Filament hanya menyesuaikan warna, logo, dan font. Batasan ini perlu dicantumkan di kontrak.
2. Syaratnya [FINAL]. Mekanisme queue job = [REKOMENDASI] (`API_INTEGRATION.md` §4).

## 9. Batasan Proyek

- Waktu 1 bulan. Nilai kontrak tidak dicantumkan di dokumen (lihat kontrak). [FINAL]
- Hanya **satu** payment gateway. [FINAL]
- Bergantung pada akses API Melo & payment gateway yang harus didaftarkan klien/developer. Akses belum tersedia. [FINAL, risiko]
- Stack tidak boleh diganti tanpa persetujuan. [FINAL]

## 10. Di Luar Scope

| Item                                      | Status                   |
| ----------------------------------------- | ------------------------ |
| Cek nickname untuk pelanggan              | Disetujui PO 2026-11-27 (§5 P11) |
| Cek ID lain (mis. cek ID FF)              | [FINAL] permintaan klien |
| MLBB calc (1)                             | [FINAL] permintaan klien |
| Reseller (harga khusus, saldo/deposit)    | [FINAL] keputusan PO (2) |
| Lebih dari satu payment gateway           | [FINAL]                  |
| Aplikasi mobile / API publik pihak ketiga | [ASUMSI]                 |
| Microservices / SPA terpisah              | [FINAL]                  |
| Multi-bahasa / multi-currency             | [ASUMSI]                 |
| Refund otomatis                           | [TBD]                    |

Catatan:
1. Kalkulator win rate / magic wheel / zodiac.
2. Diputuskan 2026-11-12. Kolom terkait reseller di kode perlu ditinjau.

## 11. Teknologi

Bagian ini satu-satunya sumber resmi stack dan versinya. Dokumen lain cukup merujuk ke sini.

| Layer         | Teknologi                                         | Status              |
| ------------- | ------------------------------------------------- | ------------------- |
| Bahasa        | PHP 8.4                                           | [FINAL]             |
| Framework     | Laravel 13                                        | [FINAL]             |
| Admin panel   | Filament 5                                        | [FINAL]             |
| Frontend      | Vue 3 + Inertia.js (JavaScript)                   | [FINAL]             |
| Styling       | Tailwind CSS 4                                    | [FINAL]             |
| Build         | Vite 8                                            | [FINAL]             |
| Database      | MySQL 8                                           | [FINAL]             |
| Cache & queue | Redis (production), database driver (dev)         | [FINAL]             |
| Supplier      | Melo H2H API                                      | [FINAL]             |
| Payment       | **Duitku** (API langsung, tanpa SDK) (1)          | [FINAL]             |
| Login sosial  | Google OAuth via `laravel/socialite` ^5.33 (3)    | [FINAL]             |
| Testing       | PHPUnit + Postman CLI                             | [FINAL]             |
| Deploy        | VPS + Coolify **atau** Laravel Forge + Cloudflare | [TBD] Coolify/Forge |
| Notifikasi    | Email (mailer Laravel) (2)                        | [TBD]               |

Catatan:
1. Dipilih PO 2026-11-14, menggantikan Tripay. Library `duitkupg/duitku-php` tidak dipakai (lihat `API_INTEGRATION.md` §3).
2. WhatsApp gateway (Fonnte/Wablas) = teknologi baru, butuh persetujuan.
3. Disetujui PO 2026-12-09 untuk login pelanggan (§5 P7 catatan 6). Detail di `API_INTEGRATION.md` §7.

## 12. Kriteria Keberhasilan

1. Guest dan pelanggan bisa membeli top up sampai sukses terkirim (diuji di sandbox Melo & payment).
2. Pembelian akun menampilkan detail akun hanya setelah pembayaran sukses, tanpa akun ganda. (bagian akun tidak berlaku sejak 2026-11-17: akun dijual manual, lihat §13)
3. Order expired otomatis dan stok akun kembali. (bagian akun tidak berlaku sejak 2026-11-17: akun dijual manual, lihat §13)
4. Callback palsu (signature salah) ditolak; callback ganda tidak memproses order dua kali.
5. Admin bisa mengelola katalog, harga, stok, pesanan, dan pelanggan tanpa menyentuh database langsung.
6. Seluruh feature test lulus, aplikasi ter-deploy di VPS dengan HTTPS.
7. Selesai dalam 1 bulan.

## 13. Log Keputusan

| Tanggal    | Keputusan                                       | Sumber |
| ---------- | ----------------------------------------------- | ------ |
| 2026-11-11 | Tanpa MLBB calc / cek ID; ada display stok akun | Klien  |
| 2026-11-11 | Tetap Laravel 13; database MySQL                | PO     |
| 2026-11-12 | Timeline 21 hari                                | PO     |
| 2026-11-12 | Checkout login opsional (guest boleh membeli)   | PO     |
| 2026-11-12 | Reseller di luar scope                          | PO     |
| 2026-11-12 | Supplier diganti dari Digiflazz ke Melo H2H     | PO     |
| 2026-11-12 | Timeline diubah menjadi 1 bulan; nilai kontrak tidak dicantumkan di dokumen | PO |
| 2026-11-17 | Akun game hanya display, dijual manual di luar sistem; admin mengubah status akun (terjual dll.) di admin panel. Checkout, order, dan callback hanya untuk top up (K1) | PO |
| 2026-11-22 | Semua produk adalah top up (kolom `products.type` dan `orders.product_type` dihapus). Akun game dipisah ke tabel `game_accounts` yang berdiri sendiri, tanpa kredensial di sistem. Stok/reservasi akun (`AccountStockService`, `accounts:release-expired`) dihapus | PO |
| 2026-12-04 | Flash sale (P12): saklar on/off per item untuk top up dan akun game, memakai harga jual dan harga coret yang sudah ada (tanpa harga flash terpisah), tanpa jadwal, tanpa kuota | PO |
| 2026-12-09 | Login pelanggan dengan Google (`laravel/socialite`, kolom `users.google_id` + `avatar_url`); semua isian registrasi wajib termasuk WhatsApp (unik); akun form hanya login dengan password, akun Google hanya login dengan Google, tanpa penyambungan otomatis (§5 P7 catatan 6) | PO |
| 2026-12-06 | Kontak toko dikelola admin (tabel `contacts`, menu Pengaturan > Kontak) dan tampil di footer semua halaman storefront. WhatsApp aktif pertama menggantikan `ADMIN_WHATSAPP` untuk tombol WhatsApp; `.env` jadi cadangan | PO |
