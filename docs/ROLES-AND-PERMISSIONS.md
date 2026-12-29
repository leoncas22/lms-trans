# Roles and Permissions

| | |
| --- | --- |
| Status | Updated for the decisions approved on 2026-12-29 |
| Last updated | 2026-12-29 |
| Related | [Decision log](DECISION-LOG.md), [Architecture](ARCHITECTURE.md), [Security](SECURITY.md) |

## 1. Principles

1. Access is denied unless a policy allows it.
2. A person has one global identity. What they may do depends on the company they are working in.
3. Platform roles and company roles are stored separately and never imply each other.
4. The active company is selected explicitly and checked again on every request.
5. Several roles in one company add up. "Not for self" rules still apply to every combination.
6. Menus and buttons follow the policies. They never replace them.

## 2. Identity, membership and roles

```mermaid
flowchart LR
    U[User: global identity] --> PR[Platform role assignment]
    U --> M1[Membership in company A]
    U --> M2[Membership in company B]
    M1 --> R1[TRAINER]
    M1 --> R2[EMPLOYEE]
    M2 --> R3[COMPANY_ADMIN]
```

| Concept | Holds | Managed by |
| --- | --- | --- |
| User | Name, email, password, two-factor, language | The person |
| Company membership | Status, display name, employee number, department, position, dates | That company's admins |
| Membership role | One or more company roles | That company's admins |
| Platform role assignment | `SUPER_ADMIN` | Console command on the server |

### Platform role

| Role | Purpose |
| --- | --- |
| `SUPER_ADMIN` | Operate the platform: companies, platform settings, platform health. No default access to company data. |

An account with a platform role cannot hold a company membership. A platform operator who also works in a company uses a second account. This keeps a super admin from quietly making themselves a company admin.

### Company roles

| Role | Purpose |
| --- | --- |
| `COMPANY_ADMIN` | Manage people, publish and assign courses, report |
| `TRAINER` | Build assigned courses, follow and assess their learners |
| `EMPLOYEE` | Take training. Only members with this role can be assigned training. |

Invitations include `EMPLOYEE` by default. An external trainer or an HR administrator can be a member without it.

## 3. Selecting and switching company

1. After sign-in, a person with one usable membership enters that company directly. A person with several selects one. The last one used is listed first, but it is never entered automatically.
2. Selection is a POST action. It loads the membership again and checks that the account, membership and company are active, that the membership has a role, and that two-factor sign-in is set up if a role requires it.
3. On success, the session identifier is renewed, the active membership is stored in the session and an audit entry is written.
4. Company pages have the address `/c/{company}/...`. The address must match the active company in the session. If it does not, the person is asked to confirm the switch, and nothing is loaded or changed.
5. Every request loads the membership and roles again. A removed role or ended membership takes effect on the next request.

The address is a claim to verify and never proof of access. Having it in each page protects people with several tabs open: a form opened for company A cannot be saved into company B after a switch in another tab.

An address for a company where the person has no active membership returns 404.

## 4. Company permission matrix

| Mark | Meaning |
| --- | --- |
| Yes | Allowed within the active company |
| Own | Only the person's own records in that company |
| Course | Only for courses the trainer is assigned to, and learners enrolled in them |
| – | Not allowed |

`SUPER_ADMIN` is absent on purpose. See section 6.

### People and settings

| Action | COMPANY_ADMIN | TRAINER | EMPLOYEE |
| --- | --- | --- | --- |
| Edit company name, code, contact details and logo | –, super admin only | – | – |
| Manage departments and positions | Yes | – | – |
| Invite people, edit or end memberships | Yes | – | – |
| Add or remove `TRAINER` and `EMPLOYEE` | Yes, never own roles | – | – |
| Add or remove `COMPANY_ADMIN`, suspend or reactivate an administrator | –, super admin only | – | – |
| View members | Yes | Course | – |
| View the company audit log, including break-glass access | Yes | – | – |
| Approve or revoke a break-glass request for the company | Yes | – | – |

### Courses and materials

| Action | COMPANY_ADMIN | TRAINER | EMPLOYEE |
| --- | --- | --- | --- |
| Create a course | Yes | Yes | – |
| Edit a draft or submit it for review | Yes | Course | – |
| Publish or return a version | Yes | – | – |
| Archive a course, assign trainers | Yes | – | – |
| Preview unpublished content | Yes | Course | – |
| Open published content | Yes | Course | Enrolled |
| Upload material | Yes | Yes | – |
| Archive material | Yes | Own uploads, if unused | – |

