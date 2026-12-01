# Farm Worker Task Record System

A Laravel application for managing farm workers, assigning tasks, updating task status, and monitoring pending and completed work.

## Install dependencies

Use PHP 8.5 and MySQL. The submission ZIP includes `vendor/` and built frontend assets, so you can continue directly to database setup after extracting it.

For a source checkout without `vendor/`, install the PHP dependencies with Composer:

```bash
composer install
```

## Database setup

The database schema is defined in `database/migrations`. Create all application tables with Laravel migrations:

```bash
php artisan migrate
```

For a fresh checkout, copy `.env.example` to `.env` and run `php artisan key:generate` first. The default connection uses MySQL at `127.0.0.1:3306`, with database `laravel` and username `root`. Start MySQL in XAMPP, create the database if it does not exist, and adjust the `DB_*` settings in `.env` for your local credentials before migrating. Run Artisan with PHP 8.5; XAMPP's bundled PHP may be older than the application supports.

The migrations create users, password reset tokens, sessions, workers, tasks, cache, and queue tables, including their indexes and the task-to-worker foreign key. Running `php artisan migrate` again applies only pending migrations and preserves existing records.

To check migration status:

```bash
php artisan migrate:status
```

For optional demo data in local development:

```bash
php artisan migrate --seed
```

Demo seeding is limited to local and testing environments. A normal `php artisan migrate` creates the schema without inserting demo records.

## Run the application

```bash
php artisan serve --no-interaction
```

Register an account through the application, or run the optional demo seeder described above. All signed-in accounts share access to the farm's workers and tasks.

After demo seeding, the demo manager sign-in is:

- Email: `fieldwork.manager@gmail.com`
- Password: `password`

## Frontend assets

The submission ZIP includes built frontend assets. To rebuild them after making frontend changes, install Node.js and npm, then run:

```bash
npm ci
npm run build
```

## Public REST API

The system provides two public, read-only REST endpoints. Both query the application's database and return JSON without requiring login, registration, an API key, or a CSRF token.

| Method and endpoint | Business process and returned data |
| --- | --- |
| `GET /api/v1/workers` | Farm Worker Management: worker IDs, names, roles, active status, and total/open/completed assignment counts. |
| `GET /api/v1/tasks` | Task Assignment and Task Monitoring: task details, assigned/due dates, status, overdue indicators, assigned worker details, and a farm-wide completion summary. |

Worker email addresses, phone numbers, and account credentials are not published. Worker search also excludes private contact information.

### Query parameters

Both endpoints accept `search`, `page` (starting at 1), and `per_page` (1–100, default 15).

- Workers: `search` matches names or roles; `status` accepts `active` or `inactive`.
- Tasks: `search` matches task titles, descriptions, or assigned worker names/roles; `status` accepts `pending`, `in_progress`, or `completed`; `worker_id` filters by the assigned worker; `due` accepts `overdue`, `today`, `this_week`, or `this_month`.

Omit a filter to include all records. Search and filters can be combined. Overdue filtering excludes completed tasks. Responses contain a `data` array plus pagination `links` and `meta`. The task response also contains a top-level `summary` with `total_tasks`, `pending_tasks`, `in_progress_tasks`, `completed_tasks`, and `completion_percentage`. This summary covers all farm tasks, including records outside the current filters or page; an empty database reports zero completion.

After starting the application, examples are:

```bash
curl -H "Accept: application/json" "http://localhost:8000/api/v1/workers?status=active"
curl -H "Accept: application/json" "http://localhost:8000/api/v1/tasks?status=pending&due=overdue"
```

Example worker item inside `data`:

```json
{
  "id": 1,
  "name": "Grace Achieng",
  "role": "Harvester",
  "is_active": true,
  "tasks_count": 2,
  "open_tasks_count": 1,
  "completed_tasks_count": 1
}
```

Example task item inside `data`:

```json
{
  "id": 1,
  "title": "Harvest tomatoes",
  "description": "Pick ripe tomatoes in field A.",
  "assigned_date": "2026-11-29",
  "due_date": "2026-12-01",
  "status": "pending",
  "is_overdue": false,
  "worker": {
    "id": 1,
    "name": "Grace Achieng",
    "role": "Harvester",
    "is_active": true
  }
}
```

Successful requests return HTTP 200. Invalid query parameters return HTTP 422 with JSON validation errors. These endpoints only support reading; POST, PUT, PATCH, and DELETE requests return HTTP 405 without changing records. Login and registration remain browser features and are not part of this API.

## Tests

```bash
php vendor/bin/phpunit
```

The test configuration uses an isolated in-memory SQLite database. The suite includes worker/task CRUD, authentication, account management, search, monitoring summaries, validation, and CSRF protection tests.
