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

## Week 4 — 2 to 15 November 2026 · Checkpoint 4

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
`khen.lumindas` / ID `2025-0055`; when the ID Number was finalised it moved to
`2023-0206` and kept the username, so the questions, history and log rows that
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

**The last correction: the limits were written down, not derived.** By November the
seed arithmetic had been dropped: `includes/app_config.php` now holds the limits the
system really enforces as plain constants, and nothing is computed from a student
number any more. The final set is a username of 6–20 characters, a password of at
least 8, name fields of 50, lockouts of 15, 30 and 60 seconds on the third, sixth and
ninth failure, a 5-minute code, a 15-minute idle timer, an IP block after the tenth
failure from one address in ten minutes, and the Forgot Password link after the
second wrong password. The threat model, the message mapping, the decisions, the
test-account sheet and the database README were checked against those numbers rather
than against the formulas, and this paragraph replaces the earlier seed correction;
the paragraphs above keep the numbers the code used at the time, because that is what
it did then. Nothing about the questions or the demo accounts changed with it, and the
running system was measured once more: the reset link appears after the second wrong
password, the eleventh wrong password from one address says "Too many failed attempts
from your network", and all three answers still verify.

**The navigation moved into a sidebar.** The four signed-in pages - security
monitoring, reservations, booking and my account - stopped repeating five links
across the top bar. The header now keeps the logo, the greeting and Log out, and
a left sidebar carries the same links in two groups: Admin (security monitoring,
reservations) for the admin role only, and Site (home, book a court, my account)
for every signed-in visitor. `includes/sidebar.php` builds both groups and marks
the current page with `aria-current="page"`; `header.php` opens a shared
`.app-body` grid only when a page sets `$show_sidebar = true`, so the public
pages keep the old header untouched and the footer closes the same wrapper.
Below 900px the panel turns into a horizontal strip above the content instead of
a drawer, which needs no JavaScript. It was checked with headless Chrome at
1440x900 and 500x900: the sidebar sits level with the page title, the active link
is the brand one, the header carries nothing but the logo, greeting and Log out,
and the page reports no horizontal overflow at either width. A colour pass
followed: the dim grey moved from `#64748b` to `#7c8b9e` so the small labels and
table headers clear 4.5:1, the primary buttons took dark text on the brand fill
(5.0:1 at the deep end of the gradient, against 2.7:1 for the white they had),
and the two sidebar panels became one panel with a rule between the groups. On a
phone the pills now wrap onto two rows instead of scrolling sideways, so no link
is ever hidden.

**The chrome became one black bar and one fixed rail.** The thin strip that
printed the system name above every header is gone; the crest carries the name
now, as its own artwork and as its `alt` text, and it grew from 44px to 64px on
an 88px bar. The bar is a single opaque `#05070a` on every page - sampled at
three points each on the dashboard, reservations, booking and forgot-password
screens, all twelve readings came back as that exact value - with the account
controls on the right and Log out still in the bar rather than in the rail. On
the signed-in pages the rail is pinned: `position: fixed` between the bottom of
the bar and the bottom of the window, with its own scroll if the links ever
outgrow the screen, so it holds still while the page moves behind it. The
content column is offset by the rail's 268px and the footer is offset with it,
so the rail's right edge is the content's left edge with only the content's own
padding between them, and no page ever slides under the rail. Below 900px the
rail drops back into the flow as a row of pills that wraps onto a second line,
and the silhouette art is hidden there, because a full-height panel had pushed
the first row of data off the screen.

**Home came back, and the register form lost a tab.** The redesign above removed
the only way back to the landing page: the guest bar carried Login and Register
and nothing else, the crest that used to lead home is hidden on those pages, and
neither rail had a Home link. Both were put back rather than papered over - a
Home pill in the guest bar that is suppressed on `index.php` itself, and a Home
item closing both rail lists - and the self-link rule now applies to the controls
general, so the log-in page shows Home and Register while the register page shows
Home and Log in. On the register page the card had also slid under the bar: that
theme makes the bar `position: absolute`, so the 20px padding on `.register-shell`
started the card 20px from the top of the page and the heading sat behind the
bar. The shell reserves the bar's height instead (`padding: 104px 24px 24px`),
which holds at every window size because the padding is not derived from the
card. The form itself went from three tabs to two: Personal Details now carries
name, address and player fields together in one four-column grid, and Account
Security keeps the credentials, the three recovery questions, consent, CAPTCHA
and both buttons. The tab bar and its JavaScript were already generic over
`[data-tab]`, so only the field map and the markup changed. Measured with
headless Chrome at the time - the resize below moved every one of these numbers -
at 1440x900 the card ran 110 to 774 with no scrollbar and no horizontal overflow,
and at 1280x720 the five field rows did not fit, 746px of content in a 624px
window, so a short-screen tier turns the same nineteen fields
into four rows of five and gives the frame back its padding. That window now
measures 624px of content in 624px, card 115 to 593, bar ending at 88, with a gap
below the card rather than a scrollbar. At 500px the grid folds to two columns
and the page scrolls, which is the honest result for nineteen fields on a phone;
the tab names stay visible there, since two steps do not need to be guessed.

