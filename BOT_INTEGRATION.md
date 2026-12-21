# Integrasi Bot Discord — GUILD//OPS Bot API

Bot Discord membaca stok akun dan memproses pesanan langsung dari panel lewat REST API. Tidak perlu login ke UI.

## 1. Aktivasi token

1. Login sebagai admin, buka **Pengaturan → Bot Discord**.
2. Klik **Buat token bot**. Token (`gops_` + 48 karakter) ditampilkan **sekali** — salin ke secret bot (`BOT_API_TOKEN`).
3. Server hanya menyimpan hash SHA-256 token (`settings.bot_api_token_hash`).
4. **Buat ulang token** langsung menonaktifkan token lama. **Cabut token** menghapus akses sampai token baru dibuat.

Semua permintaan wajib membawa header:

```
Authorization: Bearer <token>
```

Base URL: `<APP_URL>/api/bot` · Rate limit: 60 permintaan/menit per IP (HTTP 429 bila lewat).

## 2. Endpoint

| Method | Path | Fungsi |
|---|---|---|
| GET | `/status` | Nama bisnis + jumlah stok (available/reserved/sold) |
| GET | `/accounts` | Daftar akun. Query: `status` (default `available`), `search`, `type`, `limit` (1–100, default 50) |
| GET | `/accounts/{code}` | Detail akun + kredensial (`email_password`, `discord_password`). Setiap akses dicatat di activity log |
| POST | `/customers` | Cari/buat pelanggan dari `discord_id`, `discord_username`, atau `phone` (auto-source Discord/WhatsApp) |
| POST | `/orders` | Buat pesanan, reservasi akun, opsional langsung `mark_paid` |
| GET | `/orders/{order_number}` | Detail pesanan, item, transaksi, pelanggan |
| PATCH | `/transactions/{reference}` | Ubah status transaksi: `paid` (verifikasi) atau `refunded` (+ `reason`) |

### Contoh

```bash
# Cek stok
curl -H "Authorization: Bearer $BOT_API_TOKEN" "$BASE/status"

# Daftar akun tersedia
curl -H "Authorization: Bearer $BOT_API_TOKEN" "$BASE/accounts?status=available&limit=20"

# Ambil kredensial setelah pembayaran terverifikasi
curl -H "Authorization: Bearer $BOT_API_TOKEN" "$BASE/accounts/ACC-XXXXXXXX"

# Buat pesanan + langsung tandai lunas (alur terpercaya, mis. setelah pembayaran terverifikasi)
curl -X POST "$BASE/orders" \
  -H "Authorization: Bearer $BOT_API_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "customer": {"discord_id": "123456789012345678", "discord_username": "buyer"},
    "accounts": ["ACC-XXXXXXXX"],
    "mark_paid": true,
    "payment_method": "qris",
    "provider_reference": "QRIS-123"
  }'

# Verifikasi transaksi processing
curl -X PATCH "$BASE/transactions/TXN-YYYYMMDD-XXXXX" \
  -H "Authorization: Bearer $BOT_API_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"status": "paid"}'

# Refund
curl -X PATCH "$BASE/transactions/TXN-YYYYMMDD-XXXXX" \
  -H "Authorization: Bearer $BOT_API_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"status": "refunded", "reason": "Pesanan dibatalkan"}'
```

## 3. Alur & status

- Status pesanan: `pending → processing → completed` atau `cancelled`.
- Status pembayaran pesanan: `unpaid`, `processing`, `paid`, `refunded`.
- Status transaksi: `processing`, `paid`, `refunded`.
- Membuat pesanan mereservasi akun (`available → reserved`) dan membuat snapshot item; belum ada transaksi.
- `mark_paid: true` mencatat transaksi `paid`, mengubah pesanan jadi `processing` + `payment_status: paid`, dan akun menjadi `sold`. Respons pesanan yang sudah lunas menyertakan `email_password` dan `discord_password` per akun.
- `PATCH /transactions/{reference}` dengan `status: paid` hanya berlaku untuk transaksi `processing`; `refunded` hanya untuk transaksi `paid`. Pelanggaran mengembalikan HTTP 422.
- Membatalkan pesanan atau mengubah item melepas akun `reserved` kembali ke `available`.

## 4. Format error

- `401` — `{"message": "Invalid or missing bot token."}`
- `422` — `{"message": "...", "errors": { "<field>": ["..."] }}`
- `404` — resource tidak ditemukan.

## 5. Keamanan

- Jangan hardcode token di repositori; simpan di environment/secret manager bot.
- Token hanya ditampilkan sekali di panel; jika hilang, buat ulang.
- Setiap reveal kredensial lewat API maupun panel tercatat di **Log Aktivitas** (`account.credentials_viewed`).
- Aksi bot tercatat di activity log dengan aktor `System` dan metadata `via: bot`.
