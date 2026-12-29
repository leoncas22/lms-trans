# Implementation Roadmap

| | |
| --- | --- |
| Status | Updated on 2026-12-29 for decisions 7 and 9 (PHP 8.2, Laravel 12, MariaDB 10.11.20) |
| Last updated | 2026-12-29 |
| Current phase | Phase 1A, authentication and identity, is built and committed on `feature/phase-1-foundation`, and tested by the owner on 2026-12-29. It is not merged into `main` |
| Related | [Decision log](DECISION-LOG.md) |

The phases are in dependency order. They carry no dates, because the team and its availability are not yet known.

## 1. How each phase works

1. Write a short plan for the phase: files, migrations, tests and open questions.
2. The owner approves the plan.
3. Build in small steps, each with its tests first.
4. Review the change for security, tenant isolation, accessibility and both languages.
5. Demonstrate the phase against its exit criteria.
6. Update these documents if the design changed.

### Definition of done

- [ ] Acceptance criteria in the PRD pass
- [ ] Every new tenant route has allowed, forbidden and cross-company tests, including a person with two companies
- [ ] Livewire actions are tested through the real update address
- [ ] Migrations run forwards and backwards on `lms_laravel_test`
- [ ] No interface text outside the language files, and both languages have the same keys
- [ ] Pint and the full test suite pass
- [ ] New screens pass the design system checklist
- [ ] Sensitive actions write audit entries
- [ ] No unresolved high or critical dependency finding

## 2. Overview

```mermaid
flowchart TD
    P0[0 Documentation and decisions] --> U[0.5 Safe development and test databases]
    U --> P1[1 Foundation and tenancy]
    P1 --> P2[2 Companies and people]
    P2 --> P3[3 Courses and materials]
    P3 --> P4[4 Assignments and progress]
    P4 --> P5[5 Quizzes and certificates]
    P2 --> P6[6 Competency]
    P5 --> P6
    P4 --> P7[7 Onboarding]
    P5 --> P8[8 Notifications and reminders]
    P7 --> P8
    P6 --> P9[9 Reporting]
    P8 --> P9
    P9 --> P10[10 Hardening and launch]
```

## 3. Approvals still needed

| # | Action | Who | Needed before |
| --- | --- | --- | --- |
| E1 | Commit the documentation | Owner | Approved and done on 2026-12-29 |
| E2 | Merge the security updates and documentation into `main`, and push | Owner | Done on 2026-12-29 |
| E3 | Confirm the production database version | Owner | Done on 2026-12-29: MariaDB 10.11.20 |
| E4 | Create `lms_laravel`, `lms_laravel_test` and their two accounts in the local XAMPP | Owner | Done on 2026-12-29 |
| E5 | Change the configuration and add the safeguards (listed below) | Owner | Done on 2026-12-29 |
| E6 | Run Laravel's three existing migrations, first on the test database, then on `lms_laravel` | Owner | Done on 2026-12-29 |
| E7 | Install the Phase 1 packages | Owner | Approved and installed on 2026-12-29 |

### Phase 1 database preparation

