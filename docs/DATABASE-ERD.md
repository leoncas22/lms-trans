# Database Design and ERD

| | |
| --- | --- |
| Status | Updated on 2026-12-29 for decisions 7 and 8 (PHP 8.2, Laravel 12, production database). No LMS migrations exist yet. |
| Last updated | 2026-12-29 |
| Target | The production server's MariaDB or MySQL version (**not yet known**), InnoDB, `utf8mb4` |
| Related | [Decision log](DECISION-LOG.md), [Architecture](ARCHITECTURE.md), [PRD](PRD.md) |

## 1. Database baseline

The production server decides the version ([decision 8](DECISION-LOG.md#decision-8-database-baseline-follows-production)). Development and tests then use the same release series.

| Item | State |
| --- | --- |
| Production | **Unknown.** Must be read on the server |
| Development machine | XAMPP with MariaDB 10.11.20, not running. This says nothing about production |
| Active connection today | SQLite, for the skeleton only |
| Test database | Planned: `lms_laravel_test` with its own account |

### Read the production version

This prints the version of the server program and changes nothing. It needs no password and does not start or stop the database. Adjust the path if XAMPP is installed elsewhere:

```powershell
& "C:\xampp\mysql\bin\mysqld.exe" --version
```

The output names the product (MariaDB or MySQL) and the version. If the server also runs a database outside XAMPP, ask the infrastructure team which one the LMS will use. Record only the product and version here, never the host.

### After the version is known

| Production has | Then |
| --- | --- |
| MariaDB 10.11 | The development XAMPP already has the same series and can be used, with approval to create the databases and accounts |
| Another MariaDB version | Decide with the owner how development and tests get the same series. Nothing is installed without approval |
| MySQL | Use the `mysql` connection, and review the triggers, collation and dump commands |
| A version without security support | Record it as a risk for the infrastructure team |

### Rules until then

- Laravel 12 needs at least MariaDB 10.3 or MySQL 5.7.
- Use only features common to these versions: InnoDB, composite foreign keys, simple `BEFORE` triggers, `utf8mb4_unicode_ci`.
- Do not use Laravel's `uuid` column type. It creates a different column type from MariaDB 10.7 onwards. Public identifiers are ULIDs in `char(26)`.
- Do not rely on `CHECK` constraints or on functions for JSON columns.
- The database queue works on all of them. Before MariaDB 10.6 or MySQL 8.0.1 it cannot skip locked rows, so several workers wait for each other.

### Accounts

Creating these on an existing XAMPP database changes that installation, so it needs approval first.

### Accounts

```sql
CREATE DATABASE lms_laravel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE lms_laravel_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER 'lms_dev'@'127.0.0.1' IDENTIFIED BY '<development password>';
GRANT ALL PRIVILEGES ON `lms\_laravel`.* TO 'lms_dev'@'127.0.0.1';

CREATE USER 'lms_test'@'127.0.0.1' IDENTIFIED BY '<different test password>';
GRANT ALL PRIVILEGES ON `lms\_laravel\_test`.* TO 'lms_test'@'127.0.0.1';
```

In a database grant, an unescaped underscore matches any character, so it is escaped here. The application never uses `root`. Production uses the separate accounts in the [deployment guide](WINDOWS-SERVER-DEPLOYMENT.md).

There is no LMS data in SQLite to move. Keep the SQLite file until the change has been accepted.

### Development backup and restore

```powershell
& "C:\xampp\mysql\bin\mysqldump.exe" --host=127.0.0.1 --port=3306 --user=lms_dev --password --single-transaction --hex-blob --result-file="D:\backups\lms_laravel.sql" lms_laravel
```

To test a restore, load the file into a new, empty database such as `lms_laravel_restore`, never over the original. In the MariaDB client, run `SOURCE D:/backups/lms_laravel.sql;`. Backups stay outside the repository. Production backup and recovery are in the deployment guide.

## 2. Environments and test isolation

**Problem:** the database lines in `phpunit.xml` are commented out, so tests use the database in `.env`. `RefreshDatabase` starts by dropping every table. This must be corrected before Phase 1.

| Environment | Database | Account | Settings from |
| --- | --- | --- | --- |
| Development | `lms_laravel` | `lms_dev` | `.env` |
| Tests | `lms_laravel_test` | `lms_test` | `phpunit.xml` and untracked `.env.testing` |
| Continuous integration | `lms_laravel_test` in a temporary server of the baseline version | Temporary | Pipeline settings |
| Production | Server only | `lms_app`, `lms_migrate` | Server's `.env` |

Six independent safeguards are planned. A mistake in one must not be enough to lose data.

### Safeguard 1: Separate accounts

`lms_test` has rights on `lms_laravel_test` only. Even a wrongly configured test cannot reach the development database. This is the strongest safeguard, because it does not depend on the application's code.

### Safeguard 2: Fixed test settings

`phpunit.xml` forces the values that decide where tests run. `force` makes them win over variables set in the terminal. `DB_URL` is emptied because it would otherwise override the other settings.

The connection is `mariadb` unless production turns out to use MySQL.

```xml
<env name="APP_ENV" value="testing" force="true"/>
<env name="DB_CONNECTION" value="mariadb" force="true"/>
<env name="DB_URL" value="" force="true"/>
<env name="DB_HOST" value="127.0.0.1" force="true"/>
<env name="DB_DATABASE" value="lms_laravel_test" force="true"/>
<env name="DB_USERNAME" value="lms_test" force="true"/>
```

The port and password come from `.env.testing`, which Git already ignores. That file also needs its own `APP_KEY`.

### Safeguard 3: Check before any test touches the database

Laravel creates the application before it runs `RefreshDatabase`. A check at that point stops the run in time:

```php
abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        TestDatabaseGuard::assertSafe($app);

        return $app;
    }
}
```

`TestDatabaseGuard` throws an exception unless all of these are true:

- the environment is `testing`;
- configuration is **not** cached, because a cached configuration ignores `phpunit.xml`;
- the default connection is the baseline's (`mariadb`, or `mysql` if production uses MySQL), with no `url` setting;
- the database is exactly `lms_laravel_test`, not merely a name containing "test";
- the host is `127.0.0.1`.

Before the first database test of a run, it also asks the server for `DATABASE()` and `VERSION()`. The name must match, and the product and release series must be the recorded baseline.

### Safeguard 4: Destructive commands blocked elsewhere

```php
// AppServiceProvider::boot()
DB::prohibitDestructiveCommands(! TestDatabaseGuard::isSafe($this->app));
```

This blocks `migrate:fresh`, `migrate:refresh`, `migrate:reset`, `migrate:rollback` and `db:wipe` in development and production. Rollbacks are practised on the test database. It does not block `migrate`, or destructive SQL written by hand.

### Safeguard 5: No tests in production

The release package contains neither the `tests` folder nor development dependencies. The production server has no test account and no test database.

### Safeguard 6: Tests of the safeguards

Unit tests give the guard unsafe settings (wrong name, wrong environment, cached configuration, `DB_URL` set, SQLite) and expect it to refuse each one. They do not need a database.

### Order of introduction

1. Record the production version, agree on the baseline, and with approval create both databases and accounts.
2. Add safeguards 2, 3, 4 and 6. Run the guard tests, which use no database.
3. As `lms_test`, confirm that `USE lms_laravel` is refused.
4. Only then run the first migration, against `lms_laravel_test`.

Parallel tests create further databases with a suffix. They stay switched off until the account rights and the guard are extended deliberately.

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
| Bulk deletes | No `DELETE` with `JOIN` and `ORDER BY` or `LIMIT`. Support differs between database versions and Laravel versions |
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
| status | string(30) | `ACTIVE`, `SUSPENDED` |
| timezone | string(64) | IANA name, default `Asia/Jakarta` |
| locale | string(5) | `id` (default) or `en` |
| logo_path? | string | Private disk |
| suspended_at? | dateTime | |

#### `users` (P, extends the existing table)

The global identity. It has **no** company, role, department or position.

| Column | Type | Notes |
| --- | --- | --- |
| name, email, password | existing | Email is unique across the platform. Only the person changes these |
| status | string(30) | `ACTIVE`, `LOCKED`. Locking stops access to every company and is a platform action |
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
| hired_on? | date | Starts onboarding |
| joined_at | dateTime | |
| ended_at? | dateTime | |

Indexes: unique `(company_id, id)`, `(user_id, status)`, `(company_id, status)`, `(company_id, department_id)`, `(company_id, position_id)`.
Someone who returns to a company gets the same membership again, so their history stays together.

#### `company_membership_roles` (T)

`company_membership_id`, `role` (`COMPANY_ADMIN`, `TRAINER`, `EMPLOYEE`), `granted_by`. Unique `(company_membership_id, role)`, index `(company_id, role)`.

#### `invitations` (T)

| Column | Type | Notes |
| --- | --- | --- |
| email | string | |
| display_name? | string | |
| department_id?, position_id? | composite FKs | |
| token_hash | char(64) | Unique. The plain token exists only in the email |
| expires_at | dateTime | |
| accepted_at?, revoked_at? | dateTime | |
| invited_by | FK users | |

Accepting with an email that already has an account requires signing in to it. The inviting admin is not told whether the account existed.

#### `invitation_roles` (T)

`invitation_id`, `role`. Unique together. Platform roles are not possible here.

#### `departments` (T, P)

`name`, `code?`, `parent_id?` (composite FK to itself), `is_active`. Unique `(company_id, name)`.

#### `positions` (T, P)

`name`, `code?`, `description?`, `is_active`. Unique `(company_id, name)`.

#### `break_glass_grants` (P)

A platform table that is not scoped. Company admins read their own company's rows through an explicit filter.

| Column | Type | Notes |
| --- | --- | --- |
| company_id, requested_by | FK companies, FK users | |
| reason_category | string(30) | `SUPPORT`, `SECURITY_INCIDENT`, `LEGAL`, `DATA_INVESTIGATION` |
| reason | text | At least 20 characters |
| reference? | string | Ticket number |
| scopes | JSON | `PEOPLE`, `CATALOG`, `TRAINING`, `COMPETENCY`, `CERTIFICATES`, `AUDIT` |
| access_level | string(30) | Always `READ_ONLY` in version 1 |
| is_emergency | boolean | Started without approval |
| requested_at | dateTime | |
| decided_by?, decided_at?, decision? | FK users, dateTime, string | `APPROVED` or `REJECTED`; must differ from `requested_by` |
| started_at?, expires_at? | dateTime | Set at the start; never extended |
| ended_at?, ended_by?, end_reason? | dateTime, FK users, string | `FINISHED`, `REVOKED` |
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
- The last active company admin cannot be removed.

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
