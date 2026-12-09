# TAR UMT Class Replacement Management System (CRMS) — Team Integration Guide

**Course:** BMIT3173 Integrative Programming (Practical Group 5, Group 2)  
**GitHub Repository:** `https://github.com/Lee15937/classReplacementSystem.git`  
**Database:** `class_replacement_system` (MySQL via XAMPP)

---

## 0. GitHub Setup & How to Upload Your Code (READ FIRST!)

> **IMPORTANT TEAM RULE:** **NEVER push directly to `main`!**  
> Always work on your own module branch and submit a **Pull Request (PR)** on GitHub so we can test before merging and easily revert if anything breaks.

### Step A — First-Time Clone & Local Setup
```bash
# 1. Clone the repository
git clone https://github.com/Lee15937/classReplacementSystem.git
cd classReplacementSystem

# 2. Install PHP dependencies
composer install

# 3. Create your local .env file and generate app key
copy .env.example .env
php artisan key:generate

# 4. In phpMyAdmin (XAMPP), create an empty database named: class_replacement_system
# 5. Run migrations & seeders (creates all 20 tables + sample TAR UMT data)
php artisan migrate:fresh --seed
```

### Step B — Create Your Own Feature Branch Before Coding
Pick **your assigned branch name** below:

| Member | Module | Branch Name |
| :--- | :--- | :--- |
| Edison Wong Ka Wang (`25WMR09826`) | Module 1 — User & Enrollment | `module-1-user` |
| Ko Soon Lee (`25WMR12907`) | Module 2 — Course & Subject | *(Completed on `main`)* |
| Choi Kah Wai (`25WMR09822`) | Module 3 — ClassGroup & Timetable | `module-3-timetable` |
| Gan Jue Yu (`25WMR01003`) | Module 4 — Venue & Allocation | `module-4-venue` |
| Lee Mee Liang (`23WMR07651`) | Module 5 — Replacement & Appeal | `module-5-replacement` |

```bash
# Always pull the latest main first, then switch to your own branch
git checkout main
git pull origin main
git checkout -b <your-branch-name>
```

### Step C — Where to Put Your Files (Zero Merge Conflicts)
| Module | Controllers | Design Pattern Folder | Blade Views |
| :--- | :--- | :--- | :--- |
| **M1 (Edison)** | `app/Http/Controllers/UserModule/` | `app/Factories/` | `resources/views/admin/userModule/`, `lecturer/`, `student/` |
| **M2 (Ko Soon Lee)** | `app/Http/Controllers/CourseModule/` | `app/Facades/` + `app/Services/CourseModule/` | `resources/views/admin/courseModule/` |
| **M3 (Choi Kah Wai)** | `app/Http/Controllers/TimetableModule/` | `app/Mediator/` | `resources/views/admin/timetableModule/` |
| **M4 (Gan Jue Yu)** | `app/Http/Controllers/VenueModule/` | `app/Decorators/` | `resources/views/admin/venueModule/` |
| **M5 (Lee Mee Liang)** | `app/Http/Controllers/ReplacementModule/` | `app/Observers/` | `resources/views/admin/replacementModule/` |

* Only add your own module routes under your own commented section in `routes/web.php` and `routes/api.php`.
* All pages must extend `@extends('layouts.app')` so they automatically inherit the **TAR UMT University Portal UI** (`public/css/tarumt-crms.css`).
* **Do NOT commit `.env`** (already ignored by `.gitignore`) and **do NOT edit other teammates' folders or break pre-built read-only APIs**.

### Step D — How to Upload (Push) Your Work to GitHub
```bash
# 1. Check which files you modified (verify .env is NOT listed)
git status

# 2. Stage and commit your module changes
git add .
git commit -m "Module X: describe what you implemented"

# 3. Push to YOUR OWN branch (NOT main!)z
git push origin <your-branch-name>
```
4. Open `https://github.com/Lee15937/classReplacementSystem` → click **"Compare & pull request"** → set base branch to `main` → write a short summary of what you added → click **"Create pull request"**.
5. Notify the team chat so we can review, test (`php artisan test`), and merge into `main`.

---

## 1. Quick Start (Dual-Port Architecture)

1. Ensure XAMPP Apache + MySQL are running, and create an empty database named `class_replacement_system` in phpMyAdmin.
2. Copy `.env.example` to `.env` (if not present) and verify DB + internal API settings:
   - `DB_DATABASE=class_replacement_system`
   - `API_BASE_URL=http://127.0.0.1:8001/api`
   - `INTERNAL_API_SECRET=crms-tarumt-internal-hmac-secret-2026`
3. Run migrations & seeders (or import `database/sql/class_replacement_system.sql`):
   ```bash
   php artisan migrate:fresh --seed
   ```
