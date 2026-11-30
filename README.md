# MyFKLab

MyFKLab is the lab management system for the Faculty of Computing (BCS2243 Web Engineering group project), built with Laravel 12, PHP 8.2 and MySQL.

| Module | Scope | Owner branch |
|---|---|---|
| 1 | Login, User Management and Equipment Registration | `feature/m1-eyad` |
| 2 | Lab Venue and Slot Reservation | `feature/m2-zafran` |
| 3 | Hardware Borrowing and Return | `feature/m3-haziq` |
| 4 | Penalty Management | `feature/m4-hiqal` |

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

Tests run against `myfklab_testing` only. `phpunit.xml` forces it, and the test base class refuses to run against any database whose name doesn't end in `_testing`.

**Never** run `migrate:fresh`, `migrate:reset`, `migrate:rollback` or `db:wipe` against the development database.

## Project structure

| Path | Contents |
|---|---|
| `app/Models/` | One shared Eloquent model per approved table |
| `app/Http/Controllers/Module1…Module4/` | Controllers, by module |
| `resources/views/module1…module4/` | Blade views, by module |
| `database/migrations/` | The 10 approved tables (frozen) |
| `database/seeders/Module1…Module4/` | Demonstration data, by module |
| `tests/Feature/Database/` | Schema-compliance and relationship tests |
| `docs/DATABASE_SCHEMA.md` | Approved database documentation |
| `CLAUDE.md` | Instructions for the Claude AI assistant (same rules) |
