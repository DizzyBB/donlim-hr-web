# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

**Donlim HR** — Backend for PT Donlim Technology Indonesia. A Core HRIS & Data Bank API built with Laravel 13, Filament v5, Livewire, React, and Laravel Sanctum.

### Architecture at a Glance

- **Admin Panel** (`/admin`): Filament v5 panel with 21 Resources, 4 Custom Pages (Reports, Calendar Training, Certificate Reminders, Admin Settings), and custom widgets. Auth via `FilamentAuthenticate` middleware.
- **Employee Portal** (`/karyawan/*`): Full Livewire application with React components (Exam Builder, Certificate Template Builder, MCU Editor). Guard: `karyawan`.
- **Data Bank REST API** (`/api/v1/*` & `/api/*`): Declarative CRUD for 23 HR resources via `ApiResourceRegistry` + `ResourceController`. BFF endpoints for public recruitment. Auth: Laravel Sanctum Bearer tokens.
- **Public Training Portal** (`/`): Landing page + public training/room booking forms.
- **Dual Guard Auth**: `web` (admin users) and `karyawan` (employee profiles). Login resolves email→User first, then NIK→Karyawan fallback.

### Key Files & Patterns

| Area | Key Files |
|------|-----------|
| API Registry | `app/Support/ApiResourceRegistry.php` — declarative resource definitions (model, rules, searchable, filterable) |
| API Controller | `app/Http/Controllers/Api/ResourceController.php` — generic CRUD using the registry |
| Auth | `app/Http/Controllers/AuthController.php` — dual-guard login (User email / Karyawan NIK) |
| Admin Panel | `app/Providers/Filament/AdminPanelProvider.php` — panel config, navigation groups, middleware |
| Models | `app/Models/` — 30+ models, many with `AuditsChanges` concern for Spatie activity log |
| Livewire (Employee) | `app/Livewire/Karyawan/` — Dashboard, DaftarUjian, PengerjaanUjian, PengajuanTraining |
| React Components | `resources/js/ujian-builder/` — UjianBuilderApp, BankSoalModal, KraepelinPanel |
| Filament Resources | `app/Filament/Resources/{ModelName}/{ModelName}Resource.php` — standard pattern: Table, Form, Pages (List/Create/Edit) |
| Policies | `app/Policies/` — one policy per model, used by API and Filament |
| Services | `app/Services/` — import services (Karyawan, Soal, User, Certificate, TrainingAgreement, CompensationRule, TNA), CertificateGeneratorService, CompensationCalculator |
| Scheduled Commands | `routes/console.php` — `hr:deactivate-expired-tokens` (hourly), `hr:check-expiring-certificates` (daily 08:00 WIB) |
| Routes | `routes/web.php` (web routes), `routes/api.php` (API routes) |

### Filament Resource Pattern

Each resource follows a consistent structure:
```
app/Filament/Resources/{ModelName}/
  ├── {ModelName}Resource.php  (main: table, form, pages)
  ├── Tables/{ModelName}Table.php
  ├── Schemas/{ModelName}Form.php
  └── Pages/{List|Create|Edit}{ModelName}.php
```

Navigation groups: Master Data, Examination, Training Management, Certificate, Career, Management.

### API Resource Pattern

Resources are declared in `ApiResourceRegistry::RESOURCES` with:
- `model` — Eloquent model class
- `with` — eager-loaded relations
- `searchable` / `filterable` — column names for query params
- `default_sort` — [column, direction]
- `rules` / `update_rules` — Laravel validation rules
- `readonly` — true for audit logs (view-only)

`ResourceController` handles all CRUD via a single controller. Endpoints: `GET/POST /api/{resource}`, `GET/PUT/PATCH/DELETE /api/{resource}/{id}`.

## Common Commands

### Setup & Development
```bash
cp .env.example .env
composer install
npm install
php artisan key:generate
php artisan migrate --seed
php artisan serve --port=8001
```

### Running the App
```bash
# Laravel development server (port 8001)
php artisan serve --port=8001

# Laravel dev server with Pail (log tailing)
composer dev

# Frontend (Vite + React)
npm run dev

# Build frontend for production
npm run build
```

### Testing
```bash
# Run all tests
php artisan test

# Run specific test suite
php artisan test --testsuite=Feature

# Run a single test file
php artisan test tests/Feature/DataBankApiTest.php

# Run a single test method
php artisan test --filter=test_name
```

### Database
```bash
# Migrate with seeders
php artisan migrate --seed

# Fresh migrate (resets everything)
php artisan migrate:fresh --seed

# Tinker
php artisan tinker
```

### Code Quality
```bash
# Laravel Pint (PHP formatter)
vendor/bin/pint

# Audit dependencies for security vulnerabilities
composer audit
```

### Scheduled Commands (manual run)
```bash
# Deactivate expired exam tokens
php artisan hr:deactivate-expired-tokens

# Check expiring certificates
php artisan hr:check-expiring-certificates
```

## Important Notes

- **PHP 8.4+** required (running on Herd).
- **Laravel 13** with PHP 8.4 features (readonly classes, union types, etc.).
- **Filament v5** — uses new panel provider patterns, `Width::Full` content layout.
- **Dual auth guards**: `web` for admin, `karyawan` for employees. Login controller handles both.
- **Spatie packages**: `laravel-permission` (role-based access), `laravel-activitylog` (audit trail via `AuditsChanges` concern).
- **Laravel Sanctum** for API token authentication on `/api/*` endpoints.
- **Livewire** powers the employee portal (`/karyawan/*`). React powers the exam builder (`/admin/ujians-builder/*`).
- **Database**: MySQL. Test database uses `donlim_test`.
- **Locale**: Indonesian (id) and Mandarin (zh_CN) supported via `SetLocale` middleware.
- **Timezone**: Asia/Jakarta for all scheduled commands.
- **Import Services**: Excel/Word template downloads via `*ImportService` classes in `app/Services/`.
- **PDF Generation**: Uses `barryvdh/laravel-dompdf` for exam result PDFs.
- **Spreadsheet/Word**: `phpoffice/phpspreadsheet` and `phpoffice/phpword` for data import/export templates.
