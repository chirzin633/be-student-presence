# Presensi Siswa Backend API

A comprehensive REST API built with Laravel for managing student presence (attendance), student data, academic structures, device kiosk scanning, and reporting. Designed to power web dashboards and mobile/kiosk applications.

![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=flat&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat&logo=php&logoColor=white)

---

## Table of Contents

- [Tech Stack & Architecture](#tech-stack--architecture)
- [Prerequisites](#prerequisites)
- [Local Installation](#local-installation)
- [Environment Variables](#environment-variables)
- [Authentication](#authentication)
- [API Endpoints](#api-endpoints)
- [Response Format](#response-format)
- [Testing](#testing)
- [Deployment Notes](#deployment-notes)

---

## Tech Stack & Architecture

- **Framework:** Laravel 12.x (PHP 8.2+)
- **Database:** MySQL 8.0 / PostgreSQL 15
- **Authentication:** Laravel Sanctum (Bearer Token with Abilities/Scopes)
- **Documentation:** Dedoc Scramble (`/docs/api`)
- **Packages:**
    - `barryvdh/laravel-dompdf` (PDF Generation / Student Cards & Reports)
    - `maatwebsite/excel` (Excel Student Import & Export)
    - `picqer/php-barcode-generator` (Barcode & QR Code generation)
    - `spatie/laravel-activitylog` (Audit & Activity Logging)
    - `spatie/laravel-backup` (Database & file backups)

---

## Local Installation

1. **Clone the repository**

    ```bash
    git clone https://github.com/your-username/backend-student-presence.git
    cd backend-student-presence
    ```

2. **Install PHP dependencies**

    ```bash
    composer install
    ```

3. **Configure environment variables**

    ```bash
    cp .env.example .env
    php artisan key:generate
    ```

4. **Set up the database**
   Update `DB_*` credentials in your `.env` file, then run migrations and seeders:

    ```bash
    php artisan migrate --seed
    ```

5. **Create storage symlink**

    ```bash
    php artisan storage:link
    ```

6. **Start the local development server**
    ```bash
    php artisan serve
    ```
    The API will be accessible at `http://127.0.0.1:8000`.

---

## Environment Variables

Key environment variables required in `.env`:

| Variable        | Description         | Example                 |
| :-------------- | :------------------ | :---------------------- |
| `APP_NAME`      | Application Name    | `PresensiSiswa`         |
| `APP_ENV`       | Environment         | `local`                 |
| `APP_KEY`       | Encryption Key      | `base64:...`            |
| `APP_DEBUG`     | Debug Mode          | `true`                  |
| `APP_URL`       | Base URL of the API | `http://localhost:8000` |
| `DB_CONNECTION` | Database driver     | `mysql`                 |
| `DB_HOST`       | Database host       | `127.0.0.1`             |
| `DB_PORT`       | Database port       | `3306`                  |
| `DB_DATABASE`   | Database name       | `presensi_siswa`        |
| `DB_USERNAME`   | Database username   | `root`                  |
| `DB_PASSWORD`   | Database password   | ``                      |

---

## Authentication

This API uses **Bearer Token authentication** via Laravel Sanctum with route-level abilities/scopes. Include the token in the `Authorization` header for all protected routes:

```http
Authorization: Bearer <your_access_token>
Accept: application/json
```

---

## API Endpoints

> **Full Interactive Documentation:** Available via Dedoc Scramble at `GET /docs/api` when running locally.

### Authentication

| Method | Endpoint       | Description                          | Auth Required  |
| :----- | :------------- | :----------------------------------- | :------------- |
| `POST` | `/api/login`   | Authenticate user & get access token | No (Throttled) |
| `POST` | `/api/logout`  | Revoke current access token          | Yes            |
| `GET`  | `/api/profile` | Get authenticated user profile       | Yes            |

### Dashboard & Summaries

| Method | Endpoint                 | Description                  | Auth Required          |
| :----- | :----------------------- | :--------------------------- | :--------------------- |
| `GET`  | `/api/dashboard/summary` | Get attendance summary stats | Yes (`dashboard:read`) |

### Attendance & Scans (Kiosk / Device)

| Method | Endpoint                                   | Description                                   | Auth Required           |
| :----- | :----------------------------------------- | :-------------------------------------------- | :---------------------- |
| `POST` | `/api/device/attendance`                   | Record attendance scan via barcode/device     | Yes (`attendance:scan`) |
| `GET`  | `/api/device/sync-data`                    | Sync offline records / master data for device | Yes (`attendance:sync`) |
| `GET`  | `/api/attendance-records`                  | List attendance records with filters          | Yes                     |
| `POST` | `/api/attendance-records`                  | Manual attendance entry                       | Yes                     |
| `GET`  | `/api/attendance-records/{id}/corrections` | List attendance corrections                   | Yes                     |
| `POST` | `/api/attendance-records/{id}/corrections` | Request/submit attendance correction          | Yes                     |

### Students Management

| Method  | Endpoint                             | Description                              | Auth Required                   |
| :------ | :----------------------------------- | :--------------------------------------- | :------------------------------ |
| `GET`   | `/api/students`                      | List all students (paginated & filtered) | Yes                             |
| `GET`   | `/api/students/{id}`                 | Retrieve specific student details        | Yes                             |
| `POST`  | `/api/students`                      | Register a new student                   | Yes (Admin / `manage-students`) |
| `PUT`   | `/api/students/{id}`                 | Update student data                      | Yes (Admin / `manage-students`) |
| `PATCH` | `/api/students/{id}/deactivate`      | Deactivate student account               | Yes (Admin)                     |
| `PATCH` | `/api/students/{id}/reactivate`      | Reactivate student account               | Yes (Admin)                     |
| `POST`  | `/api/students/{id}/replace-barcode` | Replace student barcode                  | Yes (Admin)                     |
| `POST`  | `/api/students/{id}/transfer`        | Transfer student class placement         | Yes (Admin)                     |

### Student Import & Bulk Actions

| Method | Endpoint                        | Description                       | Auth Required |
| :----- | :------------------------------ | :-------------------------------- | :------------ |
| `GET`  | `/api/students/import/template` | Download Excel import template    | Yes (Admin)   |
| `POST` | `/api/students/import/preview`  | Preview student Excel import data | Yes (Admin)   |
| `POST` | `/api/students/import/confirm`  | Confirm & execute student import  | Yes (Admin)   |

---

## Response Format

All responses follow a standardized JSON structure:

### Success (`200 OK` / `201 Created`)

```json
{
    "success": true,
    "message": "Data retrieved successfully.",
    "data": {
        "id": 1,
        "name": "Sample Resource"
    }
}
```

### Validation Error (`422 Unprocessable Entity`)

```json
{
    "success": false,
    "message": "The given data was invalid.",
    "errors": {
        "nis": ["The nis field is required."]
    }
}
```

---

## Testing

Run the automated test suite using PHPUnit:

```bash
php artisan test
```

To run tests with code coverage:

```bash
php artisan test --coverage
```

---

## Deployment Notes

Before deploying to production, ensure the following optimization commands are executed:

```bash
composer install --optimize-autoloader --no-dev
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
```
