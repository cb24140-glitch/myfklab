# CLAUDE.md — MyFKLab project instructions

MyFKLab is the BCS2243 Web Engineering group project: a Laravel 12 (PHP 8.2) and MySQL system for Faculty of Computing labs, built in four modules.

| Module | Scope |
|---|---|
| 1 | Login, User Management and Equipment Registration |
| 2 | Lab Venue and Slot Reservation |
| 3 | Hardware Borrowing and Return |
| 4 | Penalty Management |

## Database schema is FROZEN — mandatory rules

1. **The approved ERD and Data Dictionary are authoritative.** Their implemented form is documented in [docs/DATABASE_SCHEMA.md](docs/DATABASE_SCHEMA.md), including the project leader's decisions on conflicts between the two.
2. **Read `docs/DATABASE_SCHEMA.md` before implementing anything that touches the database:** models, queries, validation rules, forms, seeders or reports.
3. **The schema is frozen.** Never add, remove or rename a table or column. Never change a data type, length, primary key, foreign key, relationship, ENUM value, default or constraint. Never add a redundant column. Never edit an existing migration. All of these require **explicit approval from the project leader**.
4. **Adapt the code to the schema, never the other way round.** Do not change the database to simplify frontend or backend work.
5. **If a requirement appears to need a schema change, stop.** Explain the requirement, the proposed change and the alternatives, and wait for approval. Never change the schema silently.
6. **Use the approved names exactly**, including case, for tables, columns and ENUM values (`User`, `BorrowingVerifications`, `equipment_QrCode`, `'Lab Technical Staff'`, `'active'`). Use the constants on the models (`User::ROLES`, `LabVenue::STATUSES`, …) instead of retyping ENUM strings.
7. **Approved infrastructure tables:** only `migrations`. Sessions and cache are file-based and the queue is `sync`. Do not create the `sessions`, `cache`, `jobs` or `password_reset_tokens` tables without approval.
8. After any database-related change, run `php artisan test`. `tests/Feature/Database/ApprovedSchemaTest.php` fails on any schema drift.

## Working conventions

- **Shared models** live in `app/Models/`, one per table. Never duplicate an entity inside a module. Each model sets its approved `$table` and `$primaryKey`. Only `User` uses timestamps; only `User` and `Equipment` use `SoftDeletes`.
- **Module code (owned by that module's developer):**
  - controllers: `app/Http/Controllers/ModuleN/`
  - form requests: `app/Http/Requests/ModuleN/`
  - services: `app/Services/ModuleN/`
  - views: `resources/views/moduleN/`
  - routes: `routes/moduleN.php`
  - seeders: `database/seeders/ModuleN/`
  - tests: `tests/Feature/ModuleN/`
- **Module 1 contracts for other modules** are in [docs/INTEGRATION.md](docs/INTEGRATION.md). Use `BorrowingEligibility`, `EquipmentAvailability` and `EquipmentQr` instead of reading or writing Module 1 tables directly.
- **Databases:**
  - `myfklab`: development. Never run `migrate:fresh`, `migrate:reset`, `migrate:rollback` or `db:wipe` against it.
  - `myfklab_testing`: tests only. `phpunit.xml` forces it and forces `DB_URL` empty. `tests/TestCase.php` refuses to run unless the connection resolves to exactly `myfklab_testing` on a local host and an allowed port, with no URL and no cached configuration. Never weaken this guard.
  - `myfklab_dev`: a pre-existing, unrelated database. Do not touch it.
- **Authentication:** passwords are hashed with the `hashed` cast. "Remember me" is unavailable (the schema has no `remember_token`). Rules and route protection are in [docs/AUTHENTICATION.md](docs/AUTHENTICATION.md).
- **Git:** do not commit or push without the project leader's approval.

## Shared workspace infrastructure

The signed-in workspace is shared by all four modules and maintained by the project leader. It is **not** Module 1 code, even though it was built alongside Module 1. Full guide: [docs/WORKSPACE.md](docs/WORKSPACE.md).

- **Shared folders (do not modify from a module; ask the project leader):**
  - `app/Http/Controllers/Workspace/` and `resources/views/workspace/` (dashboards);
  - `app/Http/Middleware/`;
  - `app/Support/` (including `app/Support/Workspace/`);
  - `resources/views/components/` (`layouts/`, `shell/`, `ui/`, `auth/`) and `resources/views/errors/`;
  - `resources/css/design-system/` and `resources/js/shell/`, `resources/js/motion/`;
  - `routes/web.php`;
  - `config/navigation.php` and `config/workspace.php` (modules change only their own entries, reviewed by the project leader).
- **Routes:** `routes/web.php` holds sign-in, `/home` and the three role dashboards, and requires each `routes/moduleN.php` inside the `auth` group. Module routes are named `mN.…` and restricted with the `role:` middleware using `User::ROLE_*` constants. A hidden menu item does not protect a page; the middleware does.
- **Navigation:** register menu items in `config/navigation.php`, one list per role keyed by `User::ROLES`. An item whose route is `null` or not yet registered is hidden.
- **Dashboards:** each role has one dashboard (`student.dashboard`, `staff.dashboard`, `admin.dashboard`). Modules never build their own dashboard. They add a class implementing `App\Support\Workspace\DashboardSection` under `dashboard_sections` in `config/workspace.php`. For bell notifications, they add an `App\Support\Workspace\AttentionSource` under `attention`. Both compute from real records; there are no notification tables and no placeholder figures.
- **Components:** pages use `<x-layouts.workspace title="…" current="…">` and the shared `x-ui.*` components (`page-header`, `card`, `button`, `field`, `input`, `badge`, `asset-tag`, `notice`, `empty-state`, `pagination`, …). Lists filter with a GET form so the URL keeps the filters. Do not create per-module copies of layouts or components.
