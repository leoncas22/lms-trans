# Design System

| | |
| --- | --- |
| Status | Updated for the decisions approved on 2026-12-29 |
| Last updated | 2026-12-29 |
| Stack | Blade components, Livewire 4 with its Alpine.js, Tailwind CSS 4 |
| Languages | Indonesian (default), English |
| Accessibility target | WCAG 2.2 level AA |

## 1. Direction

People use this product at work, often because they have to. The interface should be calm, quick to scan and clear about what comes next.

**Style:** Minimalism and Swiss style. A strict grid, neutral surfaces, one blue accent, crisp one-pixel borders and little decoration.

**Layout pattern:** application shell with a sidebar, filterable tables and detail pages.

This direction was selected with UI UX Pro Max. Its searches for enterprise dashboards and business software returned the style, shell, light blue palette and typeface used here. Two of its suggestions were rejected: a dark theme with green accents, and a playful clay style for education apps. Neither suits long reading or a corporate audience.

### Principles

1. **Next step first.** Each screen has one primary action.
2. **Status in words.** Colour supports a label and never replaces it.
3. **Dense for administrators, spacious for learners.** Both use the same components.
4. **Say what happened and what to do.** This applies to errors, empty lists and confirmations.
5. **Familiar over clever.** Use standard controls and predictable navigation.

## 2. Colour

Version 1 has a light theme only. Components use semantic tokens, so a dark theme can be added later without editing them.

### Core tokens

| Token | Value | Use |
| --- | --- | --- |
| `canvas` | `#F8FAFC` | Page background |
| `surface` | `#FFFFFF` | Cards, tables, forms |
| `subtle` | `#E9EFF8` | Table headers, quiet areas |
| `ink` | `#1E293B` | Main text |
| `ink-muted` | `#475569` | Secondary text |
| `line` | `#E2E8F0` | Dividers and card borders (decorative) |
| `line-strong` | `#64748B` | Borders of inputs and other controls |
| `primary` | `#2563EB` | Primary buttons, links, focus ring |
| `primary-strong` | `#1D4ED8` | Hover and pressed |
| `danger` | `#DC2626` | Destructive buttons |
| `sidebar` | `#0F172A` | Sidebar background |
| `sidebar-ink` | `#CBD5E1` | Sidebar text |

### Status tokens

| Meaning | Text | Background | Used for |
| --- | --- | --- | --- |
| Success | `#166534` | `#DCFCE7` | Completed, valid, passed |
| Warning | `#92400E` | `#FEF3C7` | Due soon, expiring, in review |
| Danger | `#991B1B` | `#FEE2E2` | Overdue, failed, revoked, expired |
| Info | `#1E40AF` | `#DBEAFE` | In progress, published |
| Neutral | `#334155` | `#E9EFF8` | Not started, draft, archived, cancelled |

### Calculated contrast

| Pair | Ratio | Needed |
| --- | --- | --- |
| `ink` on `canvas` | 13.98 | 4.5 |
| `ink-muted` on `surface` | 7.58 | 4.5 |
| `ink-muted` on `subtle` | 6.56 | 4.5 |
| White on `primary` | 5.17 | 4.5 |
| White on `primary-strong` | 6.70 | 4.5 |
| `primary` link on `canvas` | 4.94 | 4.5 |
| White on `danger` | 4.83 | 4.5 |
| `line-strong` on `surface` | 4.76 | 3.0 |
| `sidebar-ink` on `sidebar` | 12.02 | 4.5 |
| Status text on its background | 6.37 to 8.96 | 4.5 |

`line` on `surface` is only 1.23, so it must never be the sole boundary of a control.

### Company branding

A company can add its logo to the header, certificates and email. Company colours are not applied to the interface in version 1, because an arbitrary colour could break contrast.

## 3. Typography

**IBM Plex Sans** is used for headings and body text, with `ui-sans-serif, system-ui, sans-serif` as fallback. It stays clear in dense tables and has tabular figures. The variable font comes from the npm package `@fontsource-variable/ibm-plex-sans`, and its family name in CSS is `IBM Plex Sans Variable`. Host the font files with the application rather than loading them from Google, so the LMS works on restricted networks and sends no visitor data to a third party.

