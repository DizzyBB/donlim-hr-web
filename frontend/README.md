# Donlim HR — Frontend (Company Profile & Public Recruitment Portal)

Aplikasi frontend publik untuk **PT Donlim Technology Indonesia**, dibangun dengan **Laravel 13**, **Inertia.js v3**, **React 19**, **TypeScript**, dan **Tailwind CSS v4** menggunakan pola **Backend-for-Frontend (BFF)**.

## Fitur Utama

- **Company Profile (`/`)**: Profil perusahaan dwibahasa (**Indonesia** & **Mandarin**, tersimpan di `localStorage`).
- **Portal Rekrutmen Publik**:
    - Daftar lowongan kerja (`/karier`) & magang (`/magang`).
    - Pengajuan lamaran online + upload CV PDF (`/karier/lamar`).
    - Cek status lamaran berdasarkan NIK atau kode registrasi (`/status-lamaran`).
    - Psikotes online berbasis token (`/psikotes` & `/login-assessment`) dengan validasi token dan submit batch atomik ke Backend HR.
    - Informasi berita & dokumen (`/berita`), proses rekrutmen (`/proses-rekrutmen`), pemberkasan MCU (`/pemberkasan-mcu`), dan kemitraan kampus (`/kemitraan-kampus`).
- **Integrasi Backend (`App\Services\HrApiService`)**: Seluruh komunikasi ke `backend/` terjadi di sisi server melalui `HR_API_URL` dan `HR_API_TOKEN`.

## Setup Lokal

```bash
cp .env.example .env
# Atur HR_API_URL dan HR_API_TOKEN pada .env
composer install
npm install
php artisan key:generate
php artisan migrate
composer run dev
```

## Quality Check & Pengujian

```bash
composer ci:check
```

Perintah di atas menjalankan `vp check` (lint + format), `tsc --noEmit`, Laravel Pint, Larastan level 7, dan PHPUnit.
