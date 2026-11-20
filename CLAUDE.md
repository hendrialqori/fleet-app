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

- `routes/web.php`: all routes. Pages without a backend yet are rendered directly with an `Inertia::render(...)` closure.
- `app/Http/Controllers/Auth/AuthenticatedSessionController` + `app/Http/Requests/Auth/LoginRequest`: session login (email + password against `users`; only users with `email_verified_at` set may sign in, rate-limited) and sign-out. `HandleInertiaRequests` shares `auth.user` (`id`, `name`, `email`) and `auth.permissions`.
- `app/Http/Controllers/Rbac/*`: users, roles, permission resources, role permissions, user verification.
- `app/Http/Requests/Rbac/*`: Form Requests for validation.
- `app/Models`: `User`, `Role`, `Permission`, with the `user_roles` and `role_permissions` pivot tables.
- `resources/js/pages/<name>/index.tsx`: one folder per page. The resolver in `app.tsx` maps `Inertia::render('users')` to `pages/users/index.tsx`.
  - `pages/<name>/components/`: components specific to that page (create/edit/delete dialogs, tables, etc.)
  - `pages/<name>/schema/`: zod schemas for forms
  - `pages/<name>/hooks/`: hooks specific to that page (e.g. `use-user-filters`)
  - `pages/<name>/lib/`: page logic without React (e.g. list filters)
- `resources/js/components/`: shared components (`confirm-dialog`, `row-actions-menu`, `status-badge`, sidebar, etc.); `components/ui/` holds shadcn. Use `StatusBadge` (`tone`: success/warning/neutral) for status pills and plain shadcn `Badge` for other labels such as roles.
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
- zod schemas in `schema/` mirror the backend Form Request rules. Add a comment referencing the request class.
- Dialog state uses `useDialogState<T>()`, and risky actions go through `ConfirmDialog`.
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
- The driver activity log, finding reports, Cartrack, fleet, and driver pages still use dummy data (`resources/js/data`).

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