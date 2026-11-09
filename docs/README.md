# Basketball Court Reservation — IT 107 Security Project

Student: Khen Lumindas · Section IT 107 · 1st Semester, A.Y. 2026-2027
System name: **Basketball Court Reservation**

This folder is the documentation package described in section 16.2 of the handout.
The first page holds the seed table (section 2.2) as required.

---

## 1. Seed table (section 2.2, first page)

Student number ends in **06**, so **D1 = 0** (second-to-last digit) and **D2 = 6** (last digit).
Every value below is produced by the formulas at runtime in
`includes/app_config.php`, so the code and this table can never drift apart.
The config records the number itself (`'student_number' => '2023-0206'`) and the
two digits are read from it when the page is built, so there is no separate D1
or D2 to mistype. Nothing in the database stores them: with every table emptied
the same numbers still come out, because they are computed from the number
rather than looked up from a record. A visitor's own ID Number is an account key
and never changes these values.

| Parameter | Formula | Example (D1=4, D2=7) | Mine |
|---|---|---|---|
| Min username length | `6 + (D1 mod 3)` | 7 | **6** |
| Max username length | `16 + (D2 mod 5)` | 18 | **17** |
| Min password length | `8 + (D2 mod 4)` | 11 | **10** |
| Max length of each name field | `20 + D2` | 27 | **26** |
| Failed log-ins before "Forgot Password?" appears | `2 + (D1 mod 2)` | 2 | **2** |
| Lockout tier 1 (seconds) | `15 + D1` | 19 | **15** |
| Lockout tier 2 (seconds) | `30 + (2 × D1)` | 38 | **30** |
| Lockout tier 3 (seconds) | `60 + (4 × D1)` | 76 | **60** |
| OTP expiry (minutes) | `3 + (D2 mod 3)` | 4 | **3** |
| Idle session timeout (minutes) | `5 + (D1 mod 5)` | 9 | **5** |
| IP block threshold (failures in 10 min, any account) | `8 + D2` | 15 | **14** |
| Auth question A | `Q[(D2 mod 8) + 1]` | Q8 | **Q7 — "What was the name of your elementary school?"** |
| Auth question B | `Q[((D2 + 3) mod 8) + 1]` | Q3 | **Q2 — "Who was your best friend in elementary school?"** |
| Auth question C | `Q[((D2 + 5) mod 8) + 1]` | Q5 | **Q4 — "What is your mother's maiden first name?"** |

Lockout maths: the account is frozen on the 3rd, 6th and 9th consecutive failure.
Failures 1–3 use tier 1 (15 s), 4–6 use tier 2 (30 s), 7 and above use tier 3 (60 s).

---

## 2. What is in this package

| Deliverable | Where |
|---|---|
| Seed table (first page) | This page, section 1 |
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
5. Log in with the standing admin account — `khen.lumindasa` / `Khen@Bkb2026` —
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

Every page includes `includes/header.php`, which prints the approved system name
in a strip **above** the header, the header links in the upper-right, and the
copyright line in the footer:

> © 2026 Khen Lumindas. All rights reserved.