**The form got narrower, then taller again.** The card was 1140px wide with 38px
inputs and 16px gutters, so every box stretched a little further than its content
needed; narrowing it to 1000px with a 12px gutter took the frame from 664 to 598
at 1440x900 and from 478 to 423 at 1280x720. The second pass put height back where
it reads as air instead of stretch - a 22px card pad, an 8px row gap, 6px under
each label and 38px inputs - for 640 and 462px, still above the fold at both
sizes (804 of 804 and 624 of 624), with the card landing 122px below the top of
the bar at either width. Two things had to change with it.
The first was a real bug the markers had hidden for weeks: the `page-fit` tier
lifted `.field-error` out of the flow with `position: absolute; top: 100%`, which
worked while three tabs left 16px of empty row gap to hide a line in, and stopped
working the moment two tabs made the grid tight - every message was drawn across
the next row's label. The message sits in its own field again, so only a row that
is actually wrong grows, and `.form-group` is `align-self: start` so a cell is
never stretched past its own content. Submitting the empty tab now measures a
730px card with seventeen messages and no overlap at any pair of field edges; that
state needs 858px at 1440x900, so it scrolls by 54px in an 804px viewport, and
526px at 1280x720, four pixels over the window. The
second was the card itself: `flex: 0 1 auto` let the flex column squeeze the card
below its fields whenever the window ran short, so it is `flex: 0 0 auto` - the
page scrolls before the card can clip its own contents.

**The unfinished-registration box became a dialog.** Pressing Register on an empty
tab drew a 480 by 79 strip whose surface was `rgba(255, 82, 82, 0.09)` - nine per
cent red over the dimmed form - so the fields behind it read straight through the
panel. The sentence looked as if it were written across "Barangay" and
"Municipality / City", the "!" chip sat low beside the first field, and the red OK
button looked drawn on top of the "Family Name is required" line. Nothing actually
overlapped: measured, every child sat inside the panel and the text and the button
did not intersect. The panel had no surface, and a strip read as broken. It is now a
420 by 144 card on `--surface-2`, chip and sentence on the first row and the button
on its own row underneath, over a darker scrim (`rgba(4, 6, 10, 0.72)`), at z-index
200 instead of 95, so the 100 z-index header is dimmed with the rest of the page;
before, the bar stayed lit while everything else went dark. It is announced as an
`alertdialog` with `aria-modal`, its OK button takes focus when it opens and the
field that failed takes it back when it closes. The six-second timer went with the
transparent look: a dialog that dims the whole page is an answer the user gives, not
a toast that expires mid-sentence. Measured at 1440x900 the card sits 330 to 474 in
an 804px viewport, at 1280x720 240 to 384 in 624px, and at 500px 42 to 462 in a
504px window, with OK, a click on the scrim and Escape all closing it.

**Every message now uses one block.** The log-in page drew its errors as
`.alert`, while the register, forgot-password, booking and admin pages drew them
as `.card.alert-card`, so the same mistake looked like two different products,
and both versions set the sentence itself in the state colour, which is why the
"code sent" confirmation read as a green box rather than as a message.
`includes/notice.php` now renders all of them through `notice($type, $message)`:
a tinted surface, a 3px rule down the left edge in the state colour, an icon
chip, and the sentence in the normal reading colour. Error, success, warning and
info share the same geometry and only the hue changes, and a field error carries
the same chip at 15px. The lockout banner keeps its live countdown; when the
countdown reaches zero the block turns from error to success, swaps its icon and
reads "You can try again now." instead of disappearing, and while it is on screen
the plain "too many failed attempts" sentence is suppressed so the panel shows
one message, not two. The unfinished-registration popup took the same chip, since
it is the same kind of message in a different container.

**The brand moved to red.** The accent had been orange since the first week; the
handed-in mock-up is red, so the seven brand tokens were repointed: `--brand`
`#d81b24`, `--brand-deep` `#9d0e15`, a new `--brand-press` `#7d0a10` for the
bottom of the gradient, and the thirteen `rgba(255, 95, 31, ...)` washes became
`rgba(216, 27, 36, ...)`. The favicon and the two CAPTCHA ink colours followed,
since a single orange mark would have been the only warm spot left on the page.
White on `#d81b24` measures 4.63:1, so the buttons carry white text and the hover
darkens into the deep red instead of lightening - a lighter red would have
dropped the label to roughly 3.2:1 and undone the contrast pass. That reverses
the dark-on-light decision taken for the orange, where the fill was bright
enough to carry it.

