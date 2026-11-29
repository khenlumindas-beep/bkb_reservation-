# Database

`court_reservation_db.sql` is the one file needed to rebuild the project. It was
dumped from the live database after the last code change, so the schema it
creates is exactly the schema the application runs against — there is no
hand-written SQL that can drift from the code.

The live database was cleared on 9 November 2026; it now holds the eight tables,
one admin account (`khen.lumindas`, ID `2023-0206`) and nothing else, so the first
account registered on demo day carries a real student number. This file still
carries the test records the handout asks for, and importing it restores them.

## How it was produced

```
mysqldump -u root --single-transaction --skip-lock-tables \
  --default-character-set=utf8mb4 --routines --triggers \
  --databases court_reservation_db \
  --result-file=database/court_reservation_db.sql
```

`--single-transaction` takes a consistent snapshot without locking the tables,
and `--databases` writes the `CREATE DATABASE` line, so the dump can be imported
on a machine where the database does not exist yet. The file is 32,787 bytes.

## How to import

phpMyAdmin: **Import** → choose the file → **Go**.

Command line, from the project folder (PowerShell does not support `<`, so pipe
the file instead):

```
Get-Content -Raw database/court_reservation_db.sql | C:\xampp\mysql\bin\mysql.exe -u root
```

Then open `includes/app_config.php` and check that `DB_NAME` is
`court_reservation_db`. The application creates its own tables on first request
too (that is how a fresh install works), but the dump is what supplies the test
records the handout asks for.

## What is inside

Eight tables — every one of them is used by the application. The count column is
the number of rows in this dump, which is also what I measured after importing it
into a scratch database and comparing table by table.

| Table | Rows | What it holds |
|---|---|---|
| `users` | 6 | Accounts: registration ID (`xxxx-xxxx`), username, bcrypt password hash, full name, birthdate, address, jersey number, skill level, emergency contact, encrypted Government ID, consent timestamp |
| `security_questions` | 6 | The three questions chosen for each account (demo rows keep Q7, Q2, Q4), with the answer stored as a bcrypt hash of the lowercased text |
| `reservations` | 5 | Court bookings — owner account (`user_id`), date, start and end time, full or half court, team name, status |
| `otp_codes` | 12 | Issued codes: registration, log-in and reset, with expiry, used flag and attempt counter |
| `activity_log` | 103 | The audit trail from section 13.4 — event type, username, IP, browser, detail, timestamp |
| `security_flags` | 5 | Rows written by `scripts/monitor.php` and by the lockout logic, one per day per condition |
| `password_history` | 9 | The last three password hashes per account, which is what refuses reuse |
| `ip_blocks` | 5 | Addresses blocked after 10 failed log-ins in 10 minutes, with the expiry of the block |

The demo accounts (`admindemo`, `playerdemo1`, `playerdemo2`) and their passwords
are in `docs/test-accounts.md`. The older rows (`admin`, `player01`, `juantest`)
are there to satisfy the "at least 5 test records per table" requirement; their
`example.com` addresses cannot receive an OTP.

## What is deliberately not in it

- **No SMTP credentials.** The Gmail app password is in
  `C:/xampp/bkb_config/config.php`, outside the web root and outside this
  repository. `config.sample.php` shows the shape with placeholders only.
- **No AES key.** `ENCRYPTION_KEY` lives in the same file. The Government ID is
  stored as ciphertext (`gov_id_enc`), so after restoring this dump the ID is
  still unreadable until the matching key is in place — that is the point of
  encryption at rest.
- **No plain-text passwords.** Every password and every security answer in the
  dump is a `$2y$10$` bcrypt hash.

## Old schemas

Three earlier `.sql` files sat beside this one and disagreed with each other
(different column sets for `users`, two tables the code never queries). They were
moved to `database/legacy/` and then deleted from the working copy, because a
file nobody imports is only a way to import the wrong thing. They are still
reachable in the Git history if the old shape is ever needed.

## Verified

The dump was imported into a scratch database `bkb_reload_check` and the eight
tables matched the source exactly:

```
users 6 · security_questions 6 · otp_codes 12 · activity_log 103
security_flags 5 · ip_blocks 5 · password_history 9 · reservations 5
```

The scratch database was dropped afterwards.
