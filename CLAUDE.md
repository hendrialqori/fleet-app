# Fleet App

Internal fleet management app: driver activity logs, fleet finding reports, Cartrack monitoring, fleet & driver data, and access control (RBAC).

## Stack

- **Backend:** Laravel 12 (PHP ^8.2, CI uses 8.4), Inertia.js v2, Ziggy (`route()` on the frontend)
- **Frontend:** React 19 + TypeScript, Tailwind CSS v4, shadcn/ui (Radix) components in `resources/js/components/ui`, `lucide-react` icons, `zod` v4 for form validation, `ag-grid` for data tables, `@react-pdf/renderer` for PDFs, `date-fns` for dates
- **DB:** MySQL for development and production. Tests (local and CI) run on in-memory SQLite as configured in `phpunit.xml`, so avoid MySQL-only queries or provide a SQLite-compatible alternative.
- **Test:** Pest 3 (`tests/Feature`, `tests/Unit`)
- **Tooling:** Laravel Boost (skills in `.claude/skills`), Pint, ESLint, Prettier

## Commands

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
# set DB_CONNECTION=mysql, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD in .env
php artisan migrate --seed   # RbacSeeder seeds roles & permissions; login: test@example.com / password (super admin role, `RBAC_SUPER_ADMIN_ROLE`, default `superadmin`)

composer dev          # server + queue + logs (pail) + vite together
npm run dev           # vite only
npm run build

