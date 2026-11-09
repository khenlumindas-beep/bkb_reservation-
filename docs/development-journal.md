# Development Journal (Appendix C)

One entry per week. Dates match the commit history in this repository and the
four checkpoints in section 16.1. Each entry answers the six rows of the
Appendix C template in order: the week and its dates, what I built, where I got
stuck, how I solved it, what I learned about security, and the commit count.

---

## Week 1 — 12 to 18 October 2026 · Checkpoint 1

**Focus:** proposal, seed, project skeleton, first email.

**What I built this week.** I settled the system name — *Basketball Court Reservation* — and
the story behind it: residents register once, verify their email, and then book
a full or half court without two teams landing on the same floor. The last two
digits of my student number give **D1 = 5, D2 = 5**, so I wrote the seed table
that now sits on the first page of `docs/README.md` and turned every formula into
a constant in `includes/app_config.php` (`MIN_USERNAME_LENGTH = 6 + (D1 % 3)`,
`IP_BLOCK_THRESHOLD = 8 + D2`, and so on) so no page can hard-code a different
number. I created the folder split I would keep for the rest of the project —
`auth/`, `admin/`, `booking/`, `includes/`, `scripts/`, `assets/`, `database/`,
`docs/` — and put the three questions from the seed (Q6, Q1, Q3) into the
`SEED_QUESTIONS` list in `includes/app_config.php`.

**Where I got stuck, and how I solved it.** Two things cost most of the week. First,
secrets: my first draft had the SMTP details inside `includes/database.php`,
which lives under `htdocs` and would have entered Git. I moved the real values to
`C:/xampp/bkb_config/config.php`, outside the web root, wrote
`config.sample.php` with placeholders only, and set `.gitignore` on day one —
before the first commit, because a secret deleted later still lives in the
history. Second, mail: csucc.edu.ph runs on Google Workspace, so the mailbox
needed 2-Step Verification and a 16-character app password before PHPMailer
would authenticate on port 587. I vendored PHPMailer 6.12 into `vendor/` so the
marker does not need Composer, and sent a test message that arrived at my inbox.

**What I learned about security.** A secret that enters a commit never really
leaves: `.gitignore` has to exist before the first commit, because deleting the
file afterwards only hides it from the working tree while the history keeps it.
The other lesson was about identity: an app password is not the mailbox password,
and Google accepts only the 16-character one once 2-Step Verification is on — the
account's own password is never sent by the program at all.

**Commits this week:** 8 — skeleton, config, `.gitignore`, stylesheet tokens,
header/footer with the system-name strip and the copyright line, PHPMailer,
first test email, seed constants.

**Next:** the registration form, its validation and the OTP.

---

## Week 2 — 19 to 25 October 2026 · Checkpoint 2

**Focus:** registration, validation, consent, CAPTCHA, registration OTP.

**What I built this week.** Built the three-tab registration form (Personal Details,
Address & Contact, Account) so the seeded limits of 25 characters per name field
and 8–16 for the username stay readable. Every rule from sections 04 and 05 went
into `includes/validation.php` as a function that returns the message or `null`,
and `auth/register.php` calls them and prints each message under its own field.
The same rules were mirrored in `assets/security.js` so the player sees a problem
before submitting, with a comment saying the server is the authority. Added the
privacy consent checkbox with `consent_at`, the honeypot field `website`, the
CAPTCHA drawn by `auth/captcha_image.php` and verified on the server, and the 6-digit
registration OTP with a 5-minute expiry, a resend cooldown and an attempt limit.
Answers are hashed after lowercasing.

**Where I got stuck, and how I solved it.** The name rule was the difficult one: "First
letter of your name must be capital" is not the same as "Title Case", and my
first regex accepted `Dela Cruz` but also accepted `DELA CRUZ`. I ended up with
explicit checks in a fixed order — digits, special characters, double space, all
caps, three identical letters, then Title Case — because the order decides which
message the player sees, and the handout wants the *actual* mistake named. I also
had to allow a blank Middle Name while still applying every rule when it is
filled, which is why `validate_name()` takes a `$required` flag. The honeypot
needed a decision: showing an error would teach a bot which field to leave alone,
so a filled honeypot now shows the ordinary success page and saves nothing.

**What I learned about security.** The order of the checks is itself a security
decision. One regex cannot tell a digit from a capital letter, so the message
that names the actual mistake only appears if the tests run in a fixed order —
and the order also decides that `JUAN` is told to stop shouting before it is told
anything else. I also learned why a honeypot has to fail silently: an error
message would teach the bot which field to leave empty next time. And the
browser copy of the rules is a convenience, not a defence — with JavaScript off
the same bad input still has to be refused by the server.

