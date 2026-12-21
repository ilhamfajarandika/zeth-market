# BUSINESS_FLOW — Alur Bisnis

> Label: **[FINAL] / [REKOMENDASI] / [ASUMSI] / [TBD]** (lihat [`PROJECT_SPEC.md`](PROJECT_SPEC.md)).
> Nama status mengikuti kode: `app/Enums/OrderStatus.php` dan `app/Enums/AccountStatus.php`.
> Label di judul bagian berlaku untuk alur utama bagian itu. Poin di dalamnya yang punya label sendiri ([REKOMENDASI]/[TBD]) mengikuti label tersebut.

## 1. Status yang Dipakai

### Status order (`orders.status`)

| Nilai        | Label UI            | Arti                                       | Final? |
| ------------ | ------------------- | ------------------------------------------ | ------ |
| `pending`    | Menunggu Pembayaran | Order dibuat, invoice payment aktif        | Tidak  |
| `paid`       | Dibayar             | Payment gateway mengonfirmasi lunas        | Tidak  |
| `processing` | Diproses            | Sudah dikirim ke Melo, menunggu hasil      | Tidak  |
| `success`    | Sukses              | Top up terkirim / akun diserahkan          | Ya     |
| `failed`     | Gagal               | Pembayaran gagal atau supplier gagal       | Ya     |
| `expired`    | Kedaluwarsa         | Tidak dibayar sampai batas waktu           | Ya     |
| `refunded`   | Refund              | Dana dikembalikan ([TBD] apakah dipakai)   | Ya     |

Status final tidak boleh diubah oleh callback (`OrderStatus::isFinal()`). [FINAL]

### Status akun (`game_accounts.status`)

Akun game tidak punya alur order. Status hanya diubah manual oleh admin (sejak 2026-11-22).

| Nilai       | Arti                                        |
| ----------- | ------------------------------------------- |
| `available` | Ditampilkan di halaman game                 |
| `sold`      | Sudah terjual di luar sistem (`sold_at` terisi) |
| `disabled`  | Disembunyikan / dinonaktifkan admin         |

```mermaid
stateDiagram-v2
    [*] --> available: admin tambah akun
    available --> sold: admin tandai terjual
    available --> disabled: admin
    disabled --> available: admin
    sold --> available: admin (koreksi)
```

## 2. Alur Pembelian Top Up [FINAL]

1. Pembeli membuka halaman game, memilih produk top up.
2. Mengisi User ID (+ Zone ID jika `games.requires_zone_id = true`). Sistem memvalidasi **format** (regex per game). Pembeli boleh cek nickname (P11 di `PROJECT_SPEC.md`, disetujui PO 2026-11-27; opsional dan tidak menahan checkout [REKOMENDASI], dibuat 2026-11-28 sebagai dialog sebelum bayar).
3. Login opsional. Guest mengisi email dan/atau WhatsApp ([TBD] mana yang wajib).
4. Memilih metode pembayaran, lalu sistem membuat order `pending` dengan snapshot harga.
5. Sistem meminta invoice ke payment gateway dan mengarahkan pembeli ke halaman invoice.
6. Lanjut ke §4 (pembayaran).

## 3. Alur Pembelian Akun Game [DIGANTI 2026-11-17]

> **Tidak berlaku lagi** (keputusan PO 2026-11-17 dan 2026-11-22, `PROJECT_SPEC.md` §13): akun game hanya display dan dijual manual di luar sistem. Tidak ada order, `reserve()`, `markSold()`, atau callback untuk akun game; tabelnya `game_accounts` terpisah dari `products`. Alur di bawah dipertahankan sebagai riwayat.

1. Pembeli memilih produk akun. Produk dengan stok 0 tidak bisa dipilih.
2. Sistem membuat order `pending`, lalu memanggil `AccountStockService::reserve()` untuk menahan satu akun (`reserved_until` = sekarang + 15 menit [REKOMENDASI]).
3. Jika stok habis saat itu (`OutOfStockException`), order dibatalkan dan pembeli diberi pesan "stok habis". [REKOMENDASI]
4. Invoice dibuat seperti top up.
5. Pembayaran sukses → `markSold()` → order `success`. Detail akun tampil di invoice ([TBD] aturan akses invoice, lihat `SECURITY_RULES.md`).

