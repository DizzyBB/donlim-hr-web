# Donlim HR — Backend (Core HRIS & Data Bank API)

Aplikasi backend untuk **PT Donlim Technology Indonesia**, dibangun dengan **Laravel 13**, **Filament v5**, **Livewire**, dan **Laravel Sanctum**.

## Fitur Utama
- **Admin Panel (`/admin`)**: 21 Filament Resource (Master Data, Ujian CBT, Training & Room Booking, Sertifikat, Riwayat Karier, Lowongan & Lamaran, Dokumen Internal, Audit Log Spatie) serta 4 Custom Page (Reports, Calendar Training, Certificate Reminders, Admin Settings).
- **Portal Karyawan (`/karyawan/*`)**: Dashboard, daftar & pengerjaan ujian CBT, serta pengajuan training menggunakan guard terpisah (`karyawan`).
- **Data Bank REST API (`/api/v1/*` & `/api/*`)**:
  - Autentikasi Bearer Token (`laravel/sanctum`).
  - CRUD deklaratif untuk 23 resource HR melalui `ApiResourceRegistry` + `ResourceController` dengan proteksi Policy & Spatie Permission.
  - Endpoint BFF khusus rekrutmen:
    - `GET /api/v1/recruitment/lamaran-status?query=<nik|kode_registrasi>`
    - `POST /api/v1/recruitment/psikotes/submit` (transaksi atomik + `lockForUpdate` untuk kuota token).
- **Scheduled Maintenance (`routes/console.php`)**:
  - `hr:deactivate-expired-tokens` (setiap jam)
  - `hr:check-expiring-certificates` (setiap hari 08:00 WIB)

## Setup Lokal
```bash
cp .env.example .env
composer install
npm install
php artisan key:generate
php artisan migrate --seed
php artisan serve --port=8001
```

## Pengujian
```bash
php artisan test
```