**Commits this week:** 8 — session and CSRF helpers, validation library, form
layout and tabs, browser mirror, consent + privacy page, CAPTCHA endpoint,
username availability check, and the root `.htaccess` that refuses direct
requests for the config and SQL files.

**Next:** the two-step log-in, lockout tiers and the reset flows.

---

## Week 3 — 26 October to 1 November 2026 · Checkpoint 3

**Focus:** log-in with OTP, seeded lockout, alert emails, Forgot/Change Password,
activity log.

**What I built this week.** Log-in now takes username, password and CAPTCHA, then sends a
5-minute OTP to the account's email and only then creates the session — with
`session_regenerate_id(true)` so a fixated ID is useless. `apply_lockout()` freezes
the account on the 3rd, 6th and 9th failure for 20, 40 and 80 seconds, and
`ip_record_failure()` blocks an address for 10 minutes after 13 failures across
any account. `send_alert_email()` warns the owner about failed log-ins and about
password changes. The Forgot Password flow walks username → one of the stored
questions → OTP and only then sets the `reset_verified` session flag that
the change-password step demands; without it that step is not reachable at all.
Every event in section 13.4 goes through `log_event()` with time, IP and browser.

**Where I got stuck, and how I solved it.** Testing lockouts by hand is slow, so I wrote
a small harness that posts 14 wrong passwords from one address and printed the
messages: attempts 12 and 13 still said *"Invalid username or password."* and
attempt 14 said *"Too many failed attempts from your network…"*, with an
`ip_blocks` row for ten minutes. That test made me realise the per-account
lockout was counting the CAPTCHA as a guess, which would let an attacker freeze
an account they cannot log into; I changed it so only a wrong password counts.
The second problem was the reset gate: my first version set `reset_verified` as
soon as the username was typed, so typing the URL opened Change Password. Moving
the flag to the end of the OTP step, adding a 600-second window and clearing it
after the save fixed it, and direct access now bounces back to the start of the
flow (it showed 403 until the browser walkthrough in week 4 made me re-read the
figure) — which is exactly what the instructor will try.

**What I learned about security.** A lockout can become the attack. Counting the
CAPTCHA as a failed guess let anyone freeze an account they could not log into,
which is a denial of service aimed at the real owner; only a wrong password
belongs in that counter. The second lesson: a "verified" flag is worth nothing
where it is set, only where it is checked — putting `reset_verified` at the start
of the flow opened Change Password to anyone who typed a username, so it now
lives at the end and is cleared after use. And a generic error can be deliberate:
the same sentence for a wrong username and a wrong password is what keeps the
page from telling an attacker which half they guessed right.

**Commits this week:** 11 — log-in step 1, the OTP step, forgot-password steps,
change-password gate with password history, log-out, the booking form, the
reservation list, the monitoring dashboard and its data endpoint, reservation
update, reservation delete, and the monitoring script.

**Next:** the remaining protections, the dashboard and the monitoring script.

---

## Week 4 — 2 to 9 November 2026 · Checkpoint 4

**Focus:** the last protections, the account page, documentation, submission.

**What I built this week.** Closed the last gaps: security headers on every response,
`Cache-Control: no-store` for signed-in pages, direct-access rules in
`.htaccess`, `display_errors` off with PHP writing to a log outside `htdocs`,
AES-256-CBC for the Government ID, and a new owner-only `user/account.php` that
decrypts the ID for the person signed in — nothing displayed it before, so
"decrypt only to show it to its owner" was not actually demonstrable. Built the
read-only admin dashboard (counts, top failed usernames, flags, a filterable log
tail that escapes every value) and `scripts/monitor.php`, which refuses to run
outside the CLI, uses prepared statements, and upserts one flag per day so a
15-minute schedule cannot flood the table. Wrote the whole `docs/` package and
regenerated `database/court_reservation_db.sql` from the live database with all
eight tables and the demo records, then imported it into a scratch database to
compare the counts table by table.

The last job was shrinking the file list. `auth/check_username.php`,
`admin/dashboard_data.php`, `admin/update.php` and `admin/delete.php` each
existed to answer a single page, so that logic now sits in `register.php`,
`dashboard.php` and `admin.php` behind one small branch at the top of the file.
While doing it I found that the edit page printed three lines of PHP source at
the top of the browser — a stray `?>` — which the rewrite removed. Two unused
court photos (1.9 MB) and the three old `.sql` files went with it. Nothing that
was still included or linked was deleted; I grepped every reference first.