```mermaid
sequenceDiagram
    actor P as Pembeli
    participant W as Website
    participant S as AccountStockService
    participant PG as Payment Gateway
    P->>W: Pilih produk akun + checkout
    W->>S: reserve(product, order)
    alt stok ada
        S-->>W: akun reserved 15 menit
        W->>PG: buat invoice
        PG-->>W: payment_url / kode bayar
        W-->>P: halaman invoice
    else stok habis
        S-->>W: OutOfStockException
        W-->>P: "Stok habis"
    end
```

## 4. Alur Pembayaran [FINAL]

```mermaid
sequenceDiagram
    actor P as Pembeli
    participant W as Website
    participant PG as Payment Gateway
    W->>PG: create transaction (invoice, total, metode, expired_time)
    PG-->>W: reference, payment_url / kode VA / QR
    W->>W: simpan payment_reference, payment_url, payment_code, expired_at
    W-->>P: tampilkan instruksi bayar
    P->>PG: bayar
    PG->>W: callback status (lihat §5)
```

- Biaya admin payment **ditanggung pembeli** (keputusan PO 2026-11-21): `orders.fee` = `totalFee` Duitku untuk metode dan nominal itu, `orders.total` = harga + fee.
- Metode yang ditampilkan: **semua metode aktif dari Duitku** untuk nominal itu, dikelompokkan QRIS / E-Wallet / Virtual Account / Lainnya (keputusan PO 2026-11-21).
- Kontak guest: **WhatsApp wajib**, email opsional (keputusan PO 2026-11-21).

## 5. Alur Callback Payment Gateway [FINAL]

1. Endpoint `POST /webhook/duitku` (`DuitkuCallbackController`) menerima callback (form-urlencoded). Jika provider diganti, route dan controller mengikuti provider baru.
2. Verifikasi signature. Jika tidak valid → respons 403 dan dicatat di `api_logs`.
3. Controller mencatat callback, men-dispatch job `HandlePaymentCallback`, lalu langsung membalas sukses. Controller tidak mengubah status order.
4. Job mencari order berdasarkan `merchantOrderId` = `orders.invoice` dengan `lockForUpdate()`. Jika order sudah berstatus final → abaikan (idempotent).
5. Job memproses status. Pemrosesan lewat queue = [REKOMENDASI] (`API_INTEGRATION.md` §4); syarat idempotent = [FINAL].

| Status gateway (Duitku)       | Status order | Tindakan lanjut               |
| ----------------------------- | ------------ | ----------------------------- |
| callback `resultCode` = `00`  | `paid`       | Isi `paid_at`, lalu lihat (1) |
| callback `resultCode` = `02`  | `failed`     | —                             |
| kedaluwarsa (tanpa callback) (2) | `expired` | —                             |

1. Top up → kirim ke Melo (§6).
2. Duitku tidak mengirim callback kedaluwarsa. Ditandai dari `orders.expired_at` (scheduler) dan/atau `DuitkuService::transactionStatus()`.

## 6. Alur Pengiriman ke Melo [FINAL]

1. Job mengirim `MeloService::topup($order)` dengan `buyer_trx_id` = invoice.
2. Status order menjadi `processing`, lalu simpan `supplier_reference` / `supplier_status` / `supplier_message`.
3. Respons 201 berarti diterima, bukan selesai: `data.status` biasanya `pending`/`processing`, tetapi bisa sudah final (`success`/`failed`).
4. Jika belum final, tunggu webhook (§7). Jika webhook tidak datang, command `supplier:reconcile-orders` (tiap 10 menit) mengecek order `processing` yang tidak berubah selama 10 menit atau lebih lewat `SupplierGateway::check()` (Melo: `status()` dengan invoice) dan menerapkan hasilnya lewat `HandleSupplierCallback`. Order yang `supplier_status`-nya `refunded` dilewati. Angka 10 menit [REKOMENDASI].
5. Timeout atau error jaringan → retry di queue dengan `buyer_trx_id` yang sama (Melo mengembalikan transaksi yang ada, tanpa debit ganda). Setelah respons 500, cek `status()` dulu sebelum mengulang.

