# BookSoed

BookSoed adalah marketplace jual beli buku bekas khusus mahasiswa Universitas Jenderal Soedirman (Unsoed). Platform ini memfasilitasi mahasiswa untuk menjual dan membeli buku kuliah, novel, maupun komik bekas secara aman, lengkap dengan layanan antar antarfakultas melalui **JekSoed** (simulasi).

---

## Fitur Utama

- **Listing Buku**: Penjual dapat membuat, mengubah, dan mengelola daftar buku bekas beserta foto sampul, kondisi, harga, dan status ketersediaan.
- **Katalog & Pencarian**: Pencarian buku publik berdasarkan judul/penulis, filter kategori, dan kondisi buku.
- **Wishlist**: Pembeli dapat menyimpan dan mengelola daftar buku incaran.
- **Pemesanan (Order)**: Pembuatan order dari katalog, pengelolaan order masuk oleh penjual, serta pembatalan order.
- **Pembayaran**: Dukungan metode **E-Wallet** (simulasi) dan **COD** (konfirmasi oleh penjual).
- **Pengiriman**: Pilihan **COD** atau layanan antar antarfakultas **JekSoed** (simulasi) beserta pelacakan status pengiriman.
- **Ulasan & Rating Penjual**: Pembeli dapat memberi rating dan ulasan setelah pesanan selesai.
- **Dashboard Profil**: Ringkasan aktivitas pembelian, penjualan, wishlist, dan ulasan yang diterima.
- **Dashboard & Moderasi Admin**: Pemantauan pengguna, buku, order, pembayaran, dan pengiriman, termasuk fitur takedown listing dan nonaktifkan akun.

---

## Teknologi

- **Backend**: Laravel `^13.17` (PHP minimal `^8.3`)
- **Frontend**: Blade, Tailwind CSS, Alpine.js, Vite
- **Database**: SQLite (default pengembangan lokal)

---

## Prasyarat

- **PHP `^8.3`** dengan ekstensi `pdo_sqlite`, `sqlite3`, `fileinfo`, dan `gd` (untuk pemrosesan/validasi gambar)
- **Composer**
- **Node.js & npm**
- *(Opsional di Windows)* **Laragon** untuk manajemen PHP, Composer, dan Node.js secara lokal

---

## Instalasi (Lokal / Windows PowerShell)

1. Clone repositori dan masuk ke direktori proyek:
   ```powershell
   git clone https://github.com/wakhid3273/BookSoed.git
   cd BookSoed
   ```

2. Install dependensi PHP:
   ```powershell
   composer install
   ```

3. Salin file konfigurasi `.env.example` menjadi `.env` dan generate application key:
   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```

4. Pastikan file database SQLite `database/database.sqlite` tersedia (buat jika belum ada):
   ```powershell
   if (-not (Test-Path database/database.sqlite)) { New-Item -ItemType File -Path database/database.sqlite | Out-Null }
   ```

5. Jalankan migrasi dan seeder database:
   ```powershell
   php artisan migrate:fresh --seed
   ```

6. Buat symbolic link storage untuk akses foto sampul buku:
   ```powershell
   php artisan storage:link
   ```

7. Install dependensi frontend dan build aset Vite:
   ```powershell
   npm install
   npm run build
   ```

---

## Menjalankan Aplikasi

Jalankan server pengembangan Laravel:

```powershell
php artisan serve
```

Buka aplikasi di browser pada alamat: `http://127.0.0.1:8000`

Untuk pengembangan frontend dengan hot-reload, jalankan Vite di terminal terpisah:

```powershell
npm run dev
```

---

## Akun Demo

Akun berikut dibuat otomatis oleh `DatabaseSeeder` dan **hanya digunakan untuk demo lokal**. Akun Penjual dan Pembeli sama-sama memiliki peran mahasiswa (`student`).

| Peran | Nama | Email | Password |
| :--- | :--- | :--- | :--- |
| Admin (`admin`) | Admin BookSoed | `admin@booksoed.ac.id` | `password` |
| Operator JekSoed (`jeksoed`) | Operator JekSoed | `jeksoed@booksoed.ac.id` | `password` |
| Penjual (`student`) | Haydar | `haydar@mhs.unsoed.ac.id` | `password` |
| Pembeli (`student`) | Wakhid | `wakhid@mhs.unsoed.ac.id` | `password` |

---

## Alur Demo Singkat