**The log-in page is now one glass card on the arena.** It was a plain form on
the dark background; it is now the mock-up: a 440px card over a photograph of an
empty arena that was generated for the page (red LED rings, blue floodlights, wet
floor at 1792x1024, saved as `assets/login_arena.jpg`, 251 kB at quality 88). A
soft scrim sits behind the card and a vignette at the edges, so the photo keeps
its detail instead of turning into wallpaper, and the card itself is translucent
with a 20px blur and a hairline top highlight. Inside: the ball mark and
wordmark, one heading, two icon fields, the CAPTCHA row with a "New code" button
matched to the image height, one red submit with an arrow, a ruled "or" and
"Register here". The CAPTCHA characters are now laid out from a centred block, so
a six-character code no longer crowds the right edge of the image. Under 820px
tall the card tightens instead of scrolling; at 500px wide it keeps a 14px margin
of photo on each side. The Remember-me box in the mock-up was left out on
purpose, because nothing would sit behind it - the session is regenerated on
every log-in - and a control that does nothing is worse than no control. The
Forgot Password link still appears after the second wrong password, as recorded
above, so a fresh card goes from the submit straight to "or". The OTP step, the
lockout countdown and the CAPTCHA all survived the rewrite; `security.js` only
needed its reset link selector changed. Checked with headless Chrome at 1440x900,
500x900 and at 2x scale, with the fresh form, the locked form and the OTP step
rendered from a CLI harness against a preset session.

**Commits this week:** 32 — the account page that decrypts the ID, the legacy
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
the admin account created afterwards, the move of that account to ID
`2023-0206`, which carried its questions, password history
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

---

## Week 5 — 16 to 22 November 2026

**Focus:** the demo-day polish — the landing page, the log-in card and the reset card.

**What I built this week.** The landing page finally opens on a moving hero: the last
slide is a six-second local clip (`assets/Gatorade _ The Game Calls ft. Jacob Cortez.mp4`,
1280x720) that plays with the headline faded out and hands the stage back to the first
photo when it ends, and three portrait glass cards slide in over that photo before
fading out with the next one. The photos themselves breathe slowly instead of sitting
still, and the clip is served from `assets/` because the embedded player refused to
load on the local server.

Clicking **Log in** now burns the page instead of cutting to it: a canvas fire rises
from the bottom, the next page arrives behind the same overlay, and the overlay fades
away once the card is on screen. The flag that tells the arriving page to play the
fade lives in `sessionStorage`, so a page opened directly — or reloaded by hand — never
flashes it.

The log-in card was tidied around its messages. Every sentence (wrong password,
countdown, code sent) is drawn from one slot that sits directly under the heading and
above the fields, boxed but evenly rounded, with no rail down the left edge the way
the other notices still have, and set one size smaller (0.74rem) so it reads as an
aside rather than as a second heading. The attempt counter (the three dots and
"1 of 3 · 2 left") rides inside that message instead of taking a line of its own. The
"Forgot Password? Reset Here" link is no longer part of a fresh page at all: it is
rendered only when the page is answering a failed attempt or a running lock, so a
refresh returns the card to its quiet state.

Forgot Password lost its whole branding column. The four stages — identify, security
question, code, new password — now share one standard card on a plain light page: no
court photograph behind it and no glass panel, just a white 396px card, dark text,
ordinary fields and one red button, the shape a visitor already knows from any log-in
form. Inside it: heading, the message directly under it, then the line that introduces
the step reading on from that message as its continuation, the fields, one red action
and the "Back to log-in" line. The question panel, the resend link and the notes were
brought down to the same 10px corners and the same quieter type so no step looks like
a different product, and the whole flow was measured to fit a single screen at every
stage, so the page no longer shows a scrollbar.

**The session says goodbye properly.** A signed-in page now ends a session that has sat
idle for fifteen minutes, and every protected page sends `Cache-Control: no-store`
so the back button cannot bring a page back out of the cache. For the demonstration the
same guard is shortened to ten seconds, and it runs on the server and counts from the
moment of sign-in, not from the last click: clicking, typing or scrolling does not keep
the session alive, so it closes ten seconds after sign-in even while the page is still
being used. The next request then lands on the log-in page with "Your session has
ended. Please log in again."

**Where I got stuck, and how I solved it.** Two of the animations were invisible in my
first tests. The arrival fade used `requestAnimationFrame`, which does not tick in a
background tab, so the overlay stayed up and the page looked frozen; driving it from a
plain timer, with the flag removed when it is read, fixed it. The hero clip was the
other one: the shared video player answered **Error 153** on the local server, so the
slide now uses a local file and falls back to the photo if the clip cannot play at all.
The notification was the third correction — it started under the password field, where
it pushed the form down and brought back the scrollbar I had spent the week removing;
it now sits at the top of the column and the card was re-measured at 1280x800 so the
countdown, the wrong-password banner and the reset link all fit without a scroll.

**What I learned about security.** A reset link is a hint, not furniture: drawing it
only while an attempt is being answered keeps a cold card clean, and nothing on that
card ever reports whether the username exists. The same lesson appears in the reset
card itself — every stage looks identical and the message sits in the same place, so a
visitor cannot infer from the screen whether they typed a real account. The third is
about timing: an animation that depends on the tab being visible is a bug, and the same
timer that finishes a transition also decides when the page is allowed to appear.

**Commits this week:** 1 — the landing-page hero, the burn transition, the log-in
message slot and attempt counter, the reset link that appears only with an attempt, and
the standard Forgot Password card.

---

**Next:** the live demo.
