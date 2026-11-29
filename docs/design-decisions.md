# Design Decisions

Every "Your call" in the handout, answered with the reasoning behind the choice.

---

## 1. Your hashing algorithm (section 4.4)

The project calls `password_hash($password, PASSWORD_DEFAULT)`, which on PHP 8.0
means **bcrypt with cost 10** — the stored hashes in the dump start with
`$2y$10$`. I chose the built-in API rather than a hand-rolled hash because it
generates a fresh random salt per call (two users with the same password get
different hashes), stores the cost inside the hash, and is compared with
`password_verify()`, which is constant-time. bcrypt at cost 10 takes roughly
50–100 ms per guess on the lab machine, so an offline attack on a stolen dump
cannot be run at GPU speed. I did not use MD5 or SHA-256 because they are
unsalted and deliberately fast — a table of pre-computed hashes breaks them
instantly. Argon2id would be a stronger choice, but `PASSWORD_ARGON2ID` depends
on the libargon2 build of this PHP, and `PASSWORD_DEFAULT` has the advantage of
following PHP's own recommendation: when the default improves, the same call
produces better hashes with no code change, and old hashes still verify.

## 2. What makes a password strong (section 4.9)

The meter counts four character classes — lowercase, uppercase, digit and
symbol — and combines that with the minimum length of 8:

- **Weak** — shorter than 8 characters, or fewer than two classes. Not accepted; the server rejects it with "Password is too weak. Use letters and numbers."
- **Medium** — at least 8 characters with at least two classes (for example `basketball2026`).
- **Strong** — at least 12 characters (`min + 4`) with at least three classes.

Length dominates because every extra character multiplies the search space, while
a symbol only multiplies it by the size of the symbol set; that is why the top
tier asks for four more characters instead of every class. Two classes are the
floor because the handout requires letters and digits. The meter is display
only — `includes/validation.php` asks `password_strength()` itself and refuses
whatever it calls Weak, so editing the JavaScript cannot submit a weak password
and the server cannot disagree with the label the browser showed.

## 3. Why hash an answer (section 05)

A security answer is a password with less entropy: people reuse the same dish or
the same street, and the answer is often something a relative or a social-media
profile already gives away. It is only ever compared with what the person types,
never printed back, so nothing is lost by making it one-way. I hashed it with the
same bcrypt call as a password, and hashed the lowercased, trimmed version, so
"San Jose Elementary" and "san jose elementary" both match — without that step users
would lock themselves out over capitalisation. If the answers were stored as text (or merely
encrypted), one read of the `security_questions` table — or one careless
screenshot — would hand over the reset path for every account, because the
attacker does not need the password if they can answer the questions.

## 4. Does a failed CAPTCHA count as a failed log-in? (section 07)

**No.** A wrong or missing CAPTCHA is logged as `CAPTCHA_FAILED` and shown to the
user, but it does not increment `users.failed_logins` and does not count toward
the 14-per-10-minute IP threshold; only a wrong password does. My reason is that
the CAPTCHA test is not evidence of a password guess, and counting it would give
an attacker a free denial of service: by sending garbage CAPTCHAs with someone
else's username, they could burn through the 3rd-attempt lockouts and freeze an
account they cannot even log into. The brute-force defence has to measure
guesses. The CAPTCHA still does its own job — it stops scripted floods and bulk
credential stuffing before a password is ever checked — and a broken CAPTCHA is
visible in the activity log for the administrator to review.

## 5. Is "disabling the back button" enough? (section 8.4)

No. The page has already been sent to the browser, so JavaScript that blocks
`history.back()` is decoration: the attacker can still open the URL directly
with the same cookie, and a cached copy can survive Log-out on a shared
computer. What actually protects the page is on the server: every protected
script calls `require_login()`/`require_admin()` before it queries anything,
`auth/logout.php` empties `$_SESSION`, expires the cookie and calls
`session_destroy()`, so the old cookie has no session behind it, and
`send_security_headers()` adds `Cache-Control: no-store` to signed-in pages so
the browser cannot redisplay them from cache. After Log-out the back button
shows a redirect to the log-in form because the server refuses the request, not
because a button was disabled.

## 6. How does the verified user reach Change Password? (section 10)

The whole reset is one file, `forgot_password.php`, and `$stage` — held in the
session, never in a form field or the query string — decides which of its four
steps is drawn: `identify` (username + CAPTCHA), `questions` (one stored security
question), `otp` (the emailed code) and `change` (the new password). The last step
is drawn only when `$_SESSION['reset_verified']` exists, and nothing but a correct
OTP for a specific `registration_id` sets it. Typing the URL therefore lands on
step one, and a forged POST that tries to skip ahead logs `RESET_REFUSED` and
shows "Please start the password reset again." — typing a later step's URL sends
the visitor back to the start, which is what the figure asks for. The proof
is one-use and time-limited: it is cleared the moment the password is saved,
and anything older than 600 seconds forces the user to start again. Because it
lives in the session, it cannot be forged by editing a form field or a query
string, and because it is tied to the account id the server verified, one user's
completion cannot unlock another user's reset.