A trainer who creates a course becomes its trainer automatically.

### Training, quizzes and competency

| Action | COMPANY_ADMIN | TRAINER | EMPLOYEE |
| --- | --- | --- | --- |
| Create or cancel an assignment, extend a due date | Yes | – | – |
| View enrollments, progress and quiz attempts | Yes | Course | Own |
| Complete lessons and take quizzes | – | – | Own |
| Record external completion | Yes, not for self | – | – |
| Grant an extra attempt | Yes, not for self | Course, not for self | – |
| Manage competencies and position requirements | Yes | – | – |
| Record a competency assessment | Yes, not for self | Course, not for self | – |
| View competency results | Yes | Course | Own |

### Onboarding, certificates and reports

| Action | COMPANY_ADMIN | TRAINER | EMPLOYEE |
| --- | --- | --- | --- |
| Manage onboarding programmes and journeys | Yes | – | – |
| Confirm own onboarding items | – | – | Own |
| Confirm admin onboarding items | Yes, not for self | – | – |
| Manage certificate templates, revoke certificates | Yes | – | – |
| View or download certificates | Yes | – | Own |
| View and export reports | Yes | Course | – |

A person with several roles gets the union of the columns. A trainer who is also an employee can take courses, for example.

### Available to every signed-in person

Edit own name, email, password, two-factor settings and language; list own companies; switch company.

**Company admins cannot change a member's email or password.** The identity may be used in other companies, so changing it would give access to them. They can set the member's display name for their own company.

## 5. Platform permissions

| Action | SUPER_ADMIN |
| --- | --- |
| Create, edit, suspend, reactivate or archive a company | Yes |
| Lock an account, including a company's last active administrator | Yes, with a reason and two confirmations. Not their own account |
| Change an administrative lock into a security lock | Yes, with a reason, while the account is locked. Not their own account, and never the other way (`UserPolicy::escalateLock`) |
| Invite, suspend, reactivate or revoke a company's administrators | Yes. An account with a platform role cannot accept |
| See the names and addresses of a company's administrators | Yes. Other members need break-glass access |
| View platform totals: companies, users, storage, job health | Yes, without personal data |
| Request, use and end own break-glass access | Yes |
| Approve another super admin's request | Yes, never own |
| View company data without an active grant | No |
| Hold a company role | No |

## 6. Break-glass access

Break-glass access is the only way for a super admin to see private company data.

### Rules

| Rule | Value |
| --- | --- |
| Default | No access |
| Reason | Category (support request, security incident, legal obligation, data repair investigation), written explanation, and optional ticket reference |
| Scope | One company and only the selected areas: people, catalog, training, competency, certificates, audit. People and audit exist now; each module adds its own |
| Level | Read-only. Version 1 has no write level |
| Duration | 60 minutes at most. No extension; a new request is needed |
| Confirmation | Password and two-factor code when requesting and when starting |
| Visibility | Company admins are notified when access is requested, starts and ends |
| Repeated emergencies | Refused while the same person's previous emergency in that company has not been reviewed |

### Approval

| Situation | Approval |
| --- | --- |
| Normal request | One company admin of that company, or a different super admin if the company has no active admin |
| Security incident that cannot wait | None in advance. Limited to 30 minutes. Company admins are notified at once, and another super admin or a company admin records a review afterwards |

An unanswered request expires after 24 hours.

### Life cycle

```mermaid
stateDiagram-v2
    [*] --> Requested
    Requested --> Approved: approver accepts
    Requested --> Rejected: approver refuses
    Requested --> Lapsed: 24 hours pass
    Requested --> Active: security incident
    Approved --> Active: requester starts
    Approved --> Lapsed: 24 hours pass
    Active --> Expired: time limit
    Active --> Revoked: company admin or super admin
    Active --> Ended: requester finishes
```

### Enforcement

- Pages are under `/platform/break-glass/{grant}/...`. They are separate, plain Blade pages that only accept GET. **They do not use Livewire**, because every Livewire action is a POST replayed against the original GET address, so a check on the request method would not make it read-only.
- Each request checks the grant's owner, status, company, area and end time. Expiry needs no scheduled job to take effect.
- The company context is marked read-only. Policies refuse every write ability, and company models refuse to save or delete.
- Exports, file downloads in bulk, and acting as another user are not available.
- A banner shows the company, areas, time left and an "End access" button.

### Record

