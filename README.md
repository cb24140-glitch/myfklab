# MyFKLab

MyFKLab is the lab management system for the Faculty of Computing (BCS2243 Web Engineering group project), built with Laravel 12, PHP 8.2 and MySQL.

| Module | Scope | Owner branch |
|---|---|---|
| 1 | Login, User Management and Equipment Registration | `feature/m1-eyad` |
| 2 | Lab Venue and Slot Reservation | `feature/m2-zafran` |
| 3 | Hardware Borrowing and Return | `feature/m3-haziq` |
| 4 | Penalty Management | `feature/m4-hiqal` |

## Developer guides

Read these before building a module:

| Guide | What it covers |
|---|---|
| **[docs/INTEGRATION.md](docs/INTEGRATION.md)** | How Modules 2–4 use Module 1: users and roles, account approval versus borrowing eligibility, equipment, availability and QR references, table ownership |
| [docs/WORKSPACE.md](docs/WORKSPACE.md) | The shared workspace: layout, navigation, routes, dashboard sections, notifications, components |
| [docs/AUTHENTICATION.md](docs/AUTHENTICATION.md) | Sign-in rules, sessions and route protection |
| [docs/DATABASE_SCHEMA.md](docs/DATABASE_SCHEMA.md) | The approved, frozen database schema |
| [DESIGN.md](DESIGN.md), [PRODUCT.md](PRODUCT.md) | Design system and product principles |

## ⚠️ Database rules (read before you code)

The database is the implemented form of our **approved ERD and Data Dictionary**, and it is **frozen**.

- The full structure, relationships, module ownership and recorded decisions are in **[docs/DATABASE_SCHEMA.md](docs/DATABASE_SCHEMA.md)**. Read it before writing anything that touches the database.
- **Do not** add, remove or rename tables or columns. **Do not** change types, lengths, keys, relationships, ENUM values, defaults or constraints. **Do not** edit existing migrations.
- Any schema change needs **explicit approval from the project leader** first. If your feature seems to need one, raise it before you write code.
- Adapt your module to the schema; never change the schema to make a feature easier.
- Use the approved names exactly (`User`, `LabVenue`, `user_id`, `equipment_QrCode`, `'Lab Technical Staff'`…) and the shared models in `app/Models/`. Don't create duplicate models.
- Run `php artisan test` before pushing. The schema test fails if the database drifts from the approved design.

## Setup (XAMPP)

1. Start **MySQL** in the XAMPP Control Panel.
2. Create the two databases, for example in phpMyAdmin:
   ```sql
   CREATE DATABASE myfklab CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE DATABASE myfklab_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. Install and configure:
   ```bash
   composer install
   npm install
   cp .env.example .env        # already set for XAMPP MySQL: root, no password, database myfklab
   php artisan key:generate
   php artisan migrate
   php artisan db:seed         # demonstration data (safe to re-run)
   npm run build
   php artisan serve
   ```

Sessions and cache are stored in files under `storage/framework/`, and the queue is `sync`. The approved schema has no `sessions`, `cache` or `jobs` tables, so keep `SESSION_DRIVER=file`, `CACHE_STORE=file` and `QUEUE_CONNECTION=sync` as in `.env.example`. If those variables are missing, session and cache still fall back to files and the queue to `sync` (with failed-job logging off), so nothing needs the unapproved tables. An explicitly set `QUEUE_CONNECTION` is always used as given.

Equipment QR labels encode `APP_URL`. `http://localhost` is fine for development, but before printing labels that people will scan, set `APP_URL` to MyFKLab's deployed address; the label page warns while it is a local address.

### Demo accounts (password `Password123!`)

| Role | Email | Status |
|---|---|---|
| System Administrator | admin@umpsa.edu.my | Approved |
| Lab Technical Staff | faizal.staff@umpsa.edu.my, hajar.staff@umpsa.edu.my | Approved |
| Student | danial@adab.umpsa.edu.my, meiling@adab.umpsa.edu.my | Approved |
| Student | haziq@adab.umpsa.edu.my | Pending |
| Student | priya@adab.umpsa.edu.my | Rejected |

## Tests

```bash
php artisan test
```

Tests run against `myfklab_testing` only. `phpunit.xml` forces it (and forces `DB_URL` empty), and `tests/TestCase.php` refuses to run unless the connection resolves to exactly `myfklab_testing` on a local MySQL server (127.0.0.1, localhost or ::1) on port 3306, with no database URL and no cached configuration. If your MySQL uses another port, add it to `ALLOWED_PORTS` in `tests/TestCase.php`.

**Never** run `migrate:fresh`, `migrate:reset`, `migrate:rollback` or `db:wipe` against the development database.

## Project structure

| Path | Contents |
|---|---|
| `app/Models/` | One shared Eloquent model per approved table |
| `app/Http/Controllers/Module1…Module4/` | Controllers, by module |
| `app/Services/Module1/` | Module 1 services other modules call (`BorrowingEligibility`, `EquipmentAvailability`, `EquipmentQr`) |
| `resources/views/module1…module4/` | Blade views, by module |
| `routes/web.php`, `routes/module1.php` | Shared routes, and one route file per module |
| `config/navigation.php`, `config/workspace.php` | Workspace menus, dashboard sections and notifications |
| `app/Http/Controllers/Workspace/`, `resources/views/workspace/`, `resources/views/components/`, `resources/css/design-system/`, `resources/js/shell/` | The shared workspace (see [docs/WORKSPACE.md](docs/WORKSPACE.md)) |
| `database/migrations/` | The 10 approved tables (frozen) |
| `database/seeders/Module1…Module4/` | Demonstration data, by module |
| `tests/Feature/` | Feature tests: `Auth/`, `Module1/`, `Workspace/`, and `Database/` (schema compliance) |
| `docs/` | Developer guides and the approved database documentation |
| `CLAUDE.md` | Instructions for the Claude AI assistant (same rules) |