## 7. Protecting the log itself (section 13.3)

The application account should **not** be allowed to delete from `activity_log`.
The code reflects that: there is no `DELETE` or `TRUNCATE` against the log
anywhere in the project, and the dashboard only reads. The reasoning is that an
attacker who reaches the application — through a bug, a stolen session, or an
SQL injection that is somehow missed — would otherwise be able to erase the
evidence of their own visit, which makes the log worthless exactly when it
matters. On this lab machine XAMPP's `root` account is used so the marker can run
the system with no extra setup; the account I would ship grants only
`SELECT, INSERT, UPDATE` on `activity_log` (and only `SELECT, INSERT` on
`password_history`), with deletions left to a separate administrator account and
old rows exported to append-only storage. Retention is a scheduled job, not
something the web application can trigger.

## 8. Running the monitoring script automatically (section 14)

`scripts/monitor.php` is written to be safe to repeat: it upserts one
`security_flags` row per finding per day, so a 15-minute schedule cannot flood
the table. On the demo machine it is run by hand from a terminal. In production I
would schedule it with Windows Task Scheduler:

```
schtasks /Create /SC MINUTE /MO 15 /TN "IT107 Monitoring" ^
  /TR "C:\xampp\php\php.exe C:\xampp\htdocs\bkb_reservation\scripts\monitor.php" ^
  /RU SYSTEM
```

On a Linux host the same job is a cron line —
`*/15 * * * * /usr/bin/php /var/www/bkb_reservation/scripts/monitor.php` — with
the script kept outside the web root. Either way the process runs as its own
account with read access to the database and no ability to log in to the web
application, so a compromise of the site does not give the attacker the right to
stop the monitor.

## 9. Can a JavaScript file really be hidden? (section 15)

No, and hiding it completely would break the site: the browser has to fetch
`assets/security.js` with `GET`, and that request is byte-for-byte the same as
someone typing the address, so the server cannot tell the two apart. What I did
was two things.

First, everything that *can* be blocked now answers `Page Not Found.`, the one
sentence sections 14.2 and 15 name. The root `.htaccess` sets
`ErrorDocument 404 "Page Not Found."`, `includes/`, `logs/` and `scripts/`
rewrite every request to that 404 (they used to answer `403 Forbidden`, which is
not the required sentence), `database/` and `vendor/` are refused as well, and
`Options -Indexes` keeps a folder from listing itself. Opening
`scripts/monitor.php` in a browser therefore shows `Page Not Found.` before the
script's own CLI check ever runs.

Second, a `.js` or `.css` request that arrives **without a `Referer`** — the
signature of an address typed into the address bar — is refused with the same
404, while a request that carries one (every `<script>` and `<link>` the pages
emit) is served normally; `Referrer-Policy: same-origin` keeps that header on our
own pages and away from other sites. The honest limit: the header is chosen by
the client, so anyone who copies a Referer into a request gets the file. It stops
the typing case, not the curious one.

Either way that does not protect the JS, and it does not need to: view-source and
the Network tab read it in one click. The real protection is that the file
contains no secret and no decision that matters — it mirrors the validation rules
only so the user gets instant feedback, and every rule, every permission check,
every token comparison and every database query is repeated in PHP
(`includes/validation.php`, `csrf_check()`, `require_login()`). Deleting the
whole file in the browser's DevTools leaves the server-side rules untouched,
which is the state the grader's test produces.

## 10. Hashing is not encryption (section 12, note)

Hashing and encryption answer different questions, and the project uses each
where it belongs. A hash is one-way: it cannot be reversed, only compared with a
candidate, so it is right for passwords, security answers and OTP codes — the
system only ever needs to know "does this match?", never "what was it?".
Encryption is reversible with the key, so it is right for the Government ID:
that value has to be shown back to its owner intact, and a hash would destroy it.
Concretely, `password_hash()` (bcrypt, random salt) guards the `password`,
`answer1..3` and `code_hash` columns, while `encrypt_field()` (AES-256-CBC,
`openssl_encrypt`, random IV stored with the ciphertext) guards `gov_id_enc`,
which `user/account.php` decrypts for the signed-in owner only. The trade-off is that
encryption is only as strong as the key: a leaked `encryption_key` in
`C:/xampp/bkb_config/config.php` exposes every ID, which is why that file sits
outside the web root and inside `.gitignore`, while a leaked password hash still
has to be cracked.

The key decision that follows from this: the key is 32 random bytes base64
encoded in the external config, and `config.sample.php` holds only the string
`change-this-to-a-long-random-secret-string`. Because the loader merges the
sample with the real file, a missing override would have encrypted every ID with
a value printed in this repository, so `app_config.php` now logs a warning while
that placeholder is the key in use. The stored IDs were re-encrypted with the
real key when it was added, which is why they still open on `user/account.php`.