The next pass was the folder layout itself. The root had grown to hold pages for
three different areas, so `logout.php`, `captcha_image.php` and `account.php`
moved to the folders they belong to — `auth/` and a new `user/` — and the court
photo moved next to the stylesheet that uses it, so `assets/` is the only place
to look for a static file. The root now holds `index.php`, `privacy.php` and the
configuration sample and nothing else: if a file is not one of those three, its
folder says what it is for. Every reference was repointed, and I proved it by
fetching each page over HTTP — the CAPTCHA image, the log-out redirect and the
signed-in account page that decrypts the Government ID all still answer.

The audit before submission found one thing missing rather than broken: section
2.1 asks for at least four system fields of three different kinds, and my
registration only collected three. The `users` table still had an unused
`skill_level` column, and the older seed rows carried Beginner / Intermediate /
Advanced, so the dropdown had been designed and later lost. I put it back, made
the server check the posted value against the three allowed values (a dropdown
can be faked with the browser tools, so the list cannot live only in HTML),
mirrored the rule in `security.js`, added both messages to the mapping and
justified the field in the Privacy note. Four fields, three kinds.

Checking the seed table against my own student number found the last mistake. The
configuration still carried the worked example printed in the handout — D1 = 4,
D2 = 7 — instead of my digits, D1 = 5 and D2 = 5. Because every limit is computed
from those two numbers, the form was enforcing someone else's project: an
11-character password, a 7–18 username, 19/38/76-second lockouts, a 4-minute code,
a 9-minute idle timer, a 15-failure block and the questions Q8, Q3, Q5. Replacing
the two digits re-derived all of it at once — 9, 8–16, 25, 20/40/80, 5 minutes,
5 minutes, 13 — so I re-seeded the demo accounts' questions to Q6, Q1 and Q3 and
brought the seed table, threat model, mapping, design decisions and this journal
into line. The config now holds the number itself (`'student_number' => '2025-0055'`)
and `app_config.php` reads its last two digits, so the example cannot be typed back
in; the registration form also tells the visitor to use their student number for
the ID Number field, which is where the number appears in the running system.

Before the final run I cleared the database. The six rows in `users` were records
made while building the project, and the question kept coming back whether those
rows were what gave D1 and D2 their values — so every table was truncated and the
empty database was measured: `users` at zero rows still prints D1 = 5, D2 = 5 and
the ten derived limits, because the digits are computed from the student number
in the config and never read from a saved record. Clearing it also means the first
ID Number typed on demo day is a genuine student number. The dump keeps the old
rows, so the handout's "at least 5 test records per table" is still met by the
deliverable, and `docs/test-accounts.md` now says which side each account lives on.
Once that measurement was written down I created the one account the demo needs —
role `admin`, the seed's three questions and a password history row — so the
dashboard can be opened without registering first. It was first written as
`khen.lumindas` / ID `2025-0055`; when the ID Number was finalised it became
`khen.lumindasa` / ID `2023-0206`, and the questions, history and log rows that
hang off it were carried across in the same statement.

**Where I got stuck, and how I solved it.** The layout has to fit 1280×720 and 1920×916
without a scrollbar, and measuring that headlessly was awkward: Chrome's
`--window-size` includes 152 px of window chrome, so my first screenshots were
testing a viewport I did not intend. I measured `innerHeight` against
`scrollHeight` with a temporary ruler script instead, fixed the tier that broke,
and deleted the ruler afterwards. The dump was the other trap — the three old
`.sql` files disagreed with each other, so I moved them to `database/legacy/`,
dumped the live schema once, and re-imported it into a scratch database to prove
the counts matched before deleting the scratch. Finally I walked the whole Git
history for the SMTP app password and the AES key to be sure nothing leaked.
That walk is what found the worse problem: the loader merges `config.sample.php`
with the real file, and the real file had no `encryption_key`, so every
Government ID had been encrypted with the placeholder that is printed in the
repository. I generated 32 random bytes into `C:/xampp/bkb_config/config.php`,
re-encrypted the six rows with a one-shot script so nobody had to register
again, made `app_config.php` write a warning to the log for as long as the
placeholder is still the key, and regenerated the dump afterwards. Rehearsing
registration end to end then caught a rule that was too strict: every address
field demanded Title Case word by word, so a real province — `Agusan del Norte` —
was refused. The rule now lets `del`, `de`, `la` and `ng` stay small after the
first word, in PHP and in `security.js` alike.

