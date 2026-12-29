# Security Requirements

| | |
| --- | --- |
| Status | Updated on 2026-12-29 for decisions 7 and 9 (PHP 8.2, Laravel 12, MariaDB 10.11.20) |
| Last updated | 2026-12-29 |
| Related | [Decision log](DECISION-LOG.md), [Architecture](ARCHITECTURE.md), [Roles](ROLES-AND-PERMISSIONS.md), [Deployment](WINDOWS-SERVER-DEPLOYMENT.md) |

This repository is public. This document states requirements. It must not list unfixed weaknesses, real hosts or credentials.

## 1. What we protect

| Asset | Main threat | Main protection |
| --- | --- | --- |
| Company data | Access from another company | Five isolation layers (section 2) |
| Administrator accounts | Stolen passwords | Two-factor sign-in, rate limits |
| Accounts used in several companies | One company's admin gaining access to another | Admins control memberships, never the identity |
| Company privacy | Platform staff reading data unnoticed | Break-glass access, immutable audit entries |
| Databases | A destructive test on real data | Six safeguards and separate accounts |
| Training records and certificates | Forgery or quiet change | Immutable records, audit log, verification page |
| Quiz answers | Reading them in the browser | Marking on the server |
| Learning files | Direct links, malicious uploads | Private storage, checks, authorized downloads |
| Personal data | Leaks through logs, exports or email | Minimal data, short retention |
| Secrets | Publication in the repository | `.env` outside Git, secret scanning |
| Server | Unpatched software, open ports | Supported versions, firewall, restricted service account |

Likely attackers include a curious employee, a former employee, an administrator of another company, and automated internet scanning.

## 2. Tenant isolation