Steps 2 to 7 were done on 2026-12-29. Steps 8 and 9 are open. The exact settings and code are in [DATABASE-ERD.md, section 2](DATABASE-ERD.md#2-environments-and-test-isolation).

| Step | Action | Changes | Check | Undo |
| --- | --- | --- | --- | --- |
| 1 | Back up the local XAMPP databases | Backup file outside the project | The file exists | – |
| 2 | Add the guard, its tests, the fixed test settings and the block on destructive commands | `app/Support/TestDatabaseGuard.php`, `tests/Unit/TestDatabaseGuardTest.php`, `tests/TestCase.php`, `phpunit.xml`, `AppServiceProvider.php` | All tests pass without a database. Unsafe settings are refused | Restore the files from Git |
| 3 | The owner runs `database/setup/local-mariadb.sql` in phpMyAdmin | Local MariaDB | Neither account can open the other's database | Remove the four objects by name |
| 4 | Set the connections | `.env`, `.env.testing` | `php artisan db:show` names the right database in each environment | Restore the previous `.env` |
| 5 | Check the server from the tests | – | The guard accepts 10.11.20 and `lms_test` | – |
| 6 | Run the existing migrations on `lms_laravel_test` with `migrate` | Test database | `migrate:status`, engine and collation are right | – |
| 7 | Run them on `lms_laravel` | Development database | `php artisan migrate:status` | Backup |
| 8 | Add a test that checks each table's engine, collation and `company_id` | `tests/Feature` | It fails for a deliberately wrong table | Restore from Git |
| 9 | Set up continuous integration with PHP 8.2 and MariaDB 10.11.20 | Workflow file | A run on a branch passes | Remove the file |

Step 2 comes before the databases exist, so there is no moment in which a test could reach the development database. Step 9 needs a push and therefore E2.

**Stop and report** if a database or account with one of these names already exists, the server is not 10.11.20, the test account can see another database, or a step would change XAMPP's own configuration files.

### Dependency security updates

Prepared on 2026-12-29 on the local branch `maintenance/security-dependencies`. Approved and committed there on the same day. Not yet merged into `main` or pushed.

| Package | From | To | Supports PHP 8.2 | Accepted by Laravel 12.78.0 |
| --- | --- | --- | --- | --- |
| `egulias/email-validator` | 4.0.5 | 4.0.7 | Yes (8.1 or later) | Yes (`^3.2.1 \|\| ^4.0`) |
| `league/commonmark` | 2.11.5 | 2.12.0 | Yes (7.4 or later) | Yes (`^2.8.1`) |

Only `composer.lock` changed, and only for these two packages. On PHP 8.2.37 and Laravel 12.78.0, the 2 existing tests pass, a short check of email validation and Markdown behaves as expected, and `composer audit` reports nothing.

**Undo:** restore `composer.lock` from Git and run `composer install`.

## 4. Runtime lifecycle and future compatibility

The runtime stays on PHP 8.2 and Laravel 12 ([decision 7](DECISION-LOG.md#decision-7-keep-php-82-and-laravel-12)). **No upgrade is planned or scheduled.** This section describes the consequences and how a later change would be decided.

### Lifecycle

| Date | Event | Consequence |
| --- | --- | --- |
| 13 August 2026 | Laravel 12 bug fixes ended | Only security fixes since then |
| **31 December 2026** | PHP 8.2 community security support ends | New PHP vulnerabilities stay open |
| **24 February 2027** | Laravel 12 security support ends | New framework vulnerabilities stay open |
| Later | Packages stop supporting PHP 8.2 or Laravel 12 | Their security fixes may become unavailable |

The measures for this period are in [security, section 11](SECURITY.md#11-dependencies-and-supply-chain).

### Maintenance on the current versions

- Stay on the last releases of PHP 8.2 and Laravel 12. Updating within Laravel 12 is maintenance, not an upgrade, and still needs approval.
- Run `composer audit` and `npm audit` weekly, and read the PHP and Laravel security announcements monthly.
- Fix a finding with the smallest update that supports PHP 8.2 and Laravel 12, on its own branch.
- If no compatible fix exists, record the finding, reduce the exposure, and tell the owner.
- Proposal, not applied: set `config.platform.php` in `composer.json` to the production version. Composer then refuses packages that need a newer PHP, even on a developer's newer computer.

### Read the production versions

The database version is confirmed as MariaDB 10.11.20. The exact PHP version, its extensions and the Apache version are still to be recorded. These commands only display information:

```powershell
& "C:\xampp\php\php.exe" -v
```

```powershell
& "C:\xampp\php\php.exe" -m
```

```powershell
& "C:\xampp\apache\bin\httpd.exe" -v
```

### Future runtime assessment

An assessment only collects facts for a decision. It changes nothing on production or in this project.

**Start it when** any of these happens: the owner asks, a serious vulnerability has no fix for these versions, a needed package drops them, the server or XAMPP is due for replacement, or a customer or auditor requires supported software. A sensible time for a first review is before 24 February 2027.

| Step | Question | Who |
| --- | --- | --- |
| 1 | Which other applications use the same XAMPP, and would a newer PHP break them? | Infrastructure team |
| 2 | Which PHP, Apache and database versions can the server run? | Infrastructure team |
| 3 | Which Laravel and package versions fit, and what would change in the code? | Development |
| 4 | Does everything work on a staging copy with the same versions as production? | Both |
| 5 | How is it rolled back, and how long is the interruption? | Both |

**A runtime change goes ahead only when** the infrastructure team has approved it in writing, compatibility with production has been verified on staging, a tested backup and rollback exist, and the owner has recorded a new decision that replaces decision 7.

## 5. Package review

Reviewed on 2026-12-29, and reviewed again the same day for decision 7. **The three Phase 1 packages are installed. The others are not.** "Resolved" means that Composer selected it together with Laravel 12.78.0 for PHP 8.2 in a trial outside the project. That trial added 30 packages, including indirect ones, and changed no existing package.

### Summary

| Package | Constraint | Phase | Recommendation |
| --- | --- | --- | --- |
| `livewire/livewire` | `^4.4.9` | 1 | **Installed** (4.4.14) |
| `laravel/fortify` | `^1.45` | 1 | **Installed** (1.45.0), with its routes switched off |
| `@fontsource-variable/ibm-plex-sans` | `^5.3.1` | 1 | **Installed** (5.3.1), chosen by the owner |
| `symfony/html-sanitizer` | `^7.4.27` | 3 | **Install in Phase 3**, review again then. Version 8 needs PHP 8.4 and is not allowed |
| `barryvdh/laravel-dompdf` with `dompdf/dompdf` | `^3.1.2` and `^3.1.6` | 5 | **Wait until Phase 5**, review again then |
| `alpinejs`, `@alpinejs/csp` | – | – | **Reject**: included in Livewire |

### `livewire/livewire`

| | |
| --- | --- |
| Purpose | Interactive tables, course builder, quiz player and upload progress without a separate frontend |
| Modules | All company modules |
| Compatibility | Supports Laravel 12 and PHP 8.1 or later; resolved at 4.4.14. No database dependency |
| Maintenance, licence | Very active, latest release 2026-12-29; MIT |
| Security history | 7 advisories. One critical in 2025 (remote code execution, version 3, fixed in 3.6.3). Two in late 2026 concern skipped middleware or authorization, fixed by 4.4.9 |
| Alternatives | Blade with plain JavaScript; Inertia with Vue or React |
| Reasons for | Approved. One language, and authorization stays on the server |
| Reasons for care | Its update address bypasses normal page middleware. The minimum version excludes the known advisories, and [architecture, section 4](ARCHITECTURE.md#4-tenant-isolation) defines the protection |

### `laravel/fortify`

| | |
| --- | --- |
| Purpose | Sign-in, password reset, password confirmation, two-factor sign-in |
| Modules | Platform, Organization |
| Compatibility | Supports Laravel 12 and PHP 8.2; resolved at 1.45.0. Its columns are ordinary text and date columns |
| Maintenance, licence | Maintained by the Laravel team, latest release 2026-12-08; MIT |
| Security history | 3 advisories: two-factor weakness (2022), sign-in timing (fixed in 1.44.0), rate limit bypass through database collation (fixed in 1.45.0) |
| Alternatives | Writing it ourselves; the Laravel starter kits, which suit new projects |
| Reasons for | Sign-in code is easy to get subtly wrong. Fortify has no screens of its own, so the design system still applies |
| Reasons for care | Also installs passkey, QR code and one-time password libraries. Its routes are active as soon as it is installed, so `AppServiceProvider` calls `Fortify::ignoreRoutes()` for good, and `routes/web/auth.php` lists the addresses in use. Compare it with Fortify's route file at each update. Registration and passkeys stay switched off |

### `@fontsource-variable/ibm-plex-sans`

| | |
| --- | --- |
| Purpose | Font files served by the application itself |
| Modules | Interface |
| Compatibility | Independent of Laravel, PHP and database; bundled by Vite |
| Maintenance, licence | Version 5.3.1. A newer major version, 6.0.1, exists; OFL-1.1, which allows commercial use and embedding |
| Security history | None found by `npm audit`; contains only fonts and CSS |
| Alternatives | Copying the font files by hand; the system font |
| Reasons for | No request to Google, works on closed networks, simple updates |
| Reasons for care | Purely visual. One variable file for each character set covers all weights, and browsers load only the sets a page uses |

### `symfony/html-sanitizer`

| | |
| --- | --- |
| Purpose | Remove dangerous code from formatted lesson text |
| Modules | Catalog |
| Compatibility | 7.4.27 supports PHP 8.2 and belongs to the Symfony generation Laravel 12 already uses; resolved |
| Maintenance, licence | Maintained by the Symfony project, latest release 2026-12-15; MIT |
| Security history | 15 advisories, four of them on 2026-12-16, including a high one about memory use on PHP 8.4. All are fixed in 7.4.27 |
| Alternatives | Markdown with HTML disabled, using the CommonMark library that Laravel already includes; HTML Purifier |
| Reasons for | Allow-list approach, needed if authors get a formatted text editor |
| Reasons for care | Frequent advisories show how hard the problem is. **Decide first whether authors need HTML. Markdown would avoid this package** |

### `barryvdh/laravel-dompdf` and `dompdf/dompdf`

| | |
| --- | --- |
| Purpose | Certificate PDFs |
| Modules | Certificates |
| Compatibility | Both support Laravel 12 and PHP 8.2, and resolved. Needs the DOM and Mbstring extensions, and GD for images |
| Maintenance, licence | Wrapper 3.1.2 from 2026-02-21, MIT. Dompdf 3.1.6 from 2026-07-20, LGPL-2.1, which allows use as an unmodified library |
| Security history | Dompdf has 20 advisories, several about reading local files or using too much memory through images and SVG. Fixed up to 3.1.6 |
| Alternatives | Printing from the browser; headless Chrome, which is heavy on a Windows server; mPDF (GPL) |
| Reasons for | Runs in PHP alone and handles a fixed one-page layout |
| Reasons for care | Require Dompdf 3.1.6 explicitly, because the wrapper alone allows older versions. Use only the project's own template, escape all text, re-encode images, refuse SVG and disable remote files and embedded PHP |

### `alpinejs` and `@alpinejs/csp`

Version 3.17.6, MIT, active, no advisory found. **Rejected** because Livewire already includes Alpine.js. A second copy causes faults. Livewire's `csp_safe` setting provides the strict version, which limits what can be written directly in templates; longer logic goes into `Alpine.data()` components.

### Existing development packages

They work on PHP 8.2 and stay at their installed versions. Newer Pint releases need PHP 8.3, so Pint stays at 1.30.7. PHPUnit stays at version 11, and Vite at version 6. `laravel/sail` is for Docker, which this project does not use. Its removal can be proposed later.

### Not needed

No package is proposed for roles and permissions, tenancy, translations, audit logs, charts or Excel files. The project covers them with small amounts of its own code, or they are outside version 1.

## 6. Phases

### Phase 0: Documentation and decisions

**Delivers:** the documents in this folder, `CLAUDE.md` and the decision log.

### Phase 0.5: Safe development and test databases

**Delivers:** the database preparation in section 3, and the recorded PHP extensions of production.

**Exit:** development and tests run on MariaDB 10.11.20 in separate databases with separate accounts. The PHP extensions on production are known. `composer audit` and `npm audit` are clean. The guard refuses every unsafe configuration, and the test account cannot open the development database.

### Phase 1: Foundation and tenancy

**Goal:** a secure empty application in which isolation is proven before any feature relies on it.

- Identity, platform roles, companies, memberships, membership roles, departments, positions and audit log with its triggers.
- `CompanyContext`, `SetCompanyContext`, `BelongsToCompany`, `CompanyScope`, job middleware.
- Company selection and switching (ORG-9, ORG-10).
- Livewire's persistent middleware and strict content policy setting.
- Sign-in, password reset, two-factor, account and company status checks.
- Console command for the first super admin.
- Localization structure, language choice, framework text in Indonesian, and the key comparison test.
- Design tokens, base components and the application shell with the company switcher.
- Security headers, trusted hosts, `serve => false` on the private disk, `after_commit` on the queue.

**Exit:**

- A query without a company context throws an exception.
- The isolation test fails when a tenant model lacks the trait.
- A person with two companies sees only the active one, through pages and real Livewire updates.
- A form from company A sent after switching to B changes nothing.
- Removing a role takes effect on the next request and the next Livewire action.
- A job for company A cannot read company B.
- An update or delete of an audit entry is refused by the database.
- Every page works in both languages.

#### Phase 1A: Authentication and identity

| Part | State |
| --- | --- |
| Sign-in, sign-out, password reset, email verification, password confirmation, rate limits, session list | Built |
| Two-factor sign-in with recovery codes; required for super admins and company admins | Built |
| Companies, memberships, membership roles, platform roles, audit log with triggers | Built and migrated on both local databases |
| `CompanyContext`, selection, switching, real Livewire updates | Built |
| Break-glass access (BGA-1 to BGA-5), for the people and audit areas | Built, brought forward from Phase 2 |
| Member list with suspend and reactivate; account lock and unlock | Built |
| Console command for the first super admin; `database/setup/create-super-admin.cmd` runs it | Built |
| Both languages, design tokens, base components, error pages | Built |
| Job middleware for the company context | Open, rest of Phase 1 |
| Table check for engine, collation and `company_id` on every table, continuous integration | Open |

#### Phase 1B: Companies and user administration

Brings most of Phase 2 forward. Committed on `feature/phase-1-foundation`, not merged into `main`. Migrated on both local databases on 2026-12-29.

| Part | State |
| --- | --- |
| Companies: list, search, create, edit, logo, suspend, archive, history | Built |
| Administrators: invite, suspend, reactivate, revoke, history | Built |
| Members: search, filters, employment details, roles, history | Built |
| Invitations with new and existing accounts | Built. Emails go to the local log until a mail server is set |
| Departments and positions with archiving | Built |
| Own name, email and password; ending single sessions | Built |
| Company audit log with filters and details | Built |
| Ending a membership from a screen (ORG-6) | Open. Suspending has the same effect on access |
| Tests with two connections for simultaneous changes | Built |
| Emergency lock of a last administrator, with reason, warning, notice and recovery (Decision 14) | Built. No migration |
| Lock types. After a security lock: invitations revoked, password reset required (Decision 15) | Built. One migration, on both local databases |
| Changing an administrative lock into a security lock (Decision 15) | Built. No migration |
| CSV import (ORG-7), platform audit page | Open |

### Phase 2: Companies and people

**Delivers:** ORG-1 to ORG-8, ORG-11 and ORG-12, BGA-1 to BGA-5, audit log screens. Phase 1B built most of this. What is left is listed there.

**Exit:** a super admin creates a company, and its first admin accepts the invitation and invites others, including someone who already belongs to another company. The last admin cannot be removed. Ending a membership leaves the others working. All break-glass tests in the roles document pass.

### Phase 3: Courses and materials

**Delivers:** CRS-1 to CRS-8, MAT-1 to MAT-5.

**Exit:** a published version cannot be changed through any route. A new draft is a complete copy. Files from another company return 404. Unsafe content and disguised files are rejected.

### Phase 4: Assignments and progress

**Delivers:** ASG-1 to ASG-6, PRG-1 to PRG-6, the learner home and lesson player.

**Exit:** running the assignment job twice creates no duplicates. Only members with the `EMPLOYEE` role are enrolled. A person with two companies has separate training in each. Publishing a new version moves only those who have not started. Due dates are correct across time zones.

### Phase 5: Quizzes and certificates

**Delivers:** QUZ-1 to QUZ-5, CRT-1 to CRT-5, ASG-7.

- Add individual time adjustments for accessibility to the quiz tables.

**Exit:** correct answers never appear in a response, including Livewire's page state, before they are allowed. Late and repeated submissions are handled. Completing a course twice at the same moment issues one certificate. The verification page shows valid, expired and revoked correctly.

### Phase 6: Competency

**Delivers:** CMP-1 to CMP-7.

**Exit:** self-assessment is rejected on the server, also for people with several roles. Corrections keep history. The gap view matches a hand-calculated example.

### Phase 7: Onboarding

**Delivers:** ONB-1 to ONB-6.

**Exit:** a new member in a chosen position receives a journey automatically. Editing the programme does not change it. Acknowledgements identify the exact file.

### Phase 8: Notifications and reminders

**Delivers:** NTF-1 to NTF-11. NTF-1 and NTF-11 are needed in Phase 2 and are built there. This phase adds the reminder schedule, summaries, preferences and notification centre.

**Exit:** running the reminder job twice sends one message. Messages use the recipient's language and name the company. Ended memberships and suspended companies receive nothing.

### Phase 9: Reporting

**Delivers:** RPT-1 to RPT-8, dashboards, background exports.

**Exit:** figures match a known data set. Trainers see only their courses. Exports are safe to open in a spreadsheet, expire after 7 days and are audited. Pages meet the speed target with the assumed data volume.

### Phase 10: Hardening and launch

- Complete the security release checklist and an independent security review.
- Load test with video traffic, and tune Apache, PHP and the database.
- Review the open vulnerabilities of PHP 8.2 and Laravel 12 with the owner before the launch decision.
- Accessibility review with a keyboard and a screen reader, in both languages.
- Language review of the Indonesian text by a fluent reader.
- Rehearse deployment, rollback and restore on staging.
- Pilot with one company, then open to others.

**Exit:** no open high or critical finding. A restore has succeeded within 8 hours. The pilot company accepts the system. Monitoring alerts reach a named person.

## 7. Smallest useful release

Phases 0.5 to 5, the reports RPT-1 and RPT-2, the reminders NTF-2 to NTF-4, and Phase 10 form a usable LMS. Competency, onboarding and the other reports can follow.

## 8. Main risks

| Risk | Effect | Response |
| --- | --- | --- |
| PHP 8.2 loses security support on 31 December 2026 | New vulnerabilities in PHP stay open | Measures in the security document, runtime assessment |
| Laravel 12 loses security support on 24 February 2027 | New vulnerabilities in the framework stay open | The same, and strict review of findings |
| The production database is not empty, or accounts are limited | Migrations fail or affect other data | Clarify with the infrastructure team before the first release |
| Production XAMPP is shared or cannot be changed | Extensions or settings are missing | Clarify with the infrastructure team in Phase 0.5 |
| A destructive test reaches real data | Loss of data | Six safeguards, separate accounts |
| Livewire updates skip a tenant check | Data leak | Persistent middleware, tests on the real update address in Phase 1 |
| People work in the wrong company | Wrong data | Visible company name, address and session must agree |
| A package that needs a newer PHP is added | Release fails on production | Check each package, keep to the lock file, test on PHP 8.2 |
| Indonesian text is added late | Untranslated screens | Part of the definition of done |
| Scope grows (SCORM, sign-on, API) | Version 1 slips | Changes go through the PRD |
| Windows details appear late | Difficult launch | Set up staging by Phase 4 |
| Legal rules on retention are unknown | Data must be changed after launch | Seek advice before the pilot |

## 9. Deferred ideas

Shared course catalogue, SCORM and xAPI, single sign-on, public API, line manager role, editable roles, break-glass write access, classroom sessions, company subdomains, translated course content and dark theme. None is planned. Each needs its own requirement and design.
