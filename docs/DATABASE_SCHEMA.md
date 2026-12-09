# MyFKLab Database Schema (Approved, FROZEN)

> **Status: FROZEN since 30 November 2026.** This schema is the implemented form of the approved ERD and Data Dictionary.
> No table, column, data type, key, relationship, ENUM value, default or constraint may be added, removed, renamed or changed without **explicit approval from the project leader**.
> Modules adapt to the schema; the schema does not change to make a feature easier.
> If a requirement seems to need a change, stop and raise it with the project leader first.

- **Database:** MySQL / MariaDB (XAMPP: MariaDB 10.4), InnoDB, `utf8mb4_unicode_ci`
- **Migrations:** `database/migrations/2026_11_30_0000NN_create_<Table>_table.php`, one per table
- **Models:** `app/Models/` (shared by all modules)
- **Automated check:** `tests/Feature/Database/ApprovedSchemaTest.php` fails on any drift from this document

---

## 1. Sources and approved decisions

The source of truth is the approved **ERD** and **Data Dictionary**. Where the two disagreed, the project leader decided as follows (30 Nov 2026):

| # | Conflict | Approved decision |
|---|---|---|
| D1 | Module 2/3 column names: ERD snake_case (`venue_name`, `user_id`, `pickup_at`…) vs Data Dictionary (`Venue_Name`, `Student_ID`, `Pickup_Timestamp`…) | **ERD names.** Data types, sizes, ENUM values, defaults and nullability come from the Data Dictionary. |
| D2 | Attributes in one document only. ERD only: `BorrowingRequest.issued_by`, `EquipmentReturn.returned_to`, `Penalties.qr_code`, `Penalties.payment_due_date`. DD only: `BorrowingRequest.Quantity` | **ERD attribute set.** `Quantity` is not implemented. The four ERD-only attributes have no DD entry, so their types were inferred (marked *inferred* below). The four inferred definitions were **approved by the project leader on 30 Nov 2026** and are part of the frozen schema. |
| D3 | User table name: `User` (ERD + DD) vs "Users" (project brief) | **`User`** |
| D4 | Laravel infrastructure tables (sessions, cache, jobs, password resets…) | **Only `migrations`** (required by Laravel migrations). Sessions and cache use files; the queue is `sync`. |

## 2. Tables and module ownership

| # | Table | Owner | Also used by |
|---|---|---|---|
| 1 | `User` | Module 1 | All modules |
| 2 | `BorrowingVerifications` | Module 1 | Module 3 (eligibility check) |
| 3 | `Equipment` | Module 1 | Module 3 |
| 4 | `LabVenue` | Module 2 | Module 1 (equipment location) |
| 5 | `LabSpace` | Module 2 | — |
| 6 | `SlotBooking` | Module 2 | Module 4 |
| 7 | `BorrowingRequest` | Module 3 | Module 4 |
| 8 | `EquipmentReturn` | Module 3 | Module 4 (`violation_flagged`) |
| 9 | `PenaltyRules` | Module 4 | — |
| 10 | `Penalties` | Module 4 | — |

