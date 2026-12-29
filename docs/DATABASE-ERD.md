# Database Design and ERD

| | |
| --- | --- |
| Status | Updated on 2026-12-29 for decisions 7 and 9 (PHP 8.2, Laravel 12, MariaDB 10.11.20). No LMS migrations exist yet. |
| Last updated | 2026-12-29 |
| Target | **MariaDB 10.11.20**, InnoDB, `utf8mb4` |
| Related | [Decision log](DECISION-LOG.md), [Architecture](ARCHITECTURE.md), [PRD](PRD.md) |

## 1. Database baseline

**MariaDB 10.11.20** is the baseline for development, automated tests and production ([decision 9](DECISION-LOG.md#decision-9-mariadb-101120-is-the-database-baseline)). The owner confirmed this version for the production server on 2026-12-29, and the development XAMPP has the same one. Community support for MariaDB 10.11 ends on 16 February 2028.

- Use Laravel's `mariadb` connection.
- Do not install another database, and do not change the XAMPP installation.
- If production receives another version, including a patch release, update the baseline here, in the test guard and in the decision log together.

### Compatibility rules

| Topic | Rule for MariaDB 10.11 |
| --- | --- |
| Engine | InnoDB for every table, for foreign keys and transactions |
| Collation | `utf8mb4_unicode_ci`, set on the database and the connection. Do not rely on the server's default, which can differ |
| Strict mode | XAMPP's own default is not strict. Laravel's connection switches strict mode on (`'strict' => true`), so keep that setting. SQL typed in phpMyAdmin is **not** strict |
| Time zone | Laravel works in UTC and writes every moment itself. The database server uses the time zone of Windows, so never use `NOW()`, `CURRENT_TIMESTAMP` or `useCurrent()` for a stored value. Conversion happens only for display ([decision 10](DECISION-LOG.md#decision-10-utc-inside-asiajakarta-for-display)) |
| Moments in time | `dateTime`. The `timestamp` type ends in 2038 in this version |
| JSON | Stored as text. Use Laravel's JSON methods, not the `->` operators in raw SQL. No indexes on JSON expressions |
| Public identifiers | ULID in `char(26)`, not the `uuid` column type or newer UUID functions |
| Bulk deletes | No `DELETE` with `JOIN` and `ORDER BY` or `LIMIT` |
| Queue | Row locking with `SKIP LOCKED` works, so several workers are possible |
| Large values | XAMPP allows 1 MB for each statement (`max_allowed_packet`). Keep lesson text and snapshots well below that. Files are never stored in the database |
| Schema changes | Each one is committed immediately and cannot be rolled back by a transaction. Keep migrations small |
| Table names | Lower case, because Windows ignores case and Linux test servers do not |

## 2. Environments and test isolation

| Environment | Database | Account | Settings from |
| --- | --- | --- | --- |
| Development | `lms_laravel` | `lms_dev` | `.env` |
| Tests | `lms_laravel_test` | `lms_test`, no rights elsewhere | `phpunit.xml` and untracked `.env.testing` |
| Continuous integration | `lms_laravel_test` in a temporary MariaDB 10.11.20 | Temporary | Pipeline settings, no production secrets |
| Production | Existing database from the infrastructure team | From the infrastructure team | `.env` on the server only |

```mermaid
flowchart LR
    subgraph PC[Development computer]
        APP[Application] -->|lms_dev| DEV[(lms_laravel)]
        T[Automated tests] --> G{Guard}
        G -->|safe: lms_test| TEST[(lms_laravel_test)]
        G -->|anything else| STOP[Run stops]
    end
    subgraph SRV[Production server]
        PAPP[Application] --> PROD[(Production database)]
    end
```

Development and production have no connection to each other. Production credentials never leave the server and the infrastructure team's password store.

**Why:** `RefreshDatabase` starts by dropping every table of the database it is connected to. The safeguards below make sure that this can only be the test database.

**State on 2026-12-29:** the databases, accounts and safeguards are in place. Both databases hold Laravel's three default migrations. [DatabaseIsolationTest](../tests/Feature/DatabaseIsolationTest.php) checks the live server and the limits of `lms_test`.

### Accounts

The owner runs [local-mariadb.sql](../database/setup/local-mariadb.sql) once in phpMyAdmin. The file creates both databases with `utf8mb4_unicode_ci` and both accounts, limited to `127.0.0.1`. It contains placeholders only.

**Never type a password into that file**, because Git tracks it. Replace the placeholders in phpMyAdmin's text box. The passwords are then kept only in `.env` (`lms_dev`) and `.env.testing` (`lms_test`), which Git ignores.

- In a grant, an unescaped underscore matches any character, so it is escaped here.
- There is no `IF NOT EXISTS` on purpose. If a name already exists, the command fails and somebody looks at it first.
- `ALL PRIVILEGES` applies only inside the named database. Neither account has global rights or `GRANT OPTION`.
- MariaDB lets every account use its empty `test` database. The LMS never uses it.
- The application and the tests never use `root`.

After that, and before any migration, these points are checked with read-only commands:

- Both accounts reach only their own database, on MariaDB 10.11.20.
- `lms_test` cannot open `lms_laravel`, and `lms_dev` cannot open `lms_laravel_test`.
- Both databases are empty.

**Undo:** the administrator removes the two databases and two accounts by name. Make a backup of `lms_laravel` first if it is in use.

### Connection settings

`config/database.php` stays unchanged. It has one `mariadb` connection, and each environment supplies its own values, so no code chooses between databases.

`.env` for development:

```ini
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=lms_laravel
DB_USERNAME=lms_dev
DB_PASSWORD=
```

`.env.testing`, which Git ignores. Generate its `APP_KEY` separately with `php artisan key:generate --show`:

```ini
APP_ENV=testing
APP_KEY=
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=lms_laravel_test
DB_USERNAME=lms_test
DB_PASSWORD=
```

There is no LMS data in SQLite to move. Keep the SQLite file until the change has been accepted.

### Safeguard 1: Separate accounts

`lms_test` has rights on `lms_laravel_test` only. Even a wrongly configured test cannot reach the development database. This is the strongest safeguard, because the database server enforces it and not the application's code.

### Safeguard 2: Fixed test settings

`phpunit.xml` forces the values that decide where tests run. Each value is needed **twice**. Laravel reads `$_SERVER` first, and `<env>` does not change it. With `<env>` alone, a variable set in the terminal wins.

```xml
<env name="APP_ENV" value="testing" force="true"/>
<server name="APP_ENV" value="testing" force="true"/>
<env name="DB_CONNECTION" value="mariadb" force="true"/>
<server name="DB_CONNECTION" value="mariadb" force="true"/>
<env name="DB_URL" value="" force="true"/>
<server name="DB_URL" value="" force="true"/>
<env name="DB_HOST" value="127.0.0.1" force="true"/>
<server name="DB_HOST" value="127.0.0.1" force="true"/>
<env name="DB_PORT" value="3306" force="true"/>
<server name="DB_PORT" value="3306" force="true"/>
<env name="DB_DATABASE" value="lms_laravel_test" force="true"/>
<server name="DB_DATABASE" value="lms_laravel_test" force="true"/>
<env name="DB_USERNAME" value="lms_test" force="true"/>
<server name="DB_USERNAME" value="lms_test" force="true"/>
```

Only the password and `APP_KEY` come from `.env.testing`. Without that file the guard refuses to start, so the tests never load the development or production password.

### Safeguard 3: Check before any test touches the database

[TestDatabaseGuard](../app/Support/TestDatabaseGuard.php) holds the expected values. [TestCase](../tests/TestCase.php) checks the settings each time a test starts the application. Before the first test that uses a database trait, such as `RefreshDatabase`, it also asks the server.

Two different things are checked:

| Check | When | Refuses |
| --- | --- | --- |
| Settings | Before every test | Wrong environment, `.env.testing` not loaded, cached configuration, `DB_URL`, SQLite or MySQL, other host, port, database or account |
| Server | Once for each run, before the first database test | Another database, account or port, any version except 10.11.20, an account that can see other databases |

Every test class must extend `Tests\TestCase`. A test that extends PHPUnit's own class does not start Laravel and has no database.

### Safeguard 4: Destructive commands blocked elsewhere

```php
// AppServiceProvider::boot()
DB::prohibitDestructiveCommands(! TestDatabaseGuard::isSafe($this->app));
```

This blocks `migrate:fresh`, `migrate:refresh`, `migrate:reset`, `migrate:rollback` and `db:wipe` in development and production, even with `--force`. It does not block `migrate`, or destructive SQL written by hand. Those are covered by the migration rules below and by backups.

### Safeguard 5: No tests in production

The release package contains neither the `tests` folder nor development dependencies. The production server has no test account and no test database. Production credentials are never copied to a development computer or to continuous integration.

### Safeguard 6: Tests of the safeguards

[TestDatabaseGuardTest](../tests/Unit/TestDatabaseGuardTest.php) gives the guard unsafe settings and server answers, and expects it to refuse each one: SQLite, MySQL, the development database, a similar name, `DB_URL`, another host, `root`, other environments, other versions, and an account that sees more than its own database. It also runs each destructive command with unsafe settings and expects "prohibited". It needs no database.

### Migration rules

1. Write the migration with a working `down()`.
2. Read the SQL first with `php artisan migrate --pretend`.
3. Run it on `lms_laravel_test`, forwards and backwards:

```powershell
php artisan migrate:fresh --env=testing
```

```powershell
php artisan migrate:rollback --env=testing
```

4. Run the tests. One of them checks that every table uses InnoDB and `utf8mb4_unicode_ci`, and that every company-owned table has a non-null `company_id`.
5. Back up `lms_laravel`, then run `php artisan migrate`. Rollback is blocked there, so correct a mistake with a new migration or restore the backup.
6. Never edit a migration that has run in production. Removing a column or table needs the owner's approval and happens one release after the code stops using it.
7. Production migrations follow the [deployment guide](WINDOWS-SERVER-DEPLOYMENT.md#7-release-procedure): backup first, then the migration account, never automatically.

### Development backup and restore

Back up before each migration and before any manual change:

```powershell
& "C:\xampp\mysql\bin\mysqldump.exe" --host=127.0.0.1 --port=3306 --user=lms_dev --password --single-transaction --triggers --hex-blob --result-file="D:\backups\lms_laravel.sql" lms_laravel
```

To restore:

1. The administrator creates an empty database `lms_laravel_restore` and gives `lms_dev` rights on it.
2. Open the client. It asks for the password:

```powershell
& "C:\xampp\mysql\bin\mysql.exe" --host=127.0.0.1 --port=3306 --user=lms_dev --password --default-character-set=utf8mb4 lms_laravel_restore
```

3. Run `SOURCE D:/backups/lms_laravel.sql;` and compare the tables and row counts.
4. Only then decide whether to use the restored copy. Never load a dump over the original as a first step.

Backups stay outside the repository. The test database needs no backup, because each run can rebuild it. Production backup and recovery are in the [deployment guide](WINDOWS-SERVER-DEPLOYMENT.md#9-backup-and-recovery).

### Tests with two connections

`tests/Feature/Concurrency` commits rows to `lms_laravel_test`, because a second connection cannot see rows of an open transaction. The guard checks the server in both processes. Everything these tests create has a `race-` address or a `RACE-` code and is removed before and after each test. Audit entries cannot be deleted, so the tests use `TRUNCATE TABLE audit_logs`. This keeps the triggers, and a test checks that they still refuse changes. The production application account has no `DROP` right and cannot do this.

Do not run two test runs at the same time. They share one database.

### Parallel tests

Parallel tests create further databases with a suffix. They stay switched off until the account rights and the guard are extended deliberately.

The order of the setup and the approvals are in the [roadmap, section 3](IMPLEMENTATION-ROADMAP.md#3-approvals-still-needed).

## 3. Conventions

| Topic | Rule |
| --- | --- |
| Primary key | `id` unsigned big integer |
| Public identifier | `public_id` ULID, unique, on every table marked **P**; used in URLs |
| Tenant key | `company_id` not null on every table marked **T** |
| Timestamps | `created_at` and `updated_at` unless noted, stored in UTC |
| Business dates | `date` for calendar dates, `dateTime` for moments. Avoid `timestamp` for expiry dates because of its limited range |
| Status and type | `string(30)` cast to a PHP enum, not a database `ENUM` |
| Percentages | Unsigned tiny integer, 0 to 100 |
| JSON | Only for snapshots and metadata that are not filtered on. MariaDB stores it as text |
| Language | Company content is stored once, as written. Interface text is never stored in the database |
| Deletion | `RESTRICT` by default. Records are archived or deactivated, not deleted |
| Collation | `utf8mb4_unicode_ci`, set explicitly on every server and connection |
| Index names | Set explicitly when the generated name would exceed 64 characters |

### Composite tenant keys

Every tenant table that is referenced by another has a unique key on `(company_id, id)`. Children reference both columns:

```php
$table->foreignId('company_id')->constrained()->restrictOnDelete();
$table->foreignId('course_id');
$table->foreign(['company_id', 'course_id'], 'enrollments_course_fk')
    ->references(['company_id', 'id'])->on('courses')->restrictOnDelete();
```

- A null child column skips the check, so optional links such as `department_id` still work.
- `SET NULL` cannot be used on these keys, because it would also null `company_id`.
- **A person inside a company is always a membership.** Tenant tables use `company_membership_id` (or a named variant such as `assessor_membership_id`) with the composite key. The database then refuses a record for someone who is not a member of that company.
- Columns that record who acted (`created_by`, `published_by`, `actor_id` and similar) use a simple key to `users.id`, because the actor's identity must survive the end of a membership.

## 4. Diagrams

Only the main relationships are drawn. `company_id` is on every tenant table and is left out for readability.

### Identity, membership and platform

```mermaid
erDiagram
    users ||--o{ platform_role_assignments : "may hold"
    users ||--o{ company_memberships : "belongs through"
    companies ||--o{ company_memberships : has
    company_memberships ||--|{ company_membership_roles : holds
    companies ||--o{ departments : has
    companies ||--o{ positions : has
    departments |o--o{ company_memberships : groups
    positions |o--o{ company_memberships : classifies
    companies ||--o{ invitations : issues
    invitations ||--|{ invitation_roles : offers
    companies ||--o{ break_glass_grants : "is opened by"
    users ||--o{ break_glass_grants : requests
    break_glass_grants |o--o{ audit_logs : explains
    companies |o--o{ audit_logs : records
    users |o--o{ audit_logs : causes
```

### Catalog, training and quizzes

```mermaid
erDiagram
    course_categories |o--o{ courses : groups
    courses ||--o{ course_versions : "is published as"
    courses ||--o{ course_trainer : "is taught by"
    company_memberships ||--o{ course_trainer : teaches
    course_versions ||--o{ course_modules : contains
    course_modules ||--o{ lessons : contains
    lessons ||--o{ lesson_learning_material : uses
    learning_materials ||--o{ lesson_learning_material : "is used in"
    courses ||--o{ training_assignments : "is assigned by"
    training_assignments ||--|{ training_assignment_targets : targets
    training_assignments |o--o{ enrollments : creates
    company_memberships ||--o{ enrollments : takes
    course_versions ||--o{ enrollments : "is taken in"
    enrollments ||--o{ lesson_progress : tracks
    lessons ||--o{ lesson_progress : "is tracked in"
    course_versions ||--o{ quizzes : includes
    quizzes ||--|{ quiz_questions : asks
    quiz_questions ||--|{ quiz_options : offers
    quizzes ||--o{ quiz_attempts : "is attempted in"
    enrollments ||--o{ quiz_attempts : makes
    quiz_attempts ||--o{ quiz_answers : records
    quiz_answers ||--o{ quiz_answer_option : selects
    quiz_options ||--o{ quiz_answer_option : "is selected in"
```

### Competency, onboarding and certificates

```mermaid
erDiagram
    competencies ||--|{ competency_levels : describes
    positions ||--o{ position_competency : requires
    competencies ||--o{ position_competency : "is required by"
    courses ||--o{ course_competency : awards
    competencies ||--o{ course_competency : "is awarded by"
    company_memberships ||--o{ competency_assessments : receives
    competencies ||--o{ competency_assessments : "is assessed in"
    onboarding_programs ||--|{ onboarding_program_items : contains
    onboarding_programs ||--o{ onboarding_journeys : starts
    company_memberships ||--o{ onboarding_journeys : follows
    onboarding_journeys ||--|{ onboarding_journey_items : contains
    certificate_templates ||--o{ certificates : formats
    enrollments ||--o| certificates : earns
    company_memberships ||--o{ certificates : holds
    company_memberships ||--o{ report_exports : requests
    company_memberships ||--o{ notification_preferences : sets
```

## 5. Table definitions

**T** means company-owned and scoped. **P** means it has a `public_id`. Standard columns (`id`, `company_id`, `public_id`, timestamps) are not repeated. `?` marks a nullable column.

### 5.1 Platform and organization

#### `companies` (P)

| Column | Type | Notes |
| --- | --- | --- |
| name | string | |
| code | string(20) | Unique, used in certificate numbers |
| status | string(30) | `ACTIVE`, `SUSPENDED`, `ARCHIVED` |
| timezone | string(64) | IANA name, default `Asia/Jakarta` |
| locale | string(5) | `id` (default) or `en` |
| email?, phone?, address? | string(254), string(30), string(500) | Contact details of the company |
| logo_path? | string | Private disk |
| suspended_at?, archived_at? | dateTime | |

#### `users` (P, extends the existing table)

The global identity. It has **no** company, role, department or position.

| Column | Type | Notes |
| --- | --- | --- |
| name, email, password | existing | Email is unique across the platform. Only the person changes these |
| pending_email? | string(254) | New address that is not confirmed yet. Sign-in keeps using `email` until then |
| status | string(30) | `ACTIVE`, `LOCKED`. Locking stops access to every company and is a platform action. Memberships and roles stay unchanged |
| password_reset_required_at? | dateTime | Set by an emergency lock and cleared by a completed password reset. While it is set, the account cannot sign in, even when `ACTIVE`. Rolling the migration back locks these accounts |
| locale? | string(5) | `id` or `en`. Null follows the company |
| last_company_id? | FK companies | Only for ordering the company list. Never used for access |
| last_login_at? | dateTime | |
| two-factor columns | Fortify | Added by Fortify's migration |

#### `platform_role_assignments`

| Column | Type | Notes |
| --- | --- | --- |
| user_id | FK users | Unique with `role` |
| role | string(30) | `SUPER_ADMIN` |
| granted_by? | FK users | Null when created by the console command |
| revoked_at? | dateTime | |

#### `company_memberships` (T, P)

| Column | Type | Notes |
| --- | --- | --- |
| user_id | FK users | Unique with `company_id` |
| status | string(30) | `ACTIVE`, `SUSPENDED`, `ENDED` |
| display_name? | string | Name used in this company and on its certificates. Null uses the person's own name |
| employee_number? | string(50) | Unique with `company_id` |
| department_id?, position_id? | composite FKs | |
| employment_status? | string(30) | `PERMANENT`, `CONTRACT`, `PROBATION`, `INTERNSHIP`, `EXTERNAL` |
| hired_on? | date | Starts onboarding |
| joined_at | dateTime | |
| suspended_at?, ended_at? | dateTime | |
| expires_at? | dateTime | Access stops at this moment without a job |

Indexes: unique `(company_id, id)`, `(user_id, status)`, `(company_id, status)`, `(company_id, department_id)`, `(company_id, position_id)`.
Someone who returns to a company gets the same membership again, so their history stays together.

#### `company_membership_roles` (T)

`company_membership_id`, `role` (`COMPANY_ADMIN`, `TRAINER`, `EMPLOYEE`), `granted_by`. Unique `(company_membership_id, role)`, index `(company_id, role)`.

#### `invitations` (T)

| Column | Type | Notes |
| --- | --- | --- |
| email | string(254) | Stored in lower case |
| display_name?, employee_number? | string, string(50) | |
| department_id?, position_id? | composite FKs | |
| token_hash | char(64) | Unique. The plain token exists only in the email |
| valid_days | tiny integer | 1 to 7 |
| sent_at, sent_count | dateTime, small integer | Sending again replaces the token |
| expires_at | dateTime | |
| accepted_at?, revoked_at? | dateTime | Never both, enforced by a `CHECK` |
| invited_by, accepted_by?, revoked_by? | FK users | |

The state is calculated from these columns. The action locks the company row, so one address has at most one open invitation in a company.

Accepting with an email that already has an account requires signing in to it. The inviting admin is not told whether the account existed.

#### `invitation_roles` (T)

`invitation_id`, `role`. Unique together. Platform roles are not possible here.

#### `departments` (T, P)

`code` (string 20), `name`, `description?`, `status` (`ACTIVE`, `ARCHIVED`), `archived_at?`. Unique `(company_id, code)` and `(company_id, name)`. There is no hierarchy yet.

#### `positions` (T, P)

`code` (string 20), `name`, `description?`, `department_id?` (composite FK), `status` (`ACTIVE`, `ARCHIVED`), `archived_at?`. Unique `(company_id, code)`. Two departments may have a position with the same name.

Departments and positions are archived and never deleted. Foreign keys refuse the deletion of one that is in use.

#### `break_glass_grants` (P)

A platform table that is not scoped. Company admins read their own company's rows through an explicit filter.

| Column | Type | Notes |
| --- | --- | --- |
| company_id, requested_by | FK companies, FK users | |
| reason_category | string(30) | `SUPPORT`, `SECURITY_INCIDENT`, `LEGAL`, `DATA_INVESTIGATION` |
| reason | text | At least 20 characters |
| reference? | string | Ticket number |
| scopes | JSON | `PEOPLE`, `CATALOG`, `TRAINING`, `COMPETENCY`, `CERTIFICATES`, `AUDIT` |
| duration_minutes | small integer | At most 60, or 30 for an emergency |
| access_level | string(30) | Always `READ_ONLY` in version 1 |
| is_emergency | boolean | Started without approval |
| requested_at | dateTime | |
| decided_by?, decided_at?, decision? | FK users, dateTime, string | `APPROVED` or `REJECTED`; must differ from `requested_by` |
| started_at?, expires_at? | dateTime | Set at the start; never extended |
| ended_at?, ended_by?, end_reason? | dateTime, FK users, string | `FINISHED`, `REVOKED`, `EXPIRED` |
| reviewed_by?, reviewed_at?, review_note? | FK users, dateTime, text | Required after an emergency |

The state is calculated from these columns, so an expired grant stops working even if no job runs. Index `(company_id, requested_at)` and `(requested_by, expires_at)`.

#### `audit_logs`

Append only, without `updated_at`. `company_id` is nullable because platform events have no company, so the model does not use the trait. Company admins read it through a query that always filters by company.

Two triggers, `BEFORE UPDATE` and `BEFORE DELETE`, raise an error for every change. The application account cannot remove them, because it has no `TRIGGER` or `DROP` right. Retention clean-up is a separate, documented step with the migration account.

| Column | Type | Notes |
| --- | --- | --- |
| company_id? | FK companies | |
| actor_id? | FK users | Null for system jobs |
| break_glass_grant_id? | FK break_glass_grants | Set for every action under a grant |
| event | string(100) | For example `course.published` |
| subject_type?, subject_id? | string, big integer | Morph map alias |
| changes? | JSON | Changed fields, never secrets |
| ip_address?, user_agent? | string | |
| created_at | dateTime | |

Indexes: `(company_id, created_at)`, `(company_id, subject_type, subject_id)`, `(actor_id, created_at)`.

### 5.2 Catalog

#### `course_categories` (T, P)

`name`, `is_active`. Unique `(company_id, name)`.

#### `courses` (T, P)

| Column | Type | Notes |
| --- | --- | --- |
| category_id? | composite FK | |
| code | string(50) | Unique with `company_id` |
| title | string | Current title, for lists |
| status | string(30) | `ACTIVE`, `ARCHIVED` |
| issues_certificate | boolean | |
| certificate_template_id? | composite FK | Null uses the company default |
| validity_months? | unsigned small integer | Null means no expiry |
| created_by | FK users | |

#### `course_versions` (T, P)

| Column | Type | Notes |
| --- | --- | --- |
| course_id | composite FK | |
| version_number | unsigned integer | Unique with `course_id` |
| status | string(30) | `DRAFT`, `IN_REVIEW`, `PUBLISHED`, `ARCHIVED` |
| title, summary?, description? | string, text, long text | Fixed when published |
| estimated_minutes? | unsigned integer | |
| review_note? | text | Set when returned to the author |
| submitted_by?, published_by? | FK users | |
| submitted_at?, published_at? | dateTime | |

The publish and draft actions lock the course row and allow at most one draft or in-review version and one published version for each course.

#### `course_modules` (T, P)

`course_version_id`, `title`, `position`. Index `(course_version_id, position)`. The order is not unique, so items can be reordered without temporary values.

#### `lessons` (T, P)

`course_module_id`, `title`, `type` (`TEXT`, `DOCUMENT`, `VIDEO`, `EXTERNAL_VIDEO`), `content?` (sanitized HTML), `external_url?`, `is_required`, `estimated_minutes?`, `position`. Index `(course_module_id, position)`.

#### `learning_materials` (T, P)

| Column | Type | Notes |
| --- | --- | --- |
| title | string | |
| type | string(30) | `PDF`, `IMAGE`, `VIDEO`, `OFFICE` |
| disk, path | string | Generated name, path unique |
| original_name, mime_type | string | |
| size_bytes | unsigned big integer | |
| sha256 | char(64) | |
| status | string(30) | `AVAILABLE`, `QUARANTINED`, `ARCHIVED` |
| uploaded_by | FK users | |

#### `lesson_learning_material` (T)

`lesson_id`, `learning_material_id`, `position`. Unique `(lesson_id, learning_material_id)`.

#### `course_trainer` (T)

`course_id`, `company_membership_id`. Unique `(course_id, company_membership_id)`, index `(company_id, company_membership_id)`.

### 5.3 Training

#### `training_assignments` (T, P)

| Column | Type | Notes |
| --- | --- | --- |
| course_id | composite FK | |
| name | string | |
| status | string(30) | `ACTIVE`, `CANCELLED` |
| due_on? | date | For people enrolled at the start |
| due_days? | unsigned small integer | For people who join later |
| enrolls_new_members | boolean | Default true |
| created_by, cancelled_by? | FK users | |
| cancelled_at? | dateTime | |

#### `training_assignment_targets` (T)

| Column | Type | Notes |
| --- | --- | --- |
| training_assignment_id | composite FK | |
| target_type | string(30) | `COMPANY`, `DEPARTMENT`, `POSITION`, `MEMBER` |
| department_id?, position_id?, company_membership_id? | composite FKs | |

A check constraint requires exactly the column that matches `target_type`, and none for `COMPANY`. Separate columns are used instead of a polymorphic link so that foreign keys still apply.

#### `enrollments` (T, P)

| Column | Type | Notes |
| --- | --- | --- |
| company_membership_id, course_id, course_version_id | composite FKs | Members with the `EMPLOYEE` role |
| training_assignment_id? | composite FK | Null when created by onboarding or recertification |
| cycle | unsigned small integer | Starts at 1 |
| source | string(30) | `ASSIGNMENT`, `ONBOARDING`, `RECERTIFICATION`, `EXTERNAL` |
| status | string(30) | `NOT_STARTED`, `IN_PROGRESS`, `COMPLETED`, `CANCELLED` |
| progress_percent | unsigned tiny integer | Cached from progress rows |
| due_at? | dateTime | End of the due day in the company's time zone, stored in UTC |
| started_at?, completed_at?, cancelled_at? | dateTime | |
| completion_note? | text | Required when the source is `EXTERNAL` |
| recorded_by? | FK users | For external completion |

Unique: `(company_id, company_membership_id, course_id, cycle)`.
Indexes: `(company_id, status, due_at)`, `(company_id, course_id, status)`, `(company_id, company_membership_id, status)`, `(company_id, completed_at)`.

Re-enrolling someone whose enrollment was cancelled creates the next cycle. The action locks the membership row and confirms that no open enrollment exists.

#### `lesson_progress` (T)

`enrollment_id`, `lesson_id`, `first_opened_at`, `completed_at?`. Unique `(enrollment_id, lesson_id)`.

### 5.4 Quizzes

#### `quizzes` (T, P)

`course_version_id`, `course_module_id?` (null for a final quiz), `title`, `instructions?`, `is_required`, `pass_percent` (80), `max_attempts?` (3, null for unlimited), `time_limit_minutes?`, `shuffle_questions`, `position`.

#### `quiz_questions` (T, P)

`quiz_id`, `type` (`SINGLE_CHOICE`, `MULTIPLE_CHOICE`, `TRUE_FALSE`), `prompt`, `explanation?`, `points` (default 1), `position`.

#### `quiz_options` (T, P)

`quiz_question_id`, `text`, `is_correct` (hidden from serialization), `position`.

#### `quiz_attempts` (T, P)

| Column | Type | Notes |
| --- | --- | --- |
| quiz_id, enrollment_id | composite FKs | |
| attempt_number | unsigned small integer | Unique with `(enrollment_id, quiz_id)` |
| status | string(30) | `IN_PROGRESS`, `SUBMITTED`, `TIMED_OUT` |
| question_order | JSON | Order shown to the learner |
| started_at | dateTime | |
| deadline_at?, submitted_at? | dateTime | |
| points_earned?, points_possible? | unsigned integer | |
| score_percent? | unsigned tiny integer | Rounded down |
| passed? | boolean | |

Index: `(status, deadline_at)` for the timeout job.

#### `quiz_answers` (T)

`quiz_attempt_id`, `quiz_question_id`, `is_correct?`, `points_awarded?`. Unique `(quiz_attempt_id, quiz_question_id)`. Multiple choice earns points only when the exact set of correct options is selected.

#### `quiz_answer_option` (T)

`quiz_answer_id`, `quiz_option_id`. Unique `(quiz_answer_id, quiz_option_id)`.

#### `quiz_attempt_grants` (T)

Extra attempts (QUZ-5): `enrollment_id`, `quiz_id`, `extra_attempts`, `reason`, `granted_by`.

### 5.5 Competency

#### `competencies` (T, P)

`name`, `code?`, `description?`, `is_active`. Unique `(company_id, name)`.

#### `competency_levels` (T)

`competency_id`, `level` (1 to 5, check constraint), `description`. Unique `(competency_id, level)`.

#### `position_competency` (T)

`position_id`, `competency_id`, `required_level`. Unique `(position_id, competency_id)`.

#### `course_competency` (T)

`course_id`, `competency_id`, `awarded_level`. Unique `(course_id, competency_id)`.

#### `competency_assessments` (T, P)

| Column | Type | Notes |
| --- | --- | --- |
| company_membership_id, competency_id | composite FKs | |
| level | unsigned tiny integer | 0 to 5; 0 means not yet competent |
| method | string(30) | `PRACTICAL`, `COURSE` |
| assessor_membership_id? | composite FK | Required for `PRACTICAL`, and must differ from `company_membership_id` |
| enrollment_id? | composite FK | Set for `COURSE`; unique with `competency_id` |
| evidence_note? | text | |
| assessed_on | date | |
| valid_until? | date | |
| supersedes_id? | composite FK to itself | For corrections |

Index: `(company_id, company_membership_id, competency_id, assessed_on)`.
The current level is the latest assessment that is not superseded and not expired, ordered by `assessed_on` and then `id`.

### 5.6 Onboarding

#### `onboarding_programs` (T, P)

`name`, `description?`, `status` (`DRAFT`, `ACTIVE`, `ARCHIVED`), `auto_start`.

#### `onboarding_program_position` (T)

`onboarding_program_id`, `position_id`. Unique together. Used when `auto_start` is true.

#### `onboarding_program_items` (T)

`onboarding_program_id`, `type` (`COURSE`, `ACKNOWLEDGEMENT`, `TASK`), `title`, `instructions?`, `course_id?`, `learning_material_id?`, `confirmed_by_role` (`EMPLOYEE` or `COMPANY_ADMIN`), `due_offset_days`, `position`.

#### `onboarding_journeys` (T, P)

`onboarding_program_id`, `company_membership_id`, `starts_on`, `status` (`IN_PROGRESS`, `COMPLETED`, `CANCELLED`), `completed_at?`. Unique `(onboarding_program_id, company_membership_id)`.

#### `onboarding_journey_items` (T, P)

A copy of the programme item taken when the journey starts, so later edits have no effect: `onboarding_journey_id`, `type`, `title`, `instructions?`, `learning_material_id?`, `enrollment_id?`, `confirmed_by_role`, `due_on`, `position`, `completed_at?`, `completed_by?`, `acknowledged_sha256?`.

### 5.7 Certificates

#### `certificate_templates` (T, P)

`name`, `locale` (`id` or `en`), `title_text`, `body_text`, `signatory_name?`, `signatory_title?`, `signature_path?`, `is_default`. The layout is a fixed Blade view. Companies edit text only, never HTML.

#### `certificates` (T, P)

| Column | Type | Notes |
| --- | --- | --- |
| company_membership_id, course_id, enrollment_id | composite FKs | `enrollment_id` unique |
| certificate_template_id | composite FK | |
| serial_number | string(50) | Unique, for display |
| verification_code | char(32) | Unique, random, used in the public link |
| holder_name, course_title, company_name | string | Copied at issue |
| template_snapshot | JSON | Template text at issue |
| issued_on | date | |
| expires_on? | date | |
| revoked_at?, revoked_by?, revocation_reason? | dateTime, FK users, text | |
| pdf_path? | string | Null until generated |

Index: `(company_id, expires_on)`. Expired is calculated and not stored.

### 5.8 Notifications and reporting

#### `notifications`

Laravel's standard table (UUID key, `notifiable`, `data`, `read_at`) with two added columns:

- `company_id?`, indexed. The notification centre shows the active company's messages; account messages have no company.
- `dedupe_key?`, unique, for example `due-7d:enrollment:123`. It stops a reminder from being sent twice.

It is always read through the signed-in user's relation, so it is not scoped by the trait.

#### `notification_preferences` (T)

`company_membership_id`, `type`, `email_enabled`. Unique `(company_membership_id, type)`.

#### `report_exports` (T, P)

`company_membership_id` (the requester), `type`, `locale`, `filters` (JSON), `status` (`PENDING`, `PROCESSING`, `READY`, `FAILED`, `EXPIRED`), `path?`, `row_count?`, `expires_at?`.

### 5.9 Framework tables

`password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches` and `failed_jobs` already have migrations and need no change.

## 6. Tables without the company trait

The isolation test accepts only these exceptions. Adding one needs review.

| Table | Reason |
| --- | --- |
| `break_glass_grants` | Belongs to the platform; explicit filter for company admins |
| `audit_logs` | Includes platform events; explicit filter |
| `notifications` | Read only through its owner |

`users`, `platform_role_assignments` and `companies` are platform tables without company data. Code for company screens lists people through `CompanyMembership`, never through `User`.

`CompanyMembership` and its roles use the trait. Only the company selector and the context resolver may remove its scope, because they run before a company is known. They always filter by the signed-in user.

## 7. Integrity rules enforced in code

The database cannot express these, so actions enforce them in a transaction and tests cover them:

- Published and archived course versions, and everything beneath them, are read-only.
- One open enrollment for each person and course.
- `course_version_id` belongs to `course_id` on an enrollment.
- Submitted attempts and issued certificates do not change, except for revocation.
- An active membership has at least one role.
- A person with a platform role has no membership, and the reverse.
- A trainer assigned to a course has the `TRAINER` or `COMPANY_ADMIN` role, and a learner has the `EMPLOYEE` role.
- The last active company admin cannot be suspended or lose the role. Locking the account is allowed (Decision 14).

## 8. Migration order

1. `companies`, the additions to `users`, `platform_role_assignments`
2. `departments`, `positions`, `company_memberships`, `company_membership_roles`, `break_glass_grants`, `audit_logs` with its triggers, `invitations`, `invitation_roles`
3. `certificate_templates`, `course_categories`, `courses`, `course_versions`, `course_modules`, `lessons`, `learning_materials`, and the pivot tables
4. `training_assignments`, `training_assignment_targets`, `enrollments`, `lesson_progress`
5. Quiz tables
6. `certificates`
7. Competency tables
8. Onboarding tables
9. `notifications`, `notification_preferences`, `report_exports`

Each group is created in the phase that needs it, not all at once.

## 9. Growth estimate

Based on the assumed 10,000 users, each taking 10 courses a year with 12 lessons and 2 quiz attempts of 15 questions:

| Table | Rows each year |
| --- | --- |
| `enrollments` | 100,000 |
| `lesson_progress` | 1,200,000 |
| `quiz_attempts` | 200,000 |
| `quiz_answers` | 3,000,000 |

One well-indexed server handles this volume. Partitioning is not planned.