Every request, decision, start, page view, file view, refusal and end is written to the audit log with the administrator, company, reason, areas, time and action. If the audit entry cannot be written, the page is not shown.

## 7. Implementation

### Enums

```php
enum PlatformRole: string
{
    case SuperAdmin = 'SUPER_ADMIN';
}

enum CompanyRole: string
{
    case CompanyAdmin = 'COMPANY_ADMIN';
    case Trainer = 'TRAINER';
    case Employee = 'EMPLOYEE';
}
```

`CompanyRole::permissions()` lists what each role allows as `CompanyPermission` cases. Policies ask `CompanyContext::permits()`, and the member page shows the same list. `CompanyRole::assignableByCompany()` holds the roles a company admin may give.

### Policy pattern

`CompanyContext` holds the verified membership and roles of the current request.

```php
final class CourseVersionPolicy
{
    public function __construct(private CompanyContext $context) {}

    public function update(User $user, CourseVersion $version): Response
    {
        if (! $this->context->covers($user, $version->company_id)) {
            return Response::denyAsNotFound();
        }

        $mayEdit = $this->context->hasRole(CompanyRole::CompanyAdmin)
            || ($this->context->hasRole(CompanyRole::Trainer)
                && $version->course->isTaughtBy($this->context->membership()));

        return $this->context->isWritable() && $mayEdit && $version->status === CourseVersionStatus::Draft
            ? Response::allow()
            : Response::deny();
    }
}
```

`covers()` is true only when the context belongs to this user and to the record's company.

### Rules for developers

- Do not register a `Gate::before` that approves super admins.
- Do not read roles from the user model. A role has no meaning without a company.
- Membership status, roles and company are never mass assignable. Dedicated actions change them.
- Every Livewire action authorizes again. Mounting a component is not authorization for its actions.
- Return 404 for another company's record, and 403 for a record in the active company that the roles may not use.
- List queries apply the same limits as the policies.
- The last active company admin cannot be suspended or lose the role. The action locks the company row while it checks. Locking the account is the one exception: a super admin may do it in an emergency, after a warning that names the companies ([Decision 14](DECISION-LOG.md#decision-14-a-super-admin-may-lock-the-last-administrator-of-a-company)). `UserPolicy::lock` still refuses one's own account. A security lock, which includes this case, also revokes the invitations the person sent, and they count as an administrator again only after a password reset ([Decision 15](DECISION-LOG.md#decision-15-a-security-lock-cancels-invitations-and-requires-a-new-password)).

### Route groups

| Prefix | Access |
| --- | --- |
| `/account` | Signed in with a verified email and a recently confirmed password; no company needed |
| `/companies` | Company selection and switching |
| `/c/{company}`, `/c/{company}/members/{member}` | Any active member; own membership only, unless `COMPANY_ADMIN` |
| `/c/{company}/admin` | `COMPANY_ADMIN` or `TRAINER`, with policies deciding each action |
| `/c/{company}/learn` | `EMPLOYEE` |
| `/platform` | `SUPER_ADMIN` with two-factor sign-in |
| `/platform/break-glass/{grant}` | Owner of an active grant |
| `/verify/{code}` | Public, rate limited |

## 8. Required tests

For each protected action:

1. Each allowed role succeeds, and each other role gets 403.
2. A member of another company gets 404.
3. A member of both companies, working in A, gets 404 for a record of B.
4. A person who is admin in A and employee in B has no admin rights in B.
5. A super admin without a grant gets 404.
6. Acting on oneself gets 403 where the matrix says "not for self".

For switching and membership:

7. A role removed or membership ended during a session takes effect on the next request, including a Livewire action on a page that is already open.
8. A form opened in A and submitted after switching to B changes nothing.
9. Suspending company A does not affect the person's work in company B.

For break-glass access:

10. No access before approval, after expiry, after revocation, outside the areas, or with another person's grant.
11. Every write attempt fails, and every page view creates an audit entry.
12. Nobody can approve their own request.

## 9. Assumptions

| # | Assumption |
| --- | --- |
| R1 | Trainers cannot publish or assign courses. |
| R2 | Accounts with a platform role cannot hold company memberships. |
| R3 | Two-factor sign-in is required for `SUPER_ADMIN` and `COMPANY_ADMIN`, and optional for others. |
| R4 | There is no line manager role. |
| R5 | A company admin normally approves break-glass access, with the 30-minute incident route as the exception. |
| R6 | Withdrawn by decision 11. People with one company enter it directly. |
