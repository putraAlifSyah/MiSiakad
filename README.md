<p align="center">
  <img src="https://img.shields.io/badge/LARAVEL-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white&labelColor=555555" alt="Laravel 13" />
  <img src="https://img.shields.io/badge/REACT-18-61DAFB?style=for-the-badge&logo=react&logoColor=white&labelColor=555555" alt="React 18" />
  <img src="https://img.shields.io/badge/POSTGRESQL-16-316192?style=for-the-badge&logo=postgresql&logoColor=white&labelColor=555555" alt="PostgreSQL 16" />
  <img src="https://img.shields.io/badge/REDIS-7-DC382D?style=for-the-badge&logo=redis&logoColor=white&labelColor=555555" alt="Redis 7" />
  <img src="https://img.shields.io/badge/TAILWINDCSS-3-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white&labelColor=555555" alt="Tailwind CSS" />
  <br />
  <img src="https://img.shields.io/badge/PHP-8.5-777BB4?style=for-the-badge&logo=php&logoColor=white&labelColor=555555" alt="PHP 8.5" />
  <img src="https://img.shields.io/badge/INERTIA.JS-V1-9553E9?style=for-the-badge&logo=inertia&logoColor=white&labelColor=555555" alt="Inertia.js" />
  <img src="https://img.shields.io/badge/LICENSE-MIT-8CEE00?style=for-the-badge&labelColor=555555" alt="License MIT" />
</p>

# MiSiakad — Academic Information System (SIA)

A web-based Academic Information System for higher education institutions: managing the entire academic cycle from student registration, study plan (KRS), scheduling, attendance, grading, finance, to graduation & digital diplomas. Built as a **modular monolith** with Laravel + React (Inertia.js) and PostgreSQL.

> Status: **12 modules (sprints) completed**, 127 automated tests (546 assertions) passed, verified end-to-end.

---

## Table of Contents