4. Open **two terminals** inside `ClassReplacementSystem/`:
   - **Terminal 1 (Web Application Consumer — Port 8000):**
     ```bash
     php artisan serve --port=8000
     ```
   - **Terminal 2 (REST Web Service Provider — Port 8001):**
     ```bash
     php artisan serve --port=8001
     ```
5. Visit `http://127.0.0.1:8000/login`.

### Seeded Demo Accounts (Password for all: `Password@123`)
| Role | User ID | Email |
| :--- | :--- | :--- |
| Admin | `U0001` | `admin@tarumt.edu.my` |
| Lecturer | `U0002` | `tanml@tarumt.edu.my` |
| Lecturer | `U0003` | `chongks@tarumt.edu.my` |
| Student | `U0005` | `kosl-wm23@student.tarumt.edu.my` |
| Student | `U0006` | `edisonwkw@student.tarumt.edu.my` |

---

## 2. Shared Infrastructure Already Provided

- **All 10 Database Tables & Seeders** (including Tutor Review Point #1 fix: `course_enrollments.classGroupId` FK linking students directly to `class_groups` for accurate clash checks).
- **All 11 Eloquent ORM Models** in `app/Models/` with string primary keys (`U0001`, `C0001`, `S0001`, `CS0001`, `CG0001`, `CE0001`, `V0001`, `T0001`, `R0001`, `VA0001`, `RA0001`) and object relationships.
- **IFA Standard Helper** (`app/Support/IfaResponse.php`): Enforces mandatory `status` (`S`/`F`/`E`), `requestID`, and `timeStamp` (`YYYY-MM-DD HH:MM:SS`).
- **API Authentication & RBAC** (`app/Support/InternalApiToken.php`, `ApiAuth` middleware, `RoleMiddleware`): Use `InternalApiToken::generate($role, $userId)` when calling Port 8001 APIs from your module.
- **Complete SQL Dump**: `database/sql/class_replacement_system.sql`.

---

## 3. Team-Wide Design Pattern Folders & Teammate TODOs

Each member owns a dedicated top-level Design Pattern folder inside `app/` so Git branches never conflict:
- **Module 1 (Edison Wong):** `app/Factories/` (Factory Method)
- **Module 2 (Ko Soon Lee):** `app/Facades/` + `app/Services/CourseModule/` (Facade)
- **Module 3 (Choi Kah Wai):** `app/Mediator/` (Mediator)
- **Module 4 (Gan Jue Yu):** `app/Decorators/` (Decorator)
- **Module 5 (Lee Mee Liang):** `app/Observers/` (Observer)

> **Important DB Naming Rule:** All live migrations and Eloquent models use **camelCase** column names (`userId`, `courseId`, `subjectId`, `courseSubjectId`, `classGroupId`, `enrollmentId`, `venueId`, `timetableId`, `replacementId`, `allocationId`, `appealId`). Always follow the existing columns in `database/migrations/` and `app/Models/`.

### Module 1 — User Identity & Course Enrollment (`Edison Wong Ka Wang · 25WMR09826`)
- **Already Provided:**
  - Models: `User`, `CourseEnrollment` (with `classGroupId` FK)
  - Working Login/Logout (`app/Http/Controllers/UserModule/LoginController.php`)
  - Working read-only IFA APIs in `UserController.php` (consumed by Module 2 & 3):
    - `GET /api/users/lecturers`, `GET /api/users/{id}`
    - `GET /api/enrollments/course-counts`, `GET /api/enrollments/byCourse/{courseId}`, `GET /api/enrollments/byClassGroup/{groupId}`, `GET /api/enrollments/student/{id}`
  - Starter Pattern & Views: `app/Factories/UserAccountFactory.php`, `resources/views/admin/userModule/index.blade.php`, `lecturer/dashboard.blade.php`, `student/dashboard.blade.php`
- **What You Need to Implement:**
  1. Complete **Factory Method Pattern** (`UserAccountInterface`, `AdminAccount`, `LecturerAccount`, `StudentAccount` in `app/Factories/`).
  2. Full User CRUD + Course & ClassGroup Enrollment assignment UI.
  3. Forgot Password / Reset Confirmation workflow & Enrollment Analytics dashboard.
  4. Consume Module 2's `GET /api/courses` & Module 3's `GET /api/classGroups` APIs.
  5. Keep the pre-built read-only IFA endpoints compatible with Module 2!

### Module 2 — Course & Subject Module (`Ko Soon Lee · 25WMR12907`) — COMPLETE
- **Facade Pattern:** `app/Facades/CourseSubjectManagementFacade.php` + 5 subsystems in `app/Services/CourseModule/` (`CourseService`, `SubjectService`, `CourseSubjectService`, `EnrollmentApiClient`, `TimetableApiClient`).
- **Exposed IFA APIs (for teammates to consume on Port 8001):**
  - `GET /api/courses`, `GET /api/courses/{courseId}`, `POST /api/courses`, `PUT /api/courses/{courseId}`
  - `GET /api/subjects`, `GET /api/subjects/{subjectId}`, `POST /api/subjects`, `PUT /api/subjects/{subjectId}`
  - `GET /api/subject/byCourseSubject/{courseSubjectId}`
  - `GET /api/courseSubject`, `GET /api/courseSubject/fetchCourseSubjectWithForeignKeys?courseId=C0001&subjectId=S0001`, `GET /api/courseSubjects/byCourse/{courseId}`, `GET /api/courseSubject/{courseSubjectId}`, `POST /api/courseSubject`, `PUT /api/courseSubject/{courseSubjectId}`

### Module 3 — Class Group & Timetable Scheduling (`Choi Kah Wai · 25WMR09822`)
- **Already Provided:**
  - Models: `ClassGroup` (with `students()` relationship via `course_enrollments.classGroupId`), `Timetable`
  - Working read-only IFA APIs in `TimetableController.php` (consumed by Module 2 & 5):
    - `GET /api/classGroups`, `GET /api/timetables/course-subject-counts`, `GET /api/timetables/byCourseSubject/{courseSubjectId}`
    - `GET /api/timetables/group/{groupId}`, `GET /api/timetables/lecturer/{lecturerId}`, `GET /api/timetables/{id}`
  - Starter Pattern & View: `app/Mediator/SchedulingMediatorInterface.php`, `app/Mediator/TimetableMediator.php`, `resources/views/admin/timetableModule/index.blade.php`
- **What You Need to Implement:**
  1. Complete **Mediator Pattern** (`TimetableMediator`) coordinating clash checks across Lecturer, Venue, and Students in the target `ClassGroup`.
  2. Full ClassGroup CRUD & Timetable scheduling UI (including Lecturer & Student timetable views).
  3. Consume Module 1 (`/api/users/lecturers`, `/api/enrollments/byClassGroup/{groupId}`), Module 2 (`/api/courseSubject`), and Module 4 (`/api/venues/available-slots`) APIs.

### Module 4 — Campus Venue & Facility Allocation (`Gan Jue Yu · 25WMR01003`)
- Module 4 inventory CRUD and availability-matrix work is outside the current Module 5 implementation.
- Module 5 uses the shared venue availability/allocation service to check room conflicts and reserve a room when a replacement is approved. The IFA allocation endpoint remains available for inter-module callers.

### Module 5 — Class Replacement & Appeal (`Lee Mee Liang · 23WMR07651`)
- **Implemented:**
  - Lecturer replacement requests, admin approval/rejection, student clash/medical appeals, a personal appeal tracker, and searchable/paginated admin review with private evidence downloads.
  - `ReplacementAppealObserver` records audit events, notifies admins/students through database notifications, and syncs per-student replacement roster assignments and headcount after decisions.
  - Approved replacements receive one roster row per active enrollee. An approved appeal marks that student `excused`; a rejected appeal leaves the student `assigned`.
  - IFA APIs include `GET /api/replacements`, `GET /api/replacements/{id}`, and both `GET /api/appeals/byStudent/{studentId}` and the legacy `/api/appeals/student/{studentId}` route.
  - Replacement requests verify lecturer ownership through Module 3's `GET /api/timetables/{id}` endpoint. Venue approval invokes the shared Module 4 availability/allocation service inside the same transaction so approval and room locking remain atomic; `POST /api/venues/allocate` remains available to other modules.
- **Verification limitation:** Timetables are recurring weekly slots and there is no cancellation-occurrence source in the current schema. The form checks lecturer ownership and that the missed date matches the timetable weekday; administration must confirm that the class was cancelled.
- **XSS defense:** Appeal reasons and admin remarks are sanitized with `strip_tags()` and rendered using Blade's escaped `{{ }}` output.
- **Evidence security:** Uploads are limited to PDF/JPG/PNG (5 MB), checked using content-based MIME validation, stored under `storage/app/private`, and downloaded only through the admin evidence route. The private directory is outside the public web root.

---

## 4. Coding & Submission Checklist (Assignment Rubric Reminder)
- Add `@author Your Full Name (Student ID)` header comment in every file you edit or create.
- Use **Eloquent ORM** for all database queries (strict MVC — mandatory).
- Use `IfaResponse::success()` / `fail()` / `error()` on every REST API endpoint.
- Always include `finally { DB::disconnect(); }` in API controllers.
- **Before Final Submission (Sunday, 13th December 2026 — Week 6):**
  1. **GitHub:** Push your final tested code on your module branch and open a Pull Request into `main`.
  2. **Google Drive (Group Leader uploads):** Complete combined Laravel project + updated `database/sql/class_replacement_system.sql`.
  3. **Google Classroom (Individual):** Submit your own Individual Report PDF (renamed with your full name) including the completed **AI Usage Disclosure Form**, covering PHP & MySQL, Design Patterns, Secure Coding Practices, and Web Service Technologies.
