# Submission checklist — Online Bio-data System (24CSL54)

Ticked items are inside this folder and verified. Items marked **[you]** can only be
done by the team.

## A. What the department asks for

| # | Requirement (from the assignment PDF) | Status | Where |
|---|---|---|---|
| 1 | GitHub repository URL containing the complete source code | **[you]** — repo created, both members invited | follow §B below |
| 2 | MySQL database structure and SQL file | ✔ done | `database.sql` (creates DB, 6 tables, demo data) |
| 3 | Screenshots of the major application pages | ✔ done | `docs/screenshots/` (9 pages) |
| 4 | Project report explaining design, implementation, functionalities | ◐ draft ready | `docs/REPORT-DRAFT.md` — paste into the department template |
| 5 | Working application for live demonstration on a local server | ✔ done | this folder, runs on XAMPP |
| 6 | Deployed application URL (only if cloud deployment is done) | — optional | not attempted |

## B. GitHub in five commands

```bash
# inside the vellum folder
git init
git add .
git commit -m "Vellum: online bio-data system (24CSL54 case study)"
git branch -M main
git remote add origin https://github.com/<your-username>/vellum-biodata.git
git push -u origin main
```

Then: **GitHub → Settings → Collaborators → add your teammate.**
Copy the repository URL into the report cover page.
`.gitignore` in this folder already excludes uploaded photographs and local SQLite
files, so no private data is published.

## C. Before the demonstration

- [ ] `database.sql` imported on the demo machine (phpMyAdmin → Import)
- [ ] `config/config.php` → `DB_USER` / `DB_PASS` match that machine
- [ ] `config/config.php` → `DEV_MODE` set to `false`
- [ ] `uploads/photos/` is writeable
- [ ] Demo account signs in: `demo@vellum.test` / `demo1234`
- [ ] A second account exists for the privacy demonstration
- [ ] PDF of each template downloaded once, so nothing surprises you live

## D. Viva questions you must be able to answer

1. **Why PDO prepared statements?** They separate SQL from data, so input can never
   change the query — that is what prevents SQL injection.
2. **How is a password stored?** `password_hash()` produces a bcrypt hash including
   a per-password salt; `password_verify()` re-hashes and compares. The plain text is
   never stored or logged.
3. **How does the app stop me opening someone else's bio-data?** Every query carries
   `WHERE user_id = ?` bound to `$_SESSION['uid']`; no page accepts a record id from
   the URL. `preview_frame.php` and `download.php` load by session, not by parameter.
4. **Where is the photograph kept?** On disk in `uploads/photos/` under a random
   name; only the relative path is stored in `biodata.photo_path`.
5. **Why re-encode the uploaded image?** To enforce a size limit, strip metadata and
   guarantee a JPEG the PDF writer can embed directly.
6. **Why write your own PDF class?** To reproduce every customisation option exactly
   and to avoid a Composer install on the exam machine. It writes PDF 1.4 directly:
   pages, text, rectangles, images, compressed streams.
7. **How does the preview stay identical to the PDF?** Both are generated from the
   same data and the same design decisions; the HTML renderer and the PDF layout
   engine mirror each other, and the four heading treatments are implemented in both.
8. **What happens if a save fails halfway?** The parent row and all child rows are
   written inside one transaction; a failure rolls everything back.
9. **What is CSRF and how is it handled?** A per-session token is embedded in every
   form and verified on POST; a request without a matching token gets HTTP 419.
10. **Which rubric feature is customisation?** Nine stored preferences — template,
    font family, size, text colour, accent colour, background colour, heading
    treatment, alignment — applied in both the preview and the PDF.

## E. Rubric self-assessment

| Criterion (marks) | Evidence to show |
|---|---|
| 1 · Registration, login, sessions (2) | Register live, log out, try a protected page → redirected |
| 2 · Form, photo upload, validation (2) | Submit with bad phone + 4 MB image → inline errors |
| 3 · PHP + MySQL insert/retrieve/update (3) | phpMyAdmin showing the row, then an edited row |
| 4 · Customization (2) | Change template, font, colours → visible change |
| 5 · Dynamic generation + preview (2) | Live iframe updating while typing |
| 6 · Save, retrieve, update (2) | Log out and back in → values restored |
| 7 · PDF generation + download (2) | Download and open the PDF beside the preview |
| 8 · Additional features (3) | Point at the 11 extras on the dashboard and account pages |
| 9 · Presentation (2) | Both members explain their own modules; use §D |
