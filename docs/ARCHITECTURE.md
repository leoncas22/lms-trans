# Architecture

| | |
| --- | --- |
| Status | Updated on 2026-12-29 for decisions 7 and 9 (PHP 8.2, Laravel 12, MariaDB 10.11.20) |
| Last updated | 2026-12-29 |
| Related | [Decision log](DECISION-LOG.md), [PRD](PRD.md), [ERD](DATABASE-ERD.md), [Security](SECURITY.md), [Deployment](WINDOWS-SERVER-DEPLOYMENT.md) |

## 1. Overview

The LMS is one Laravel application that renders its pages on the server and uses one MariaDB database. Business code is grouped by module inside Laravel's standard folders.

```mermaid
flowchart LR
    B[Browser] -->|HTTPS| A[Apache in XAMPP on Windows Server]
    A --> P[Laravel 12 on PHP 8.2]
    P --> D[(MariaDB 10.11.20)]
    P --> F[Private file storage]
    P -->|jobs table| W[Queue worker]
    S[Windows Task Scheduler] -->|every minute| C[Laravel scheduler]
    C -->|jobs table| W
    W --> D
    W --> F
    W -->|SMTP| M[Mail server]
```

### Technology

| Concern | Approved choice | Installed today |
| --- | --- | --- |
| Language | PHP 8.2 | 8.2.37 through XAMPP |
| Framework | Laravel 12 | 12.78.0 |
| Database | **MariaDB 10.11.20** in every environment | SQLite; MariaDB 10.11.20 is available in XAMPP |
| Web server | Apache 2.4 through XAMPP | Apache 2.4.72 through XAMPP |
| Interface | Blade, Livewire 4, Tailwind CSS 4 | Blade, Tailwind CSS 4 |
| Small interactions | Alpine.js, as delivered with Livewire | – |
| Asset build | Vite | Vite 6 |
| Queue, cache, sessions | Database drivers | Configured |
| Tests and style | PHPUnit 11, Pint | PHPUnit 11, Pint |