| Style | Size / line height | Weight | Use |
| --- | --- | --- | --- |
| Page title | 28 / 36 px | 600 | One `h1` on each page |
| Section title | 20 / 28 px | 600 | `h2` |
| Card title | 16 / 24 px | 600 | `h3` |
| Body | 16 / 24 px | 400 | Forms and general text |
| Lesson body | 18 / 30 px | 400 | Reading, at most 70 characters wide |
| Table and compact text | 14 / 20 px | 400 | Tables, metadata |
| Caption | 12 / 16 px | 500 | Badges only |

- Set sizes in `rem` so browser text settings work.
- Use `tabular-nums` for numbers in columns, and align them right.
- Use sentence case. Do not use all capitals.

## 4. Spacing, shape and motion

| Item | Rule |
| --- | --- |
| Spacing | Multiples of 4 px: 4, 8, 12, 16, 24, 32, 48 |
| Page padding | 16 px on mobile, 24 px on tablet, 32 px on desktop |
| Table row height | 44 px for administrators, 56 px for learners |
| Radius | 6 px for controls, 8 px for cards, full for badges |
| Shadow | None on cards. One soft shadow for menus and dialogs |
| Target size | At least 44 by 44 px for main controls; never below 24 by 24 px |
| Motion | 150 to 200 ms fades for menus, dialogs and hover. No scroll animation |
| Reduced motion | Remove transitions when `prefers-reduced-motion` is set |

## 5. Tailwind CSS 4 tokens

Tokens are defined once in `resources/css/app.css` during Phase 1:

```css
@theme {
    --font-sans: 'IBM Plex Sans Variable', ui-sans-serif, system-ui, sans-serif;

    --color-canvas: #f8fafc;
    --color-surface: #ffffff;
    --color-subtle: #e9eff8;
    --color-ink: #1e293b;
    --color-ink-muted: #475569;
    --color-line: #e2e8f0;
    --color-line-strong: #64748b;
    --color-primary: #2563eb;
    --color-primary-strong: #1d4ed8;
    --color-danger: #dc2626;
    --color-sidebar: #0f172a;
    --color-sidebar-ink: #cbd5e1;

    --color-success-ink: #166534;
    --color-success-soft: #dcfce7;
    --color-warning-ink: #92400e;
    --color-warning-soft: #fef3c7;
    --color-danger-ink: #991b1b;
    --color-danger-soft: #fee2e2;
    --color-info-ink: #1e40af;
    --color-info-soft: #dbeafe;
    --color-neutral-ink: #334155;
    --color-neutral-soft: #e9eff8;

    --radius-control: 0.375rem;
    --radius-card: 0.5rem;
}
```

Use them as utilities such as `bg-surface`, `text-ink-muted` and `rounded-card`. Do not write raw hex values or default palette classes such as `bg-blue-600` in Blade files.

## 6. Layout

| Width | Behaviour |
| --- | --- |
| Below 768 px | Single column, sidebar becomes a drawer, tables become cards or scroll inside their own container |
| 768 to 1023 px | Single column with the same drawer as on phones |
| 1024 px and above | Sidebar of 256 px, content up to 1280 px wide |

Check each screen at 375, 768, 1024 and 1440 px.

**Page order:** breadcrumb, title with primary action, filters, content, pagination.

**Skip link:** the first focusable element on every page leads to the main content.

**Sticky areas:** set `scroll-padding-top` to the header height so that focus is never hidden.

### Company switcher

The active company must be clear at all times, because one person can work in several.

- The company's name and logo are at the top of the sidebar on every company page, and in the header on mobile. The page title in the browser tab includes the name.
- The switcher lists the person's companies with their roles. The current one has a check mark and the word "Aktif" / "Active".
- After switching, the person arrives at the dashboard of the new company, with a short confirmation.
- When a page belongs to another company than the active one, a full page asks: "Anda sedang bekerja di PT Contoh A. Pindah ke PT Contoh B?" It has two buttons, and neither is preselected.
- After sign-in, the selection page is a list of large buttons, with the last used company first.

### Break-glass banner

Break-glass pages have their own simple layout without the company menu. A permanent banner with the `warning` colours, an icon and text shows the company, permitted areas, "Read-only", the end time and the "End access" button. The company sees requests as a notice on its dashboard, with the reason and "Approve" and "Reject" buttons of equal size.

