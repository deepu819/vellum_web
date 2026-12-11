# vellum_web
web development lab project 


# VELLUM — Online Bio-data Creation, Customization & Management System

**Web Development Laboratory case study · Subject code 24CSL54 · 20 marks**
Stack: HTML · CSS · JavaScript · **jQuery** · PHP 8 · MySQL · XAMPP

Vellum is a multi-user web application that lets a person build a professional
bio-data (CV) in the browser, style it, preview it live, save it, and download it
as a styled **PDF** — with every record private to its owner.

---

## 1. Quick start on XAMPP (5 minutes)

1. **Install XAMPP** (PHP 8.1 or newer) and start **Apache** and **MySQL** from the
   XAMPP Control Panel.
2. **Import the database**
   - Open <http://localhost/phpmyadmin> → **Import** → choose `database.sql` → **Go**.
   - The file creates the `vellum_biodata` database, all six tables, and a demo
     account with a fully filled bio-data.
3. **Copy the project** so the folder sits at
   `C:\xampp\htdocs\vellum` (the folder that contains `index.php`).
4. **Open** <http://localhost/vellum/>
5. **Sign in** with the demo account:

   | Email | Password |
   |---|---|
   | `demo@vellum.test` | `demo1234` |

   Or create your own account from *Create account*.

### If something does not load

| Symptom | Fix |
|---|---|
| “Cannot reach the database” | MySQL is not running, or `database.sql` was not imported |
| Blank page | Set `DEV_MODE` to `true` in `config/config.php` to see the error |
| Photo upload fails | `upload_max_filesize` in `php.ini` — raise it to `5M`, restart Apache |
| Wrong DB password | Edit `config/config.php` (XAMPP default user is `root` with no password) |
| Fonts look plain | Google Fonts needs internet; the app falls back to Georgia/Arial automatically |

No Composer, no `npm`, no extra PHP extensions. Only `pdo_mysql` and `gd`
(both enabled in a default XAMPP install).

---

## 2. Feature map — where each requirement lives

| Requirement (from the assignment) | Implementation |
|---|---|
| a) Registration, login, logout, sessions | `register.php`, `login.php`, `logout.php`, `includes/bootstrap.php` (`auth_user()`, `require_login()`, session hardening, idle timeout) |
| b) Bio-data creation (personal, education, skills, projects, achievements, hobbies, objective, photo) | `biodata.php` — one form, six sections, repeatable rows |
| c) Client-side validation | `assets/js/vellum.js` — jQuery blur/submit validation, per-field messages, photo size/type guard |
| c) Server-side validation | `biodata.php`, `register.php`, `account.php` — PHP re-validates every field; uploads checked with `getimagesize()` |
| d) Database (insert / retrieve / update) | PDO prepared statements throughout, wrapped in a transaction for the repeatable tables |
| d) Photograph stored on server, path in DB | `uploads/photos/` + `biodata.photo_path`; image is re-encoded to ≤520 px JPEG with GD |
| e) Customization (font, size, colour, background, headings, alignment, templates) | `customize.php` + `preferences` table |
| f) Preview with the chosen style, before saving/downloading | `customize.php` live iframe → `preview_frame.php`; full page in `preview.php` |
| g) Save / retrieve / update | `biodata.php` (upsert), `dashboard.php` (retrieve), form pre-filled on every visit |
| h) PDF generation + download, reflecting the styling | `download.php` → `includes/pdf_document.php` → `lib/VellumPdf.php` |
| i) Per-user data isolation | Every query filters on `$_SESSION['uid']`; no record id is ever accepted from the URL |

### Additional (bonus) features implemented

1. Last login date & time (masthead, dashboard, account)
2. Total number of registered users (masthead, landing page)
3. Bio-data completeness / strength meter with a 10-tick scale
4. Four style presets + three layout templates
5. Dynamic add/remove rows for education, skills and projects
6. Change-password facility (verifies the current password)
7. Dashboard to manage the saved bio-data
8. Print-friendly view (`preview.php?print=1` → A4 print stylesheet)
9. Photograph preview before upload (FileReader)
10. CGPA / percentage calculator (×9.5 conversion)
11. CSRF tokens on every form, login attempt throttling, session regeneration on login

---

## 3. Project structure

