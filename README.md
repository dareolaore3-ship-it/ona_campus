# Ona Campus

A multi-institution campus management platform for Nigerian universities, polytechnics and
schools, built with Laravel 12. One installation serves many institutions; each has its own
staff, students, parents, academic calendar, grading scale, fees in its own currency and a
public website.

**What is in it:** admissions and registry, academic structure (faculties, departments,
programmes, sessions, terms), course registration with approvals, timetables with clash
detection, class registers, gradebook and result publication, transcripts, invoices with
bank-transfer payment verification and receipts, scholarships, parent access with student
consent, messaging, announcements, events, community discussions, hostels, library, documents,
support tickets and a data-driven public website.

The honest status of every module is in [`docs/FEATURE_INVENTORY.md`](docs/FEATURE_INVENTORY.md).

## Requirements

- PHP 8.2 or newer with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`, `intl` (recommended)
- Composer 2
- Node.js 20+ and npm (to build CSS/JS)
- MySQL 8 or MariaDB 10.6+ (SQLite also works for a quick trial)

## Windows setup with Laragon

Laragon's defaults (MySQL user `root`, empty password) match `.env.example`.

1. Start Laragon (**Start All**) so Apache/Nginx and MySQL are running.
2. Put the project in Laragon's web root, for example `C:\laragon\www\ona-campus`
   (clone it there, or copy the folder). Laragon then serves it at `http://ona-campus.test`.
3. Open **Laragon → Terminal** (it has PHP, Composer, Node and MySQL on the PATH) and run:

   ```bat
   cd C:\laragon\www\ona-campus
   copy .env.example .env
   composer install
   php artisan key:generate
   mysql -u root -e "CREATE DATABASE IF NOT EXISTS ona_campus CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   php artisan migrate --seed
   php artisan storage:link
   npm install
   npm run build
   ```

   If you already have an older Ona Campus / EduSync database from a previous run, rebuild it
   instead of `migrate --seed` (this **deletes all data** in `ona_campus`):

   ```bat
   php artisan migrate:fresh --seed
   ```

4. Open `http://ona-campus.test` (or run `php artisan serve` and open `http://127.0.0.1:8000`).

If your folder name differs, set `APP_URL` in `.env` to match the URL Laragon gives you.
Sessions, cache and queued jobs use the database, so no Redis is needed.

### Optional

- **Email:** mail goes to `storage/logs/laravel.log` by default (`MAIL_MAILER=log`), which sends
  nothing. "Email me this report" (parent academic report, student statement of result) sends a
  real email with the PDF attached only when a mail transport is configured; otherwise the page
  says email is not set up, logs it, records the attempt in `report_deliveries`, and offers the
  PDF download instead (never an error page). To send real email set, in `.env`:

  ```dotenv
  MAIL_MAILER=smtp
  MAIL_HOST=smtp.your-provider.example   # required
  MAIL_PORT=587
  MAIL_SCHEME=null                       # or smtps for port 465
  MAIL_USERNAME=your-smtp-username       # required for a remote host
  MAIL_PASSWORD=your-smtp-password
  MAIL_FROM_ADDRESS="no-reply@your-institution.example"
  MAIL_FROM_NAME="${APP_NAME}"
  ```

  then run `php artisan config:clear`. For local testing, Mailpit (`MAIL_HOST=127.0.0.1`,
  `MAIL_PORT=1025`, no username) also works. The Gmail integration is separate (see below).
- **Queue:** notifications are sent inline; if you switch on queued jobs run `php artisan queue:work`.
- **Icons:** after adding a new `<x-icon name="…">` to a view run `npm run icons:sync` (copies the
  Lucide SVG into `resources/svg/lucide`).

## Demo data and logins

`php artisan migrate --seed` (or `migrate:fresh --seed`) creates the fictional **Ona
Demonstration University** in Ado-Ekiti with five departments, a 5.0 grading scale, courses,
25 students, six lecturers, a weekly timetable, five weeks of attendance, last session's
published results, this session's invoices (some paid, some awaiting verification), notices,
events and discussions. Every person, address and phone number is invented.

All demo accounts use the password **`password`**:

| Role | Email |
|---|---|
| Platform super admin | `admin@edusync.com` |
| Institution admin | `university@edusync.com` |
| Registrar | `registrar@edusync.com` |
| Bursar | `bursar@edusync.com` |
| Lecturer (Computer Science) | `lecturer@edusync.com` |
| Student (200 level, Computer Science) | `student@edusync.com` |
| Parent of that student | `parent@edusync.com` |
| Second parent (linked to STU-2024-002) | `parent2@edusync.com` |
| Head of department (Computer Science) | `hod@edusync.com` |
| Department officer (Computer Science) | `department-officer@edusync.com` |
| Faculty officer (Science and Technology) | `faculty-officer@edusync.com` |

The demo seeders refuse to run when `APP_ENV=production`. Never seed a production database.
Change or remove every demo account before exposing an installation to the internet.

## Tests

```bash
# Fast: in-memory SQLite
php artisan test -c phpunit.sqlite.xml

# Against MySQL/MariaDB (uses a separate database; create it first)
mysql -u root -e "CREATE DATABASE IF NOT EXISTS ona_campus_testing"
php artisan test   # phpunit.xml: DB_CONNECTION=mysql, DB_DATABASE=ona_campus_testing
```

The suite includes acceptance tests for timetable, attendance, registration, results, parent
verification and finance flows, tenant-isolation tests, and a smoke test that seeds the demo and
opens every page as each role.

## Project layout

| Path | What lives there |
|---|---|
| `app/Http/Controllers` | Controllers by area (`Dashboard`, `Academics`, `Finance`, `Campus`, `Community`, …) |
| `app/Services` | Business rules: registration, grading, results workflow, billing, timetable, notifications |
| `app/Models/Concerns/BelongsToInstitution.php` | Tenant isolation for institution-owned records |
| `resources/views` | Blade views; shared UI in `resources/views/components` |
| `resources/css/app.css` | The design system (navy, white, royal blue, gold; Bricolage Grotesque + Onest) |
| `database/seeders` | Roles, demo institution and `DemoCampusSeeder` activity data |
| `docs/FEATURE_INVENTORY.md` | Module-by-module status |

## Licence and credits

Third-party assets (photographs from Wikimedia Commons, Lucide icons, Fontsource fonts) and their
licences are listed in `CREDITS.md`. Built on the Laravel framework (MIT).
