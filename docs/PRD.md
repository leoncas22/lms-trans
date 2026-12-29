# Product Requirements Document

| | |
| --- | --- |
| Status | Updated on 2026-12-29 for decisions 7 and 9 (PHP 8.2, Laravel 12, MariaDB 10.11.20) |
| Last updated | 2026-12-29 |
| Related | [Decision log](DECISION-LOG.md), [Architecture](ARCHITECTURE.md), [Roles](ROLES-AND-PERMISSIONS.md), [Roadmap](IMPLEMENTATION-ROADMAP.md) |

Items marked **[A#]** are assumptions: recommended defaults the owner has not confirmed. They are collected in [section 9](#9-assumptions-to-confirm).

## 1. Purpose

Companies need to train staff, prove that training happened, and know who is competent to do which job. This product gives several companies one shared LMS where each works as if it had its own system.

The LMS must answer four questions for each company:

1. Who has to complete what, and by when?
2. Who has done it, and what is overdue?
3. Who is competent for their position, and where are the gaps?
4. What evidence can we show an auditor?

## 2. Users

| Role | Who they are | What they need |
| --- | --- | --- |
| `SUPER_ADMIN` | Platform operator | Create and suspend companies, appoint the first administrator, keep the platform healthy. No default access to company data |
| `COMPANY_ADMIN` | HR or training manager of one company | Manage people, publish courses, assign training, prove compliance |
| `TRAINER` | Subject expert in one company | Build courses, follow their learners, assess practical competence |
| `EMPLOYEE` | Learner in one company | See what is due, learn, take quizzes, download certificates |

Each person has one account and can belong to several companies. In each company they have one or more roles: a person can be a trainer and an employee in one company and an administrator in another. They choose the company they are working in, and can switch without signing in again.

`SUPER_ADMIN` is a platform role, separate from company roles. Only members with the `EMPLOYEE` role are assigned training.

## 3. Goals and non-goals

### Goals for version 1

- Complete separation of companies, proven by automated tests.
- The full training cycle: create, publish, assign, learn, test, certify, report.
- Competency requirements per position, with a visible gap analysis.
- Structured onboarding for new employees.
- Records that stay trustworthy when courses change or people leave.

### Not in version 1

- SCORM, xAPI or LTI content.
- Live virtual classrooms and calendar integration.
- Selling courses or subscription billing.
- Editable roles or permissions for each company.
- Native mobile apps. The web interface is responsive.
- Public self-registration.
- Sharing courses between companies **[A2]**.
- Single sign-on and directory synchronisation.
- A public API.

### What would make this a failure

- One company sees another company's data, even once.
- Someone changes data in the wrong company because the active company was unclear.
- A completed record changes meaning because somebody edited the course later.
- Employees cannot tell what they must do next.

## 4. Functional requirements

Priority: **M** is required for version 1, **S** should be included, **C** is optional.

### 4.1 Companies and people

| ID | Requirement | Priority |
| --- | --- | --- |
| ORG-1 | A super admin creates a company with a name, code, time zone and first administrator invitation. | M |
| ORG-2 | A super admin suspends, reactivates or archives a company. Nobody can enter it while it is suspended, members keep access to their other companies, and data is kept. | M |
| ORG-3 | A company admin maintains departments and positions. | M |
| ORG-4 | A company admin invites people by email. Invitations are single use and expire after 1, 3 or 7 days. | M |
| ORG-5 | A company admin changes a member's roles, department, position, display name and status. The last active company admin cannot be removed, except that a super admin may lock the account in an emergency. Only a super admin gives or takes the administrator role. | M |
| ORG-6 | A company admin ends the membership of people who leave. They lose access to this company at once, keep access to others, and their training history here is kept. | M |
| ORG-7 | A company admin imports people from CSV and sees errors for each row before anything is saved. | S |
| ORG-8 | A super admin sets the company logo, time zone and default language. | S |
| ORG-9 | A person selects the company to work in after sign-in and can switch at any time. Each switch checks their rights again. | M |
| ORG-10 | The active company's name is visible on every company page. | M |
| ORG-11 | Someone invited to a second company accepts with their existing account. The inviting admin does not learn that the account existed. | M |
| ORG-12 | A person manages their own name, email, password, two-factor settings and language. Company admins cannot change these. | M |

### 4.1a Break-glass access

| ID | Requirement | Priority |
| --- | --- | --- |
| BGA-1 | A super admin cannot see private company data without an active grant. | M |
| BGA-2 | A request states the company, category, reason and areas. | M |
| BGA-3 | A company admin approves or rejects it. Security incidents can start at once, for 30 minutes, with a review afterwards. | M |
| BGA-4 | Access is read-only, ends after at most 60 minutes and can be revoked at any time. | M |
| BGA-5 | Company admins are notified and can see every action taken. | M |

### 4.1b Language

| ID | Requirement | Priority |
| --- | --- | --- |
| LNG-1 | The interface is available in Indonesian (default) and English. | M |
| LNG-2 | Each person can choose their language. Email and notifications use it. | M |
| LNG-3 | A company sets a default language for members who have not chosen. | S |
| LNG-4 | Course content appears as the author wrote it. | M |

### 4.2 Course management

| ID | Requirement | Priority |
| --- | --- | --- |
| CRS-1 | Trainers and company admins create courses with a title, description, category, estimated duration and optional certificate validity. | M |
| CRS-2 | A course contains ordered modules, and a module contains ordered lessons. | M |
| CRS-3 | Each lesson is required or optional. | M |
| CRS-4 | A course version moves through Draft, In review, Published and Archived. Company admins publish; trainers submit for review **[A3]**. | M |
| CRS-5 | Published versions cannot be edited. A change creates a new draft copied from the published version. | M |
| CRS-6 | Learners who have started keep their version. Learners who have not started move to the new version when it is published. | M |
| CRS-7 | Company admins assign one or more trainers to a course. | M |
| CRS-8 | An archived course accepts no new assignments. Active learners can finish. | M |

### 4.3 Learning materials

| ID | Requirement | Priority |
| --- | --- | --- |
| MAT-1 | Lessons support formatted text, PDF, images, MP4 video, Office downloads and approved external video links. | M |
| MAT-2 | Materials live in a company library and can be reused across that company's lessons. | M |
| MAT-3 | Files are limited to 200 MB for video and 25 MB for other types **[A4]**. | M |
| MAT-4 | A material used by a published version cannot be deleted or replaced. A new file becomes a new material. | M |
| MAT-5 | Files open only for people authorized for a lesson that uses them. | M |

### 4.4 Training assignments

| ID | Requirement | Priority |
| --- | --- | --- |
| ASG-1 | A company admin assigns a published course to everyone, departments, positions or named people, with an optional due date. | M |
| ASG-2 | The admin sees who will be enrolled before confirming. | M |
| ASG-3 | A person who already has an open enrollment in the course in this company is not enrolled twice. | M |
| ASG-4 | Assignments by department, position or everyone can also enroll people who join later. This is on by default. The due date for them is counted from their enrollment. | M |
| ASG-5 | Cancelling an assignment cancels its unfinished enrollments and keeps completed ones. | M |
| ASG-6 | An admin extends the due date for one person or a whole assignment, with a reason. | S |
| ASG-7 | When a certificate is close to expiry, the person is enrolled in a new cycle automatically. | S |

### 4.5 Progress tracking

| ID | Requirement | Priority |
| --- | --- | --- |
| PRG-1 | Enrollment status is Not started, In progress, Completed or Cancelled. Overdue is calculated from the due date. | M |
| PRG-2 | Learners resume at their next unfinished lesson. | M |
| PRG-3 | Progress is the share of required items finished: required lessons completed plus required quizzes passed, divided by all required items, rounded down. | M |
| PRG-4 | A course is complete when every required lesson is completed and every required quiz is passed. | M |
| PRG-5 | A learner marks a lesson complete after opening it. Version 1 does not measure how much of a video was watched **[A5]**. | M |
| PRG-6 | Nobody can edit another person's progress. A company admin can record completion gained outside the system, with a reason, and it is labelled as such. | S |

### 4.6 Quizzes and competency assessments

A **quiz** tests knowledge inside a course. A **competency assessment** is a trainer's judgement of practical skill.

| ID | Requirement | Priority |
| --- | --- | --- |
| QUZ-1 | Quizzes support single choice, multiple choice and true/false questions, marked automatically. | M |
| QUZ-2 | The author sets the pass mark, attempt limit, optional time limit and question shuffling. Defaults are 80%, 3 attempts and no time limit **[A6]**. | M |
| QUZ-3 | The server enforces the time limit. Saved answers are submitted when time runs out. | M |
| QUZ-4 | Correct answers are shown only after the learner passes or uses the final attempt. | M |
| QUZ-5 | A trainer grants an extra attempt, with a reason. | S |
| CMP-1 | A company admin defines competencies with levels 1 to 5 and a description of each level. | M |
| CMP-2 | A company admin sets the required level of each competency for each position. | M |
| CMP-3 | A trainer records an assessed level with date, evidence note and optional expiry for learners in their courses. | M |
| CMP-4 | Nobody can assess themselves. | M |
| CMP-5 | Completing a course can award a competency level when the course is configured to do so. | S |
| CMP-6 | A gap view compares each person's current level with the level their position requires. | M |
| CMP-7 | Assessments are kept as history. A correction is a new assessment that supersedes the earlier one. | M |

### 4.7 Onboarding

| ID | Requirement | Priority |
| --- | --- | --- |
| ONB-1 | A company admin builds an onboarding programme from courses, documents to acknowledge and tasks. | M |
| ONB-2 | Each item has a due offset in days from the start date. | M |
| ONB-3 | A programme can start automatically for new people in chosen positions, or be started by hand. | M |
| ONB-4 | Each task is confirmed by the employee or by a company admin, as configured. | M |
| ONB-5 | A document acknowledgement records who accepted which file and when. | M |
| ONB-6 | Editing a programme does not change journeys already started. | M |

### 4.8 Certificates

| ID | Requirement | Priority |
| --- | --- | --- |
| CRT-1 | A certificate is issued automatically when a course that offers one is completed. | M |
| CRT-2 | It is a PDF with the person, course, company, issue date, optional expiry date, serial number and verification link. | M |
| CRT-3 | A public page confirms whether a certificate is valid, expired or revoked **[A7]**. | M |
| CRT-4 | A company admin revokes a certificate with a reason. It is never deleted. | M |
| CRT-5 | Names and titles on a certificate are fixed at the time of issue. | M |

### 4.9 Notifications

| ID | Event | Recipient | In-app | Email |
| --- | --- | --- | --- | --- |
| NTF-1 | Invitation, password reset | Person | No | Always |
| NTF-2 | Training assigned | Learner | Yes | Yes |
| NTF-3 | Due in 7 days and in 1 day | Learner | Yes | Yes |
| NTF-4 | Overdue: on the first day, then weekly up to 4 times | Learner | Yes | Yes |
| NTF-5 | Weekly summary of overdue training | Company admin | Yes | Yes |
| NTF-6 | Course submitted, approved or returned | Company admins or trainers | Yes | Yes |
| NTF-7 | Certificate issued | Learner | Yes | Yes |
| NTF-8 | Certificate expires in 60, 30 and 7 days | Learner and company admin | Yes | Yes |
| NTF-9 | Onboarding started or item due | Employee | Yes | Yes |
| NTF-10 | Report export ready | Requester | Yes | No |
| NTF-11 | Break-glass access requested, started, ended | Company admins | Yes | Always |

People can turn off email for NTF-7 and NTF-9. Assignment, due date, overdue and expiry messages cannot be turned off **[A8]**. The same reminder is never sent twice for the same event.

### 4.10 Reporting

| ID | Report | Available to | Priority |
| --- | --- | --- | --- |
| RPT-1 | Training completion by department, position, course and period | Company admin; trainer for own courses | M |
| RPT-2 | Overdue and upcoming training | Company admin; trainer for own courses | M |
| RPT-3 | Training history of one person in this company | Company admin; the person | M |
| RPT-4 | Competency gaps by position and department | Company admin | M |
| RPT-5 | Certificates issued, expiring and revoked | Company admin | M |
| RPT-6 | Quiz results and question difficulty | Company admin; trainer for own courses | S |
| RPT-7 | Onboarding progress | Company admin | S |
| RPT-8 | Platform totals: companies, users, storage and job health, with no personal data | Super admin | M |

Reports filter by date, department, position and status, and export to CSV. Large exports run in the background, and the file is deleted after 7 days. Every export is audited.

## 5. Key journeys and acceptance criteria

**Assign and complete training**

1. Given a published course and a department with 20 active people, when an admin assigns it with a due date, then 20 enrollments exist and each person receives one notification.
2. When a learner completes every required lesson and passes the required quiz, then the enrollment is Completed, the date is recorded once, and one certificate is issued even if the request is repeated.
3. When the due date passes without completion, then the person appears in the overdue report the same day in the company's time zone.

**Change a published course**

1. Given 10 learners who have started version 1 and 5 who have not, when version 2 is published, then the 10 stay on version 1 and the 5 move to version 2.
2. Reports show which version each person completed.

**Company separation**

1. Given a user of company A who knows the address of a record in company B, when they open, change, download or export it, then the response is 404 and nothing changes.
2. Given a scheduled job that processes all companies, when it handles company A, then it cannot read or notify anyone in company B.

**Work in two companies**

1. Given a person who is admin in company A and employee in company B, when they work in B, then no administration page or action is available.
2. Given a form opened in company A, when the person switches to company B in another tab and submits the form, then nothing is saved and they are asked which company to use.
3. When their membership in A ends while a page is open, then their next action in A is refused, and work in B continues.

**Break-glass access**

1. Given a super admin without a grant, when they open a company page, then the response is 404.
2. Given an active grant for training data, when they open competency data, try to change something, or the time has passed, then access is refused and recorded.

**Person leaves**

1. When an admin ends a membership, then the person's next request in that company is refused, open enrollments there are cancelled, reminders stop, and their history stays in reports.

## 6. Quality requirements

| Area | Requirement |
| --- | --- |
| Scale | 50 companies, 10,000 users and 300 people active at once on one server **[A9]** |
| Speed | 95% of ordinary pages respond within 500 ms on the server at that load, excluding file transfer |
| Availability | 99.5% each month outside planned maintenance **[A9]** |
| Recovery | At most 24 hours of data lost, service restored within 8 hours **[A9]** |
| Accessibility | WCAG 2.2 level AA |
| Browsers | The current and previous major versions of Chrome, Edge, Firefox and Safari |
| Language | Indonesian by default, English as alternative, no untranslated text |
| Security | As defined in [SECURITY.md](SECURITY.md) |

## 7. Success measures

- No cross-company access incident.
- At least 90% of assigned training completed by its due date after two quarters of use.
- A company admin produces an audit-ready completion report in under two minutes.
- A learner starts their next lesson within two clicks of signing in.

## 8. Glossary

| Term | Meaning |
| --- | --- |
| Tenant | A company, together with everything it owns |
| Identity | A person's account, shared by all their companies |
| Membership | The link between a person and one company, with roles, department and position |
| Active company | The company the person has selected to work in |
| Course version | A fixed snapshot of a course's modules, lessons and quizzes |
| Assignment | An instruction that a group of people must take a course |
| Enrollment | One person taking one course version in one cycle |
| Cycle | One round of a course. Recertification starts a new cycle |
| Journey | One person's run through an onboarding programme |
| Break-glass access | A super admin's approved, time-limited, read-only and audited view into a company |

## 9. Assumptions to confirm

| # | Assumption | If it changes |
| --- | --- | --- |
| A1 | *Resolved by decision 2: people can have several companies and roles.* An email address is unique across the platform. | – |
| A2 | Courses are not shared between companies. | A shared catalogue needs platform-owned courses and an explicit exception to isolation. |
| A3 | Only company admins publish and assign courses. | Policy change only. |
| A4 | Upload limits are 200 MB for video and 25 MB for other files. | Larger video calls for a streaming service or object storage. |
| A5 | Learners mark lessons complete themselves. | Measured viewing needs player tracking and a clear completion rule. |
| A6 | Quizzes default to an 80% pass mark and 3 attempts. | Settings change only. |
| A7 | The public verification page shows the holder's full name to anyone with the code. | Could show initials instead. |
| A8 | Compliance emails cannot be turned off. | Settings change only. |
| A9 | Scale, availability and recovery targets are as in section 6. | Affects server size, backups and hosting cost. |
| A10 | *Resolved by decision 6: Indonesian first, English second.* | – |
| A11 | Training records are kept while the company is a customer, plus 5 years for audit entries. | Legal retention rules in the operating country decide this. Needs legal advice. |
| A12 | *Resolved by decision 10: `Asia/Jakarta` is the default for display and for new companies.* Moments are stored in UTC. | – |

### Fixed constraints

These are decided and are not assumptions:

- Production is an existing Windows Server with XAMPP and PHP 8.2. The system runs on PHP 8.2 and Laravel 12.
- The database is MariaDB 10.11.20 in development, tests and production. Production uses the existing database configured by the infrastructure team.
- Community security support ends on 31 December 2026 for PHP 8.2 and on 24 February 2027 for Laravel 12. A launch after these dates runs on unsupported versions unless the runtime changes. The [security document](SECURITY.md#11-dependencies-and-supply-chain) lists the measures.
