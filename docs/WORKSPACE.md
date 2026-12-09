# Workspace

Every signed-in page uses one shared workspace: the sidebar (a drawer on tablets), the top bar with breadcrumbs, notifications and the account menu, and the phone bottom bar. Do not build another layout, menu or dashboard for your module.

The workspace is shared infrastructure for all four modules, maintained by the project leader. It is not part of Module 1, even though Module 1 was built alongside it. Modules plug into it through the extension points below, without editing its files.

## Putting a page in the workspace

```blade
<x-layouts.workspace title="Lab reservations" current="reservations">
    <x-ui.page-header title="Lab reservations" description="…" />
    …
</x-layouts.workspace>
```

- `title` is the page title, used in the browser tab and the breadcrumb.
- `current` is the key of the page's menu item, which highlights it.
- `breadcrumbs` is optional, for deeper pages: `[['label' => 'Equipment', 'url' => route('…')], ['label' => 'Raspberry Pi 4', 'url' => null]]`.

The layout reads the signed-in account itself. Pages never pass navigation, the user or the sign-out form.

## Menu items

Menus come from `config/navigation.php`, one list per role, keyed by the `User::ROLES` constants. Add your item to each role that may use it:

```php
['key' => 'reservations', 'label' => 'Lab reservations', 'short' => 'Reservations', 'icon' => 'map-pin', 'group' => 'workspace', 'route' => 'm2.reservations.index'],
```

- An item whose `route` is `null` or not yet registered is hidden, so you can add it before the page exists.
- `short` is the label on the phone bottom bar and the collapsed sidebar. The bottom bar shows the first four workspace items and puts the rest under More.
- `icon` must be a name defined in `resources/views/components/ui/icon.blade.php`.
- Change only your own module's lines. Send the change to the project leader for review.

## Routes and access

Each module keeps its routes in its own file, `routes/moduleN.php`, which `routes/web.php` requires inside the `auth` group (Module 1's is `routes/module1.php`; copy its shape). Name every route `mN.…`, and restrict pages with the `role` middleware (see [AUTHENTICATION.md](AUTHENTICATION.md)):

```php
// routes/module2.php
Route::name('m2.')->middleware('role:'.User::ROLE_STUDENT)->prefix('student')->group(function () {
    Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');
});
```

The project leader adds the one `require __DIR__.'/module2.php';` line to `routes/web.php`. The menu does not protect a page: a hidden item is still reachable by URL unless the route has the `role` middleware.

## Dashboards

Each role has one dashboard (`student.dashboard`, `staff.dashboard`, `admin.dashboard`), served by `App\Http\Controllers\Workspace\DashboardController` with views in `resources/views/workspace/dashboard/`. Module 1's content comes first. Never build a separate dashboard for your module; add a section:

1. Create a class implementing `App\Support\Workspace\DashboardSection`. Its `view()` names a view in your own folder, and its `data(User $user)` loads real records for it.
2. Register the class for the role in `config/workspace.php` under `dashboard_sections`. Sections render below Module 1's content, in the order listed.
3. Build the view with `x-ui.card` and the shared states (`empty-state` when there is nothing to show). No sample figures and no placeholder statistics.

```php
final class UpcomingReservations implements DashboardSection
{
    public function view(): string { return 'module2.dashboard.student'; }
    public function data(User $user): array
    {
        return ['bookings' => $user->slotBookings()
            ->whereDate('booking_date', '>=', today())
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->limit(5)
            ->get()];
    }
}
```

## Notifications

The bell lists what needs the signed-in person's attention. There is no notifications table; each module computes its items from its own records:

1. Create a class implementing `App\Support\Workspace\AttentionSource`. `items(User $user)` returns a list of `['icon' => …, 'title' => …, 'detail' => …, 'url' => …]`, or an empty array when nothing needs attention.
2. Register it for the role in `config/workspace.php` under `attention`.

Keep it to things that need action ("2 bookings start within the hour"), not activity history. Module 1's own sources are in `app/Services/Module1/Attention/`.

## Forms, tables and messages

- **Forms:** `x-ui.field` (label, hint, error) around `x-ui.input`, or `<select class="input">` and `<textarea class="input">`. Validate in a Form Request; errors appear under each field.
- **Lists:** filter with a GET form (search box plus selects) so the URL keeps the filters, a `table table-stack` table, and `<x-ui.pagination :paginator="$rows" noun="…" />`. See `resources/views/module1/equipment/index.blade.php`.
- **Messages:** after an action succeeds, redirect with a flash message. It appears as a toast (`x-ui.toasts`, already in every layout) that dismisses itself, pauses while hovered or focused, and never returns on reload or Back:

  | Flash key | Use for | Shown for |
  |---|---|---|
  | `status` | A confirmation: "Equipment registered." | 4.5 s |
  | `info` | Something worth knowing that needs no action | 5 s |
  | `warning` | The action happened with a caveat, or did not happen but nothing is lost | 7 s |
  | `error` | A failure the user can retry later | 8 s, announced immediately |

  Pass a list for several messages, or `['message' => '…', 'persistent' => true]` for one that must stay until dismissed. When a problem **stops** the user's action, throw a validation error on `form` instead: it stays above the page as an alert until they act on it, and keyboard focus starts there. Field errors stay beside their fields; focus starts on the first invalid field.
- **Sending:** every POST form is sent once. The pressed button shows a spinner and other changes on the page wait, so do not add your own double-submit handling. Stopping the page or a failed request releases the form. Add `data-no-guard` to a form whose response stays on the same page (a file download, a fetch). An expired form returns to its page with the typed values (or to sign-in if the session ended), never to a bare "Page expired" screen.
- **Destructive actions:** add `data-confirm="Delete this booking?"`, `data-confirm-detail="…"` (what happens) and `data-confirm-action="Delete booking"` (the confirm button) to the `<form>`. A modal dialog asks first, starting on Cancel. Use it for deleting, removing or revoking, not for saving or approving.
- **Uploads:** add `data-max-kb` (and `data-type-message`, `data-size-message`) to a file input with an `accept` list, so a wrong or oversized file is refused before it uploads. Keep the same limits in the server rules.

## Components and states

Use the shared components in `resources/views/components/ui/`:

- **Layout:** `page-header`, `card`.
- **Controls:** `button`, `icon-button`, `field`, `input`, `segmented`.
- **Labels:** `badge` (pass `status` for approved status values), `asset-tag` (codes and university IDs).
- **People:** `avatar` (`<x-ui.avatar :user="$user" />`, sizes `xs`, `sm`, `lg`, `xl`) shows the profile photo through the protected photo route, with initials as the fallback. It shows initials for deleted accounts and for viewers who may not see the photo. Select `user_id`, `full_name` and `profile_image` (plus `deleted_at` for `withTrashed()` relations) in the query that loads the person, so lists stay free of N+1 queries. Never link to a photo's storage path.
- **States:** `empty-state` (nothing to show), `notice` (an inline message or error that belongs to the page), `toasts` (flash messages; rendered by the layouts), `skeleton` (content that loads after the page).

Pages a role cannot open show the shared 403 page, unknown addresses show the 404 page, and a form from another site with an expired token shows the 419 page (`resources/views/errors/`).

## Files owned by the workspace

Do not modify these. Ask the project leader instead:

- `resources/views/components/layouts/`
- `resources/views/components/shell/`
- `resources/views/components/ui/`
- `resources/css/design-system/`
- `resources/js/shell/`
- `resources/js/motion/`
- `app/Support/`
- `app/Http/Middleware/`
- `app/Http/Controllers/Workspace/`
- `resources/views/workspace/`
- `resources/views/errors/`