### Navigation

| Role | Sidebar items |
| --- | --- |
| Super admin | Overview, Companies, Account status, Break-glass access. Later: Platform audit |
| Company admin | Now: Home, Members, Invitations, Departments, Positions, Audit log, Break-glass access. Later: Courses, Library, Assignments, Competencies, Onboarding, Certificates, Reports, Settings |
| Trainer | Dashboard, My courses, Library, Learners, Reports |
| Employee | Home, My training, My competencies, Certificates |

The menu combines the items of all roles held in the active company, without duplicates. The user menu contains the profile, language and company switcher. The current item has a background, a left bar and `aria-current="page"`.

## 7. Components

Reusable elements are anonymous Blade components in `resources/views/components/ui`. Use a class component only when it needs PHP logic.

| Component | Variants | Key rules |
| --- | --- | --- |
| `x-ui.button` | primary, secondary, danger, quiet | One primary on each screen. Disable and show progress during submission. |
| `x-ui.input`, `select`, `textarea`, `checkbox`, `radio` | default, error, disabled | Visible label always. Placeholder is never the label. |
| `x-ui.field` | – | Joins label, help and error with `aria-describedby` |
| `x-ui.error-summary` | – | Above the form, receives focus, links to each field. Field errors remain. |
| `x-ui.badge` | success, warning, danger, info, neutral | Always contains text |
| `x-ui.table` | comfortable, compact | Real `th` with `scope`, sort state in `aria-sort` |
| `x-ui.pagination` | – | Shows the range and total |
| `x-ui.filter-bar` | – | Filters stay in the URL; active filters can be removed one by one |
| `x-ui.progress` | bar, steps | Percentage shown as text; `role="progressbar"` with values |
| `x-ui.dialog` | confirm, form | Native `dialog`; focus returns to the opener |
| `x-ui.alert` | success, warning, danger, info | Icon and text. Errors do not disappear by themselves |
| `x-ui.empty-state` | first use, no results | Explains why it is empty and offers one action |
| `x-ui.upload` | – | Shows allowed types and size before selection, then progress |
| `x-ui.stat` | – | Label, number, comparison in words, link to the detail |
| `x-ui.company-switcher` | sidebar, page | See section 6 |
| `x-ui.language-switcher` | – | "Bahasa Indonesia" and "English" in their own language, no flags |

**Icons:** Heroicons outline as inline SVG, 20 px. Decorative icons use `aria-hidden="true"`. Buttons with only an icon need an accessible name. Do not use emoji as icons.

### Status labels

| Record | Labels |
| --- | --- |
| Enrollment (id) | Belum dimulai, Sedang berjalan, Segera jatuh tempo, Terlambat, Selesai, Dibatalkan |
| Enrollment (en) | Not started, In progress, Due soon, Overdue, Completed, Cancelled |
| Course version (id) | Draf, Dalam peninjauan, Terbit, Diarsipkan |
| Course version (en) | Draft, In review, Published, Archived |
| Certificate (id) | Berlaku, Segera berakhir, Kedaluwarsa, Dicabut |
| Certificate (en) | Valid, Expiring soon, Expired, Revoked |
| Competency (id) | Memenuhi syarat, Belum memenuhi syarat, Belum dinilai, Kedaluwarsa |
| Competency (en) | Meets requirement, Below requirement, Not assessed, Expired |

"Due soon" means within 7 days. "Expiring soon" means within 60 days.

### Livewire behaviour

- Show a loading state on the element that is working after 200 ms. Do not block the whole page.
- Disable a button while its action runs, and announce the result in a live region.
- Keep keyboard focus where it was after an update. Give repeated items a stable `wire:key`.
- Keep filters, sorting and page number in the address.
- If the connection fails, keep the entered data and offer to try again.

## 8. Main screens

The sketches use English. The interface opens in Indonesian by default.

### Learner home