1. **Pemesanan & Pembayaran**: Login sebagai Pembeli **Wakhid** (`wakhid@mhs.unsoed.ac.id`), pilih buku milik Haydar di katalog, buat order, lalu pilih metode pembayaran (**E-Wallet** simulasi atau **COD**).
2. **Pengaturan Pengiriman oleh Pembeli**: Begitu pembayaran dibuat (E-Wallet berstatus `PAID` atau memilih `COD`), Wakhid langsung dapat mengatur pengiriman **JekSoed** (titik jemput otomatis dari lokasi penjual Haydar di Fakultas Teknik, tujuan default dari profil Wakhid di FMIPA, ongkir dihitung otomatis berbasis zona).
3. **Pemrosesan oleh Penjual**: Login sebagai Penjual **Haydar** (`haydar@mhs.unsoed.ac.id`), buka daftar order masuk, lalu klik **Proses Pesanan** (`PENDING` → `PROCESSING`) agar driver JekSoed dapat mengambil buku (serta konfirmasi COD bila metode pembayaran COD).
4. **Simulasi Kurir oleh Operator JekSoed**: Login sebagai **Operator JekSoed** (`jeksoed@booksoed.ac.id`) untuk membuka **Panel JekSoed** (`/jeksoed`) dan memajukan status pengiriman bertahap (`Kurir Ditugaskan` → `Sudah Diambil` → `Dalam Pengiriman` → `Terkirim`).
5. **Konfirmasi & Ulasan Pembeli**: Kembali sebagai **Wakhid**, klik konfirmasi buku diterima pada halaman tracking pengiriman (`Selesai`, order menjadi `COMPLETED`, buku menjadi `SOLD`), lalu berikan ulasan dan rating untuk Haydar.
6. **Moderasi Admin**: Login sebagai **Admin** (`admin@booksoed.ac.id`) untuk memantau transaksi, melakukan takedown listing buku, atau menonaktifkan akun pengguna.

---

## Catatan Penting

- **Simulasi Pembayaran & Pengiriman**:
  - Pembayaran **E-Wallet** dan layanan antar **JekSoed** bersifat **simulasi**.
  - Pada `config/booksoed.php`, flag `BOOKSOED_PAYMENT_SIMULATION` (default `false` di `.env.example`) mengontrol tombol simulasi pembayaran E-Wallet. Selama `APP_ENV` bukan `production` (misalnya `local`), simulasi tetap aktif secara otomatis; ubah `BOOKSOED_PAYMENT_SIMULATION=true` jika ingin mengaktifkan simulasi pada environment `production`.
  - Pengiriman **JekSoed** menggunakan konfigurasi `CHECKSHOT_SIMULATION=true`, titik jemput otomatis dari lokasi penjual, dan ongkir berbasis zona (`PUSAT`, `KEDOKTERAN`, `PURBALINGGA`) di `config/checkshot.php`.
- **Lokasi Wajib di Profil & Peran Operator JekSoed**:
  - Pengguna ber-role `student` wajib memilih **Lokasi / Fakultas** saat registrasi maupun di halaman profil; mahasiswa yang belum memiliki lokasi akan diarahkan otomatis ke halaman profil.
  - Titik jemput pengiriman diambil otomatis dari lokasi fakultas penjual (read-only), sementara tujuan pengiriman menggunakan lokasi pembeli (dapat diubah) dan ongkir dihitung berdasarkan zona asal–tujuan.
  - Akun ber-role `jeksoed` mengakses **Panel JekSoed** (`/jeksoed`) untuk memajukan status pengiriman secara bertahap hingga `Terkirim`, serta pengaturan profil dan logout; registrasi publik hanya membuat akun `student`.
- **Batasan Pendaftaran Akun Baru**:
  - Pendaftaran akun baru hanya menerima email dengan domain kampus yang diizinkan di `config/booksoed.php` (`unsoed.ac.id` dan `mhs.unsoed.ac.id`) serta mewajibkan pengisian **NIM**.
- **Pembatalan Order Kedaluwarsa**:
  - Order berstatus `PENDING` yang tidak dibayar selama 24 jam akan dibatalkan otomatis oleh command `orders:cancel-expired` (dijadwalkan setiap jam di `routes/console.php`).
  - Untuk pengujian atau demo lokal, jalankan secara manual atau aktifkan worker scheduler:
    ```powershell
    php artisan orders:cancel-expired
    # atau jalankan scheduler secara terus-menerus:
    php artisan schedule:work
    ```

---

## Menjalankan Test

```powershell
php artisan test
```

---

## Troubleshooting

- **Login akun demo gagal**: Pastikan seeder sudah dijalankan dengan `php artisan migrate:fresh --seed`.
- **Foto sampul buku tidak muncul**: Jalankan `php artisan storage:link` agar folder `storage/app/public` terhubung ke `public/storage`.
- **Tampilan tanpa CSS / styling berantakan**: Jalankan `npm run build` (atau `npm run dev` saat pengembangan).
- **Perubahan `.env` tidak terbaca**: Bersihkan cache konfigurasi dengan `php artisan config:clear`.
- **Error `no such table` pada SQLite**: Pastikan file `database/database.sqlite` sudah dibuat dan migrasi sudah dijalankan (`php artisan migrate:fresh --seed`).

---

## Struktur Folder Penting

- `app/Http/Controllers/` — Controller aplikasi (Katalog/Buku, Order, Payment, Delivery, CRM, Admin)
- `app/Models/` — Model Eloquent (`Book`, `Order`, `Payment`, `Delivery`, `Review`, `Wishlist`, `User`, dll.)
- `app/Services/` — Layanan bisnis & integrasi simulasi (`DeliveryService`, `MockCheckshotClient`)
- `resources/views/` — Template Blade & komponen UI Tailwind CSS
- `database/seeders/` — Seeder kategori, akun demo, dan contoh katalog buku
