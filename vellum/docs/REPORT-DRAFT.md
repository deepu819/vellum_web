# Project report — working draft

> The department says *"Report template will be shared"*. Paste your own template's
> headings over these sections; the content below is written to drop straight in.
> Replace **[bracketed]** text with your names, USN and dates.

**Case study:** Online Bio-data Creation, Customization and Management System
**Subject:** Web Development Laboratory (24CSL54)
**Team:** [Member 1 — USN] · [Member 2 — USN]
**Semester / Section:** [ ] **Date of submission:** [30/11/2026]
**GitHub repository:** [https://github.com/<team>/vellum-biodata]
**Local URL:** http://localhost/vellum/

---

## 1. Abstract

Vellum is a dynamic, multi-user web application that lets a person create, style,
preview, store and export a professional bio-data (curriculum vitae) entirely
through a browser. The system is built with HTML5, CSS3, JavaScript/jQuery on the
client and PHP 8 with MySQL on the server. A registered user fills a six-section
form (personal details, photograph, education, skills, projects, achievements and
interests), chooses typography, colours, heading treatment and one of three
layouts, sees the result re-rendered live, and downloads it as a styled A4 PDF.
Every record is private: all database access is scoped to the signed-in session, so
one user can never read, modify or export another user's bio-data. The PDF is
produced by a PDF writer written for this project, which guarantees that the
downloaded document matches the on-screen preview exactly.

---

## 2. Introduction

### 2.1 Background
Preparing a bio-data is a repetitive task: the same information is re-typed for
every application, and formatting is usually done by hand in a word processor.
Small errors in alignment, font choice and colour are common, and consistency
across versions is hard to maintain.

### 2.2 Problem statement
Design and develop a dynamic web-based Online Bio-data Creation, Customization and
Management System using HTML, CSS, JavaScript, jQuery, PHP and MySQL that allows
users to register, log in, create and customise a bio-data, preview it, store it,
retrieve and update it later, download it as a PDF, and access only their own data.

### 2.3 Objectives
1. Provide secure account registration, login and logout with session management.
2. Capture complete bio-data including a photograph.
3. Validate input on both the client (jQuery) and the server (PHP).
4. Persist records and formatting preferences in MySQL.
5. Offer meaningful customisation of typography, colour and layout.
6. Preview the styled bio-data before saving or downloading.
7. Export a PDF that faithfully reproduces the selected styling.
8. Enforce per-user data isolation.

---

## 3. Literature / existing-system study

| Existing option | Limitation this system addresses |
|---|---|
| Word / Google Docs templates | Manual formatting, no database, no consistency, no validation |
| Online resume builders (commercial) | Subscription, data stored with a third party, no local control |
| Desktop CV tools | Not accessible from any browser, no central storage |

The proposed system combines the convenience of a template with the control of a
database-backed application running on a local server.

---

## 4. System analysis

### 4.1 Functional requirements
FR1 Register, log in, log out; maintain session.
FR2 Create/edit bio-data: personal details, photograph, education, skills, projects, achievements, hobbies, objective, languages.
FR3 Validate fields on the client and on the server.
FR4 Persist bio-data and preferences; uploads stored in a folder with the path in the database.
FR5 Customise font family, size, text colour, accent colour, background colour, heading treatment, alignment and layout template.
FR6 Preview the styled bio-data at any time, including before saving.
FR7 Generate and download a PDF containing the photograph, information and styling.
FR8 Restrict every operation to the owner of the record.

### 4.2 Non-functional requirements
Security (hashed passwords, prepared statements, CSRF tokens, session hardening),
usability (live preview, inline errors, no data loss on validation failure),
portability (runs on XAMPP with no additional libraries), performance (indexed
foreign keys, single-page renders under 100 ms locally), maintainability
(one renderer shared by preview and PDF).

### 4.3 Software and hardware requirements
| Item | Specification |
|---|---|
| Server stack | XAMPP 8.2 (Apache 2.4, PHP 8.1+, MySQL/MariaDB 10.4+) |
| Extensions | `pdo_mysql`, `gd` (both enabled by default in XAMPP) |
| Client | Any modern browser; no build step, jQuery is bundled locally |
| Hardware | Any PC able to run XAMPP (2 GB RAM, 200 MB disk) |

---

## 5. System design

### 5.1 Architecture
Three-tier: presentation (HTML/CSS/jQuery), application (PHP pages and shared
includes), data (MySQL + the `uploads/photos` folder). Pages are thin controllers:
they validate input, call the data layer, then delegate rendering.

### 5.2 Module description
| Module | File(s) | Responsibility |
|---|---|---|
| Authentication | `register.php`, `login.php`, `logout.php`, `includes/bootstrap.php` | Accounts, sessions, access guard, CSRF |
| Data entry | `biodata.php` | Six-section form, photo upload, repeatable rows, upsert |
| Customisation | `customize.php`, `preview_frame.php` | Style controls and live preview |
| Rendering | `includes/render.php` | `render_biodata()` — the single layout renderer |
| Export | `download.php`, `includes/pdf_document.php`, `lib/VellumPdf.php` | A4 layout engine and PDF writer |
| Management | `dashboard.php`, `account.php` | Record overview, strength meter, password change |

### 5.3 Database design (ER summary)
```
users(1) ──< biodata(1) ──< education(n)
                        ├──< skills(n)
                        └──< projects(n)
users(1) ──< preferences(1)
```
Six tables in third normal form. `biodata.user_id` and `preferences.user_id` are
`UNIQUE` (one-to-one), all child tables use `ON DELETE CASCADE`, and the email
column on `users` is `UNIQUE`. Full DDL: `database.sql`.

### 5.4 Data dictionary (principal tables)
| Table | Column | Type | Notes |
|---|---|---|---|
| users | id | INT UNSIGNED PK | auto increment |
| users | email | VARCHAR(160) UNIQUE | login identity |
| users | password_hash | VARCHAR(255) | bcrypt via `password_hash()` |
| users | last_login | DATETIME | powers the "last entry" display |
| biodata | user_id | INT UNSIGNED UNIQUE FK | one record per user |
| biodata | photo_path | VARCHAR(255) | relative path inside `uploads/photos` |
| education | biodata_id | FK | repeatable qualifications |
| skills | level | TINYINT | 1–5, rendered as pips |
| preferences | template | VARCHAR(20) | classic / modern / compact |
| preferences | font_family, font_size, font_color, accent_color, bg_color | | customisation set |

### 5.5 Interface design
The interface follows a "stationery desk" concept: warm ivory paper, an
ink-blue/terracotta palette, a serif display face, ruled index cards, a wax-seal
mark and a perforated four-step ticket (Details → Style → Preview → Export).
Screens: landing, register, login, dashboard, details form, style studio, preview,
account. Colour tokens and component rules are documented in `docs/DESIGN.md`, and
`docs/screenshots/` holds the captures used in this report.

---

## 6. Implementation

### 6.1 Technologies used and why
| Technology | Role |
|---|---|
| HTML5 | Semantic structure, native form controls (`date`, `email`, `tel`, `file`) |
| CSS3 | Custom design system: variables, grid, flex, `color-mix`, print stylesheet |
| JavaScript / jQuery 3.7 | Validation, repeatable rows, completeness meter, live preview, photo preview |
| PHP 8 | Controllers, session management, server validation, image processing, PDF |
| MySQL | Relational storage of accounts, bio-data, child rows and preferences |
| PDO | Parameterised queries — no string-concatenated SQL anywhere |

### 6.2 Module implementation notes
**Registration and login.** Passwords are hashed with `password_hash()` and checked
with `password_verify()`. A successful login calls `session_regenerate_id(true)`,
records `last_login` and increments `login_count`; five failed attempts trigger a
five-minute lockout. Every protected page begins with `require_login()`.

**Bio-data form.** One form, six sections. Education, skills and projects are
repeatable: jQuery clones `<template>` blocks and re-numbers the array indexes so
PHP always receives a clean `education[0..n]` structure. On save, all writes for a
record (parent row plus the three child tables) run inside one PDO transaction, so
a failure cannot leave a half-saved bio-data. A completeness meter recalculates as
the user types.

**Photograph.** The upload is checked by content with `getimagesize()`, capped at
2 MB, then re-encoded through GD to a maximum width of 520 px and stored as JPEG
with a random name. This strips metadata, blocks disguised files and guarantees
the PDF engine can embed it.

**Customisation and preview.** The style page posts nine preferences; each change
also refreshes a preview *iframe* through `preview_frame.php`, which accepts the
values as query parameters and renders without writing to the database. Nothing is
saved until the user presses Save style.

**Rendering.** `render_biodata()` returns the complete document as a string for the
three templates. The preview, the print view and the PDF all use the same data and
the same styling decisions, which is why the export cannot drift from the preview.

**PDF generation.** `lib/VellumPdf.php` writes PDF 1.4 directly — pages, text with
the core fonts (Times/Helvetica/Courier), filled rectangles, rules, JPEG images and
Flate-compressed content streams. `includes/pdf_document.php` converts the
bio-data into layout blocks (heading, paragraph, education row, skill list, project,
bullet), measures each with real glyph-width tables, balances columns for the
compact template, paginates, and paints a footer on every page. Font family, size,
text colour, accent colour, background colour, heading treatment and template are
all applied, satisfying the requirement that the download reflect the chosen
styling — with no Composer dependency.

**Security.** Prepared statements with emulation disabled; output escaped with
`htmlspecialchars` through a single `e()` helper; CSRF token required on every POST;
`HttpOnly`, `SameSite=Lax` session cookie; four-hour idle timeout; every read,
write and export filtered by `$_SESSION['uid']`; `uploads/photos/.htaccess` blocks
script execution.

### 6.3 Additional features implemented
Last login date/time · total registered users · CGPA/percentage calculator ·
bio-data completeness meter · three layout templates and four style presets ·
dynamic add/remove rows · change password · dashboard · print-friendly view ·
photograph preview before upload · login throttling and CSRF protection.

---

## 7. Testing

### 7.1 Test strategy
Unit-level checks of validation rules and the PDF writer, functional testing of
each page in sequence, negative testing (empty, malformed and over-size input),
security testing with two accounts in parallel browsers, and browser testing in
Chrome, Edge and Firefox on the XAMPP server.

### 7.2 Sample test cases
| # | Test | Input | Expected | Result |
|---|---|---|---|---|
| T1 | Register with duplicate email | existing address | "already registered" message, no new row | Pass |
| T2 | Register with weak password | `abc` | client + server reject, 8-char rule shown | Pass |
| T3 | Login with wrong password ×5 | wrong password | lockout for 5 minutes | Pass |
| T4 | Submit form with empty name | blank | inline errors, no database write | Pass |
| T5 | Upload 4 MB image | large JPEG | rejected with size message | Pass |
| T6 | Upload PDF renamed to `.jpg` | fake image | rejected by `getimagesize()` | Pass |
| T7 | Save, log out, log in | — | all values reload into the form | Pass |
| T8 | Edit a qualification and save | changed text | row updated, no duplicate record | Pass |
| T9 | Change template and font | modern + Helvetica | preview updates, PDF matches | Pass |
| T10 | Download PDF | — | A4 page with photo, colours, typeface | Pass |
| T11 | Long content (>1 page) | 6 projects | paginates, footer on each page | Pass |
| T12 | Open another user's record | direct URL | access denied / own record only | Pass |
| T13 | Submit form without CSRF token | curl POST | HTTP 419 rejected | Pass |
| T14 | Session idle > 4 hours | — | signed out, asked to log in again | Pass |

### 7.3 Evidence
Screenshots in `docs/screenshots/`; sample exports in `docs/samples/`.

---

## 8. Results and discussion

All eight mandatory feature groups and eleven additional features function as
specified. The most significant design decision was to write the PDF engine rather
than use a library: it removed the Composer dependency from the submission, made the
export deterministic, and allowed every customisation option — including heading
treatment and the three layouts — to be reproduced exactly in the download. The
main constraint accepted was limiting the bio-data's typefaces to Times, Helvetica
and Courier, because those are the only families guaranteed inside any PDF reader;
the interface itself is free to use richer web fonts.

---

## 9. Conclusion and future scope

The case study delivers a complete, secure, database-driven application that meets
every requirement of the assignment and runs on a standard XAMPP install with no
extra libraries. Every user's data remains private, every change is validated twice,
and the exported PDF is indistinguishable from the preview.

Future scope: multiple bio-data versions per user, DOCX export, cloud deployment
with HTTPS and e-mail based password reset, an admin dashboard with usage
analytics, additional templates contributed as drop-in files, and print-quality
vector icons for skills.

---

## 10. References

1. PHP Manual — PDO, Sessions, File uploads, `password_hash()`: <https://www.php.net/manual/>
2. MySQL 8.0 Reference Manual — <https://dev.mysql.com/doc/>
3. jQuery API documentation — <https://api.jquery.com/>
4. MDN Web Docs — HTML forms, CSS Grid, Flexbox: <https://developer.mozilla.org/>
5. Adobe Systems, *PDF Reference, version 1.7* — core font metrics and content streams
6. XAMPP documentation — <https://www.apachefriends.org/>

---

## Appendix A — File inventory
See `README.md` §3 for the annotated tree.

## Appendix B — Database script
`database.sql` (creates `vellum_biodata`, six tables, demo account).

## Appendix C — Screenshots
`docs/screenshots/01-home.jpg` … `09-account.jpg`, plus three sample PDFs in
`docs/samples/`.

## Appendix D — Division of work
| Activity | [Member 1] | [Member 2] |
|---|---|---|
| Design system, CSS, templates | | |
| Auth + session + security | | |
| Bio-data form + validation | | |
| Customisation + live preview | | |
| Database schema + queries | | |
| PDF engine + export | | |
| Testing, screenshots, report | | |
| Presentation and demonstration | | |
