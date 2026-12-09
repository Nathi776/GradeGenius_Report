# GradeGenius

GradeGenius is a Laravel application for learners, parents, and teachers to review academic progress, record assessments, and plan study sessions.

## Local setup

1. Install PHP and Composer dependencies with `composer install`.
2. Copy `.env.example` to `.env`, set `APP_KEY` with `php artisan key:generate`, and configure a database.
3. Set a strong, private `TEACHER_REGISTRATION_CODE` in the environment. Teacher self-registration is disabled when this value is missing; never commit the invite code.
4. Run `php artisan migrate`.
5. Install frontend dependencies with `npm ci` and build assets with `npm run build`.
6. Run the application with `php artisan serve`.

Reports default to the latest academic year with recorded marks and identify that year in the report. The demo-report fallback is enabled locally and disabled in production by default. When shown, sample results are explicitly marked as demonstration data and are not official school records. Set `REPORTS_DEMO_FALLBACK` only when intentionally changing this behavior.

## Background processing

The queue uses the configured Laravel queue connection. Run a worker with `php artisan queue:work` to process queued mail and other queued jobs. In production, keep a worker process supervised.

Scheduled cleanup includes student activity retention and notification pruning. Run the scheduler every minute in production with `php artisan schedule:run`; `php artisan schedule:work` is available for local development.

## Assessment history note

New assessment records keep their own question-count snapshots, so corrections adjust subject totals by the difference rather than adding the same assessment twice. Existing assessments predate these snapshots; their historical question counts cannot be reconstructed reliably. Correcting one of those legacy marks therefore leaves its aggregate question totals unchanged, and affected reports display a reconciliation notice.

## Tests

Run the PHPUnit suite with `php artisan test`.
