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
- **Module code:**
  - controllers: `app/Http/Controllers/ModuleN/`
  - views: `resources/views/moduleN/`
  - seeders: `database/seeders/ModuleN/`
- **Databases:**
  - `myfklab`: development. Never run `migrate:fresh`, `migrate:reset`, `migrate:rollback` or `db:wipe` against it.
  - `myfklab_testing`: tests only. `phpunit.xml` forces it, and `tests/TestCase.php` refuses any other database.
  - `myfklab_dev`: a pre-existing, unrelated database. Do not touch it.
- **Authentication:** passwords are hashed with the `hashed` cast. "Remember me" is unavailable (the schema has no `remember_token`).
- **Git:** do not commit or push without the project leader's approval.