The production server decides which versions are possible. PHP 8.3 or later and Laravel 13 are ruled out ([decision 7](DECISION-LOG.md#decision-7-keep-php-82-and-laravel-12)). Further packages are listed in the [package review](IMPLEMENTATION-ROADMAP.md#5-package-review) and await approval.

## 2. Architectural decisions

### AD-1: Modular monolith

**Decision:** one deployable application with clear module boundaries.

| Option | Assessment |
| --- | --- |
| **Modular monolith** | Chosen. One release, simple transactions, fits one Windows server and a small team. |
| Separate frontend and API | Two builds, token handling and duplicated validation, with no second client to justify it. |
| Microservices | Operating cost far beyond this scale. |

### AD-2: One database with a `company_id` on every tenant table

| Option | Isolation | Operating cost |
| --- | --- | --- |
| **Shared tables with `company_id`** | Enforced by code, foreign keys and tests | One migration, one backup |
| One database per company | Strongest | Migrations, backups and connections multiply by company |
| Tenancy package | Depends on its mode | Extra dependency for behaviour that is small to own |

**Decision:** shared tables. The risk is a forgotten filter, so isolation has several independent layers (section 4). If a customer contractually needs a separate database, a separate installation serves that customer.

### AD-3: Blade pages with Livewire where it helps

**Decision:** Blade renders every page. Livewire is used for screens that change while the person works, and Alpine.js for behaviour that stays in the browser.

| Use | For |
| --- | --- |
| Plain Blade and forms | Reading lessons, simple forms, sign-in, platform pages, **all break-glass pages** |
| Livewire | Filterable tables, course builder, assignment preview, quiz player, upload progress |
| Alpine.js | Menus, dialogs, drawers, countdown display |

Livewire includes Alpine.js, so Alpine is not installed separately. Business rules stay in action classes, shared by controllers and Livewire components.

### AD-4: Global identity with company memberships

**Decision:** a user has one identity and any number of company memberships. Each membership has one or more roles. Platform roles are stored apart from company roles.

| Option | Assessment |
| --- | --- |
| **Memberships with fixed role enums** | Chosen. Flexible where it was asked for, with two small tables and no package |
| One company for each user | Rejected by the owner as too rigid |
| Roles and permissions package | Adds editable permissions that nobody asked for, and a cache that must be kept separate by company |

Tenant records refer to the membership rather than the user.

### AD-4a: Company in the address, confirmed in the session

**Decision:** company pages use `/c/{company}/...`. The company in the address must equal the company that the person selected.

| Option | Assessment |
| --- | --- |
| Session only | A form in an old tab would be saved into the company selected later in another tab |
| Address only | No explicit selection for people with several companies, which the owner requires |
| **Both must agree** | Chosen. Safe with several tabs, and links in emails still work after confirmation |
| Subdomains | Wildcard DNS and certificates, without better isolation |

### AD-5: Immutable course versions

**Decision:** an enrollment points to a course version. Publishing freezes that version. Records therefore keep their meaning, at the cost of copying content rows for each new version.

### AD-6: Fixed roles in code

**Decision:** one platform role and three company roles in two PHP enums, enforced by policies. Assignments are stored in tables. Policies are the only place that reads roles, so custom roles could be added later without touching the modules.

### AD-7: Database-backed queue, cache and sessions

**Decision:** use the database drivers in version 1. Redis has no official Windows build, and the expected load does not need it. Laravel Horizon is excluded because it needs Redis and `pcntl`. Measure the queue before changing this.

### AD-8: Files on a private local disk

**Decision:** store files outside the web root behind Laravel's filesystem abstraction. Moving to S3-compatible storage later changes configuration and the download response, not the modules.

### AD-9: Break-glass access for super admins

**Decision:** super admins have no standing access to company data. Access is requested with a reason, normally approved by the company, read-only, limited to selected areas and 60 minutes, and fully audited. Its pages are separate from company pages. Rules are in [ROLES-AND-PERMISSIONS.md, section 6](ROLES-AND-PERMISSIONS.md#6-break-glass-access).

### AD-10: Indonesian first

**Decision:** Laravel localization with `id` as default and `en` as fallback. See section 10.

## 3. Code organisation

`AGENTS.md` requires Laravel's existing structure. Modules are subfolders within it:

```text
app/
  Actions/<Module>/            one class per business operation, method handle()
  Enums/                       PlatformRole, CompanyRole, EnrollmentStatus, ...
  Http/Controllers/<Module>/   thin controllers
  Http/Middleware/             SetCompanyContext, EnterBreakGlass, EnsureSuperAdmin, SetLocale, ...
  Http/Requests/<Module>/      validation
  Jobs/<Module>/
  Livewire/<Module>/           interactive components
  Models/                      all Eloquent models
  Models/Concerns/             BelongsToCompany, HasPublicId, IsCatalogRecord
  Models/Scopes/               CompanyScope
  Notifications/<Module>/
  Policies/                    one for each protected model
  Queries/<Module>/            report and complex read queries
  Support/Tenancy/             CompanyContext, CompanyLock, MissingCompanyContext
lang/id/, lang/en/              interface text
resources/views/components/    design system components
resources/views/<module>/
routes/web.php                 loads routes/web/<module>.php
```

### Modules

| Module | Owns | May call |
| --- | --- | --- |
| Platform | Companies, platform roles, break-glass access, audit log | Organization |
| Organization | Memberships, invitations, departments, positions | Platform |
| Catalog | Courses, versions, lessons, materials | Organization |
| Training | Assignments, enrollments, lesson progress | Catalog, Organization |
| Quizzes | Quizzes, attempts, marking | Catalog, Training |
| Competency | Competencies, requirements, assessments | Organization, Catalog |
| Onboarding | Programmes and journeys | Training, Catalog, Organization |
| Certificates | Templates, issue, verification | Training |
| Notifications | Messages and preferences | Reads from any module |
| Reporting | Queries and exports | Reads from any module |

Every module may use Platform's audit log and company context. When a module must react to a lower one, it listens to an event. For example, Certificates listens to `EnrollmentCompleted`, so Training does not know that certificates exist.

### Request flow

```mermaid
sequenceDiagram
    participant U as Browser
    participant M as Middleware
    participant C as Controller
    participant A as Action
    participant D as Database
    U->>M: POST /c/{company}/admin/assignments
    M->>M: Authenticate (locked accounts are refused), check two-factor
    M->>M: Verify company, membership and roles
    M->>M: Set company context and language
    M->>C: Bind route models inside the company scope
    C->>C: Form request validates, policy authorizes
    C->>A: handle(validated data, actor)
    A->>D: Transaction: write records and audit entry
    A-->>C: Result (jobs dispatched after commit)
    C-->>U: Redirect with message
```

An action takes plain validated data and the acting user. It does not read the request, so jobs, commands and tests can call it too.

## 4. Tenant isolation

Five layers protect company data. Each must hold even when another has a bug.

Actions that change members, administrators, invitations, departments or positions lock the company row through `CompanyLock` **before** they read what they check. Two administrators who remove each other at the same moment are handled one after the other, and the second is refused.

The order of locks is always companies by number, then the record, then accounts by number. `ChangeAccountStatus` follows it too: it locks every company of the person first, then works out again which of them would lose their last administrator. The super admin confirmed a list of companies, and `AffectedCompaniesChanged` stops the lock when that list is no longer right. Under the company lock, use plain reads for other rows. `FOR UPDATE` on a search that may find nothing also locks the gap in the index, and that holds up other companies and can cause deadlocks. `tests/Feature/Concurrency` checks this with two real connections.

### Layer 1: Company context

`CompanyContext` is a **scoped** container binding, so nothing leaks between requests or jobs. It holds the company, the membership, its roles and whether writing is allowed.

`SetCompanyContext` does the following on every company request:

1. Read the raw `{company}` value from the route.
2. Load the signed-in user's **active** membership for it, with the company and roles. Without one, answer 404.
3. Compare it with the membership selected in the session. If they differ, show the switch confirmation (status 409) instead of the page. Someone with one usable membership and no selection enters it directly.
4. Fill the context.

The middleware must run after authentication and **before** route model binding. Otherwise a bound model is loaded with no scope:

```php
// bootstrap/app.php
$middleware->prependToPriorityList(
    before: \Illuminate\Routing\Middleware\SubstituteBindings::class,
    prepend: \App\Http\Middleware\SetCompanyContext::class,
);
```

#### Livewire requests

Livewire sends updates to its own address, where the page's middleware does not run by default. Livewire repeats only the middleware on its "persistent" list, using the address of the original page. The project's own checks must be added:

```php
Livewire::addPersistentMiddleware([
    EnsureEmailIsVerified::class,
    EnsureSuperAdmin::class,
    EnsureTwoFactorIsEnrolled::class,
    SetCompanyContext::class,
]);
```

`SetLocale` and the idle limit for super admins are in the `web` group, which Livewire's address also uses. Account status is checked by `ActiveUserProvider` whenever the user is loaded, so it needs no middleware.

Consequences to respect:

- Without this registration, components run with no company context. The scope then fails closed with an error rather than leaking data.
- The repeated request carries the page's **original GET method**. A check of the request method can therefore never enforce read-only access.
- `Livewire::test()` skips persistent middleware. Isolation needs tests that post to the real update address.
- Public properties can be changed in the browser. Identifiers use `#[Locked]`, and `company_id` is never a public property.
- Every action authorizes again before it works.
- Temporary uploads happen before the company is checked. They need sign-in, rate limits and quick deletion, and the final action moves the file into the company's folder.

### Layer 2: Automatic query scope

Models of company-owned tables use `BelongsToCompany`, which:

- adds `CompanyScope`, filtering on `company_id`;
- sets `company_id` from the context when a record is created;
- refuses a change of `company_id` on an existing record;
- throws `MissingCompanyContext` when no company is set.

```php
final class CompanyScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $builder->where(
            $model->qualifyColumn('company_id'),
            app(CompanyContext::class)->idOrFail(),
        );
    }
}
```

`User` and `Company` are platform tables and hold no company data. Company screens list people through `CompanyMembership`, which is scoped. Only the company selector and `SetCompanyContext` may read memberships without the scope, always filtered by the signed-in user.

Global scopes do **not** apply to these cases, which need an explicit company filter:

| Case | Required form |
| --- | --- |
| `Rule::exists`, `Rule::unique` | `->where('company_id', $companyId)` |
| `DB::table()` and raw SQL | `where company_id = ?` on every tenant table involved |
| Joins | Match `company_id` on both sides |
| Bulk `insert()` and `upsert()` | Set `company_id` on each row, since model events do not fire |

### Layer 3: Policies

Policies check that the context belongs to the user and to the record's company, then roles and relationship. See [ROLES-AND-PERMISSIONS.md](ROLES-AND-PERMISSIONS.md). Records of another company return 404, so their existence is not confirmed.

### Layer 4: Composite foreign keys

Child tables reference `(company_id, parent_id)`. The database itself then rejects an enrollment in company A that points at a course, or at a member, of company B. See [DATABASE-ERD.md](DATABASE-ERD.md).

### Layer 5: Tests

A shared test helper creates two companies and checks every tenant route for read, update, delete, download and export. The same person is a member of both companies in part of these tests, because that is where mistakes are easiest to miss. A further test lists every table with a `company_id` column and fails when its model does not use the trait, except for those listed in the ERD.

### Beyond HTTP

| Place | Rule |
| --- | --- |
| Queued jobs | Carry `companyId` as a constructor value. Job middleware sets the context before `handle()` and clears it afterwards. Pass identifiers rather than tenant models, because models are restored before job middleware runs. |
| Scheduled commands | Loop over active companies and dispatch one job for each |
| Cache | Keys start with `company:{id}:` |
| Files | Paths start with `companies/{company public_id}/` |
| Logs | Include company and user identifiers, not names or email addresses |
| Removing the scope | `withoutGlobalScope(CompanyScope::class)` only in the company selector, Platform and certificate verification code, each use reviewed and tested |

## 5. Main processes

### Assigning training

1. The action stores the assignment and its targets in one transaction.
2. After commit, `ExpandTrainingAssignment` finds the matching active members with the `EMPLOYEE` role in chunks.
3. It inserts enrollments. A unique key on company, membership, course and cycle makes a repeated run harmless.
4. Each new enrollment queues one notification.

A nightly job adds people who joined a target group later. A change of department or position triggers the same check at once.

### Completing a course

1. A lesson completion or passed quiz calls `RecalculateEnrollmentProgress`.
2. It locks the enrollment row, counts required items and updates the percentage.
3. On the first time that everything is finished, it sets `completed_at` and raises `EnrollmentCompleted` after commit.
4. Listeners issue the certificate, award competency levels and update onboarding. Each uses a unique key, so a retry creates nothing extra.

### Taking a quiz

1. Starting an attempt locks the enrollment, checks the attempt limit, and stores the question order and deadline.
2. Answers are saved as the learner goes.
3. Submission is accepted until the deadline plus 30 seconds for network delay. Marking happens on the server.
4. A scheduled job submits attempts whose deadline has passed.

### Publishing a version

Publishing locks the course, checks that the version has at least one required lesson and that every quiz is valid, archives the previous published version, and moves enrollments that have not started.

## 6. Queue and scheduler

| Queue | Work |
| --- | --- |
| `high` | Password reset, invitations, break-glass notices |
| `default` | Assignment expansion, notifications, certificates |
| `low` | Exports, recalculation |

- Set `after_commit` to `true` on the database queue connection.
- Jobs are idempotent and split into small chunks.
- **On Windows, PHP has no `pcntl` extension, so Laravel cannot enforce job timeouts.** Keep each job under 60 seconds, set timeouts on network calls, and leave `retry_after` at 90 seconds or more.

| Schedule (UTC unless stated) | Work |
| --- | --- |
| Every minute | Record expired break-glass access (`break-glass:record-expired`); later also submit expired quiz attempts |
| Every 15 minutes | Start reminders for companies where it has become 07:00 local time |
| Daily 00:30 | Export the previous day's audit entries to separate storage |
| Daily 01:00 | Enroll people who joined target groups |
| Daily 01:30 | Start recertification cycles |
| Daily 02:00 | Delete expired exports, invitations and temporary uploads |
| Weekly | Overdue summary to company admins |

Tasks use `withoutOverlapping()`.

## 7. Files

1. The upload is validated for size, extension and detected MIME type.
2. It is stored on a private disk under a generated name. The original name is kept as data only.
3. Downloads pass through a controller that authorizes the user against a lesson using the file.
4. The response sets the stored MIME type, `X-Content-Type-Options: nosniff`, and `Content-Disposition`. Only PDF, image and video types are shown inline.

Set `serve` to `false` on the `local` disk in `config/filesystems.php`. Laravel's built-in file route relies on signed links, and a signed link works for anyone who receives it.

Video is delivered with HTTP range requests. Each active transfer occupies an Apache thread, so load testing must include video. If it becomes the bottleneck, use `mod_xsendfile` or object storage.

## 8. Reporting

- Reports read live tables through classes in `app/Queries`. Version 1 has no data warehouse.
- Lists use pagination with a deterministic order. Exports use `lazyById()` and write CSV to private storage.
- Report exports run with the requester's permissions, checked again when the job starts and when the file is downloaded.
- Add summary tables only when measured queries miss the target in the PRD.

## 9. Version support

| Component | Approved | Security support ends |
| --- | --- | --- |
| PHP | 8.2 | **31 December 2026** (community) |
| Laravel | 12 | **24 February 2027** |
| Database | MariaDB 10.11.20 | 16 February 2028 (community) |

The runtime stays on these versions because production provides them. After the dates above, newly found vulnerabilities in PHP or Laravel are no longer fixed for this system. That risk is accepted by decision 7, reduced through [security, section 11](SECURITY.md#11-dependencies-and-supply-chain), and reviewed in the [runtime assessment](IMPLEMENTATION-ROADMAP.md#4-runtime-lifecycle-and-future-compatibility).

### Staying ready for a later change

These habits cost nothing now and keep a future change small:

- Use documented Laravel APIs only, and no patches inside `vendor`.
- Store only plain values and arrays in the session and cache, and pass identifiers to jobs.
- Never remove `CompanyScope` inside a nested query condition. Newer Laravel versions treat that differently.
- Keep PHP deprecation messages out of the log.
- Keep database access in Eloquent and the query builder, with raw SQL only where it is tested.

## 10. Localization

| Topic | Rule |
| --- | --- |
| Settings | `APP_LOCALE=id`, `APP_FALLBACK_LOCALE=en`, `APP_FAKER_LOCALE=id_ID` |
| Order of choice | Person's language, then company default, then `id` |
| Before sign-in | A language link stores the choice in the session; otherwise `id` |
| Files | `lang/id/<module>.php` and `lang/en/<module>.php` with the same keys, such as `courses.actions.publish` |
| Framework text | Publish Laravel's `en` files and write the `id` versions in the project |
| Messages | The user model provides the preferred language, so queued email uses the recipient's language |
| Enum labels | Stored values never change; labels come from language files |
| Company content | Stored once as written. Not translated and never placed in language files |
| Certificates | Use the template's language, not the viewer's |
| Dates and numbers | Formatted for the language |
| Time zone | Stored and calculated in UTC. Shown in the company's time zone, or in `config('app.display_timezone')` (`APP_DISPLAY_TIMEZONE`, default `Asia/Jakarta`) where no company applies |

`SetLocale` accepts only `id` and `en`. For Livewire requests, the language is set from the user again and not from the browser.

Tests fail when a key exists in only one language or when a page shows an untranslated key.

## 11. Errors, logging and monitoring

- Expected rule failures return a clear message on the form. Unexpected errors show a page with a reference number.
- Application logs rotate daily and carry a request identifier through Laravel's `Context`.
- The audit log is a separate database table for business events. It is not a debugging log.
- `/up` checks that the application boots. Monitoring must also watch queue age, failed jobs, the last scheduler run, disk space, and certificate and backup age.

## 12. Testing strategy

| Level | Covers |
| --- | --- |
| Feature | Every route: allowed, forbidden, other company, invalid input |
| Livewire | Components, plus real update requests for tenant and account checks |
| Localization | Same keys in both languages |
| Unit | Marking, progress calculation, due dates, time zones |
| Database | Migrations and composite keys, on MariaDB 10.11.20 |
| Concurrency | Double submission of quizzes, completion and assignments |
| Manual | Keyboard, screen reader and mobile checks for each new screen |

Database tests run only against `lms_laravel_test` on MariaDB 10.11.20, protected by the six safeguards in [DATABASE-ERD.md, section 2](DATABASE-ERD.md#2-environments-and-test-isolation). SQLite would hide the foreign key, locking and collation behaviour this design relies on.

## 13. Known risks

| Risk | Response |
| --- | --- |
| A developer bypasses the company scope | Five layers, code review, automated route tests |
| Livewire requests skip a check that pages have | Persistent middleware, scope that fails closed, tests on the real update address |
| Someone works in the wrong company | Company name always visible, address and session must agree |
| PHP 8.2 and Laravel 12 lose security support | Mitigations in the security document, runtime assessment with the infrastructure team |
| Production database is updated without notice | The version is part of the release checks, and the test guard accepts only the baseline |
| Other sites share the same XAMPP | Settings limited to the LMS site, changes agreed with the infrastructure team |
| Video exhausts server threads | Size limit, load test, defined exit to object storage |
| One server is a single point of failure | Tested backups and a documented rebuild |
| Queue worker stops unnoticed | Restart every minute if absent, alert on queue age |