```text
+-----------+------------------------------------------------+
| Home      | Good morning, Alex                             |
| Training  | +--------------------------------------------+ |
| Compet.   | | Continue: Workplace Safety       [Resume]  | |
| Certif.   | | Lesson 4 of 9   ########------  44%        | |
|           | +--------------------------------------------+ |
|           | Needs attention                                |
|           |  Data Protection     Overdue by 2 days  [Open] |
|           |  Fire Drill Basics   Due in 5 days      [Open] |
|           | Recently completed                             |
|           |  First Aid           12 Mar 2027   Certificate |
+-----------+------------------------------------------------+
```

### Lesson

The outline is on the left (a drawer on mobile), the content is in the centre, and "Previous" and "Mark complete and continue" are at the bottom. A lesson not yet available explains why.

### Quiz

- Before starting: number of questions, pass mark, attempts left and time limit.
- Each question is a `fieldset` with a `legend`.
- "Saved" confirms that an answer has been stored.
- Time left is shown as text. It is announced to screen readers at 5 minutes and 1 minute, not every second.
- Unanswered questions are listed before submission.
- WCAG requires that time limits can be adjusted unless the limit is essential. Trainers can allow extra time or remove the limit for a person who needs it. *This needs a small addition to the quiz tables in Phase 5.*

### Administrator dashboard

Four figures (completion rate, overdue, due in 7 days, certificates expiring), then overdue training by department, then courses waiting for review. Each figure links to the filtered list behind it.

### Tables

Search, filters and export are above the table. Selecting rows reveals bulk actions. Row actions are visible, not shown only on hover.

## 9. Charts

- Use a chart only when it shows more than a number or table can.
- Completion against a target uses a bullet or horizontal bar chart. Trends use a line chart. Do not use pie charts or gauges.
- Label values directly, and do not rely on colour alone.
- Provide the same data as a table.
- Build simple bars with HTML and CSS. A chart library needs separate approval.

## 10. Forms and wording

- Validate on submission, then update a field's error as it is corrected.
- Keep everything the person typed after an error, except passwords.
- Warn before leaving a form with unsaved changes.
- Mark optional fields. Fields are otherwise required.
- Destructive confirmations name the object and result: "End Alex Morgan's membership of PT Contoh A? They lose access to this company, and 3 open courses will be cancelled."
- Button labels state the action: "Publish course", not "OK".

| Instead of | Write |
| --- | --- |
| Invalid input | Enter a due date that is today or later |
| No data | No overdue training. Everyone is up to date. |
| Error 403 | You do not have access to this course. Ask your training administrator. |

### Two languages

| Topic | Indonesian (default) | English |
| --- | --- | --- |
| Form of address | "Anda", polite and direct | "you" |
| Buttons | Verb first: "Terbitkan kursus" | "Publish course" |
| Date | 12 Mar 2027 | 12 Mar 2027 |
| Number | 1.250,5 | 1,250.5 |
| Validation | "Masukkan tanggal jatuh tempo hari ini atau setelahnya." | "Enter a due date that is today or later." |

- All text comes from language files. Write whole sentences with placeholders, and never join fragments.
- Use Laravel's plural forms instead of adding "s".
- Keep one term for each idea in the language files. Agree on the main Indonesian terms (kursus, pelatihan, penugasan, kompetensi, sertifikat) before Phase 1.
- Text length differs between languages. Do not give buttons, tabs or table headers a fixed width.
- Set `lang` on the page. Mark course content with its own language if it differs.
- Dates and times use the company's time zone.

## 11. Email and certificates

- Email uses one column, 600 px at most, the company logo, one button and a plain-text version. It never contains an attachment or quiz results.
- Email is written in the recipient's language and names the company it concerns.
- Certificates are A4 landscape with fixed positions: company logo, "Certificate of completion", holder, course, dates, signatory, serial number and verification link.
- Certificates use the same typeface, embedded in the PDF.

## 12. Review checklist

- [ ] Works with keyboard only, and focus is always visible
- [ ] Labels, errors and status are announced by a screen reader
- [ ] Contrast meets section 2, and nothing relies on colour alone
- [ ] No page-level horizontal scroll at 375 px or at 200% zoom
- [ ] Loading, empty, error and no-permission states are designed
- [ ] Long names and translated text do not break the layout
- [ ] Reduced motion is respected
- [ ] Only design tokens are used
- [ ] Checked in Indonesian and English, with no untranslated text
- [ ] The active company is visible at every width
