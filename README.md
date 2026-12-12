# TAR UMT Class Replacement Management System (CRMS)

**Course:** BMIT3173 Integrative Programming (Session 202609)  
**Programme & Group:** RSD — Tutorial Group 5  
**Target Organization:** Tunku Abdul Rahman University of Management and Technology (TAR UMT)  
**Tech Stack:** PHP 8.2 · Laravel 12 (MVC + Eloquent ORM) · MySQL / MariaDB · RESTful Web Services (IFA)

---

## Project Overview

The **TAR UMT Class Replacement Management System (CRMS)** is a web-based academic operations portal designed to streamline university curriculum setup, student class group enrollments, clash-free weekly timetable scheduling, physical campus venue allocation with equipment add-ons, lecturer class replacement requests, and student replacement appeals.

The application follows a **Model-View-Controller (MVC)** architecture with **Eloquent ORM** and a **Dual-Port Service-Oriented Architecture (SOA)**:
- **Port 8000 (`http://127.0.0.1:8000`)** — Web Portal Consumer (Admin, Lecturer, and Student portals).
- **Port 8001 (`http://127.0.0.1:8001/api`)** — RESTful API Provider adhering to the **Interface Agreement (IFA)** envelope (`status: S|F|E`, `requestID`, `timeStamp: YYYY-MM-DD HH:MM:SS`) authenticated via HMAC-SHA256 signed internal Bearer tokens.

---

## Group Members & Assigned Modules

| # | Student Name | Student ID | Assigned Module | Design Pattern | Key Security Practices |
| :-: | :--- | :--- | :--- | :--- | :--- |
| 1 | **Edison Wong Ka Wang** | `25WMR09826` | **Module 1:** User Identity & Course Enrollment | **Factory Method** (`app/Factories/`) | Bcrypt hashing, password policy & byte-limit rule, 5-attempt lockout, session regeneration, HttpOnly & SameSite=Strict cookies |
| 2 | **Ko Soon Lee** *(Team Leader)* | `25WMR12907` | **Module 2:** Course & Subject Management | **Facade** (`app/Facades/`) | Layered RBAC (`api.auth`, `role:admin`), HMAC-SHA256 Bearer token verification, rate limiting (`throttle:60,1`), explicit `DB::disconnect()` in `finally` blocks |
| 3 | **Choi Kah Wai** | `25WMR09822` | **Module 3:** Class Group & Timetable Scheduling | **Mediator** (`app/Mediator/`) | Eloquent parameterized queries, strict day/time whitelisting, CSRF protection & custom 419 error page |
| 4 | **Gan Jue Yu** | `25WMR01003` | **Module 4:** Campus Venue & Facility Allocation | **Decorator** (`app/Decorators/`) | Server-side capacity/date constraint validation, strict `$fillable` mass-assignment whitelists |
| 5 | **Lee Mee Liang** | `23WMR07651` | **Module 5:** Class Replacement & Appeal | **Observer** (`app/Observers/`) | Stored XSS sanitization (`strip_tags()` + Blade escaping), strict MIME/extension upload validation stored privately outside `public/` |

---

## Database & SQL Scripts

- **Complete SQL Script (Schema + Initial Seed Data):**  
  `database/sql/class_replacement_system.sql`
- **Laravel Migrations & Seeder:**  
  `database/migrations/` and `database/seeders/DatabaseSeeder.php`

---

## Local Setup & Execution Guide

### 1. Prerequisites
- PHP 8.2+ (e.g. XAMPP)
- Composer
- MySQL / MariaDB (e.g. XAMPP MySQL on `127.0.0.1:3306`)

### 2. Installation
```bash
git clone https://github.com/Lee15937/classReplacementSystem.git
cd classReplacementSystem
composer install
cp .env.example .env
php artisan key:generate
```

### 3. Database Configuration
Create an empty MySQL database named `class_replacement_system`, update your local `.env` database credentials if needed, and either:
- **Option A (SQL Script):** Import `database/sql/class_replacement_system.sql` into `class_replacement_system` via phpMyAdmin or MySQL CLI.
- **Option B (Laravel Migrations & Seeder):**
  ```bash
  php artisan migrate:fresh --seed
  ```

### 4. Run Both Dual-Port Servers
Open two terminals in the project root:

```bash
# Terminal 1 — Web Portal (Consumer)
php artisan serve --host=127.0.0.1 --port=8000

# Terminal 2 — RESTful API Provider
php artisan serve --host=127.0.0.1 --port=8001
```

Then visit `http://127.0.0.1:8000/login`.

### 5. Seeded Demo Accounts
| Role | Email | Password |
| :--- | :--- | :--- |
| **Admin** | `admin@tarc.edu.my` | `Admin@1234` |
| **Lecturer** | `tanmm@tarc.edu.my` | `Lecturer@1234` |
| **Student** | `kosl-wm23@student.tarc.edu.my` | `Student@1234` |

### 6. Automated Verification
```bash
php artisan test
```