```
vellum/
├── index.php              landing page (renders a live specimen bio-data)
├── register.php           account creation
├── login.php              sign in (+ throttle, session regenerate)
├── logout.php             destroys session + cookie
├── dashboard.php          the user's record, strength meter, quick actions
├── biodata.php            STEP 1 — details form (6 sections, photo, validation)
├── customize.php          STEP 2 — typography / colour / template + live preview
├── preview_frame.php      iframe fragment used by the live preview
├── preview.php            STEP 3 — full sheet, print view
├── download.php           STEP 4 — stream the PDF
├── account.php            change password, account facts
│
├── config/
│   ├── config.php         database + app constants  ← edit DB settings here
│   └── db.php             PDO connection (prepared statements only)
├── includes/
│   ├── bootstrap.php      session, CSRF, auth, preferences, completeness
│   ├── header.php         masthead, navigation, step tracker, flash messages
│   ├── footer.php         colophon + script tags
│   ├── render.php         render_biodata() — the ONE layout renderer
│   └── pdf_document.php   page/blocks → PDF layout engine
├── lib/
│   ├── VellumPdf.php      dependency-free PDF writer (text, colour, images)
│   └── pdf_widths.php     generated glyph metrics for the PDF core fonts
├── assets/
│   ├── css/vellum.css     the design system
│   └── js/vellum.js       jQuery behaviour (validation, rows, meter, preview)
│       └── vendor/jquery-3.7.1.min.js   bundled, works offline
├── uploads/photos/        stored photographs (writeable)
├── database.sql           schema + demo data
└── docs/                  design notes, screenshots, sample PDFs
```

---

## 4. How the PDF works (no Composer, no extension)

`lib/VellumPdf.php` writes PDF 1.4 directly: pages, text with the core fonts
(Times / Helvetica / Courier), filled rectangles, rules, JPEG images and
compressed content streams. `includes/pdf_document.php` lays the same bio-data
blocks out on an A4 canvas with the user's chosen font family, size, text colour,
accent colour, paper colour and template, and paginates them.

Because the browser preview and the PDF are produced from the *same* data and the
*same* design decisions, the download cannot drift from what the student previewed.
Sample exports are in `docs/samples/`.

> Talking point for the viva: the 9 glyph-width tables in `lib/pdf_widths.php`
> are what allow text wrapping, right-aligned scores and centred headings inside
> the PDF, since the format has no layout engine of its own.

---

## 5. Security notes

* Passwords: `password_hash()` / `password_verify()` (bcrypt) — never plain text.
* SQL: PDO prepared statements everywhere; `ATTR_EMULATE_PREPARES = false`.
* Sessions: custom name, `HttpOnly`, `SameSite=Lax`, `session_regenerate_id()` on
  login and logout, 4-hour idle timeout.
* CSRF: a per-session token is required by every POST (`csrf_verify()`).
* Access control: `require_login()` on every protected page; all reads and writes
  are scoped by `user_id`.
* Uploads: type checked by content (`getimagesize`), size capped at 2 MB,
  re-encoded through GD (strips embedded scripts/metadata), stored with a random
  name, and `uploads/photos/.htaccess` blocks script execution.
* Output: every echoed value passes through `e()` (`htmlspecialchars`).

---

## 6. Demo script for the presentation (3 minutes)

1. **Landing page** — point out the specimen bio-data and the three templates.
2. **Register** a fresh account, then submit the details form *with an empty
   required field* to show client-side validation, then with bad data to show the
   server-side messages.
3. **Upload a photo** — show the instant preview.
4. **Style page** — change template, font family, accent colour: the preview on
   the right updates while you type.
5. **Preview page** — download the PDF; open it and show the photo, colours and
   typography are identical.
6. **Account** — change the password.
7. **Privacy proof** — log in as the demo user in a second browser, then paste the
   first user's `preview.php` URL — it shows only the signed-in user's record.
8. **phpMyAdmin** — show the rows: `users`, `biodata`, `education`, `skills`,
   `projects`, `preferences`.

---

## 7. Verified against a real MySQL server

The project was tested end to end on MariaDB 10.11 (the same engine XAMPP ships):
`database.sql` imported cleanly, a new account registered, a full bio-data saved
with its photograph and child rows, the record updated (one row updated, child rows
replaced — no duplicates), and a PDF exported with every heading treatment and all
three templates. A long record was also exported to confirm multi-page pagination
with footers. Details in `docs/SUBMISSION-CHECKLIST.md`.

## 8. Team submission checklist

- [ ] `database.sql` imported successfully on a clean machine
- [ ] GitHub repository created (both members as collaborators) with this README
- [ ] Screenshots in `docs/screenshots/` pasted into the report
- [ ] Report filled in using the department template
- [ ] Both members rehearse the demo individually
- [ ] `DEV_MODE` set to `false` in `config/config.php` before the demonstration (optional)