## 7. Alur Callback Supplier [FINAL]

1. `POST /webhook/melo` (`MeloCallbackController`), lalu verifikasi `X-H2H-Signature`. Jika tidak valid → 401 dan dicatat di `api_logs`.
2. Controller menyimpan callback, men-dispatch job `HandleSupplierCallback`, lalu membalas 2xx dengan cepat (Melo menunggu maksimal 10 detik dan mengulang hingga 3 kali).
3. Job mencari order berdasarkan `buyer_trx_id` dengan lock. Jika sudah final → abaikan. Callback yang sama bisa datang berkali-kali.
4. Event `transaction.action_change` (tindakan pelanggan/2FA) → hanya disimpan, tidak menyelesaikan order dan tidak mengubah saldo.
5. Tanpa `event`: `success` → §8. `failed` → §9. `pending`/`processing` → tidak ada perubahan.

```mermaid
sequenceDiagram
    participant Q as Queue Job
    participant D as Melo
    participant W as Webhook Controller
    Q->>D: transaction (buyer_trx_id = invoice)
    D-->>Q: 201, status pending / processing / success / failed
    Q->>Q: order = processing (atau final)
    D->>W: webhook (X-H2H-Signature)
    W->>W: verifikasi signature + simpan log
    W->>Q: dispatch HandleSupplierCallback
    Q->>Q: lock order, cek isFinal()
    Q->>Q: order = success (+ SN) / failed
```

## 8. Alur Transaksi Berhasil [FINAL]

- **Top up:** status `success`, `serial_number` diisi SN dari supplier, `completed_at` diisi.
- Notifikasi ke pembeli: [TBD] (email/WA).

## 9. Alur Transaksi Gagal

- **Pembayaran gagal:** order `failed`. [FINAL]
- **Supplier gagal setelah dibayar:** order `failed`, pembeli sudah membayar. Saldo Melo yang ditahan dikembalikan otomatis ke toko; yang perlu diputuskan adalah pengembalian ke pembeli. Penanganannya [TBD]:
  - kirim ulang ke supplier (retry manual oleh admin)? **Sudah ada untuk order yang masih `paid`** (supplier menolak atau retry habis): aksi "Kirim ulang ke supplier" di panel admin, dengan SKU pengganti opsional untuk barang yang sama (persetujuan PO belum tercatat). Untuk order yang sudah `failed` (status final) tetap [TBD]: perlu `buyer_trx_id` baru.
  - refund manual oleh admin di luar sistem?
  - refund lewat payment gateway?
- Admin perlu melihat daftar order gagal yang sudah dibayar (`paid_at` terisi). [REKOMENDASI]

## 10. Alur Expired Payment [FINAL]

```mermaid
flowchart LR
    A[Order pending] -->|callback EXPIRED| B[status expired]
```

- Order `pending` yang lewat `expired_at` tanpa callback juga wajib ditandai `expired` [FINAL, `PROJECT_SPEC.md` §12 no. 3]. Mekanismenya (mis. scheduler) [REKOMENDASI]. Belum ada di kode.
- Scheduler `accounts:release-expired` dan `AccountStockService` dihapus 2026-11-22 (akun tidak lagi direservasi).

## 11. Alur Refund [TBD]

Belum disepakati apakah refund masuk scope. Status `refunded` sudah ada di enum, tetapi belum ada alurnya. Keputusan yang dibutuhkan:

1. Apakah refund dilakukan di sistem atau manual di luar sistem?
2. Siapa yang memicu (admin saja)?
3. Refund ke metode bayar asal atau transfer manual?
