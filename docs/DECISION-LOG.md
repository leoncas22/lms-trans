# Decision Log

Decisions approved by the project owner. Newest entries go at the end. Do not rewrite an entry when a decision changes: add a new one that supersedes it.

| # | Decision | Status | Approved |
| --- | --- | --- | --- |
| [1](#decision-1-runtime-and-framework) | Runtime and framework | **Superseded by decision 7**; never executed | 2026-12-29 |
| [2](#decision-2-multi-company-users) | Multi-company users | Approved with changes | 2026-12-29 |
| [3](#decision-3-database-standard) | MariaDB 11.4 LTS and isolated testing | Version **superseded by decision 9**; separate test database still applies | 2026-12-29 |
| [4](#decision-4-package-approval) | Package approval process | Approved; packages reviewed again for decision 7, await approval | 2026-12-29 |
| [5](#decision-5-super-admin-access) | Break-glass access for super admins | Approved | 2026-12-29 |
| [6](#decision-6-language) | Indonesian first, English second | Approved with changes | 2026-12-29 |
| [7](#decision-7-keep-php-82-and-laravel-12) | Keep PHP 8.2 and Laravel 12 on XAMPP | Approved | 2026-12-29 |
| [8](#decision-8-database-baseline-follows-production) | Database baseline follows production | Approved; version set by decision 9 | 2026-12-29 |
| [9](#decision-9-mariadb-101120-is-the-database-baseline) | MariaDB 10.11.20 is the database baseline | Approved | 2026-12-29 |
| [10](#decision-10-utc-inside-asiajakarta-for-display) | UTC inside, Asia/Jakarta for display | Approved | 2026-12-29 |
| [11](#decision-11-a-single-company-is-entered-automatically) | A single company is entered automatically | Approved | 2026-12-29 |
| [12](#decision-12-choices-made-while-building-phase-1a) | Choices made while building Phase 1A | Made by the developer, for the owner to confirm | 2026-12-29 |

## Decision 1: Runtime and framework

> Superseded by [decision 7](#decision-7-keep-php-82-and-laravel-12). Kept as history. Do not act on it.

**Decision:** PHP 8.4, Laravel 13, MariaDB 11.4 LTS, Apache on Windows, Blade, Livewire, Alpine.js, Tailwind CSS and Vite.

**Rationale**

- PHP 8.2 receives no security fixes after 31 December 2026, and Laravel 12 none after 24 February 2027.
- PHP 8.4 is supported until 31 December 2028 and Laravel 13 until 17 March 2028.
- The application is still a skeleton, so this is the cheapest moment to upgrade.
- Livewire gives interactive screens without a separate frontend application.

**Implications**

- The upgrade needed separate approval to run. The plan has since been withdrawn.
- Once Symfony 8 components are locked, the project can no longer be installed on PHP 8.2 or 8.3.
- Alpine.js comes with Livewire. Installing it again would load it twice.
- Livewire sends its updates to one shared endpoint, so tenant and account checks must be registered to run there too. See [architecture, section 4](ARCHITECTURE.md#4-tenant-isolation).

**Replaces:** the PHP 8.2 and Laravel 12 target in the first Phase 0 request.

## Decision 2: Multi-company users

**Decision:** one global identity, any number of company memberships, and one or more roles for each membership. Platform roles are separate. The active company is selected explicitly, and authorization is checked again when switching.

**Rationale**

- People can work for, or train in, several companies. Separate accounts would split their identity.
- Adding memberships after launch would change nearly every table.

**Implications**

- `users` has no company or role. Company records refer to a **membership**, so the database itself prevents linking a person to a company they do not belong to.
- Company addresses contain the company, and it must match the selected one. This protects people with several tabs open.
- Company admins control the membership, not the identity. They cannot change a person's email or password.
- Roles stay as enums checked by policies. A permission package is not needed for three fixed company roles.

**Alternatives rejected:** one company for each user (too rigid); a general permission package (more moving parts than the fixed roles need).

**Replaces:** assumption A1 in the first PRD draft.

## Decision 3: Database standard

> The version is superseded by [decision 9](#decision-9-mariadb-101120-is-the-database-baseline). MariaDB 11.4 must not be installed. The separate test database and the block on destructive commands still apply.

**Decision:** MariaDB 11.4 LTS for development, integration tests and production, with a separate `lms_laravel_test` database for tests.

**Rationale**

- One version everywhere avoids faults that appear only in production.
- Community support for 11.4 runs until May 2029.
- Tests currently use the same database as development, which a destructive test could erase.

**Implications**

- XAMPP ships MariaDB 10.11, in its PHP 8.4 package as well. Version 11.4 needs its own installation next to it, with its own port, service and data folder.
- Destructive database commands are blocked everywhere except the test database. See [database design, section 2](DATABASE-ERD.md#2-environments-and-test-isolation).
- MySQL is no longer a supported target.

## Decision 4: Package approval

**Decision:** no package is installed until its purpose, version, compatibility, maintenance, licence and security history have been reviewed and the owner approves it.

**Rationale:** each package adds code that runs with the application's full rights and must be maintained.

**Implications**

- The review is in the [roadmap](IMPLEMENTATION-ROADMAP.md#5-package-review).
- Existing packages are updated only as far as an advisory requires, unless a planned upgrade covers them.
- `composer audit` must be clean before Phase 1 starts.

## Decision 5: Super admin access

**Decision:** super admins manage the platform and have no default access to company data. Break-glass access needs a reason, is read-only, limited in scope and time, approved where required, fully audited, and ends automatically.

**Rationale**

- Customers must be able to trust that nobody reads their data unnoticed.
- One stolen platform account must not expose every company.

**Implications**

- Break-glass pages are separate from company pages and do not use Livewire.
- Company admins see who had access, when and why, and can revoke it.
- The database refuses changes to audit entries. Someone with full control of the server can still bypass this, so copies are exported off the server each day.
- An account with a platform role cannot hold a company role.

## Decision 6: Language

**Decision:** Indonesian (`id`) is the default interface language and English (`en`) the alternative, using Laravel localization from the start.

**Rationale:** the main users read Indonesian. Adding translation later means touching every screen.

**Implications**

- All interface text is in `lang/id` and `lang/en`. A test fails when a key is missing in either language.
- Each person can choose a language. Without a choice, the company's default applies, and then Indonesian.
- Course content and other company data are stored as written and are not translated.
- Layouts must be checked in both languages.

**Replaces:** assumption A10 in the first PRD draft.

## Decision 7: Keep PHP 8.2 and Laravel 12

**Decision:** PHP 8.2, Laravel 12, Apache through XAMPP, Blade, Livewire, Alpine.js, Tailwind CSS and Vite. PHP 8.3 or later, Laravel 13, and any package that needs them are not allowed.

**Rationale**

- The production server is already determined and provides XAMPP with PHP 8.2.
- Working on the production server matters more than using the newest major version.

**Implications**

- All dependencies must support both PHP 8.2 and Laravel 12.
- XAMPP is not replaced. The deployment guide now describes the LMS as a site inside the existing XAMPP.
- **PHP 8.2 receives no community security fixes after 31 December 2026, and Laravel 12 none after 24 February 2027.** Vulnerabilities found later stay open unless the runtime changes. Mitigations are in [security, section 11](SECURITY.md#11-dependencies-and-supply-chain). They reduce the risk and do not remove it.
- A later runtime change needs an assessment, the infrastructure team's approval and a compatibility check on production. See the [roadmap, section 4](IMPLEMENTATION-ROADMAP.md#4-runtime-lifecycle-and-future-compatibility).
- Alpine.js still comes with Livewire, and Livewire's shared update endpoint still needs the tenant and account checks.

**Replaces:** decision 1.

## Decision 8: Database baseline follows production

> The open question of the version was answered by [decision 9](#decision-9-mariadb-101120-is-the-database-baseline).

**Decision:** development, tests and production use one database baseline, set by the version on the production server. The separate test database `lms_laravel_test` stays mandatory.

**Rationale**

- The production version has not been read yet, and the local XAMPP version proves nothing about it.
- One baseline avoids faults that appear only in production.

**Implications**

- The baseline is **open** until someone reads the version on the production server. The read-only check is in [database design, section 1](DATABASE-ERD.md#1-database-baseline).
- Until then, migrations may use only features that work on every version listed there. No LMS migration runs before the baseline is recorded.
- No separate MariaDB is installed, and no existing database installation is changed, without approval.
- If production runs MySQL instead of MariaDB, the connection and the audit triggers are reviewed again.

**Replaces:** the version in decision 3, and its statement that MySQL is not a target.

## Decision 9: MariaDB 10.11.20 is the database baseline

**Decision:** MariaDB 10.11.20 for local development, automated tests and production. Development uses `lms_laravel`, tests use `lms_laravel_test` with their own account, and production uses the existing database configured by the infrastructure team.

**Rationale**

- The owner confirmed that production runs MariaDB 10.11.20. The local XAMPP has the same version.
- No additional installation is needed, and all three environments behave alike.

**Implications**

- MariaDB 11.4 is not installed, and the XAMPP installation stays as it is. Features that MariaDB 10.11 lacks are not used.
- The test guard accepts only this exact version. A change on production, including a patch release, is recorded here and updated in the guard.
- The test account can reach only `lms_laravel_test`. Production credentials are never used by tests or stored on development computers.
- Commands that reset a database are blocked everywhere except the test database.
- Community support for MariaDB 10.11 ends on 16 February 2028.
- The owner approved the local setup on 2026-12-29 and creates the databases and accounts personally. The design is in [database design, section 2](DATABASE-ERD.md#2-environments-and-test-isolation).

**Replaces:** the version in decision 3, and completes decision 8.

## Decision 10: UTC inside, Asia/Jakarta for display

**Decision:** Laravel's application time zone and all stored moments stay in UTC. `APP_DISPLAY_TIMEZONE`, read by `config('app.display_timezone')`, sets the default time zone for display. Its default is `Asia/Jakarta`. No time zone is set in `config/database.php`.

**Rationale**

- One internal time zone keeps due dates, quiz deadlines and logs unambiguous.
- Companies can work in different time zones, so display must be separate from storage.

**Implications**

- The time zone for display is the company's own setting once companies exist, and `app.display_timezone` otherwise. New companies start with that value.
- Conversion happens when showing or reading input, never when storing.
- The database server runs in the time zone of Windows. Its own clock functions are therefore not used for stored values.

**Replaces:** the proposal to set the time zone on the database connection.

## Decision 11: A single company is entered automatically

**Decision:** a person with exactly one usable membership goes straight into that company after sign-in. A person with several still selects one, and every switch is checked again.

**Rationale:** a choice with one option adds a step without adding safety. The membership is verified on every request either way.

**Implications:** the company in the address must still match the membership, and the automatic selection is audited like any other.

**Replaces:** the part of decision 2 that required explicit selection in every case, and assumption R6 in the roles document.

## Decision 12: Choices made while building Phase 1A

The Phase 1A request left these points open. Each uses the safest ordinary option and can be changed.

| Choice | Reason |
| --- | --- |
| Roles are PHP enums with a `CHECK` constraint, and there is no `roles` table | Follows decision 2. A table would suggest that roles can be edited |
| No "remember me" | It would sign people in again without their second factor |
| Fortify's own route file stays off | It adds registration, passkeys and addresses that return two-factor secrets. The routes in use are listed in `routes/web/auth.php` |
| Changing the authenticator device keeps the old one active until the new one is confirmed | Otherwise an interrupted change leaves the account without a second factor |
| Break-glass areas are people and audit log for now | The other areas have no data yet |
| A super admin cannot start a second emergency for a company while their previous one there is unreviewed | Otherwise emergencies could follow each other and never need approval |
| A locked account is treated as unknown by the user provider | It takes effect on the next request everywhere, and sign-in does not reveal it |

## Decision 13: Choices made while building Phase 1B

The Phase 1B request left these points open. Each can be changed.

| Choice | Reason |
| --- | --- |
| Only a super admin suspends, reactivates or appoints company administrators. A company admin manages everyone else | Follows the owner's rule that only a super admin gives or takes the administrator role |
| An administrator without another role becomes an employee when the role is revoked | An active member always has a role. Removing access altogether is a separate step |
| Invitations are valid for 1, 3 or 7 days, and one address has one open invitation per company | Short enough to limit a lost email |
| A former member who is invited again keeps their history and gets only the invited roles | Old rights do not come back unnoticed |
| An invitation does not reactivate a suspended member | Otherwise an invitation could undo a suspension |
| An employee number that was given to someone else meanwhile is left empty at acceptance | The person can still join, and the admin corrects it |
| Departments and positions are archived, never deleted. A department with members or active positions cannot be archived | Keeps history and prevents accidental loss |
| Changing email or password signs out the person's other devices | The usual reason for a change is doubt about the old one |
| Company logos are redrawn as PNG and need PHP's GD extension | An uploaded file is never served as received |

## Decision 14: A super admin may lock the last administrator of a company

**Decision:** `SUPER_ADMIN` may lock any other account, including that of a company's last active `COMPANY_ADMIN`. The owner approved this on 2026-12-29. Containing a possibly stolen account comes before keeping a company administered.

**Safeguards**

- A reason is required, and so are two confirmations. The warning names every company in which the person is the last active administrator, including suspended and archived ones.
- The list is worked out again under the company locks. If it is no longer the confirmed one, nothing is locked and the super admin is asked again.
- Sessions, password reset links and remembered sign-ins end at once. Memberships, roles and data stay.
- The account is never unlocked automatically. Unlocking ends its sessions once more, in case a sign-in was still running during the lock.
- Affected companies are marked as needing an administrator. A super admin invites a replacement without the locked person and without seeing other members.

**Choices made while building it**

| Choice | Reason |
| --- | --- |
| The platform audit entry holds the reason and all affected companies. Each company gets its own entry without either | The full list would reveal where else the person works, and a free text can too |
| The notice goes to the company's contact address, never to an address of the locked account | No active administrator is left to receive it |
| Without another contact address no notice is sent. The page says so before the lock, and the audit entry records it | A super admin must then contact the company another way |
| A lock is classified `EMERGENCY` when it affects a company, and `STANDARD` otherwise | Makes the exceptional case easy to find |
| Suspending the last administrator or taking the role away is still refused | Decision 14 is about stolen accounts, and locking covers that case |

**Replaces:** nothing. It limits the rule that a company keeps an active administrator to suspension and role changes.

## Decision 15: A security lock cancels invitations and requires a new password

**Decision:** Every account lock has an explicit type, `SECURITY` or `ADMINISTRATIVE`. A security lock also revokes every open invitation the account sent, and the account needs a password reset after it is unlocked. An administrative lock does neither. The owner approved this on 2026-12-29, first for emergency locks only, then for all security locks, and then with the change from an administrative to a security lock.

**The two types**

| | `SECURITY` | `ADMINISTRATIVE` |
| --- | --- | --- |
| Meant for | Someone else may have used the account or may know its password | Any other reason to block the account |
| Sessions, reset links, remembered sign-ins | End at once | End at once |
| Open invitations the account sent | Revoked in all companies | Stay open |
| After unlocking | Password reset required | The current password works again |
| Memberships, roles, accepted invitations, two-factor sign-in | Unchanged | Unchanged |

**Rules**

- The super admin chooses the type. Nothing is preselected, and the application never guesses it.
- A lock classified `EMERGENCY` in Decision 14 is always a security lock, whatever was chosen. The page says so and offers no choice.
- The platform audit entry of a lock holds the type, the classification, the number of revoked invitations and whether a password reset is required.
- Revoking includes expired invitations that could be sent again. Each revocation has its own audit entry in the invitation's company. It names no other company and no reason.
- After unlocking, the old password is refused like a wrong one. The way back is the normal reset link, sent to the account's address when the person asks for it. No password is generated or sent.
- The new password must differ from the old one. A reset does not sign anyone in.
- The unlock entry records that a reset is required. The reset has its own entry.

**Changing an administrative lock into a security lock**

- A super admin can do this only while the account is locked, with a reason of at least 10 characters. The account is never unlocked on the way.
- It does everything a security lock does: open invitations are revoked, a password reset is required, and sessions and reset links end once more. Accepted invitations, memberships and two-factor sign-in stay.
- It goes one way only. No action turns a security lock into an administrative one, and an emergency lock is a security lock from the start.
- Its own audit entry holds the actor, the reason, the type before and after, the number of revoked invitations and the required reset. Each revoked invitation has an entry in its own company.
- It locks the companies, then the accounts, in the same order as every other action. If an unlock comes first, the change is refused. If the change comes first, the unlock can still go through, but the old password no longer works.

**Choices made while building it**

| Choice | Reason |
| --- | --- |
| Type and classification are separate values | The type is the super admin's judgement. The classification follows from the companies affected |
| The current type is read from the audit log, under the lock on the account | Those entries cannot be changed, so no second copy can disagree with them. A lock from before the types counts as unknown and can be changed into a security lock |
| The requirement is set by the lock, not by the unlock | It cannot be forgotten, and a later administrative lock does not lift it |
| Until the reset, the person does not count as an active administrator | They cannot act for the company yet, so it still needs someone |
| The lock also holds the companies of the open invitations | An invitation that is being accepted at that moment ends up either accepted or revoked |
| Creating an invitation checks the sender's account under a lock | A super admin belongs to no company, so locking their account does not hold the company they invite into |
| Rolling the migration back locks accounts that still need a reset | Without the column the old password would work again |

**Limits**

- Whoever controls the person's mailbox can request the reset link too. If the mailbox may be stolen as well, keep the account locked until it is safe. Two-factor sign-in still protects administrators.
- An account that was already unlocked after an administrative lock has to be locked again as a security lock. The old password works until then.

**Replaces:** nothing. It adds to Decision 14.
