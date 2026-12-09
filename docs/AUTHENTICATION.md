# Authentication

Every module uses this shared sign-in. Do not add another login, user table, role list or session mechanism.

## Routes

| Name | Method and path | Access |
|---|---|---|
| `login` | GET `/login` | guests |
| `login.attempt` | POST `/login` | guests |
| `register` | GET `/register` | guests (student registration only) |
| `register.store` | POST `/register` | guests, 6 requests per minute |
| `registration.pending` | GET `/register/pending` | guests |
| `logout` | POST `/logout` | signed in |
| `home` | GET `/home` | signed in; redirects to the role's dashboard |
| `student.dashboard` | GET `/student/dashboard` | Student |
| `staff.dashboard` | GET `/staff/dashboard` | Lab Technical Staff |
| `admin.dashboard` | GET `/admin/dashboard` | System Administrator |

Sign out must be a POST form with `@csrf`:

```blade
<form method="POST" action="{{ route('logout') }}">
    @csrf
    <button type="submit">Sign out</button>
</form>
```

## Protecting your routes

Put module pages behind Laravel's `auth` middleware. Guests are redirected to `login` and return to the page they asked for after signing in. Module route files (`routes/moduleN.php`) are already required inside the `auth` group in `routes/web.php`, so their routes need only the `role` middleware below.

```php
Route::middleware('auth')->group(function () {
    // module routes
});
```

Read the signed-in account with `$request->user()` or `auth()->user()`. It is always an `App\Models\User`. Compare roles and statuses with the model constants, never with retyped strings:

```php
$request->user()->role === User::ROLE_LAB_TECHNICAL_STAFF;
```

Restrict a page to one or more roles with the shared `role` middleware. Pass the model constants; any other role gets a 403 page:

```php
Route::middleware(['auth', 'role:'.User::ROLE_LAB_TECHNICAL_STAFF])->group(function () {
    // pages for Lab Technical Staff only
});

Route::middleware(['auth', 'role:'.User::ROLE_LAB_TECHNICAL_STAFF.','.User::ROLE_SYSTEM_ADMINISTRATOR])->group(function () {
    // pages for either role
});
```

There are exactly three roles. "Lab Administrator" in the project brief is the System Administrator role. Do not build your own role checks.

## Rules the sign-in enforces

- Accounts sign in with their University ID or email and password. Five failed attempts per identifier and IP address lock sign-in for 60 seconds.
- Only `Approved` accounts get a session. `Pending` accounts are sent to `registration.pending` without signing in; `Rejected` and deleted accounts cannot sign in.
- An account must also have one of the three approved roles. If an account stops being `Approved`, or has any other role, its next request signs it out (`App\Http\Middleware\EnsureAccountIsApproved`, added to the `web` group; the rule itself is `App\Support\AccountAccess`).
- Public registration always creates `role = Student` and `account_status = Pending`. Role and status are never read from the request. Staff and administrator accounts are created by System Administrators, not by the public form.
- Passwords are limited to 72 bytes, the most bcrypt reads (`App\Support\PasswordLimit`). Registration rejects longer ones, sign-in treats them as wrong, and hashing a longer value throws instead of truncating it (`config/hashing.php`). Any future password form must apply the same limit.
- After sign-in the person returns to the page they asked for only if their role may open it; otherwise they go to their own dashboard.
- The session ID is regenerated on sign-in. Every sign-out ends the session completely through `App\Support\SignOut` (session invalidated, CSRF token regenerated). Sign-out is POST only. If its form's CSRF token has expired, the session is still ended when the request comes from one of MyFKLab's own pages; from anywhere else nothing changes, so other sites cannot sign people out.
- Changing an account's password (on the profile page or by an administrator in User management) ends that account's other sessions on their next request (`AuthenticateSession` in the `web` group). The person who made the change stays signed in.
- Someone sent to sign-in from a signed-in page (a bookmark, or a session that ended) sees "Sign in to continue." An expired form token never shows a bare "Page expired" screen: on the sign-in and registration forms the form returns with a message; on any other form sent from MyFKLab's own pages, an ended session goes to sign-in ("Your session ended, so nothing was saved.") and a page left open too long returns to itself with what was typed (never passwords or files) and a warning. A form from another site with an expired token gets the 419 page. The rules are in `bootstrap/app.php`.
- Signed-in pages and the guest forms are sent with `Cache-Control: no-store`, so the Back button after sign-out does not show a stored page (`App\Http\Middleware\PreventSensitivePageCaching`).
- "Remember me" is not available: the approved schema has no `remember_token` column.

## Where each role lands

`App\Support\HomeRoute` maps each role to the route it opens after sign-in: `student.dashboard`, `staff.dashboard` or `admin.dashboard`. `/home` redirects there, so links that need "the signed-in person's start page" can use `route('home')`. To change where a role lands, change its route name in `HomeRoute`; the sign-in code does not change.

## Code

| Part | Location |
|---|---|
| Controllers | `app/Http/Controllers/Module1/Auth/` |
| Validation and rate limiting | `app/Http/Requests/Module1/Auth/` |
| Views | `resources/views/module1/auth/` |
| Role middleware | `app/Http/Middleware/EnsureUserHasRole.php` (alias `role`) |
| Layouts | `resources/views/components/layouts/public.blade.php`, `auth.blade.php` |
| Styles and scripts | `resources/css/public.css`, `resources/js/public.js` |
| Tests | `tests/Feature/Auth/`, `tests/Feature/Workspace/` |

The signed-in workspace (layout, navigation and dashboards) is described in [WORKSPACE.md](WORKSPACE.md).