Walking Figure 1 – the log-in and Forgot Password flows – in a real browser instead
of only reading the code turned up three loose ends. Logging in as an admin
dropped me on the public landing page, but the figure ends at the dashboard, so
`auth/login.php` now sends an admin straight to `admin/dashboard.php` while a
player still lands on the landing page. Opening the change-password step
without finishing the reset steps showed a 403 page; the figure says a later
page's URL sends you back to the start, so it now flashes its message and
redirects to `auth/forgot_password.php`, keeping the `RESET_REQUESTED` log line.
(That step later moved inside `forgot_password.php` and logs a forged jump ahead
as `RESET_REFUSED`, as the end of this entry records.)
And the meter's `password_strength()` was never called by the server – "Weak
cannot be submitted" only held because the length rule happened to imply it – so
`validate_password()` now asks the meter itself, which is the same rule the
browser shows. The browser run confirmed the rest: the generic "Invalid username
or password.", the tier-1 countdown at 20 seconds, a code going out through Gmail
SMTP (the first lapsed past its five minutes, the second was accepted), the
redirect to the security dashboard with all seven tiles, the activity log filling
with `OTP_SENT` and `LOGIN_SUCCESS`, and log-out clearing the session. The demo
accounts' inbox moved to `eunice.lorenzo@csucc.edu.ph`, the mailbox we will keep
open on demo day.

**What I learned about security.** Hashing and encryption answer different
questions. A hash is compared and never shown, which is right for passwords,
answers and OTPs; encryption is reversed, but only for the owner, which is right
for the Government ID. Above all I learned that a fallback can quietly undo a
protection: because the loader merges `config.sample.php` with the real file, a
missing `encryption_key` meant every ID had been encrypted with a placeholder
printed in the repository — the feature worked while protecting nothing. That is
why `app_config.php` now writes a warning for as long as the placeholder is the
key, and why I re-encrypted the rows instead of leaving them.

**The last correction: the seed digits.** The ID Number the project belongs to was
finalised as `2023-0206`, so the two digits behind every limit are `0` and `6`,
not the `5` and `5` the paragraphs above describe. That moved the password rule to
at least 10 characters, the username to 6–17, the name fields to 26, the Forgot
Password link to the second failure, the lockouts to 15/30/60 seconds, the code to
3 minutes, the IP block to the fourteenth failure, and the questions to Q7, Q2 and
Q4. The earlier entries keep their numbers because that is what the code did at
the time; this paragraph is the final state. The switch itself was one value in
`config.sample.php` — `app_config.php` reads the last two digits from it — but the
seed table, the mapping, the threat model, the decisions, the test-account sheet
and the database README all quote numbers, so each was re-derived from the
formulas rather than edited by hand. The demo accounts' three questions were
re-seeded to the new set with the answers `san jose elementary`, `mark` and
`cruz`, and the new hashes went into the dump after importing it into a scratch
database to prove it still loads. It was then measured on the running system: the
Forgot Password link appeared after the second wrong password, the fourteenth
wrong password wrote the `ip_blocks` row and the fifteenth said "Too many failed
attempts from your network", and all three answers verify under the new questions.

**Commits this week:** 31 — the account page that decrypts the ID, the legacy
schemas moved into `database/legacy/`, the final dump, the database README,
the seven documentation files, the fix that moved the AES key out of the
sample file and re-encrypted the stored IDs, the cleanup that folded four
helper endpoints into the pages they serve and deleted what nothing used,
the folder tidy that moved log-out, the CAPTCHA and the account page into
`auth/` and `user/`, the audit that restored the missing fourth system
field, the end-to-end registration test that relaxed the Title Case rule
for place-name connectors, the three Figure 1 fixes the browser walkthrough
found together with the re-dump that carries the new demo inbox, the journal
rewritten to the six fields of the Appendix C template, and the tidy that
deleted a rehearsal sheet no deliverable asked for, so `docs/` now holds exactly
the section 16.2 package and nothing else, and the seed correction that replaced
the handout's example digits with my own and re-seeded the demo questions,
the change that keeps the student number in the config and reads D1 and D2
from it, and the label that points the ID Number field at the student number
with a blue asterisk and an italic note instead of a hint line under the box,
the removal of the encryption note under the Government ID field, and the reset
that emptied every table so the final run starts with a real student number, and
the admin account created afterwards, the rename of that account to
`khen.lumindasa` with ID `2023-0206`, which carried its questions, password history
and log rows across with it, the popup that tells the visitor to
finish the form when Register is pressed early, the measured layout change
that centres that popup over a dimmed page and keeps the register card one
height whether the fields are clean or full of errors, so pressing Register or
switching tabs no longer makes a scrollbar appear or the page jump, and the
short-screen tier that drops the system strip and the footer from the register
page so the whole card fits a 1280x720 or 1366x768 window without scrolling,
and the consolidation that folded the change-password step into
`auth/forgot_password.php` as its fourth stage, so the whole reset reads as one
file and a forged jump ahead is logged as `RESET_REFUSED`, the verification of
which re-ran the four outcomes the old page produced, and the final seed
correction that moved the two digits to 0/6 once the ID Number was settled as
`2023-0206`, re-deriving eleven limits and the three questions and re-seeding
the demo accounts and the dump.

**Next:** the live demo.