./vendor/bin/pest                         # all tests
./vendor/bin/pest tests/Feature/Rbac      # a single folder
vendor/bin/pint                           # format PHP
npm run format && npm run lint            # format + lint frontend
```

CI (`.github/workflows`) runs on the `main` and `develop` branches: `lint.yml` (Pint, Prettier, ESLint) and `tests.yml` (asset build + Pest). Run all three before pushing.

## Structure

- `routes/web.php`: admin app routes (Inertia, session). Pages without a backend yet are rendered directly with an `Inertia::render(...)` closure.
- `routes/api.php`: JSON API for the driver PWA under `/api/driver/*`, protected by `auth:driver`. Errors under `api/*` are always rendered as JSON (`bootstrap/app.php`). API controllers live in `app/Http/Controllers/Api/` and return plain JSON shaped in the controller.
- Driver PWA auth: JWT (HS256, `firebase/php-jwt`) issued and read by `app/Support/DriverToken`; the `driver` guard (`driver-jwt`, registered in `AppServiceProvider`) reads the `Authorization: Bearer` token and rejects drivers that are not verified. Settings in `config/jwt.php` (`JWT_SECRET`, falls back to `APP_KEY`; `JWT_TTL` in minutes). Tokens are stateless, so there is no server-side logout or refresh.
- Web Push: `App\Support\WebPush`, a static wrapper around `minishlink/web-push` (aes128gcm, sequential `flush()`). `send()` returns per subscription `ok` / `expired` (404/410: delete it) / `status` / `error`; `isValidEndpoint()` (official push hosts only, SSRF guard) and `isValidKeys()` validate subscriptions. Tests replace HTTP with `WebPush::fakeHttp(HandlerStack)` (Guzzle `MockHandler`), not `Http::fake`. Keys in `config/webpush.php` (`VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, `VAPID_SUBJECT`), generated once with `php artisan webpush:vapid`. On XAMPP Windows OpenSSL cannot create EC keys without the system environment variable `OPENSSL_CONF=C:\xampp\php\extras\openssl\openssl.cnf` (set it in Windows, not `.env`, then restart Apache and the terminal); Linux needs nothing.
- Browser notifications for admins: `push_subscriptions` (model `PushSubscription`, one row per browser, `user_id` cascade, unique `endpoint_hash`), saved and removed by `POST` / `DELETE /push-subscriptions` (`PushSubscriptionController`, open to every signed-in user, called with `fetch` from `lib/push.ts`; a re-used endpoint moves to the signed-in user). The service worker is `public/sw.js`; sign-out unsubscribes first. Notifications cannot play a custom sound themselves: the chosen sound (`lib/push-sound.ts`, stored per browser in Cache Storage so the service worker can read it; files in `public/`) is played by one open app tab (`PushSoundPlayer` in `AppMainLayout`, messaged by `sw.js`, which then shows the notification silent); with no tab open the system sound plays. Users manage it under Pengaturan > Notifikasi (`/settings/notifications`, `Settings\NotificationSettingsController`, page `pages/settings/notifications`, sidebar group for everyone; future settings pages go under `pages/settings/<name>`): turn it on/off for this browser (`usePushSubscription`), send a test (`POST /push-subscriptions/test`, sent directly, not queued) and remove other devices (`DELETE /push-subscriptions/{id}`, own rows only). Recipients are filtered when sending with `User::allowedTo('resource:action')` (verified users who pass that permission). 
- Notifications (bell + push): Laravel notifications in `app/Notifications`, queued (`ShouldQueue`, needs a queue worker, `QUEUE_CONNECTION=database`), sent with `Notification::send(User::allowedTo('resource:action')->get(), ...)` through `via()` = `['database', WebPushChannel::class]`. `toArray()` feeds the bell (`type`, `title`, `description`, `url` as an app path); `toWebPush()` returns `{payload, options}` for `App\Notifications\Channels\WebPushChannel`, which sends to the user's devices and deletes expired ones. The bell (`NotificationBell` in `AppMainLayout`) reads the shared prop `notifications` (`unread_count` + 20 latest), reloads it with `only: ['notifications']` when `sw.js` reports a push and every 30 s (`usePoll`); `POST /notifications/{id}/read` marks one read and redirects to its `url`, `POST /notifications/read-all` marks all. A new notification type also needs an entry in `TYPE_STYLES` (`notification-menu.tsx`) and `NotificationType`. Current triggers: `DriverLogCreated`, on the first PWA upload of a driver's day, to `driver-logs:read` users; `ServiceRequestCreated` (new PWA request) and `ServiceRequestApproved` (approved by a supervisor driver in the PWA, not from the admin app), both extending `ServiceRequestNotification`, to `service-requests:read` users.
- `app/Http/Controllers/Auth/AuthenticatedSessionController` + `app/Http/Requests/Auth/LoginRequest`: session login (email + password against `users`; only users with `email_verified_at` set may sign in, rate-limited) and sign-out. `HandleInertiaRequests` shares `auth.user` (`id`, `name`, `email`) and `auth.permissions`.
- `app/Http/Controllers/Driver/*` + `app/Http/Requests/Driver/*`: driver account CRUD and activation (`/drivers`, page `pages/driver`). Photos are stored on the `public` disk under `drivers/` (requires `php artisan storage:link`).
- `app/Http/Controllers/Vehicle/*` + `app/Http/Requests/Vehicle/*`: vehicle CRUD (`/vehicles`, page `pages/fleet`). Plate numbers are normalized to `"KB 8082 CG"` form before validation (`App\Support\PlateNumber::normalize()` / `PATTERN`, mirrored by `normalizePlate` in `pages/fleet/schema/vehicle.ts`) and are unique.
- `app/Http/Controllers/Location/*` + `app/Http/Requests/Location/*`: branch locations (`/locations`, page `pages/location`), name (unique) and optional address. Vehicles have a nullable `location_id`; a location that still has vehicles cannot be deleted (`DeleteLocationRequest`, plus `restrictOnDelete` on the foreign key).
- `app/Http/Controllers/FindingReport/*` + `app/Http/Requests/FindingReport/*`: finding reports (`/finding-reports`, page `pages/finding-reports-fleet`), create and delete only. The PDF is built and compressed in the browser (`export-finding-report.tsx`, images resized/re-encoded as JPEG) and uploaded as a finished file (max 10 MB). The `finding_reports` table only stores `file_path` (public disk, `finding-reports/`); the file name keeps the original name plus a random suffix, and the display name and period are read back from it (`FindingReport::displayName()` / `period()`).
- `app/Http/Controllers/DriverLog/*` + `app/Http/Requests/DriverLog/*`: driver logs in the admin app (`/driver-logs`, page `pages/driver-log`, model `DriverLog`, table `log_drivers`; the name "activity log" is kept free for a future audit log of all users): list, delete, add (`StoreDriverLogRequest`, for drivers who cannot upload from the PWA; rejected if the driver already has a log on that date), and edit (`UpdateDriverLogRequest`, photos only: driver, vehicle and time cannot change). Admin add/edit and PWA upload share `DriverLog::saveUpload()` and the `HandlesDriverLogPhotos` request trait (photos max 5 MB). One log per driver per day, checked in the app by the date of `created_at` (`DriverLog::scopeForDriverOn`, no unique index). `created_at` is the activity time (first upload; for a log an admin adds it is the chosen time, as are `updated_at` and `fuel_receipt_uploaded_at`), `updated_at` the last change; date filters and ordering use `created_at`. Other columns: `vehicle_id` and `driver_id` (both null on delete), four photo paths (public disk, `driver-logs/Y-m/`, older files under `activity-logs/`; field ↔ column map in `DriverLog::PHOTO_FIELDS`), and `fuel_receipt_uploaded_at` (set every time a fuel receipt photo is uploaded or replaced). There is no status column: "mengisi BBM" means `fuel_receipt_photo` is set (`DriverLog::scopeRefueled`). A log is complete when both odometer photos are set and the two fuel photos (from zero + receipt) are either both set or both empty (`DriverLog::missingPhotos()` / `isComplete()`).
- `app/Http/Controllers/DashboardController` (`/dashboard`, page `pages/dashboard`): today's log summary, daily log chart, incomplete logs, idle vehicles, drivers awaiting activation, and the 10 most recent activity log entries (`recent_activity`, super admin only, checked with `isSuperAdmin()`). Each other section is computed only if the user has its permission (checked server-side with `permissionKeys()`), otherwise the prop is `null` and the widget is hidden.
- Driver PWA log upload: `GET` / `POST /api/driver/activity-logs/today` (`Api\DriverTodayLogController`, `DriverTodayLogRequest`; the URL keeps its old name). POST is multipart and creates or updates today's log: `plate_number` (must exist in `vehicles`, required on the first upload of the day, can be changed later) and any of the four photos, uploaded in stages; a photo sent again replaces the old file. Optional `fuel_receipt_uploaded_at` (ISO 8601) is the receipt time taken on the phone, for uploads delayed by lost signal: it must be today and not in the future (`DriverTodayLogRequest::CLOCK_TOLERANCE_MINUTES`), can be sent alone to correct the time of an existing receipt, and without it the receipt time is the server's upload time. The response sends `created_at`, `updated_at` and `fuel_receipt_uploaded_at`. Drivers pick the vehicle from `GET /api/driver/vehicles` (`Api\DriverVehicleController`), a plain JSON array of every vehicle ordered by plate number (`id`, `plate_number`, `brand_model`, `location` `{id, name}` or null, `photo_url`). "Today" and all date filters use the app timezone, `APP_TIMEZONE=Asia/Pontianak` (WIB).
- Drivers have a `position`: `driver` (default) or `supervisor-driver` (`Driver::POSITIONS`, `isSupervisor()`).
- Service requests (`service_requests`, model `ServiceRequest`): created by drivers in the PWA via `/api/driver/service-requests` (`Api\DriverServiceRequestController`, requests in `app/Http/Requests/ServiceRequest/`); the admin app lists, approves and deletes them (any status) (`/service-requests`, `ServiceRequest\ServiceRequestController`, page `pages/service-request`, menu Laporan, server-side filters by status and service date, permissions `service-requests:read` / `approve` / `delete`). Service types (`SERVICE_TYPES` keys, ordered by `orderServiceTypes()`) and additional items are JSON columns. No status column: pending = `approved_at` null, approved, completed = `completed_at` set; no rejection. The owner edits/deletes while pending, a supervisor driver approves others' requests (`approve()`, approver in `approved_by_driver_id` or `approved_by_user_id` + `approver_name` / `approver_role` snapshots), the owner then replaces `additional_items` and completes with `returned_at` (`complete()`). Who may do what lives in `ServiceRequest::denialFor()`, used by the Form Requests' `authorize()` (403 with the reason); responses carry no per-request flags, the PWA combines `driver.permissions` from login / `GET /me` (`Driver::permissionKeys()`: `service-requests:create`, plus `service-requests:approve` for supervisors) with status and owner. Approve/complete are logged manually as `approve` / `complete`. The PWA API reference is `docs/api/driver-service-requests.md`; update it whenever these endpoints change.
- Activity log (`activity_logs`, model `ActivityLog`, no `updated_at`, no foreign keys): one readable sentence per action, e.g. "Admin Fleet menghapus data kendaraan dengan plat KB 1234 MP". Actions by drivers and users are logged, but a super admin only for `ActivityLogger::SUPER_ADMIN_ACTIONS` (CRUD, login and approve, not logout); actions without an actor (seeders, cron, queue) are skipped, and access control (roles, permissions, role assignment) is never logged. Models using `App\Traits\LogsActivity` (`User`, `Driver`, `Vehicle`, `Location`, `DriverLog`, `FindingReport`) log create/update/delete automatically through `App\Support\ActivityLogger::logModel()`; they implement `activityModule()`, `activityLabel()`, `activityIdentity()` (a human identifier, not the id) and optionally `activityFields()` (column => label, never passwords or tokens) and `activityValue()` (display of a value, e.g. a location name instead of `location_id`). An update that changes no listed field is not logged. Manual entries use `ActivityLogger::log($action, $module, $text, $actor = null)` (admin login/logout, driver login). The actor is read from the `web` guard, then `driver`. Query-builder `update()`/`delete()` and pivot `sync()` fire no model events; for a logged model, add one manual `ActivityLogger::log()` per action instead of looping over rows. The users and drivers tables have a "Log aktivitas" row action that opens `ActivityLogSheet` (`components/activity-log-sheet.tsx`), (action pill: shared `ActivityActionBadge`), fed by `GET /users/{user}/activity-logs` and `/drivers/{driver}/activity-logs` (`ActivityLog\ActorActivityLogController`, permissions `users:logs` / `drivers:logs`).
- `app/Http/Controllers/Rbac/*`: users, roles, permission resources, role permissions, user verification.
- `app/Http/Requests/Rbac/*`: Form Requests for validation.
- `app/Models`: `User`, `Role`, `Permission`, with the `user_roles` and `role_permissions` pivot tables. `Driver` is a separate authenticatable (login for the driver PWA, not the admin app); `verified_at` null means not active. Driver passwords are intentionally stored as plain text (no `hashed` cast), so driver login must compare them directly, not with `Hash::check`.
- `resources/js/pages/<name>/index.tsx`: one folder per page. The resolver in `app.tsx` maps `Inertia::render('users')` to `pages/users/index.tsx`.
  - `pages/<name>/components/`: components specific to that page (create/edit/delete dialogs, tables, etc.)
  - `pages/<name>/schema/`: zod schemas for forms
  - `pages/<name>/hooks/`: hooks specific to that page (e.g. `use-user-filters`)
  - `pages/<name>/lib/`: page logic without React (e.g. list filters)
- `resources/js/components/`: shared components (`confirm-dialog`, `status-badge`, `page-header`, `filter-tabs`, `search-input`, `list-table`, `table-row-actions`, `verification-status`, `relative-date`, `empty-state`, sidebar, etc.); `components/ui/` holds shadcn. `row-actions-menu` (popover style) is only left on the permissions page; new tables use `TableRowActions`. Use `StatusBadge` (`tone`: success/warning/neutral) for status pills and plain shadcn `Badge` for other labels such as roles.
- `resources/js/hooks/`: `use-permission`, `use-dialog-state`, `use-form-errors`, `use-debounced-value`, `use-url-search`, etc.
- `resources/js/lib/permissions.ts`: permission checks without React.
- `resources/js/lib/format.ts`: shared display helpers (`getInitials`, `formatRelative`, `formatDateTime`).
- `resources/js/types/`: shared types (`index.ts`, `rbac.ts`, `pagination.ts`, one file per domain).

## Conventions

### Backend
- Validate with Form Requests in `app/Http/Requests/<Domain>/`, not inline validation. Custom validation messages are written in Indonesian.
- Query Eloquent directly in controllers (no repository or service layer). Select columns explicitly and shape props with `->map()` before passing them to Inertia. Send dates as ISO 8601 (`toIso8601String()`).
- Wrap operations that write to more than one table in `DB::transaction`.
- Write actions return `to_route('<resource>.index')`.
- Read input with `$request->safe()->only([...])` or `$request->validated('field')`.

### RBAC
- Permissions are strings in the form `"{resource}:{action}"`, e.g. `drivers:create`. Resource names follow the menus: `driver-logs`, `drivers`, `finding-reports`, `locations`, `permissions` (the Permissions page: roles, resources, role permissions), `service-requests`, `users`, `vehicles` (seeded by `RbacSeeder`).
- Permissions are enforced per route with the `permission:{resource}:{action}` middleware (`EnsureUserHasPermission`, alias in `bootstrap/app.php`), never in controllers. CRUD resources use the `$crud` helper in `routes/web.php` (index = read, store = create, update = update, destroy = delete); extra routes (e.g. verification) use `update`, unless they have their own action (e.g. `users:logs`, `drivers:logs` for activity logs). A new action is added to `RbacSeeder::RESOURCES` and in a migration that inserts it (`insertOrIgnore`), so existing databases get it too. The dashboard is open to every signed-in user and gates its sections itself.
- Users with the super admin role (`config/rbac.php`, `RBAC_SUPER_ADMIN_ROLE`) pass every check (`User::allows()` / `isSuperAdmin()`), and `permissionKeys()` returns every registered permission for them.
- On the frontend, read permissions with the global `usePermission()` hook (fed by the Inertia prop `auth.permissions`) inside the component that needs them; do not pass permission flags through props. Use `<Guard allow="resource:action">` (`components/guard.tsx`) to show or hide elements, and `guard("resource:action", fn)` for action callbacks: it returns `fn` when allowed and `undefined` otherwise. `can(...)` returns a boolean; an array means any of them.
- The UI hides what the user may not do: sidebar items need the page's `read` permission (`READ_PERMISSION_BY_URL` in `app-sidebar.tsx`; a group with no visible items is hidden). `TableRowActions` / `RowActionsMenu` hide an `onEdit` / `onDelete` / action `onSelect` that is `undefined`, so tables write `onEdit={guard("vehicles:update", () => onEdit(vehicle))}`. UI-only permissions without a route (e.g. `finding-reports:export` for downloading and exporting the public PDF) are checked only this way.
- Role and resource names use lowercase letters, digits, `-` or `_`, with no spaces (`PermissionResourceRequest::IDENTIFIER_PATTERN`).

### Frontend
- Pages are exported as `export default function Page(props)` and wrapped in `AppMainLayout`.
- Send requests with `router.post/put/delete(route('route.name'), payload, options)` using `preserveScroll: true`. Form fields use camelCase and are converted to snake_case in a `toPayload` function that matches the Form Request.
- Optional photos (drivers, vehicles) use the shared `PhotoField` (form), `PhotoAvatar` (rounded-square thumbnail, click to preview) and `PhotoPreviewDialog` components, with `photoFileSchema` from `lib/photo.ts`. The backend stores them on the `public` disk under `<resource>/`, sends `photo_url`, accepts `photo` + `remove_photo`, and deletes the old file after saving.
- File uploads send `forceFormData: true`; updates with a file use `router.post(route('x.update', id), { ...payload, _method: 'put' })` because PHP does not parse multipart PUT bodies.
- zod schemas in `schema/` mirror the backend Form Request rules. Add a comment referencing the request class.
- Dialog state uses `useDialogState<T>()`, and risky actions go through `ConfirmDialog`.
- List pages (`pages/users`, `pages/driver`, `pages/fleet`, `pages/location`, `pages/driver-log`, `pages/finding-reports-fleet`, `pages/service-request`) share one layout: a `-mx-5 flex-1 bg-[#F7F7F8]` content wrapper (fills the rest of `AppMainLayout`'s flex-column `section`), `PageHeader` (breadcrumb, title, description, actions), then a white bordered `section` with a toolbar (`FilterTabs` on the left, `SearchInput`/filters on the right), a `ListTable` with `ListRow`/`ListCell` and `TableRowActions` in the last column, `EmptyState`, and a "Menampilkan x dari y" footer.
- Client-side list filters (small lists sent whole: users, drivers, vehicles, locations, finding reports) go in a page hook (e.g. `pages/driver/hooks/use-driver-filters.ts`) with pure logic in `pages/<name>/lib/filters.ts` (`parseFilters` / `filtersToSearch`). The hook syncs them to the URL query string with `useUrlSearch`. Pass `preserveState: true` on actions so filters survive the reload.
- Server-side filters & pagination (growing lists, e.g. driver logs): an index Form Request exposes a lenient `filters()` method (unknown query values are ignored, no validation redirect on GET); the controller paginates with `->withQueryString()`, sends `{ data, current_page, last_page, per_page, total, from, to }` (`Paginated<T>`), `counts` per tab, and the applied `filters`, and redirects an out-of-range page to the last page. The page hook only builds the query and calls `router.get(route(...), query, { preserveState: true, preserveScroll: true, only: [...] })`; the footer uses `ListPagination`. Deletes on such pages return `back()` to keep the current page and filters.
- Data loaded inside a dialog or sheet (not a page prop) comes from a web route that returns JSON in the `Paginated<T>` shape, read with `fetch` in a hook (e.g. `hooks/use-activity-logs.ts`: `Accept: application/json`, aborts the previous request, "load more" by `?page=`). Such routes still use the `permission:` middleware.
- Imports use the `@/` alias (see `tsconfig.json`).

### General
- Code comments and UI text are written in Indonesian; code identifiers (variables, functions, classes) are in English.
- Commit style: Conventional Commits, e.g. `refactor(permissions): one component per action`.

### Tests
- Pest feature tests per domain in `tests/Feature/<Domain>/`. Test names are descriptive English sentences.
- For Inertia pages, use `assertInertia` with `->component('name', false)` (`false` because the page file lives at `pages/<name>/index.tsx`).
- Domain tests sign in with `superAdmin()`; permission tests use `userWithPermissions([...])` (both in `tests/Pest.php`). Route permissions are covered in `tests/Feature/Rbac/RoutePermissionTest.php`; add new routes to its dataset.

## Unfinished work (check before changing related areas)

- The Cartrack page (`pages/cartrack-monitoring`) has no route or menu item right now and still uses mock data (`components/mock-monitoring-data`).
- The activity log is shown per user and per driver, and the latest 10 entries on the dashboard (super admin only); there is no page listing all activity.
## Updating CLAUDE.md

After finishing a task, check whether your changes made anything in this file inaccurate. If so, update the affected section in the same commit and mention the change in your final summary.

Update it when there is:
- A new folder, domain, or module, or a folder that was moved, renamed, or removed (**Structure** section).
- A new pattern or convention that will be reused, e.g. Action classes, API Resources, or a new way of sending requests (**Conventions** section).
- A changed command, script, major dependency, or setup step (**Stack** and **Commands** sections).
- An item in **Unfinished work** that is done or has changed. Remove or adjust it, and add important new TODOs.

No update is needed for features that only add pages, CRUD, or components following patterns already documented here.

Writing rules:
- Edit only the affected section. Do not rewrite the whole file.
- Keep it concise: record rules that apply broadly, not details of a single feature or a change history.
- Describe the current state of the code, not plans.

## Formatting note

`.prettierrc` sets `singleQuote: true` and `tabWidth: 4`, but many files in `pages/`, `hooks/`, and `lib/` use double quotes and 3-space indentation. Running `npm run format` will rewrite those files. Follow `.prettierrc` for new code, and do not mix a bulk reformat with feature changes in the same commit.