- [Key Features](#key-features)
- [User Roles](#user-roles)
- [Tech Stack](#tech-stack)
- [Prerequisites](#prerequisites)
- [Installation](#installation)
- [`.env` Configuration](#env-configuration)
- [Running the Application](#running-the-application)
- [Demo Accounts](#demo-accounts)
- [Feature Documentation per Module](#feature-documentation-per-module)
- [Project Structure](#project-structure)
- [Database Schema](#database-schema)
- [API](#api)
- [Testing](#testing)
- [User Guide](#user-guide)
- [Notes & Deviations](#notes--deviations)

---

## Key Features

| # | Module | Summary |
|---|--------|---------|
| 1 | **Authentication & RBAC** | Login, password reset, profile, 5 roles + permissions, audit log, block inactive accounts |
| 2 | **Student Management** | CRUD, auto-generate Student ID (NIM), status, photo, search/filter, CSV/PDF export, master Faculty & Study Program |
| 3 | **Lecturer & Staff Management** | CRUD + auto-account generation, document upload (Decrees/diplomas/certificates), functional positions, export |
| 4 | **Academic & Curriculum** | Course CRUD, curriculum per study program, course prerequisites, mandatory/elective courses |
| 5 | **Class & Exam Scheduling** | Scheduling + **automatic conflict detection** (room & lecturer), Midterm/Final Exam schedules, PDF export, master Room |
| 6 | **Online Study Plan (KRS)** | KRS filling, credit (SKS) & quota & prerequisite validation, academic advisor approval, print KRS PDF |
| 7 | **Attendance** | Input attendance per meeting, **QR code attendance**, attendance summary + < 75% auto-flagging |
| 8 | **Grades & Assessment** | Grading components & weights, final grade + letter calculation, automatic Semester/Cumulative GPA, Semester Grade Report (KHS) & Transcript PDF, lock grades |
| 9 | **Finance** | Generate mass tuition bills (SPP/UKT), payments (sandbox gateway + callback), automatic fines, scholarships, payment receipt PDF |
| 10 | **Graduation** | Automatic requirement check, graduation registration, **digital diploma PDF + QR**, public verification, automatic predicates |
| 11 | **Reports & Dashboard** | Role-based dashboard, academic statistics, grade distribution, PDDIKTI export |
| 12 | **Notifications & Support** | In-app notifications, announcements, online letter requests, Lecturer Evaluation (EDOM) |

---

## User Roles

| Role | Main Access |
|------|-------------|
| **Admin** | Full access: user management, all academic & finance modules, audit logs |
| **Academic Staff** | Student/lecturer/academic management, schedules, finance, graduation, letters, announcements |
| **Lecturer** | KRS approval (as academic advisor), attendance, input grades for assigned classes |
| **Student** | KRS, view grades (KHS/transcript), finance, graduation, online letters, EDOM, QR attendance |
| **Leader (Pimpinan)** | Academic statistics & reports dashboard (read-only) |

---

## Tech Stack

```
Backend      : Laravel 13 (PHP 8.5)
Frontend     : React 18 + Inertia.js + Vite + Tailwind CSS
Database     : PostgreSQL 16
Cache/Session/Queue : Redis 7 (via predis)
Auth         : Laravel Breeze
PDF          : barryvdh/laravel-dompdf
QR Code      : endroid/qr-code (server) + qrcode (client)
Payment      : Gateway abstraction (sandbox simulation mode; ready for Midtrans/Xendit)
Testing      : PHPUnit (127 feature/unit tests)
```

---

## Prerequisites

Ensure the following are installed on your system:

- **PHP** ≥ 8.3 (tested on 8.5) with extensions: `pdo_pgsql`, `gd`, `mbstring`, `openssl`
- **Composer** ≥ 2.7
- **Node.js** ≥ 20 & npm
- **PostgreSQL** ≥ 16
- **Redis** ≥ 7 (optional for local development; can be replaced with `database`/`file` driver)

> **macOS:** Recommended to use [Laravel Herd](https://herd.laravel.com) + `brew install postgresql@16 redis`.
> **Windows:** Recommended to use [Laragon](https://laragon.org).

---

## Installation

```bash
# 1. Clone the repository
git clone https://github.com/putraAlifSyah/MiSiakad.git
cd MiSiakad

# 2. Install dependencies
composer install
npm install

# 3. Setup environment
cp .env.example .env
php artisan key:generate

# 4. Create PostgreSQL database
psql -U <user> -c "CREATE DATABASE sia_db;"

# 5. Adjust DB credentials in .env (see section below), then migrate + seed
php artisan migrate --seed

# 6. Symlink storage (for publicly accessible uploaded files)
php artisan storage:link

# 7. Build frontend assets
npm run build
```

---

## `.env` Configuration

Important sections to adjust:

```env
APP_NAME="SIA Kampus"
APP_URL=http://localhost:8000
APP_LOCALE=en

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=sia_db
DB_USERNAME=postgres        # adjust accordingly; in macOS Homebrew usually system username
DB_PASSWORD=                # fill according to your PostgreSQL configuration

# Redis (optional). If not using Redis, change these three to "database" or "file".
CACHE_STORE=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
REDIS_CLIENT=predis

FILESYSTEM_DISK=local

# Email — locally "log" is sufficient (emails written to storage/logs/laravel.log)
MAIL_MAILER=log
```

> **Without Redis?** Change `CACHE_STORE=database`, `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database` then run `php artisan migrate`.

---

## Running the Application

Open 3 terminals (from the project folder):

```bash
php artisan serve        # Terminal 1 → http://localhost:8000
npm run dev              # Terminal 2 → Vite dev server (hot reload)
php artisan queue:work   # Terminal 3 → queue worker (notifications, etc.)
```

Access in browser: **http://localhost:8000**

---

## Demo Accounts

After running `php artisan migrate --seed`, the following accounts are available (password for all: **`password`**):

| Email | Role |
|-------|------|
| `admin@sia.test` | Admin |
| `pimpinan@sia.test` | Leader |
| `staf@sia.test` | Academic Staff |
| `dosen@sia.test` | Lecturer |
| `mahasiswa@sia.test` | Student |

The seeder also creates sample data (1 faculty, 1 study program, 3 courses, 3 odd semester 2026 schedules) so the flow of **KRS → attendance → grades → finance → graduation** can be tested immediately.

---

## Feature Documentation per Module

### 1. Authentication & User Management
- Login/logout, registration, password reset via email, profile page.
- **RBAC**: 5 roles (admin, leader, staff, lecturer, student) with 12 permissions. `role:` and `permission:` middleware protect every route.
- **User management** (admin): CRUD, reset password, active/inactive, search & filter per role.
- **Audit log**: records login/logout and every important action (create/update/delete) along with IP & user agent.
- Inactive accounts are automatically denied login.

### 2. Student Management
- Student CRUD by admin/staff; **Student ID (NIM) auto-generated** (format `{year}{study_program}{sequence}`, e.g., `2026010001`).
- Student login account automatically created (initial password `password`).
- Status: Active / On Leave / Inactive / Dropout / Graduated.
- Photo upload, search & filter (name/NIM/study program/status/year), **CSV & PDF** export.
- Master data: **Faculty** & **Study Program** (level, accreditation) CRUD.

### 3. Lecturer & Staff Management
- Lecturer & staff CRUD + automatic login account.
- Upload lecturer documents (Decrees, diplomas, certificates, others) to local storage.
- Management of functional positions (from Assistant Professor to Full Professor) & grades.
- Export lecturer (CSV/PDF) & staff (CSV) data.

### 4. Academic & Curriculum
- Course CRUD (code, credits, semester, mandatory/elective type).
- Curriculum per study program + course management within curriculum (with semester & total credits).
- Setup **course prerequisites** (inter-course relations).

### 5. Class & Exam Scheduling
- Class scheduling per semester (Course, lecturer, room, day, time, class, quota).
- **Automatic conflict detection**: rejects schedules if room or lecturer clashes on overlapping days & times.
- Midterm/Final Exam scheduling + room conflict detection per date.
- Filter (semester/lecturer/room), schedule export to **PDF**. Master **Room**.

### 6. Online Study Plan (KRS)
- Students create KRS per semester, choosing available schedules.
- Automatic validation: **24 credits limit**, **class quota**, **course prerequisites**, anti-duplicate semester.
- Status flow: `draft → submitted → approved / rejected` (rejected can be revised).
- **Approval by academic advisor** (only for their mentees).
- Print KRS **PDF** after approval. Status notifications sent to students.

### 7. Attendance
- Lecturers create meetings & input attendance (present/excused/sick/absent) for class participants (from approved KRS).
- **Self-attendance via QR code**: each meeting has a QR token (active for 3 hours); students scan to mark attendance.
- Attendance summary per student + automatic flagging if **< 75%**.

### 8. Grades & Assessment
- Lecturers set grade components & weights (e.g., Assignments 30% / Midterm 30% / Final 40%, mandatory total 100%).
- Grade input per component → **final grade, letter (A/B+/B/C+/C/D/E), grade points** calculated automatically.
- Automatic **Semester GPA (IPS)** & **Cumulative GPA (IPK)**.
- Students download **Semester Grade Report (KHS)** & **Transcript** in PDF.
- Lecturers can **lock** grades so they can no longer be changed.

### 9. Student Finance
- Generate mass **tuition bills (SPP/UKT)** per study program/year (anti-duplicate).
- **Payment** via Virtual Account/transfer/e-wallet — **sandbox simulation** mode (instantly paid), ready to be replaced with Midtrans/Xendit. **Callback** endpoint available for real gateways.
- Automatic **late fines** (5% if past due date).
- **Scholarship** & bill discount management. Transaction history + **payment receipt PDF**.

### 10. Graduation
- **Automatic graduation requirements check**: total passed credits ≥ 144, GPA ≥ 2.0, no arrears.
- Students register for graduation online + document upload (only if requirements are met).
- Staff verify → automatically creates graduation data (final GPA, total credits, diploma number, **predicate**).
- **Automatic predicates**: Cum Laude / Highly Satisfactory / Satisfactory.
- **Digital diploma PDF + QR code**; QR directs to a **public verification** page (no login required).

### 11. Reports & Dashboard
- **Contextual dashboard per role** (student: GPA/credits/bills/KRS; lecturer: classes & pending KRS; leader: aggregate statistics).
- Statistical reports: grade distribution, student status, summary per study program (average GPA, graduated, dropout).
- **PDDIKTI/Forlap export** (CSV) with study program/year filters.

### 12. Notifications & Support Features
- **In-app notifications** (bell + badge) — sent when KRS approved/rejected, letters processed, announcements published.
- Campus **announcements** (targeted per role) — managed by admin/staff, viewed by all roles.
- **Online letter requests** (active student, recommendation) — requested by students, processed by staff with PDF upload.
- **EDOM** — lecturer evaluation questionnaire (5 aspects, scale 1–5) per enrolled class.

---

## Project Structure

```
sia-app/
├── app/
│   ├── Http/Controllers/      # per module: Admin, Academic, HR, Finance, Graduation, Lecturer, Student, Reports, Master
│   ├── Http/Middleware/       # EnsureUserHasRole, EnsureUserHasPermission, EnsureUserIsActive
│   ├── Models/                # 30 Eloquent models
│   └── Services/              # NimGenerator, NilaiCalculator, IpCalculator, JadwalConflictChecker,
│                              # DendaCalculator, PaymentService, PredikatCalculator, KelulusanService,
│                              # QrGenerator, CsvExporter, AuditLogger, NotificationService
├── database/
│   ├── migrations/            # complete schema (auth, structure, academic, KRS, attendance, grades, finance, graduation, support)
│   └── seeders/               # RbacSeeder + DatabaseSeeder (demo accounts + sample data)
├── resources/js/
│   ├── Pages/                 # Inertia/React pages per module
│   ├── Components/            # FlashMessage, Pagination, Modal, etc. (reusable)
│   └── Layouts/               # AuthenticatedLayout (data-driven nav dropdown), GuestLayout
├── resources/views/pdf/       # PDF templates (student, lecturer, schedule, krs, khs, transcript, diploma, receipt)
├── routes/web.php             # all application routes
├── routes/api.php             # payment callback
└── tests/Feature/             # 127 tests (per module + smoke + lifecycle + auth + validation/security)
```

---

## Database Schema

Main tables (≈30): `users`, `roles`, `permissions`, `role_permissions`, `audit_logs`, `fakultas`, `prodi`,
`mahasiswa`, `dosen`, `staf`, `mata_kuliah`, `kurikulum`, `kurikulum_mk`, `prasyarat`, `ruang`, `jadwal`,
`jadwal_ujian`, `krs`, `krs_detail`, `pertemuan`, `presensi`, `nilai`, `nilai_komponen`, `tagihan`,
`pembayaran`, `beasiswa`, `wisuda`, `kelulusan`, `pendaftaran_wisuda`, `app_notifications`, `pengumuman`,
`surat`, `edom`.

---

## API

`POST /api/pembayaran/callback` — callback endpoint for payment gateway (Midtrans/Xendit).

```json
{ "transaction_id": "SIM-XXXX", "status": "sukses" }
```

Marks payment as successful/failed & updates bill status. (For production: add gateway signature verification.)

---

## Testing

```bash
php artisan test
```

Requires `sia_db_test` (PostgreSQL) database. Create once:

```bash
psql -U <user> -c "CREATE DATABASE sia_db_test;"
```

Coverage: **127 tests / 546 assertions** — covers every module (positive & negative), smoke-render of all pages for all roles, full lifecycle integration, mutation authorization, input validation, and security (SQL injection, XSS, mass-assignment).

---

## User Guide

A step-by-step guide per role is available in **[`docs/PANDUAN-PENGGUNA.md`](docs/PANDUAN-PENGGUNA.md)**.

---

## Notes & Deviations

- Built on **Laravel 13 / PHP 8.5** (initial plan stated Laravel 11) — compatible & latest.
- Redis uses **predis** client (pure PHP) so it doesn't require the phpredis extension.
- File upload uses **local disk** (`storage/app/public`).
- "Excel" export uses **CSV (UTF-8 BOM)** — opens smoothly in Excel — because phpspreadsheet doesn't support PHP 8.5 yet.
- Payments run in **simulation mode** for local development; swap `PaymentService` for real gateway integration.

---

*Built following the `SIA_Implementation_Plan.md` document. See `PROGRESS.md` for the detailed status of each module.*
