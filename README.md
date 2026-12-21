# CareNest - Online Appointment Management System

CareNest is a web-based appointment management system designed to streamline scheduling workflows for both patients and healthcare administrators. Built on the TALL stack, the application delivers dynamic, real-time interface updates without requiring full page reloads.

---

## Key Features

### For Patients & Users
- **Real-Time Booking:** Schedule, reschedule, or cancel appointments dynamically with instant availability checks.
- **Interactive Calendar:** View available time slots and practitioner schedules through a responsive calendar interface.
- **Automated Notifications:** Receive instant feedback and status updates for appointment confirmations and updates.
- **Medical History & Dashboard:** Manage upcoming visits, view past appointment history, and update personal profile details.

### For Administrators & Staff
- **Doctor & Staff Management:** Organize practitioner schedules, working hours, and department allocations.
- **Appointment Queue Control:** Approve, reject, or reassign incoming booking requests in real time.
- **Role-Based Access Control:** Manage operational permissions for doctors, administrative staff, and system administrators.

---

## Tech Stack

- **Framework:** [Laravel 13.x](https://laravel.com/)
- **Frontend Interactivity:** [Livewire 4.x](https://livewire.laravel.com/) & [Alpine.js](https://alpinejs.dev/)
- **Styling & UI:** [Tailwind CSS](https://tailwindcss.com/)
- **Database:** MySQL

---

## System Requirements

- **PHP:** >= 8.3
- **Composer:** >= 2.x
- **Node.js:** >= 18.x & NPM
- **Database:** MySQL 8.0+ 

---

## Installation & Setup

Follow these steps to set up the project locally.

### 1. Repository Setup
Clone the repository and navigate into the project directory:

git clone https://github.com/kyawzinwindev/CareNest.git
cd CareNest

### 2. Dependency Installation
Install backend PHP packages and frontend JavaScript dependencies:

composer install
npm install

### 3. Environment Configuration
Duplicate the example environment file and generate the application key:

cp .env.example .env
php artisan key:generate

Configure your database connection in the `.env` file:

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=carenest_db
DB_USERNAME=root
DB_PASSWORD=

### 4. Database & Storage Migration
Run database migrations along with seeders (if available), and link the storage directory:

php artisan migrate --seed
php artisan storage:link

The seeder adds sample data for a demo. Every account uses the password `password`:

| Role | Email |
|---|---|
| Patient | `patient.wilson@carenest.com` |
| Doctor | `doctor.smith@carenest.com` |
| Admin | `admin@carenest.com` |
| Root | `root@carenest.com` |

Patients sign in at `/login` and staff at `/admin/login`. `.env.example` turns demo mode on, so
bookings can be completed with a sample receipt and no real payment.

### 5. Compile Assets & Run Development Server
Build frontend assets and start the local Laravel development server:

npm run dev
php artisan serve

Access the application at http://127.0.0.1:8000.

---

## Project Architecture & Highlights

CareNest leverages the TALL stack to maintain high performance with minimal complexity:
- **Livewire Components:** Form validation, appointment calendar updates, and filtering operate reactivity without custom JavaScript API pipelines.
- **Alpine.js Utility:** Manages localized UI state such as dropdowns, modals, and mobile navigation menus directly in the DOM.
- **Tailwind CSS:** Provides a cohesive, responsive design tailored for accessible medical dashboards.

---

## Clinic settings

These live in `config/clinic.php`.

| Variable | Purpose | Default |
|---|---|---|
| `CLINIC_TIMEZONE` | Decides "today" and whether a slot has started | `Asia/Bangkok` |
| `CLINIC_DEMO_MODE` | Lets reviewers book with a sample receipt. Ignored in production unless the next setting is on | `false` |
| `CLINIC_DEMO_IN_PRODUCTION` | Allows demo mode and the sample data when `APP_ENV=production` | `false` |
| `CLINIC_PHONE`, `CLINIC_EMAIL`, `CLINIC_MESSENGER_URL` | Contact buttons for patients | hidden |
| `CLINIC_NAME`, `CLINIC_CONTACT` | Printed on medical records | sample text |
| `CLINIC_PROMPTPAY_ID` | Generates the payment QR code | none |
| `CLINIC_BANK_NAME`, `CLINIC_BANK_ACCOUNT_NAME`, `CLINIC_BANK_ACCOUNT_NUMBER` | Bank transfer details | none |
| `CLINIC_REQUIRE_STAFF_MFA` | Forces staff to use an authenticator app | `false` |
| `CLINIC_MAX_PENDING_BOOKINGS` | Unreviewed bookings allowed per patient | `3` |
| `CLINIC_CANCELLATION_NOTICE_HOURS` | Notice patients need to cancel a confirmed visit online | `24` |
| `CLINIC_PENDING_EXPIRY_HOURS` | Cancels unreviewed bookings after this long (`0` is off) | `0` |

Patients cannot complete an online booking until a PromptPay ID or bank account is set.

## Publishing a public showcase

If the host needs `APP_ENV=production`, set both `CLINIC_DEMO_MODE=true` and
`CLINIC_DEMO_IN_PRODUCTION=true`, then run `php artisan migrate --seed --force` on an empty database.
Anyone can sign in with the accounts above, including as root, so never enter real patient data there.

## Deploying

1. Back up the database.
2. Set `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`,
   `CLINIC_DEMO_MODE=false`, `CLINIC_DEMO_IN_PRODUCTION=false`, `QUEUE_CONNECTION=database`,
   the mail settings and the clinic settings.
3. Run `php artisan migrate --force`. It stops and names the rows if existing data breaks a new rule.
4. Run `php artisan receipts:secure` once to move old receipts out of public storage.
5. On a new installation, run `php artisan clinic:create-root`.
6. Keep `php artisan queue:work` running, and run `php artisan schedule:run` every minute from cron.

Audit log contents are encrypted with `APP_KEY`. Losing that key makes them unreadable.

## Appointment rules

- `pending` can become `confirmed` or `cancelled`; `confirmed` can become `finished` or `cancelled`.
- `finished` and `cancelled` records cannot be changed.
- A slot has at most one appointment that is not cancelled. The database enforces this.
- Status changes go through `AppointmentTransitionService`, which locks the row first.

## Tests

```bash
composer test
```

Tests use in-memory SQLite locally. CI runs them on MySQL, because SQLite ignores row locks.

---

## Author

**Kyaw Zin Win**
- GitHub: [@kyawzinwindev](https://github.com/kyawzinwindev)

---

## License

This project is open-sourced software licensed under the [MIT License](LICENSE).