Plus the infrastructure table `migrations` (Laravel's migration log, approved under D4). No other table is permitted.

**Ownership** means the owning module writes the table's main workflows. Other modules may read it, and may write only where the ERD relationship requires it (for example, Module 4 creates `Penalties` that reference a `BorrowingRequest`). Every module uses the same model class; none duplicates an entity.

## 3. Table definitions

Notation:
- **PK** = primary key (`INT`, AUTO_INCREMENT)
- **FK** = foreign key
- **NN** = NOT NULL
- **U** = unique

`INT` is signed `INT(11)`, as written in the Data Dictionary. FKs use the database default referential action (RESTRICT), because no ON DELETE / ON UPDATE rule was specified.

### 3.1 `User` (Module 1) · model `App\Models\User`

| Column | Type | Null | Default | Key / constraint |
|---|---|---|---|---|
| user_id | INT | NN | — | PK |
| university_id | VARCHAR(20) | NN | — | U |
| full_name | VARCHAR(150) | NN | — | |
| email | VARCHAR(150) | NN | — | U |
| password | VARCHAR(255) | NN | — | hashed (bcrypt) |
| role | ENUM('Student','Lab Technical Staff','System Administrator') | NN | — | |
| phone_number | VARCHAR(20) | NULL | — | |
| academic_program | VARCHAR(100) | NULL | — | |
| study_level | VARCHAR(30) | NULL | — | |
| emergency_contact_name | VARCHAR(150) | NULL | — | |
| emergency_contact_phone | VARCHAR(20) | NULL | — | |
| account_status | ENUM('Pending','Approved','Rejected') | NN | — | |
| profile_image | VARCHAR(255) | NULL | — | |
| verified_by | INT | NULL | — | FK → User.user_id |
| verified_at | DATETIME | NULL | — | |
| created_at | DATETIME | NN | — | set by Eloquent |
| updated_at | DATETIME | NULL | — | set by Eloquent |
| deleted_at | DATETIME | NULL | — | soft delete |

### 3.2 `BorrowingVerifications` (Module 1) · model `App\Models\BorrowingVerification`

| Column | Type | Null | Default | Key / constraint |
|---|---|---|---|---|
| verification_id | INT | NN | — | PK |
| user_id | INT | NN | — | FK → User.user_id |
| student_id_document | VARCHAR(255) | NN | — | |
| course_enrollment_document | VARCHAR(255) | NN | — | |
| verification_status | ENUM('Pending','Approved','Rejected') | NN | — | |
| reviewed_by | INT | NULL | — | FK → User.user_id |
| review_remarks | TEXT | NULL | — | |
| submitted_at | DATETIME | NN | — | |
| reviewed_at | DATETIME | NULL | — | |

### 3.3 `Equipment` (Module 1) · model `App\Models\Equipment`

| Column | Type | Null | Default | Key / constraint |
|---|---|---|---|---|
| equipment_id | INT | NN | — | PK |
| equipment_name | VARCHAR(100) | NN | — | |
| equipment_specifications | TEXT | NN | — | |
| equipment_owner | VARCHAR(100) | NN | — | |
| venue_id | INT | NN | — | FK → LabVenue.venue_id |
| deleted_at | DATETIME | NULL | — | soft delete |
| equipment_availability_status | VARCHAR(30) | NN | — | free text (no approved value list) |
| equipment_QrCode | VARCHAR(255) | NN | — | U |
| registered_by | INT | NN | — | FK → User.user_id |

### 3.4 `LabVenue` (Module 2) · model `App\Models\LabVenue`

| Column | Type | Null | Default | Key / constraint | DD name |
|---|---|---|---|---|---|
| venue_id | INT(11) | NN | — | PK | VenueID |
| venue_name | VARCHAR(100) | NN | — | U | Venue_Name |
| venue_type | VARCHAR(50) | NN | — | | Venue_Type |
| venue_location | VARCHAR(100) | NN | — | | Location |
| venue_capacity | INT(11) | NN | — | | Capacity |
| venue_status | ENUM('Open','Temporarily Closed','Maintenance') | NN | 'Open' | | Status |
| venue_description | VARCHAR(255) | NULL | — | | Description |

### 3.5 `LabSpace` (Module 2) · model `App\Models\LabSpace`

| Column | Type | Null | Default | Key / constraint | DD name |
|---|---|---|---|---|---|
| space_id | INT(11) | NN | — | PK | SpaceID |
| space_number | VARCHAR(20) | NN | — | auto-generated by the app | Space_Number |
| space_type | VARCHAR(50) | NN | — | | Space_Type |
| space_status | ENUM('Available','Occupied','Closed') | NN | 'Available' | | Status |
| venue_id | INT(11) | NN | — | FK → LabVenue.venue_id | VenueID |

### 3.6 `SlotBooking` (Module 2) · model `App\Models\SlotBooking`

| Column | Type | Null | Default | Key / constraint | DD name |
|---|---|---|---|---|---|
| booking_id | INT(11) | NN | — | PK | BookingID |
| booking_date | DATE | NN | — | | Booking_Date |
| start_time | TIME | NN | — | | Start_Time |
| end_time | TIME | NN | — | | End_Time |
| booking_status | ENUM('Pending','Confirmed','Checked-In','Completed','Cancelled') | NN | 'Pending' | | Booking_Status |
| qr_code | VARCHAR(255) | NN | — | generated by the system | Qr_Code |
| checkedin_at | DATETIME | NULL | — | | CheckedIn_At |
| checkedout_at | DATETIME | NULL | — | | CheckedOut_At |
| purpose | VARCHAR(255) | NULL | — | | Purpose |
| user_id | INT(11) | NN | — | FK → User.user_id | Student_ID |
| space_id | INT(11) | NN | — | FK → LabSpace.space_id | SpaceID |

### 3.7 `BorrowingRequest` (Module 3) · model `App\Models\BorrowingRequest`

| Column | Type | Null | Default | Key / constraint | DD name |
|---|---|---|---|---|---|
| request_id | INT(11) | NN | — | PK | RequestID |
| request_date | DATE | NN | — | | Request_Date |
| pickup_at | DATETIME | NULL | — | | Pickup_Timestamp |
| expected_return_at | DATE | NN | — | | Expected_ReturnDate |
| request_status | ENUM('Pending','Approved','Rejected','Borrowed','Returned','Overdue') | NN | 'Pending' | | Request_Status |
| qr_code | VARCHAR(255) | NN | — | generated by the system | Qr_Code |
| user_id | INT(11) | NN | — | FK → User.user_id | Student_ID |
| issued_by | INT | NULL | — | FK → User.user_id (*inferred*, D2) | — |
| equipment_id | INT(11) | NN | — | FK → Equipment.equipment_id | EquipmentID |

### 3.8 `EquipmentReturn` (Module 3) · model `App\Models\EquipmentReturn`

| Column | Type | Null | Default | Key / constraint | DD name |
|---|---|---|---|---|---|
| return_id | INT(11) | NN | — | PK | ReturnID |
| returned_at | DATETIME | NN | — | | Return_Timestamp |
| equipment_condition | ENUM('Good','Minor Damage','Severe Damage','Missing') | NN | — | | Condition |
| return_note | VARCHAR(255) | NULL | — | | Return_Notes |
| violation_flagged | TINYINT(1) | NULL | 0 | 1 = violation logged into Module 4 | Violation_Flagged |
| request_id | INT(11) | NN | — | U, FK → BorrowingRequest.request_id | RequestID |
| returned_to | INT | NN | — | FK → User.user_id (*inferred*, D2) | — |

### 3.9 `PenaltyRules` (Module 4) · model `App\Models\PenaltyRule`

| Column | Type | Null | Default | Key / constraint |
|---|---|---|---|---|
| rule_id | INT(11) | NN | — | PK |
| violation_type | VARCHAR(50) | NN | — | U (no_show, late_return, damaged_equipment, lost_equipment) |
| description | TEXT | NULL | — | |
| default_penalty_points | INT(11) | NN | 0 | |
| default_fine_amount | DECIMAL(10,2) | NN | 0.00 | RM |
| suspension_days | INT(11) | NN | 0 | |

### 3.10 `Penalties` (Module 4) · model `App\Models\Penalty`

| Column | Type | Null | Default | Key / constraint |
|---|---|---|---|---|
| penalty_id | INT(11) | NN | — | PK |
| user_id | INT(11) | NN | — | FK → User.user_id |
| rule_id | INT(11) | NN | — | FK → PenaltyRules.rule_id |
| booking_id | INT(11) | NULL | — | FK → SlotBooking.booking_id |
| request_id | INT(11) | NULL | — | FK → BorrowingRequest.request_id |
| points_assigned | INT(11) | NN | 0 | |
| fine_amount | DECIMAL(10,2) | NN | 0.00 | RM |
| restriction_until | DATETIME | NULL | — | |
| penalty_status | ENUM('active','cleared','waived') | NN | 'active' | |
| issued_by | INT(11) | NULL | — | FK → User.user_id |
| issued_at | TIMESTAMP | NN | CURRENT_TIMESTAMP | no ON UPDATE |
| resolved_by | INT(11) | NULL | — | FK → User.user_id |
| resolved_at | DATETIME | NULL | — | |
| qr_code | VARCHAR(255) | NULL | — | *inferred*, D2 |
| payment_due_date | DATE | NULL | — | *inferred*, D2 |

## 4. Relationships (ERD)

| ERD relationship | Cardinality | FK | Eloquent |
|---|---|---|---|
| LabVenue **Houses** Equipment | 1 : 1..N | Equipment.venue_id | `LabVenue::equipment()` / `Equipment::venue()` |
| LabVenue **Contains** LabSpace | 1 : 1..N | LabSpace.venue_id | `LabVenue::spaces()` / `LabSpace::venue()` |
| LabSpace **Has** SlotBooking | 1 : 1..N | SlotBooking.space_id | `LabSpace::slotBookings()` / `SlotBooking::space()` |
| User **Makes** SlotBooking | 1 : 0..N | SlotBooking.user_id | `User::slotBookings()` / `SlotBooking::user()` |
| User **Submits** BorrowingVerifications | 1 : 1..N | BorrowingVerifications.user_id | `User::borrowingVerifications()` / `BorrowingVerification::student()` |
| User **Registers** Equipment | 1 : 0..N | Equipment.registered_by | `User::registeredEquipment()` / `Equipment::registrar()` |
| User **Requests** BorrowingRequest | 1 : 0..N | BorrowingRequest.user_id | `User::borrowingRequests()` / `BorrowingRequest::borrower()` |
| Equipment **Has** BorrowingRequest | 1 : 1..N | BorrowingRequest.equipment_id | `Equipment::borrowingRequests()` / `BorrowingRequest::equipment()` |
| BorrowingRequest **Has** EquipmentReturn | 1 : 0..1 | EquipmentReturn.request_id (unique) | `BorrowingRequest::equipmentReturn()` / `EquipmentReturn::borrowingRequest()` |
| User **Processes** EquipmentReturn | 1 : 1..N | EquipmentReturn.returned_to | `User::processedReturns()` / `EquipmentReturn::processedBy()` |
| User **Receives** Penalties | 1 : 1..N | Penalties.user_id | `User::penalties()` / `Penalty::user()` |
| BorrowingRequest **Relates to** Penalties | 0..1 : 1..N | Penalties.request_id | `BorrowingRequest::penalties()` / `Penalty::borrowingRequest()` |
| SlotBooking **Relates to** Penalties | 0..1 : 1..N | Penalties.booking_id | `SlotBooking::penalties()` / `Penalty::slotBooking()` |
| PenaltyRules **Defines** Penalties | 1 : 0..N | Penalties.rule_id | `PenaltyRule::penalties()` / `Penalty::rule()` |

**User FKs marked FK but not drawn as ERD lines:**

| FK | Eloquent |
|---|---|
| User.verified_by | `User::verifier()` / `verifiedUsers()` |
| BorrowingVerifications.reviewed_by | `BorrowingVerification::reviewer()` / `User::reviewedVerifications()` |
| BorrowingRequest.issued_by | `BorrowingRequest::issuer()` / `User::issuedBorrowingRequests()` |
| Penalties.issued_by | `Penalty::issuer()` / `User::issuedPenalties()` |
| Penalties.resolved_by | `Penalty::resolver()` / `User::resolvedPenalties()` |

Minimum cardinalities (the "1..N" ends) cannot be enforced by foreign keys. The application must enforce them.

## 5. How Laravel is adapted to the schema

| Laravel default | Adaptation |
|---|---|
| Plural snake_case table names | Every model sets `$table` to the approved name |
| `id` primary key | Every model sets `$primaryKey` (`user_id`, `equipment_id`…) |
| `created_at` / `updated_at` on every table | `$timestamps = false` on every model except `User`. `User.created_at` is DATETIME NOT NULL, `updated_at` nullable. |
| `deleted_at` | `SoftDeletes` on `User` and `Equipment` only (the only tables with `deleted_at`) |
| `remember_token`, `email_verified_at` | Not in the schema. `User::$rememberTokenName = ''` disables "remember me". Email verification is not used. |
| `users`, `sessions`, `cache`, `jobs`, `password_reset_tokens`… | Not created (D4). `.env`: `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`, `QUEUE_FAILED_DRIVER=null`. |
| Penalties.issued_at | Filled by the database default `CURRENT_TIMESTAMP` |
| ENUM values | Stored exactly as approved, including case and spaces (`'Lab Technical Staff'`, `'active'`). The models expose them as constants (`User::ROLES`, `LabVenue::STATUSES`…). |

## 6. Environment notes

- **Table-name case on Windows.** XAMPP's MariaDB runs with `lower_case_table_names=1`, so it stores physical names in lowercase (`user`, `labvenue`). Queries using the approved names (`User`, `LabVenue`) still work. On a Linux MySQL server (`lower_case_table_names=0`), the exact approved case is kept. The code always uses the approved names.
- **Databases.**
  - `myfklab`: development
  - `myfklab_testing`: automated tests (`migrate:fresh` runs here only)
  - `myfklab_dev`: a pre-existing database that is not part of this schema. It is left untouched.
- **Test safety.** Tests can only reach the local `myfklab_testing` database:
  - **Forced connection.** `phpunit.xml` forces `DB_CONNECTION=mysql` and `DB_DATABASE=myfklab_testing` (as both `env` and `server` values, with `force="true"`), so values in `.env` cannot override them.
  - **`DB_URL` isolation.** `phpunit.xml` also forces `DB_URL` empty. A database URL would override the host and database when the connection opens, so an inherited one could otherwise point the tests at another database.
  - **The `tests/TestCase.php` guard.** Before any database trait runs (`RefreshDatabase` runs `migrate:fresh`, which drops every table), it resolves the connection settings the same way Laravel does, without opening a connection, and refuses to run unless all of these hold:
    - `APP_ENV` is `testing`;
    - the configuration is not cached;
    - the default connection is `mysql` with the MySQL driver;
    - no `DB_URL` is set;
    - there are no read/write hosts and no Unix socket;
    - the database is exactly `myfklab_testing`;
    - the host is `127.0.0.1`, `localhost` or `::1`;
    - the port is listed in `ALLOWED_PORTS` (3306).
  - **Other ports.** If your MySQL uses another port, add it to `ALLOWED_PORTS`. Never relax the database name or host checks.

## 7. Recorded documentation inconsistencies

These came from comparing the approved ERD with the Data Dictionary. Items 1 to 3 are resolved by decisions D1 to D3. The remaining items are implemented as described, pending any further instruction.

1. Module 2/3 column names differ between the ERD and the DD (D1).
2. Attribute sets differ: `issued_by`, `returned_to`, `qr_code` and `payment_due_date` appear in the ERD only, and `Quantity` in the DD only (D2).
3. The user table is named `User` in the documents but "Users" in the brief (D3).
4. The DD's `SlotBooking.Student_ID` and `BorrowingRequest.Student_ID` reference `Student(StudentID)`, a table that does not exist. Implemented as `user_id` → `User.user_id`, per the ERD.
5. The ERD name `expected_return_at` suggests a date-time, but the DD type is `DATE`. Implemented as `DATE`.
6. `EquipmentReturn.violation_flagged`: the DD gives only "Default 0", without NOT NULL. Implemented as nullable with default 0.
7. `Equipment.equipment_availability_status` is `VARCHAR(30)` with no allowed values, while similar status columns are ENUMs. Implemented as `VARCHAR(30)`; the demo data uses `Available` / `Unavailable`.
8. ENUM value case is inconsistent: Title Case everywhere except `Penalties.penalty_status` (lowercase). Implemented as written.
9. `Penalties.issued_at` is `TIMESTAMP` while every other date-time is `DATETIME`. Implemented as written (TIMESTAMP is limited to the year 2038).
10. No ON DELETE / ON UPDATE rules are specified. The database default (RESTRICT) applies, so parent rows with dependants cannot be deleted. Soft deletes on `User` and `Equipment` avoid this in normal use.
11. No uniqueness is specified for `SlotBooking.qr_code`, `BorrowingRequest.qr_code`, or `LabSpace.space_number` within a venue, so none is enforced.
12. The schema has no `remember_token`, so "remember me" login is unavailable.

## 8. Change procedure

1. Describe the requirement and the exact schema change. Raise it with the project leader **before** writing code.
2. Once the leader approves, add a **new** migration. Never edit a migration that has already run.
3. Update this document, `ApprovedSchemaTest`, the affected models and the seeders in the same change.
4. Run `php artisan test`. It must pass.
