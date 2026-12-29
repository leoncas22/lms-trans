# CLAUDE.md

Multi-company Learning Management System. Companies share one application and one database, and no company may ever see another company's data. One person can belong to several companies.

Laravel Boost's generated rules are imported below. Where the two differ, this file wins.

@AGENTS.md

## Current state

The architecture decisions of 2026-12-29 are approved. Phase 1A, authentication and identity, and Phase 1B, companies and user administration, are built on `feature/phase-1-foundation` and not merged into `main`. No learning module exists yet.

| | Approved | Installed now |
| --- | --- | --- |
| PHP | **8.2** | 8.2 through XAMPP |
| Laravel | **12** | 12 |
| Database | **MariaDB 10.11.20**, the same in development, tests and production | MariaDB 10.11.20 through XAMPP |
| Interface | Blade, Livewire 4 with its Alpine.js, Tailwind CSS 4, Vite | Blade, Livewire 4, Tailwind CSS 4, Vite |

**Do not upgrade to PHP 8.3 or later or to Laravel 13, and do not add anything that needs them.** The production server provides XAMPP with PHP 8.2 and decides what is compatible. Security support ends on 31 December 2026 for PHP 8.2 and on 24 February 2027 for Laravel 12. This is a known, accepted risk, and not a reason to start an upgrade.

The Phase 1 packages are installed: Livewire, Fortify and IBM Plex Sans. Fortify's own routes stay switched off in `AppServiceProvider`; the addresses in use are in `routes/web/auth.php`. Registration and passkeys stay off. Other packages are not approved. Both local databases have the Phase 1A and 1B tables. Do not go beyond Phase 1B until the owner says so. Check [docs/IMPLEMENTATION-ROADMAP.md](docs/IMPLEMENTATION-ROADMAP.md) for the current phase, and do not build ahead of it.

## Read before you work

| When you touch | Read first |
| --- | --- |
| Why something was decided | [docs/DECISION-LOG.md](docs/DECISION-LOG.md) |
| Scope, features, acceptance criteria | [docs/PRD.md](docs/PRD.md) |
| Structure, tenancy, queues, files | [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) |
| Migrations, models, queries | [docs/DATABASE-ERD.md](docs/DATABASE-ERD.md) |
| Policies, routes, menus | [docs/ROLES-AND-PERMISSIONS.md](docs/ROLES-AND-PERMISSIONS.md) |
| Any screen, component or email | [docs/DESIGN-SYSTEM.md](docs/DESIGN-SYSTEM.md) |
| Authentication, uploads, logging, anything tenant-facing | [docs/SECURITY.md](docs/SECURITY.md) |
| Server, release, scheduler, worker | [docs/WINDOWS-SERVER-DEPLOYMENT.md](docs/WINDOWS-SERVER-DEPLOYMENT.md) |

If code and a document disagree, say so and fix one of them in the same change.

## Rules that must not be broken

1. **Tenant isolation fails closed.** Every company-owned table has a non-null `company_id`, and its model uses the `BelongsToCompany` trait. A query without a company context throws an exception. It never returns every company's rows.
2. **Never trust a company from the browser.** The company in `/c/{company}/...` must match an active membership and the company selected in the session, checked on every request. `company_id` itself is never in `$fillable`, a form or a Livewire property.
3. **Validation rules ignore global scopes.** Every `exists` and `unique` rule on a company-owned table needs an explicit `where('company_id', ...)`. The same goes for `DB::table()` and raw SQL.
4. **Every protected action goes through a policy**, and every Livewire action authorizes again. Hiding a button is not authorization.
5. **`SUPER_ADMIN` has no access to company data by default.** Do not add a `Gate::before` that returns `true`. The only way in is an audited, read-only break-glass grant, on separate pages without Livewire.
6. **Published course versions, submitted quiz attempts, issued certificates and audit entries are immutable.** Create a new record instead of editing history.
7. **Quiz answers stay on the server.** Never send `is_correct` to the browser before the attempt is submitted.
8. **Learning files are private.** Serve them through an authorizing controller, never from `public/`.
9. **Every new tenant-facing endpoint ships with a cross-company test** that expects 404 for another company's record, including for a person who belongs to both companies.
10. **Roles belong to a membership, not to a user.** Tenant records point to `company_membership_id`. Platform roles are separate.
11. **Livewire updates skip page middleware** unless it is registered as persistent. Account, company and language checks must be. `Livewire::test()` does not cover this, so test the real update address.
12. **Tests may only touch `lms_laravel_test`,** with the account `lms_test`. Development uses `lms_laravel`. Never use production credentials outside the server. Never weaken the test database guard, and never run `migrate:fresh`, `migrate:refresh`, `migrate:reset` or `db:wipe` on another database.

