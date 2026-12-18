# Panduan Deploy Donlim HR di Clever Cloud

Project ini terdiri dari **2 aplikasi Laravel PHP** (`backend` dan `frontend`). Di Clever Cloud, buat **2 aplikasi PHP** terpisah dan **1 Add-on MySQL** + **1 Add-on FS Bucket**.

---

## 1. Buat Add-on Database & Storage (Wajib)
1. Masuk ke **Clever Cloud Console** → pilih Organization Anda → **Create → An add-on**.
2. **MySQL**: Pilih **MySQL** (hubungkan ke aplikasi `backend` dan `frontend`, atau buat 1 MySQL untuk `backend` + 1 MySQL untuk `frontend`).
3. **FS Bucket** *(Wajib agar file upload tidak hilang saat redeploy)*:
   - Buat **FS Bucket** dan hubungkan (*link*) ke aplikasi **`backend`**.
   - Catat **Host FS Bucket** (misal: `bucket-xxxxx.fsbucket.services.clever-cloud.com`).

---

## 2. Setup Aplikasi 1: `backend` (Admin Filament + HR API)
1. **Create → An application → PHP**.
2. Karena `backend` dan `frontend` berada di satu folder project, deploy folder `backend/` menggunakan `git subtree` atau repo terpisah (atau set `APP_FOLDER=backend` di Environment Variables jika push dari root monorepo).
3. Atur **Environment Variables** berikut di dashboard Clever Cloud untuk **`backend`**:

```env
APP_NAME="Donlim HR"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://URL-BACKEND-ANDA.cleverapps.io
APP_KEY=base64:ISI_DARI_BACKEND_ENV_ANDA

CC_PHP_VERSION=8.4
CC_WEBROOT=/public
CC_POST_BUILD_HOOK=./clevercloud/post-build.sh
CC_FS_BUCKET=/storage/app/public:HOST_FS_BUCKET_ANDA

DB_CONNECTION=mysql
DB_HOST=ISI_DARI_ADDON_MYSQL_HOST
DB_PORT=ISI_DARI_ADDON_MYSQL_PORT
DB_DATABASE=ISI_DARI_ADDON_MYSQL_DB
DB_USERNAME=ISI_DARI_ADDON_MYSQL_USER
DB_PASSWORD=ISI_DARI_ADDON_MYSQL_PASSWORD

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_SCHEME=smtp
MAIL_USERNAME=EMAIL_GMAIL_ANDA@gmail.com
MAIL_PASSWORD="APP_PASSWORD_16_KARAKTER"
MAIL_FROM_ADDRESS="EMAIL_GMAIL_ANDA@gmail.com"
MAIL_FROM_NAME="Donlim HR"
```

4. Setelah deploy `backend` berhasil:
   - Jalankan seeder awal via SSH / Clever Cloud Console jika database masih kosong:
     ```bash
     php artisan db:seed --class=RoleAndPermissionSeeder --force
     ```
   - Buat/ambil token `HR_API_TOKEN` (Sanctum) untuk `frontend`.

---

## 3. Setup Aplikasi 2: `frontend` (Portal Publik & Portal Kandidat)
1. **Create → An application → PHP**.
2. Set `APP_FOLDER=frontend` (jika push dari root monorepo).
3. Atur **Environment Variables** berikut di dashboard Clever Cloud untuk **`frontend`**:

```env
APP_NAME="Donlim HR"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://URL-FRONTEND-ANDA.cleverapps.io
APP_KEY=base64:ISI_DARI_FRONTEND_ENV_ANDA

CC_PHP_VERSION=8.4
CC_WEBROOT=/public
CC_POST_BUILD_HOOK=./clevercloud/post-build.sh

DB_CONNECTION=mysql
DB_HOST=ISI_DARI_ADDON_MYSQL_HOST
DB_PORT=ISI_DARI_ADDON_MYSQL_PORT
DB_DATABASE=ISI_DARI_ADDON_MYSQL_DB
DB_USERNAME=ISI_DARI_ADDON_MYSQL_USER
DB_PASSWORD=ISI_DARI_ADDON_MYSQL_PASSWORD

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

HR_API_URL=https://URL-BACKEND-ANDA.cleverapps.io/api
HR_API_TOKEN=ISI_TOKEN_API_DARI_BACKEND
HR_API_TIMEOUT=15

GOOGLE_CLIENT_ID=ISI_CLIENT_ID_GOOGLE_ANDA
GOOGLE_CLIENT_SECRET=ISI_CLIENT_SECRET_GOOGLE_ANDA
GOOGLE_REDIRECT_URI=https://URL-FRONTEND-ANDA.cleverapps.io/kandidat/auth/google/callback
```

---

## 4. Update Google Cloud Console
Tambahkan URL `frontend` Clever Cloud Anda ke **Google Cloud Console → Credentials**:
- **Authorized JavaScript origins**: `https://URL-FRONTEND-ANDA.cleverapps.io`
- **Authorized redirect URIs**: `https://URL-FRONTEND-ANDA.cleverapps.io/kandidat/auth/google/callback`
