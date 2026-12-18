# UMKM Connect — Full-Stack Laravel 11 CRM & Loyalty Platform

Platform CRM & manajemen loyalitas multi-tenant untuk UMKM berbasis layanan (cuci sepatu & tas, barbershop & salon, laundry, bengkel, klinik kecantikan) dibangun sesuai **PRD UMKM Connect v1.0**.

## Tech Stack
- **Backend**: Laravel 11 (PHP 8.2+)
- **Frontend**: Blade Templates, Tailwind CSS, Livewire 3, Vite, Lucide Icons, Chart.js
- **Database**: MySQL 8.0 + Eloquent ORM (Multi-Tenant `store_id` Global Scope)
- **Async & Email**: Laravel Mail, Database Queue Driver (`SendEmailReceiptJob`, `SendBroadcastEmailJob`), Task Scheduler (`broadcasts:process-scheduled`)

## Cara Menjalankan di Laragon (Lokal)
1. Pastikan Laragon menggunakan **PHP 8.3+** (`C:\laragon\bin\php\php-8.3.36-1-Win32-vs16-x64`) dan nyalakan **MySQL** di Laragon.
2. Buat database MySQL bernama `umkm_connect` (sesuai `.env`), lalu jalankan migrasi & seeder:
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```
3. Build aset frontend (atau jalankan dev server):
   ```bash
   npm run build
   ```
4. Jalankan queue worker & scheduler untuk pengiriman nota digital & broadcast email asinkron:
   ```bash
   php artisan queue:work
   php artisan schedule:work
   ```
5. Akses aplikasi melalui `php artisan serve` atau Virtual Host Laragon (`public/` sebagai document root).

## Akun Demo (Seeder)
- **Owner Toko 1 (CleanShoe & Care Studio)**: `owner@umkm.com` / `password`
- **Kasir Toko 1**: `kasir@umkm.com` / `password`
- **Owner Toko 2 (Pangkas Rapi Barbershop)**: `owner2@umkm.com` / `password`

## Cara Mengaktifkan & Menggunakan Email SMTP

Secara default (`.env`), aplikasi memakai `MAIL_MAILER=log` sehingga status di panel kanan tampil **Mode Log** (email hanya dicatat di `storage/logs/laravel.log`). Setiap toko (multi-tenant) dapat mengatur SMTP sendiri melalui dashboard:

1. **Buka Pengaturan SMTP**
   - Login sebagai **Owner**, lalu buka menu **Pengaturan Toko** (`/settings`) atau klik **Kelola Pengaturan SMTP** pada panel kanan.
2. **Isi Data Pengirim & Kredensial SMTP**
   - Isi **Nama Pengirim (Sender Name)** dan **Email Pengirim (Sender Email)**.
   - Isi **SMTP Host**, **SMTP Port**, **Enkripsi**, **SMTP Username**, dan **SMTP Password** (disimpan terenkripsi di database).
   - Klik **Simpan Pengaturan Toko** terlebih dahulu. Setelah `Host`, `Port`, `Username`, dan `Password` tersimpan, status di panel kanan berubah menjadi **Aktif (SMTP Toko)**.
3. **Uji Pengiriman Email**
   - Di bagian bawah halaman `/settings` (**Uji Pengiriman Email**), masukkan email tujuan lalu klik **Kirim Email Uji Coba**.
   - *(Pastikan Anda sudah klik **Simpan Pengaturan Toko** sebelum menguji coba, karena form uji coba membaca konfigurasi yang tersimpan di database.)*

### Referensi Pengaturan SMTP Umum

| Layanan | SMTP Host | SMTP Port | Enkripsi | Username & Password |
| :--- | :--- | :--- | :--- | :--- |
| **Gmail** | `smtp.gmail.com` | `587` *(atau `465`)* | `TLS` *(untuk `587`)* / `SSL` *(untuk `465`)* | Username: alamat Gmail. Password: **16 karakter App Password** Google (wajib aktifkan *2-Step Verification*; spasi otomatis dibersihkan). |
| **Mailtrap** *(Testing)* | `sandbox.smtp.mailtrap.io` | `2525` atau `587` | `TLS` | Salin **Username** dan **Password** dari inbox Mailtrap (*Email Testing → SMTP Settings*). |
| **Brevo** | `smtp-relay.brevo.com` | `587` | `TLS` | Username: **SMTP Login**, Password: **SMTP Key** dari dashboard Brevo. |

### Pengiriman Nota Digital & Broadcast Email (Queue)
- Dengan `QUEUE_CONNECTION=database` di `.env`, **Broadcast Email** (`/broadcasts`) dan **Nota Digital** akan berstatus **`PENDING`** sampai worker dijalankan:
  ```bash
  php artisan queue:work
  ```
- Untuk memproses broadcast yang dijadwalkan pada tanggal/jam tertentu, jalankan juga:
  ```bash
  php artisan schedule:work
  ```
- **Alternatif tanpa worker terpisah:** Ubah `QUEUE_CONNECTION=sync` di `.env` lalu jalankan `php artisan config:clear` (dan restart `php artisan serve`) agar email langsung terkirim seketika saat tombol dikirim.
