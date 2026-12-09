# Integrating with Module 1

Module 1 owns identity, account approval, profiles, borrowing verification, the equipment register and equipment QR codes. Modules 2, 3 and 4 build on these. This page is the contract: use what is described here, and ask the project leader before working around it.

Read with: [DATABASE_SCHEMA.md](DATABASE_SCHEMA.md) (the frozen schema), [AUTHENTICATION.md](AUTHENTICATION.md) (sign-in rules and route protection) and [WORKSPACE.md](WORKSPACE.md) (layout, navigation, dashboards, notifications).

## 1. Identity and roles

- There is one user table, `User`, and one model, `App\Models\User` (primary key `user_id`). Every module references users through `user_id` foreign keys to it. Never create another user, profile or role table.
- Get the signed-in account with `$request->user()` (or `auth()->user()`). It is always an approved `User` with one of the three roles; anything else is signed out before your code runs.
- Roles, always through the constants: `User::ROLE_STUDENT`, `User::ROLE_LAB_TECHNICAL_STAFF`, `User::ROLE_SYSTEM_ADMINISTRATOR` (`User::ROLES` lists them). "Lab Administrator" in older documents is `User::ROLE_SYSTEM_ADMINISTRATOR`. There are no other roles.
- Account statuses: `User::STATUS_PENDING`, `User::STATUS_APPROVED`, `User::STATUS_REJECTED`. Only Approved accounts can sign in. A System Administrator decides in User management; `User.verified_by` and `User.verified_at` record the latest decision.
- Users are soft-deleted (`deleted_at`), so historical rows (bookings, loans, penalties) keep a valid `user_id`. When showing a historical record, load the user `withTrashed()`.
- Protect routes with `auth` (applied to every module file) and the `role` middleware: `->middleware('role:'.User::ROLE_STUDENT)`. Never trust a role sent in a request.

## 2. Account approval versus borrowing eligibility

These are two independent decisions:

| Decision | Who decides | Stored in | Unlocks |
|---|---|---|---|
| Account approval | System Administrator | `User.account_status` | Signing in, the workspace, **Module 2 reservations** |
| Borrowing verification | Lab Technical Staff | `BorrowingVerifications` | **Module 3 borrowing requests** |

An approved student whose borrowing verification is Pending, Rejected or missing can still reserve lab slots (Module 2). Only borrowing (Module 3) needs an Approved verification.

### Checking eligibility (Module 3)

```php
use App\Services\Module1\BorrowingEligibility;

public function store(Request $request, BorrowingEligibility $eligibility)
{
    if (! $eligibility->canBorrow($request->user())) {
        return back()->withErrors(['form' => $eligibility->message($request->user())]);
    }

    // create the BorrowingRequest
}
```

`status()` returns one of the class constants, so a page can explain why:

| `status()` | Meaning | Borrowing allowed |
|---|---|---|
| `ELIGIBLE` | The student's latest verification is Approved | Yes |
| `PENDING` | Waiting for Lab Technical Staff review | No |
| `REJECTED` | Latest verification not approved; the student may submit again | No |
| `NOT_SUBMITTED` | No documents yet | No |
| `ACCOUNT_NOT_APPROVED` | The account itself is not approved | No |
| `NOT_A_STUDENT` | Staff and administrators do not borrow | No |

Always check eligibility on the server when the request is created (and again at checkout if time passes). Do not read `BorrowingVerifications` directly to decide.

## 3. Equipment

- One table, `Equipment`, model `App\Models\Equipment` (primary key `equipment_id`), owned by Module 1. There is no second equipment table; Module 3's documents that describe equipment refer to this one. `BorrowingRequest.equipment_id` points at it.
- **One row per physical unit.** Three identical Arduino boards are three rows with three QR references. There is no quantity column, by design.
- Each unit is identified by `equipment_id` (internal) and `equipment_QrCode` (printed on its label, unique).
- Equipment is logically deleted. Load historical equipment `withTrashed()`; never offer a deleted item for borrowing.
- `Equipment.venue_id` references Module 2's `LabVenue`. Module 1 only reads lab venues for the registration form; Module 2 creates and manages them. Equipment cannot be registered until at least one lab venue exists.

### Availability

`equipment_availability_status` is free text in the frozen schema, so these values are the agreed vocabulary, defined in `App\Services\Module1\EquipmentAvailability`:

| Value | Set by |
|---|---|
| `Available` | Module 1 staff, or Module 3 on return |
| `On loan` | Module 3 at checkout only |
| `Under maintenance` | Module 1 staff |
| `Unavailable` | Module 1 staff |

Module 3 changes availability only through the service, which refuses an invalid transition (for example lending an item that is not Available):

```php
use App\Services\Module1\EquipmentAvailability;

$availability->isBorrowable($equipment);   // Available and not deleted
$availability->markOnLoan($equipment);     // checkout: Available → On loan
$availability->markReturned($equipment);   // return: On loan → Available
```

Module 1 refuses to edit or delete an item that is On loan, so a loan never loses its equipment.

### QR codes

| QR purpose | Owner | Prefix |
|---|---|---|
| Equipment | Module 1 | `EQ-` |
| Booking | Module 2 | `BK-` (reserved) |
| Borrowing request | Module 3 | `BR-` (reserved) |

- Equipment references are generated by `App\Services\Module1\EquipmentQr` (for example `EQ-7KQ2-M9XD`), unique across live and deleted equipment. Never type or reuse one.
- A label encodes the identification URL from `EquipmentQr::url($equipment)`: the configured application URL (`APP_URL`) plus the `m1.equipment.identify` path, never the address of the request that printed it. Scanning it opens the item's page for any signed-in role. `EquipmentQr::find($input)` resolves a typed or scanned reference (case-insensitive, accepts the full URL).
- Lab Technical Staff print a unit's label from its page (`route('m1.equipment.label', $equipment)`): a 70 × 30 mm label with the QR code, name, reference and lab. `EquipmentQr::svg($equipment)` returns the code as inline SVG (`bacon/bacon-qr-code`, no image extension needed). Removed equipment has no label; scanning an old label still says the item was removed.
- **Before printing real labels, set `APP_URL` to MyFKLab's deployed address.** With a local address (`localhost`, `127.0.0.1`, a `.test` domain) the label and item pages show a warning, from `EquipmentQr::deploymentUrlProblem()`, because a phone cannot open that address.
- Use your own prefix for booking and borrowing QR codes so a scanned code can never be mistaken for another record type.

## 4. Workspace

The workspace is shared infrastructure, not part of Module 1. Summary; details and examples in [WORKSPACE.md](WORKSPACE.md):

- **Pages:** `<x-layouts.workspace title="…" current="…">`, with shared components from `resources/views/components/ui/`.
- **Routes:** your own file, `routes/moduleN.php`, required from `routes/web.php` inside the `auth` group; route names start with `mN.`.
- **Navigation:** add your items to `config/navigation.php` for each role that may use them.
- **Dashboard sections:** a class implementing `App\Support\Workspace\DashboardSection`, registered under the role in `config/workspace.php` (`dashboard_sections`).
- **Notifications:** a class implementing `App\Support\Workspace\AttentionSource`, registered under the role in `config/workspace.php` (`attention`). Items are computed from your own tables; there is no notifications table.

## 5. Database ownership

| Table | Owner | Read by | Written by others |
|---|---|---|---|
| `User` | Module 1 | All | No (reference by `user_id`) |
| `BorrowingVerifications` | Module 1 | Module 3, through `BorrowingEligibility` only | No |
| `Equipment` | Module 1 | Module 3 | Module 3 changes availability only, through `EquipmentAvailability` |
| `LabVenue` | Module 2 | Module 1 (equipment location) | No |
| `LabSpace`, `SlotBooking` | Module 2 | Module 4 (`SlotBooking`) | No |
| `BorrowingRequest`, `EquipmentReturn` | Module 3 | Module 4 | No |
| `PenaltyRules`, `Penalties` | Module 4 | — | No |

The schema is frozen. If your module seems to need a column or table, stop and raise it with the project leader.

## 6. Known schema limits (recorded, not changed)

These came up while building Module 1. Each is handled without a schema change; changing any of them needs the project leader's approval.

1. **`User` versus "Users"**: the table is `User` (decision D3). Use the model, never a raw table name.
2. **Account decision history**: only the latest decision is stored (`verified_by`, `verified_at`). There is no reason column for an account rejection and no history table, so earlier decisions are not kept.
3. **Equipment availability** has no approved value list (note 7); the vocabulary above is the agreed contract.
4. **Equipment registration date** does not exist; "latest registrations" are ordered by `equipment_id`.
5. **`venue_id` is required**, so equipment depends on Module 2 creating lab venues first.
