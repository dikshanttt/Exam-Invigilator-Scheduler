# Examination Invigilator Scheduling System

A web-based college administration application for managing teacher records, examination halls, examination schedules, manual invigilator duty assignments, conflict validation, and printable duty rosters.

> **Access & Security Notice:**
> This application does **not** require authentication and opens the Dashboard directly at `/`. Access is unrestricted to anyone who can reach the running server, as it is designed for controlled local environments and academic demonstration. Basic defensive practices (PDO prepared statements, CSRF tokens, server-side input validation, and HTML output escaping) remain active.

> **Database Setup Note:**
> PostgreSQL database creation, schema execution, credential configuration, and live connection verification must be performed manually by the project owner. No live PostgreSQL connection has been tested during development. The `admin` table in `database/schema.sql` remains unused in the database.

---

## Objectives

- Maintain a centralized directory of teaching staff and examination halls.
- Schedule examinations without hall time-slot overlaps.
- Assign invigilators manually while enforcing academic and scheduling rules (active status, no duplicate assignments, no overlapping duties, and no own-subject invigilation).
- Preserve historical assignment and examination records through safe cancellation and deactivation.
- Generate clean, printable examination-wise rosters and teacher-wise duty reports.

---

## Technology Stack

| Component | Technology |
|---|---|
| Backend | PHP 8.4 |
| Database | PostgreSQL 18 |
| Database Connectivity | PDO PostgreSQL (`pdo_pgsql`) |
| Frontend | HTML5, CSS3, Vanilla JavaScript |
| Local Development Server | PHP Built-in Development Server |

---

## Features

- **Direct Dashboard Access**: Opening `/` loads the administration dashboard immediately with live summary counts (active teachers, active halls, scheduled examinations, active assignments), upcoming examinations, recent duty assignments, and quick navigation.
- **Teacher Management**: Add, search, view duty history, edit, and deactivate/reactivate teachers while preserving historical duty records.
- **Examination Hall Management**: Add, search, edit, and deactivate/reactivate halls with unique hall names and positive capacity validation.
- **Examination Schedule Management**: Create, filter by date, search, edit, and cancel examinations with active hall checks and hall time-overlap validation (`existing_start < new_end AND new_start < existing_end`).
- **Invigilator Assignment**: Manual assignment with 5 server-side validation rules:
  1. Teacher must exist and be `Active`.
  2. Examination must exist and be `Scheduled`.
  3. No duplicate active assignment for the same teacher and examination.
  4. No time conflict with another active duty on the same examination date.
  5. Teacher cannot invigilate an examination matching their own subject (case-insensitive, whitespace-trimmed).
- **Printable Reports**:
  - **Examination-Wise Duty Roster**: Printable roster listing subject, date, time, hall, and assigned invigilators with departments.
  - **Teacher-Wise Duty Report**: Filterable by teacher and date range, displaying duty records, statuses, and active duty counts.

---

## Folder Structure

```text
Exam-Invigilator-Scheduler/
├── admin/
│   └── dashboard.php
├── assignments/
│   ├── add.php
│   ├── cancel.php
│   └── index.php
├── config/
│   ├── app.php
│   └── database.php
├── database/
│   ├── schema.sql
│   └── seed.sql
├── examinations/
│   ├── add.php
│   ├── cancel.php
│   ├── edit.php
│   └── index.php
├── halls/
│   ├── add.php
│   ├── edit.php
│   ├── index.php
│   └── status.php
├── includes/
│   ├── csrf.php
│   ├── footer.php
│   ├── functions.php
│   ├── header.php
│   └── sidebar.php
├── public/
│   ├── assets/
│   │   ├── css/
│   │   │   └── style.css
│   │   └── js/
│   │       └── script.js
│   └── index.php
├── reports/
│   ├── examination_roster.php
│   └── teacher_duties.php
├── teachers/
│   ├── add.php
│   ├── delete.php
│   ├── edit.php
│   ├── index.php
│   └── view.php
├── tests/
│   └── validation_test.php
├── .env
├── .env.example
├── .gitignore
├── composer.json
├── index.php
└── README.md
```

---

## Requirements

- **PHP**: 8.4 or higher
- **PostgreSQL**: 18 (or compatible PostgreSQL version supporting the schema)
- **Required PHP Extensions** (enable in `php.ini` if disabled):
  - `pdo`
  - `pdo_pgsql`
  - `mbstring`
  - `session`

---

## Manual Setup & Configuration Instructions

### 1. Create the PostgreSQL Database

Open `psql` or pgAdmin and create the database manually:

```sql
CREATE DATABASE exam_invigilator_db;
```

### 2. Execute `schema.sql` and `seed.sql`

Run the schema script first, then optionally load the sample seed data:

```bash
psql -U postgres -d exam_invigilator_db -f database/schema.sql
psql -U postgres -d exam_invigilator_db -f database/seed.sql
```

*(Alternatively, copy and execute the contents of `database/schema.sql` and `database/seed.sql` inside pgAdmin's Query Tool.)*

### 3. Configure Database Credentials

Open `.env` in the project root (copied from `.env.example`) and replace the placeholders with your actual PostgreSQL credentials:

```env
DB_HOST=127.0.0.1
DB_PORT=5432
DB_NAME=exam_invigilator_db
DB_USER=postgres
DB_PASS=your_actual_password
```

Default fallback placeholders are also located in `config/database.php`.

### 4. Start the PHP Built-in Development Server

Run the server pointing to the `public` directory:

```bash
php -S localhost:8000 -t public
```

### 5. Access the Application

Open a browser and visit:

```text
http://localhost:8000/
```

The application opens the Dashboard directly with no login required.

---

## Offline Validation Tests

You can run the offline helper/validation tests (does not connect to PostgreSQL) with:

```bash
php tests/validation_test.php
```
