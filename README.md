# GUILD//OPS

Panel operasional untuk inventaris dan penjualan akun Discord.

GUILD//OPS membantu admin mengelola stok akun, pelanggan, pesanan, pembayaran, tiket, analitik, serta integrasi bot Discord melalui REST API.

## Fitur

- Inventaris akun Discord dengan username, umur akun, Gmail, password Gmail, dan password Discord
- Password disembunyikan di UI dan setiap reveal dicatat di activity log
- Status akun: `available`, `reserved`, `sold`
- Pelanggan otomatis dari Discord atau WhatsApp
- Pesanan dengan snapshot data akun
- Status pembayaran: `unpaid`, `processing`, `paid`, `refunded`
- Pembayaran manual, verifikasi, dan refund
- Tiket support dan log aktivitas
- Dashboard metrik, grafik, filter rentang waktu, dan analytics
- Search global untuk akun, pelanggan, pesanan, dan tiket
- Role admin, policy, Form Request, login throttle, CSRF, dan validasi upload
- Token-authenticated Discord bot API

## Stack

- Laravel 13
- PHP 8.5+
- Inertia 3
- Vue 3
- TypeScript
- Tailwind CSS 4
- Vite 8
- PHPUnit 12
- MySQL 8+ untuk production

## Bot API

Bot Discord dapat membaca stok, mengambil detail akun setelah pembayaran, membuat pelanggan, membuat pesanan, serta memperbarui status transaksi.

Endpoint utama:

```text
GET    /api/bot/status
GET    /api/bot/accounts
GET    /api/bot/accounts/{code}
POST   /api/bot/customers
POST   /api/bot/orders
GET    /api/bot/orders/{order_number}
PATCH  /api/bot/transactions/{reference}
```

Token dibuat dari **Pengaturan → Bot Discord**. Server hanya menyimpan hash token. Salin token saat pertama kali dibuat, lalu simpan di secret manager bot.

Dokumentasi lengkap: [BOT_INTEGRATION.md](BOT_INTEGRATION.md)

## Instalasi lokal

Persyaratan: PHP 8.5+, Composer, Node.js 22+, npm, dan SQLite atau MySQL.

```bash
git clone https://github.com/fadhlanel/website-discord--account-management-system.git
cd website-discord--account-management-system
composer run setup
php artisan serve
```

Buka `http://127.0.0.1:8000`.

Untuk development frontend dan backend:

```bash
composer run dev
```

Buat admin secara manual:

```bash
php artisan guild:admin
```

Aplikasi tidak menyediakan kredensial admin default untuk production.

## Konfigurasi penting

Salin `.env.example` menjadi `.env`, lalu sesuaikan:

```dotenv
APP_NAME="GUILD//OPS"
APP_URL=http://localhost
DB_CONNECTION=sqlite
```

Production memakai MySQL. Panduan Nginx, PHP-FPM, TLS, permission, queue, dan deployment tersedia di [DEPLOYMENT.md](DEPLOYMENT.md).

## Pengujian

```bash
php artisan test --compact
npm run typecheck
npm run build
```

## Lisensi

MIT. Lihat [LICENSE](LICENSE) jika file lisensi tersedia di repository.