13. **A company keeps an active administrator** through suspensions and role changes. Lock the company row with `CompanyLock` before reading. The only exception is a super admin's emergency account lock (Decisions 14 and 15): it needs a reason and a confirmed list of affected companies, and no company's audit entry or notice may name another company.

## This repository is public

- Never commit credentials, real host names, IP addresses, server paths, customer names or personal data. This includes documents, tests, seeders and screenshots.
- Use `lms.example.com`, `D:\apps\lms` and `example.com` addresses as placeholders.
- `.env` stays untracked. `.env.example` holds names and safe defaults only.
- Report an unfixed vulnerability privately to the owner. Do not write it into a tracked file.

## Compatibility

- Code must run on **PHP 8.2**. Do not use typed class constants, `#[\Override]`, `json_validate()`, property hooks or other features from PHP 8.3 onwards.
- Before adding or updating a package, check that the version supports PHP 8.2 and Laravel 12. Never use `--ignore-platform-reqs`.
- Database: **MariaDB 10.11.20** through the `mariadb` connection. Do not install another version or use features that 10.11 lacks. Follow the compatibility rules in [docs/DATABASE-ERD.md](docs/DATABASE-ERD.md). Do not use SQLite for development or tests. It does not reproduce the foreign keys, column types, locking or collation of MariaDB, so verify every migration and tenant test on MariaDB 10.11.20.
- Tests extend `Tests\TestCase`, which runs `App\Support\TestDatabaseGuard`. They need `.env.testing`. If the guard stops a run, fix the environment, never the guard.
- XAMPP and its database belong to other work too. Do not change, upgrade or overwrite them, and do not install a second database, without approval.
- The production host is Windows. Do not depend on `pcntl`, Horizon, Unix sockets, symlinks created by the web process, or shell pipelines.

## Conventions

- Controllers stay thin: a form request validates, a policy authorizes, an action class in `app/Actions/<Module>` does the work.
- Enum cases are TitleCase and stored values are upper snake case: `CompanyRole::CompanyAdmin` stores `COMPANY_ADMIN`.
- URLs use `public_id` (ULID), never the numeric key.
- Store timestamps in UTC, and keep `app.timezone` at UTC. Display them in the company's time zone, or in `config('app.display_timezone')` where no company applies. Do not use `NOW()` or `useCurrent()` for stored values.
- Indonesian (`id`) is the default language and English (`en`) the alternative. All interface text comes from `lang/id` and `lang/en`, with the same keys in both. Company content is stored as written.
- Alpine.js comes with Livewire. Do not install it separately.
- Colours, spacing and radii come from design tokens. No raw hex values in Blade files.

## Commands

```bash
composer run dev                        # server, queue, logs and Vite
php artisan test --compact              # tests
vendor/bin/pint --dirty --format agent  # format changed PHP files
npm run build                           # production assets
composer audit && npm audit             # known vulnerabilities
```

## Working agreement

- Do not commit, push, rewrite history or change Git configuration unless the owner asks.
- Ask before adding a dependency. The reviewed ones are in the roadmap, section 5. Being listed there is not approval to install.
- Laravel Boost writes its guidelines to `CLAUDE.md` when this file exists. After running `boost:install` or `boost:update`, check for a second `<laravel-boost-guidelines>` block here. Keep that block in `AGENTS.md` only.
