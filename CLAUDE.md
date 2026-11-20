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
php artisan migrate --seed   # RbacSeeder seeds roles & permissions; login: test@example.com / password (super-admin)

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
- `routes/api.php`: JSON API for the driver PWA under `/api/driver/*`, protected by `auth:driver`. Errors under `api/*` are always rendered as JSON (`bootstrap/app.php`).
- Driver PWA auth: JWT (HS256, `firebase/php-jwt`) issued and read by `app/Support/DriverToken`; the `driver` guard (`driver-jwt`, registered in `AppServiceProvider`) reads the `Authorization: Bearer` token and rejects drivers that are not verified. Settings in `config/jwt.php` (`JWT_SECRET`, falls back to `APP_KEY`; `JWT_TTL` in minutes). Tokens are stateless, so there is no server-side logout or refresh.
- `app/Http/Controllers/Auth/AuthenticatedSessionController` + `app/Http/Requests/Auth/LoginRequest`: session login (email + password against `users`; only users with `email_verified_at` set may sign in, rate-limited) and sign-out. `HandleInertiaRequests` shares `auth.user` (`id`, `name`, `email`) and `auth.permissions`.
- `app/Http/Controllers/Driver/*` + `app/Http/Requests/Driver/*`: driver account CRUD and activation (`/drivers`, page `pages/driver`). Photos are stored on the `public` disk under `drivers/` (requires `php artisan storage:link`).
- `app/Http/Controllers/Vehicle/*` + `app/Http/Requests/Vehicle/*`: vehicle CRUD (`/vehicles`, page `pages/fleet`). Plate numbers are normalized to `"KB 8082 CG"` form before validation (`VehicleRequest::prepareForValidation`, mirrored by `normalizePlate` in `pages/fleet/schema/vehicle.ts`) and are unique.
- `app/Http/Controllers/Rbac/*`: users, roles, permission resources, role permissions, user verification.
- `app/Http/Requests/Rbac/*`: Form Requests for validation.
- `app/Models`: `User`, `Role`, `Permission`, with the `user_roles` and `role_permissions` pivot tables. `Driver` is a separate authenticatable (login for the driver PWA, not the admin app); `verified_at` null means not active. Driver passwords are intentionally stored as plain text (no `hashed` cast), so driver login must compare them directly, not with `Hash::check`.
- `resources/js/pages/<name>/index.tsx`: one folder per page. The resolver in `app.tsx` maps `Inertia::render('users')` to `pages/users/index.tsx`.
  - `pages/<name>/components/`: components specific to that page (create/edit/delete dialogs, tables, etc.)
  - `pages/<name>/schema/`: zod schemas for forms
  - `pages/<name>/hooks/`: hooks specific to that page (e.g. `use-user-filters`)
  - `pages/<name>/lib/`: page logic without React (e.g. list filters)
- `resources/js/components/`: shared components (`confirm-dialog`, `row-actions-menu`, `status-badge`, `page-header`, `filter-tabs`, `empty-state`, sidebar, etc.); `components/ui/` holds shadcn. Use `StatusBadge` (`tone`: success/warning/neutral) for status pills and plain shadcn `Badge` for other labels such as roles.
- `resources/js/hooks/`: `use-permission`, `use-dialog-state`, `use-form-errors`, etc.
- `resources/js/lib/permissions.ts`: permission checks without React.
- `resources/js/lib/format.ts`: shared display helpers (`getInitials`, `formatRelative`, `formatDateTime`).
- `resources/js/types/`: shared types (`index.ts`, `rbac.ts`).
- `resources/js/data/`: temporary dummy data until backend endpoints exist.

## Conventions

### Backend
- Validate with Form Requests in `app/Http/Requests/<Domain>/`, not inline validation. Custom validation messages are written in Indonesian.
- Query Eloquent directly in controllers (no repository or service layer). Select columns explicitly and shape props with `->map()` before passing them to Inertia. Send dates as ISO 8601 (`toIso8601String()`).
- Wrap operations that write to more than one table in `DB::transaction`.
- Write actions return `to_route('<resource>.index')`.
- Read input with `$request->safe()->only([...])` or `$request->validated('field')`.

### RBAC
- Permissions are strings in the form `"{resource}:{action}"`, e.g. `driver:create`.
- On the frontend, check permissions with `usePermission()` (`allowPerm`, `allowAny`, `allowAll`), fed by the Inertia prop `auth.permissions`.
- Role and resource names use lowercase letters, digits, `-` or `_`, with no spaces (`PermissionResourceRequest::IDENTIFIER_PATTERN`).

### Frontend
- Pages are exported as `export default function Page(props)` and wrapped in `AppMainLayout`.
- Send requests with `router.post/put/delete(route('route.name'), payload, options)` using `preserveScroll: true`. Form fields use camelCase and are converted to snake_case in a `toPayload` function that matches the Form Request.
- Optional photos (drivers, vehicles) use the shared `PhotoField` (form), `PhotoAvatar` (rounded-square thumbnail, click to preview) and `PhotoPreviewDialog` components, with `photoFileSchema` from `lib/photo.ts`. The backend stores them on the `public` disk under `<resource>/`, sends `photo_url`, accepts `photo` + `remove_photo`, and deletes the old file after saving.
- File uploads send `forceFormData: true`; updates with a file use `router.post(route('x.update', id), { ...payload, _method: 'put' })` because PHP does not parse multipart PUT bodies.
- zod schemas in `schema/` mirror the backend Form Request rules. Add a comment referencing the request class.
- Dialog state uses `useDialogState<T>()`, and risky actions go through `ConfirmDialog`.
- List pages (see `pages/users`, `pages/log-activity-driver`) share one layout: a `bg-[#F7F7F8]` content wrapper, `PageHeader` (breadcrumb, title, description, actions), then a white bordered `section` with a toolbar (`FilterTabs` on the left, filters on the right), the table, `EmptyState`, and a "Menampilkan x dari y" footer.
- Client-side list filters go in a page hook (see `pages/users/hooks/use-user-filters.ts`, pure logic in `pages/users/lib/filters.ts`) and are stored in the URL query string with `window.history.replaceState(window.history.state, ...)` to keep Inertia's history state. Pass `preserveState: true` on actions so filters survive the reload.
- Imports use the `@/` alias (see `tsconfig.json`).

### General
- Code comments and UI text are written in Indonesian; code identifiers (variables, functions, classes) are in English.
- Commit style: Conventional Commits, e.g. `refactor(permissions): one component per action`.

### Tests
- Pest feature tests per domain in `tests/Feature/<Domain>/`. Test names are descriptive English sentences.
- For Inertia pages, use `assertInertia` with `->component('name', false)` (`false` because the page file lives at `pages/<name>/index.tsx`).

## Unfinished work (check before changing related areas)

- All routes except `sign-in` are behind the `auth` middleware, but there is no per-route permission middleware yet (see the TODO in `routes/web.php`). Permissions are only enforced in the UI via `usePermission()`.
- The driver activity log, finding reports, and Cartrack pages still use dummy data (`resources/js/data`), including their vehicle and driver lists; they are not linked to the `vehicles` and `drivers` tables yet.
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