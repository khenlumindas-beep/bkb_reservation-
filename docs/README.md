# Basketball Court Reservation — IT 107 Security Project

Student: Khen Lumindas · Section IT 107 · 1st Semester, A.Y. 2026-2027
System name: **Basketball Court Reservation**

This folder is the documentation package described in section 16.2 of the handout.
No seed table is needed: the security settings are the fixed values given for the
final project.

---

## 1. Security settings

Every value below lives in `includes/app_config.php`. The same constants drive
the server checks, the browser mirror and the pages that print the limits, so the
code and this table cannot drift apart. Accounts choose their own three
recovery questions from the question bank in section 5.

| Parameter | Value |
|---|---|
| Min username length | **6** |
| Max username length | **20** |
| Min password length | **8** |
| Max length of each name field | **50** |
| Failed log-ins before "Forgot Password?" appears | **2** |
| Lockout tier 1 (seconds) | **15** |
| Lockout tier 2 (seconds) | **30** |
| Lockout tier 3 (seconds) | **60** |
| OTP expiry (minutes) | **5** |
| Idle session timeout (minutes) | **15** |
| IP block threshold (failures in 10 min, any account) | **10** |
| Auth questions | the user picks **3 different** questions from the section 5 bank |

Lockout maths: the account is frozen on the 3rd, 6th and 9th consecutive failure.
Failures 1–3 use tier 1 (15 s), 4–6 use tier 2 (30 s), 7 and above use tier 3 (60 s).

---

## 2. What is in this package

| Deliverable | Where |
|---|---|
| Security settings | This page, section 1 |
| System Proposal (Appendix A) | Submitted separately, signed |
| Threat Model (Appendix B) | [threat-model.md](threat-model.md) |
| Design Decisions (every "Your call") | [design-decisions.md](design-decisions.md) |
| Privacy note (RA 10173) | [privacy-note.md](privacy-note.md) |
| Error Message Mapping | [error-message-mapping.md](error-message-mapping.md) |
| Development Journal (Appendix C) | [development-journal.md](development-journal.md) — six template rows per week |
| Test accounts | [test-accounts.md](test-accounts.md) |
| SQL dump | [../database/court_reservation_db.sql](../database/court_reservation_db.sql) — described in [../database/README.md](../database/README.md) |
| Git repository | This folder; 58 commits across four weeks (12 October to 9 November 2026), tags `checkpoint-1` … `checkpoint-4` |

---

## 3. How to run the system

1. Start **Apache** and **MySQL** from the XAMPP control panel.
2. Put the real configuration **outside the web root**:
   copy `config.sample.php` to `C:/xampp/bkb_config/config.php` and fill in the
   SMTP app password and the AES key. The web copy only ever holds placeholders.
3. Import the dump (PowerShell has no `<`, so pipe it):
   `Get-Content -Raw database/court_reservation_db.sql | C:\xampp\mysql\bin\mysql.exe -u root`.
4. Open <http://localhost/bkb_reservation/>.
5. Log in with the standing admin account — `khen.lumindas` / `Khen@Bkb2026` —
   or with a demo account from [test-accounts.md](test-accounts.md) once the dump
   is imported. To add another admin, register normally and run
   `UPDATE users SET role = 'admin' WHERE username = '...'`.
6. Run the monitoring script from a terminal:
   `C:\xampp\php\php.exe scripts\monitor.php`.

Secrets used by the app (database password, SMTP app password, AES-256 key,
CAPTCHA storage) live only in `C:/xampp/bkb_config/config.php`, which is outside
`htdocs` and listed in `.gitignore`. `config.sample.php` is committed and holds
placeholders only, so the repository history contains no working secret.

---

## 4. Repository layout

```
bkb_reservation/
├── index.php                    landing page
├── privacy.php                  privacy notice (RA 10173)
├── config.sample.php            placeholders only — safe to commit
├── auth/                        register (and the username check), log-in, forgot
│                                password (all four steps, the new password too),
│                                log out, CAPTCHA image
├── user/                        my account (owner-only, decrypts the Government ID)
├── admin/                       reservations (list, edit, delete), monitoring dashboard
├── booking/                     court booking form
├── includes/                    database, security, validation, mailer, header/footer
├── assets/                      style.css, security.js, main.js, the court photo
├── scripts/                     monitor.php (CLI only)
├── logs/                        mail log + deny-all .htaccess
├── database/                    the SQL dump and its README
├── docs/                        this documentation package
└── vendor/                      PHPMailer 6.12 (vendored, no Composer needed)
```

---

## 5. Pages that carry the section 3.1 chrome

Every page includes `includes/header.php`. The bar is the same pure black
(`#05070a`) everywhere: the crest carries the approved system name as its artwork
and as its `alt` text, the account controls sit on the right, and the copyright
line prints in the footer:

> © 2026 Khen Lumindas. All rights reserved.

On the log-in, register and forgot-password pages the header keeps only the
account controls and the crest moves inside the card, so the full-bleed photo
stays unbroken. On the home page the bar is a black scrim over the hero. The
controls always include a **Home** pill, and a page never links to itself: the
log-in page shows Home and Register, the register page shows Home and Log in.

On the signed-in pages the bar is followed by a left rail pinned under it. The
rail holds the feature links, does not scroll with the page, and is separated
from the content by a single 1px rule rather than a gap. **Home** ends both
lists - admin and player - so the public landing page stays one click away
from inside the system.