These rules are mandatory. The design is in [ARCHITECTURE.md, section 4](ARCHITECTURE.md#4-tenant-isolation).

| ID | Requirement |
| --- | --- |
| TEN-1 | Company-owned rows have a non-null `company_id`. |
| TEN-2 | A query without a company context fails. |
| TEN-3 | The company in the address is only a claim. It is accepted when it matches an active membership **and** the selected company, and it is checked again on every request. |
| TEN-4 | Composite foreign keys prevent links between companies. |
| TEN-5 | Policies compare company, role and relationship. |
| TEN-6 | `exists` and `unique` rules filter by company. |
| TEN-7 | Jobs, commands, cache keys, files and exports carry the company explicitly. |
| TEN-8 | A record in another company gives the same 404 as a record that does not exist. |
| TEN-9 | Each tenant route has an automated cross-company test. |
| TEN-10 | Super admins read tenant data only through an active break-glass grant. |
| TEN-11 | Livewire updates run the same account, membership and company checks as the page. |
| TEN-12 | Records about a person in a company refer to the membership, with a composite key. |
| TEN-13 | Switching company checks rights again, renews the session identifier and is audited. |
| TEN-14 | Company admins cannot learn that a person belongs to another company. |

A failure of any of these is a release blocker.

## 3. Authentication and sessions

| ID | Requirement |
| --- | --- |
| AUT-1 | Accounts are created by invitation only. Invitation tokens are random, stored as hashes, single use and valid for 7 days at most. Sending again replaces the token. |
| AUT-2 | Passwords have at least 12 characters, are checked against known breaches, and are hashed with bcrypt at 12 rounds or more. No forced periodic change. |
| AUT-3 | Two-factor sign-in with an authenticator app is required for super admins and for anyone who is `COMPANY_ADMIN` in at least one company. Recovery codes are shown once and stored encrypted. |
| AUT-4 | Sign-in is limited to 5 attempts a minute for each email and IP address pair, with a wider limit for each IP address. |
| AUT-5 | Sign-in, reset and invitation messages do not reveal whether an account exists. |
| AUT-6 | The session identifier changes at sign-in, and the session is destroyed at sign-out. |
| AUT-7 | Sessions end after 120 idle minutes, or 30 for super admins. |
| AUT-8 | Account, membership, role and company status are loaded on every request, so a change takes effect at once. A password change or account lock ends all other sessions. A locked account is refused by the user provider itself, so no route can miss the check. |
| AUT-9 | Sensitive actions need recent password confirmation: role change, two-factor change, break-glass request and start. |
| AUT-11 | Email and password are changed only by their owner. The new email must be confirmed, and the old address is informed. |
| AUT-12 | An invitation for an existing account is accepted only after signing in to that account. |
| AUT-13 | Opening an invitation moves the token from the address to the session. Accepting locks the company and the invitation, so two simultaneous attempts give one membership. |
| AUT-14 | Sending invitations, opening links and changing email or password are rate limited. |
| AUT-15 | A super admin may lock any other account, even a company's last active administrator, after giving a reason and confirming twice. The warning names every company that is left without one, and the list is checked again under the company locks. The lock ends sessions, reset links and remembered sign-ins, and changes no membership, role or data. See [Decision 14](DECISION-LOG.md#decision-14-a-super-admin-may-lock-the-last-administrator-of-a-company). |
| AUT-16 | The platform audit entry of a lock holds the actor, account, reason, affected companies and classification. A company's own entry and notice name only that company and leave out the reason. The notice never goes to the locked account. |
| AUT-17 | Every lock has an explicit type, `SECURITY` or `ADMINISTRATIVE`, chosen by the super admin and kept in the audit log. An `EMERGENCY` lock is always `SECURITY`. A security lock revokes every open invitation the account sent, in all companies, with one audit entry for each in its own company. See [Decision 15](DECISION-LOG.md#decision-15-a-security-lock-cancels-invitations-and-requires-a-new-password). |
| AUT-18 | After a `SECURITY` lock the old password gives no access, even once the account is unlocked. `users.password_reset_required_at` is checked by the user provider on every sign-in and request. Only a completed password reset with a different password clears it. Locking and unlocking both delete existing reset links. |
| AUT-19 | A super admin may change an `ADMINISTRATIVE` lock into a `SECURITY` lock while the account stays locked, with a reason. It is never possible the other way. One transaction holds the companies and the account, so invitations, unlocks and password resets at the same moment cannot get around it. The change has its own audit entry. |
| AUT-10 | The first super admin is created with an interactive console command. No default account or password is ever seeded in production. |

"Remember me" is not offered, because it would skip the second factor. Rejected two-factor and recovery codes are never kept in the session.

The breach check sends the first five characters of the password's SHA-1 hash to an external service. If the server has no internet access, use a local list of common passwords instead.

### Production session settings

```ini
SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
```

Leave `SESSION_DOMAIN` unset so the cookie stays on one host.

### Break-glass access

Rules and life cycle are in [ROLES-AND-PERMISSIONS.md, section 6](ROLES-AND-PERMISSIONS.md#6-break-glass-access).

| ID | Requirement |
| --- | --- |
| BRG-1 | No super admin has standing access to company data. |
| BRG-2 | A request needs a category, a reason and selected areas. |
| BRG-3 | A company admin approves it, or another super admin when the company has no active admin. Nobody approves their own request. |
| BRG-4 | The security incident route lasts at most 30 minutes, informs the company at once and must be reviewed. |
| BRG-5 | Access is read-only, enforced by separate GET-only pages, policies and models. |
| BRG-6 | The end time is checked on each request. It cannot be extended. |
| BRG-7 | Every action is recorded before its result is shown. |

## 4. Input and output

| ID | Requirement |
| --- | --- |
| INP-1 | Every write uses a form request and only its `validated()` data. |
| INP-2 | `company_id`, `role`, `status`, scores and completion fields are never mass assignable. |
| INP-3 | Queries use Eloquent or bindings. Sort columns and directions come from an allow-list. |
| INP-4 | Blade escapes output with `{{ }}`. `{!! !!}` is allowed only for lesson HTML that has been sanitized. |
| INP-5 | Lesson HTML is sanitized on the server with an allow-list when saved. Scripts, event handlers, styles, forms and unknown frames are removed. |
| INP-6 | External video accepts HTTPS links from an approved list of hosts. The application builds the embed address itself and does not fetch the link. |
| INP-7 | All state changes use POST, PUT, PATCH or DELETE with CSRF protection. |
| INP-8 | CSV exports neutralize cells that begin with `=`, `+`, `-`, `@`, tab or carriage return, so spreadsheets do not run them as formulas. |
| INP-9 | Redirect targets are internal routes only. |
| INP-10 | Livewire properties are untrusted input. Identifiers are locked, secrets and correct answers are never properties, and each action validates and authorizes. |
| INP-11 | The language is accepted only from the list `id`, `en`. |
| INP-12 | Email addresses are limited to 254 characters and checked for line breaks before other rules. |

## 5. File uploads and downloads

| ID | Requirement |
| --- | --- |
| FIL-1 | Accept only PDF, JPG, PNG, WebP, MP4, DOCX, XLSX and PPTX. SVG, HTML, macro files and archives are refused. |
| FIL-2 | Check both the extension and the detected MIME type, using Laravel's `extensions` and `mimes` rules together, and the size. |
| FIL-3 | Store files under generated names outside the web root. |
| FIL-4 | Serve through an authorizing controller with `nosniff` and a safe `Content-Disposition`. |
| FIL-5 | Office files are always downloaded and never shown inline. |
| FIL-6 | Scan uploads with the server's antivirus. Files stay `QUARANTINED` until the check finishes. |
| FIL-7 | Images used as logos or signatures are re-encoded, which also removes metadata. Company logos become PNG of at most 512 px. Without PHP's GD extension the upload is refused. |
| FIL-8 | Apache must not execute PHP in any storage folder. |
| FIL-9 | Limit uploads by user rate and company storage quota. |
| FIL-10 | Livewire's temporary upload address requires sign-in and rate limits, uses the private disk, and has the same size limits. Temporary files are deleted within 24 hours. |

## 6. Browser protection

| Header | Value |
| --- | --- |
| `Strict-Transport-Security` | `max-age=31536000`, after HTTPS is confirmed stable |
| `Content-Security-Policy` | `default-src 'self'; img-src 'self' data:; frame-src` approved video hosts`; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'` |
| `X-Content-Type-Options` | `nosniff` |
| `Referrer-Policy` | `strict-origin-when-cross-origin`, and `no-referrer` on the password reset page, whose address contains the token |
| `Cache-Control` | `no-store, private` for signed-in pages |
| `Permissions-Policy` | `camera=(), microphone=(), geolocation=()` |

Laravel middleware sends the content policy so that it can include a nonce for Vite. Livewire and Alpine normally need `unsafe-eval`; set `csp_safe` to `true` in `config/livewire.php` so that the policy stays strict. The policy is enforced already, except while Vite's development server runs. `Strict-Transport-Security` is set by Apache.

## 7. Integrity of training records

- Published course versions cannot be edited.
- The server decides start time, deadline, score and completion.
- Correct options are left out of every response until the rules allow them to be shown.
- Completion, issue and enrollment use unique keys and row locks, so repeated requests have no extra effect.
- Certificate codes are 32 random characters. Lookups are limited to 20 a minute for each IP address, and unknown codes give one neutral message.
- Revoked certificates remain visible as revoked.

## 8. Audit log

| Area | Recorded events |
| --- | --- |
| Access | Sign-in success and failure, sign-out, two-factor changes, password reset, company selected or switched, refused access to another company |
| Platform | Company created, edited, suspended, reactivated or archived, logo changed, platform role granted or revoked |
| Break-glass | Requested, approved, rejected, started, page or file viewed, attempt refused, revoked, ended, reviewed |
| People | Invited, invitation sent again, revoked or accepted, joined, details or roles changed, membership suspended or ended, imported |
| Account | Name, email or password changed, account created |
| Departments and positions | Created, edited, archived, restored |
| Courses | Submitted, published, returned, archived |
| Training | Assigned, cancelled, due date changed, external completion, extra attempt |
| Results | Competency assessed or superseded, certificate issued or revoked |
| Data | Report exported, export downloaded |

- Entries contain the actor, company, subject, time, IP address and changed fields.
- They never contain passwords, tokens, two-factor secrets or answer text.
- Pages show only fields from an allow-list. IP addresses appear in a company's log only for people who are or were members there.
- Break-glass entries also contain the grant, reason, areas and time limit.
- The application has no function to edit or delete entries. Database triggers refuse `UPDATE` and `DELETE`, and the application's account cannot remove them.
- Each day's entries are exported with a checksum to storage that the application cannot change.
- **Limit:** a person with full control of the database server can still remove the triggers. The exported copies make this visible afterwards. They do not prevent it.
- Proposed retention is 5 years, subject to legal advice.

## 9. Personal data

| Data | Purpose | Retention |
| --- | --- | --- |
| Name, email, employee number | Identify the learner | While the company is a customer |
| Memberships, roles, department, position, hire date | Assign training | While the company is a customer |
| Progress, scores, competencies | Evidence of training | While the company is a customer |
| IP address, browser | Security | 5 years in the audit log; 30 days in application logs |
| Exports | Reporting | 7 days |

- Collect nothing further without a stated purpose. National identity numbers, birth dates and health data are out of scope.
- An identity is shared by several companies. Each company sees only its own membership data. Removing a company never deletes an identity that others still use.
- Leavers' memberships are ended. If erasure is legally required, replace the person's identity with a neutral label and keep the statistics.
- At the end of a contract, export the company's data and delete it, including backups as they expire.
- The owner must identify which data protection law applies and obtain legal advice before the first customer.

## 10. Secrets

- Secrets exist only in the server's `.env` and the owner's password manager.
- `.env` is readable only by administrators and the service account.
- Each environment has its own `APP_KEY`, database account and mail account.
- Losing `APP_KEY` makes encrypted data unreadable, including two-factor secrets. Back it up separately from the database.
- To rotate the key, set the new `APP_KEY` and place the old one in `APP_PREVIOUS_KEYS`.
- If a secret is ever committed, **revoke it first**. Removing it from Git history does not make it safe again.

### AI assistant configuration

Files such as `AGENTS.md`, `CLAUDE.md`, `.mcp.json`, `boost.json` and `.claude/skills/` are public.

- They may contain conventions and generic commands only.
- MCP servers that need a token read it from an environment variable or local configuration.
- Personal settings stay in `.claude/settings.local.json`, which Git ignores.
- Review changes to these files like code, because they steer tools that can run commands.
- Laravel Boost is a development dependency and must not be installed in production.

### Test databases

| ID | Requirement |
| --- | --- |
| TDB-1 | Development, tests and production use separate databases and separate accounts. |
| TDB-2 | The test account has rights on `lms_laravel_test` only, and no global rights. |
| TDB-3 | Tests never use production credentials. These exist only on the server and in the infrastructure team's password store. |
| TDB-4 | A guard stops the run unless environment, connection, host, database, account and server version are the expected ones. |
| TDB-5 | Commands that reset a database are blocked everywhere except the test database. |
| TDB-6 | Passwords for development and tests differ, are generated, and exist only in untracked files. |
| TDB-7 | Production data is never copied into development or test databases. |

The design is in [DATABASE-ERD.md, section 2](DATABASE-ERD.md#2-environments-and-test-isolation).

A development computer's database should listen on `127.0.0.1` only, and its administrator account needs a password. XAMPP's defaults do not ensure either.

## 11. Dependencies and supply chain

| ID | Requirement |
| --- | --- |
| DEP-1 | `composer audit` and `npm audit` run on each change and weekly. |
| DEP-2 | High and critical findings that affect the application block a release. |
| DEP-3 | Lock files are committed. Releases use `composer install --no-dev` and `npm ci`. |
| DEP-4 | New packages need the owner's approval and a check of maintenance, licence and need. |
| DEP-5 | PHP stays on the last 8.2 release, and Laravel on the last 12 release. After their support ends, the exception below applies. Apache and the database follow the production XAMPP, with updates agreed with the infrastructure team. |
| DEP-6 | A package is accepted only if it supports PHP 8.2 and Laravel 12. |
| DEP-7 | A security update changes only the affected packages, on its own branch, and is committed only with approval. |

### Accepted risk: runtime support ends

| Component | Security fixes end | What it means |
| --- | --- | --- |
| PHP 8.2 | **31 December 2026** (community) | New vulnerabilities in PHP and its extensions stay open |
| Laravel 12 | **24 February 2027** | New vulnerabilities in the framework stay open. Fixes in other packages may need a newer Laravel or PHP |

The owner accepted this on 2026-12-29 so that the system runs on the existing production server ([decision 7](DECISION-LOG.md#decision-7-keep-php-82-and-laravel-12)). These measures reduce the risk. They do not replace security fixes:

- Install the final PHP 8.2 release on production, if the infrastructure team agrees.
- Prefer access from the internal network or a VPN. Agree on this before an internet-facing launch.
- Load only the PHP extensions the application needs.
- Follow PHP and Laravel security announcements monthly, and assess whether each one affects this system. `composer audit` does not report vulnerabilities in PHP itself.
- Keep the upload, output and session rules in this document strict, because they limit what an attacker can reach.
- For a serious vulnerability without a fix, switch off the affected function or restrict access, and start the [runtime assessment](IMPLEMENTATION-ROADMAP.md#4-runtime-lifecycle-and-future-compatibility) at once.

Enable secret scanning with push protection and Dependabot alerts in the GitHub repository settings.

## 12. Production baseline

- `APP_ENV=production` and `APP_DEBUG=false`.
- HTTPS only, TLS 1.2 or later.
- Only the `public` folder is reachable from the web.
- `TrustHosts` accepts only the real host name. Trusted proxies are set only if a proxy exists.
- The application database account cannot use other databases or administrative commands.
- The database port is closed to the network.
- Development tools are not installed.
- XAMPP is made for development. Its extra services and tools are switched off or limited, as described in the deployment guide.

Detailed steps are in [WINDOWS-SERVER-DEPLOYMENT.md](WINDOWS-SERVER-DEPLOYMENT.md).

## 13. Incident response

1. **Contain.** Suspend the account or company, revoke the secret, or enable maintenance mode.
2. **Preserve.** Copy logs, audit entries and a database backup before changing anything.
3. **Assess.** Identify which companies, people and data are affected, and since when.
4. **Fix.** Correct the cause and add a test that would have caught it.
5. **Inform.** Tell affected companies. Legal deadlines depend on the applicable law.
6. **Learn.** Record the cause and follow-up work, outside this public repository until it is safe to publish.

Report vulnerabilities privately through GitHub's private vulnerability reporting, once the owner has enabled it. Do not open a public issue.

## 14. Release checklist

- [ ] All cross-company tests pass on MariaDB 10.11.20, including people with two companies and real Livewire updates
- [ ] All break-glass tests pass, and audit entries cannot be changed
- [ ] The test database guard refuses every unsafe configuration
- [ ] Every route has a policy check or is on the reviewed public list
- [ ] No unresolved high or critical dependency finding
- [ ] Open vulnerabilities in PHP 8.2 and Laravel 12 reviewed, with a decision for each
- [ ] XAMPP hardening checked on the server
- [ ] Uploads tested with a renamed executable, wrong MIME type and oversized file
- [ ] Two-factor sign-in enforced for administrators
- [ ] Debug mode off, and error pages show no internals
- [ ] Headers and TLS checked on the real host
- [ ] A backup was restored successfully in the last three months
- [ ] No secrets, hosts or personal data in the repository
