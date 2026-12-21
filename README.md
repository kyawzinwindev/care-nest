# CareNest

Online appointment booking for a clinic. Patients book and pay through Livewire pages, and staff
manage schedules, appointments and payments in a Filament panel at `/admin`.

Built with Laravel 13, Livewire 4, Filament 5 and Tailwind CSS. Requires PHP 8.3+ and MySQL 8+.

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install && npm run build
composer dev
```

The seeder creates demo accounts, all with the password `password`, such as `root@carenest.com` and
`patient.wilson@carenest.com`. It refuses to run in production.

## Clinic settings

These live in `config/clinic.php`.

| Variable | Purpose | Default |
|---|---|---|
| `CLINIC_TIMEZONE` | Decides "today" and whether a slot has started | `Asia/Bangkok` |
| `CLINIC_PROMPTPAY_ID` | Generates the payment QR code | none |
| `CLINIC_BANK_NAME`, `CLINIC_BANK_ACCOUNT_NAME`, `CLINIC_BANK_ACCOUNT_NUMBER` | Bank transfer details | none |
| `CLINIC_MAX_PENDING_BOOKINGS` | Unreviewed bookings allowed per patient | `3` |
| `CLINIC_CANCELLATION_NOTICE_HOURS` | Notice patients need to cancel a confirmed visit online | `24` |
| `CLINIC_PENDING_EXPIRY_HOURS` | Cancels unreviewed bookings after this long (`0` is off) | `0` |

Patients cannot complete an online booking until a PromptPay ID or bank account is set.

## Deploying

1. Back up the database.
2. Set `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`,
   `QUEUE_CONNECTION=database`, the mail settings and the clinic settings.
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
