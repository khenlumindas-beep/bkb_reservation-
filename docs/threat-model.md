# Threat Model (Appendix B)

One row per required protection. "CIA" marks the goal the control serves:
**C**onfidentiality, **I**ntegrity, **A**vailability. The last column records the
test I actually ran against the running system, not a reading of the code.

| # | Threat | Vulnerability it exploits | Countermeasure | CIA | How I tested it |
|---|---|---|---|---|---|
| 1 | SQL injection | A query that concatenates the typed username or password would let `' OR '1'='1` return the first row of `users` and log the attacker in as anybody, including an admin. | Every query in the project is a PDO prepared statement with bound parameters (`includes/database.php`, `assets/security.php`, all pages). User input is never joined into SQL text; table names are literals in code. | C, I | Posted `' OR '1'='1` as the username with the password `whatever`. The page returned HTTP 200 with **"Invalid username or password."** and the payload was stored as a quoted string in `activity_log.username_typed` — no row was returned. |
| 2 | Cross-site scripting (XSS) | Unescaped output lets a visitor type `<script>alert(1)</script>` into a name field and run code in the admin's browser when the monitoring dashboard prints it. Log data is the highest-risk case because the attacker controls it completely. | `esc()` wraps `htmlspecialchars($value, ENT_QUOTES, 'UTF-8')` and is used on every echoed value, including every row on the dashboard (`admin/dashboard.php`). Nothing is printed raw except constants. | I | Registered with `first_name = <script>alert(1)</script>`. The response contained `&lt;script&gt;alert(1)&lt;/script&gt;` and **not** the raw tag, so the browser renders text instead of executing it. |
| 3 | CSRF | Without a token, a page on another site could POST to `book.php` or `login.php` with the victim's cookie and act as them. | `csrf_token()` stores a 32-byte random token in the session; `csrf_field()` prints it in every POST form; `csrf_check()` compares it with `hash_equals()` before any state change, and logs `CSRF_REJECTED` on failure. | I | Removed the `csrf_token` field from the log-in form and submitted it. The server refused with **"Your session expired. Please try again."** and wrote a `CSRF_REJECTED` row. |
| 4 | Username enumeration | Different wording ("no such user" vs "wrong password") lets an attacker harvest valid usernames, then focus brute force on them. | One code path and one sentence for both cases: `Invalid username or password.` Forgot Password never says whether the username exists — it moves on to the question step either way. | C | Submitted `nosuchuser123` and the real account `playerdemo1`, both with a wrong password. Both responses were byte-identical: **"Invalid username or password."** |
| 5 | IP blocking | An attacker with a list of usernames can spread attempts so the per-account lockout never fires. | `ip_record_failure()` counts `LOGIN_FAILED` rows for the caller's IP in the last 10 minutes. On the 14th failure (seed: `8 + D2`) it writes an `ip_blocks` row for 10 minutes, logs `IP_BLOCKED`, and `ip_is_blocked()` refuses every log-in from that address regardless of the username. | A | Sent 14 wrong passwords for a non-existent username. Attempts 13 and 14 said **"Invalid username or password."**; attempt 15 said **"Too many failed attempts from your network. Please try again later."** while `ip_blocks` held *"Too many failures in 10 minutes"*. |
| 6 | Session hardening | A stolen or fixated session ID lets an attacker reuse a logged-in session; a cached protected page survives Log-out on a shared computer. | `session_regenerate_id(true)` after a successful OTP; cookies are `HttpOnly` and `SameSite=Lax`; `use_strict_mode` rejects unknown IDs; idle timeout of 5 minutes with a one-minute warning, then automatic log-out; `auth/logout.php` empties `$_SESSION`, expires the cookie and destroys the session; logged-in pages send `Cache-Control: no-store`. | C, I | Read the response headers (`HttpOnly`, `SameSite=Lax`, `Cache-Control: no-store`). With a signed-in session idle for 300 s, the next request to a protected page returned 302 and the log-in page then showed **"You were logged out because you were inactive."** After Log-out, the same cookie could not reopen the page — it returned 302 to the log-in form, so the back button shows a redirect, not the account details. |
| 7 | Password history | Reusing an old password after a forced reset lets an attacker who knew the old one keep access. | The Change Password step of `forgot_password.php` compares the new password against the current hash **and** the last three rows in `password_history` with `password_verify()` before saving; the table is trimmed to the three newest rows. | I | Ran the same checks the page runs against `admindemo`: the current password was refused, the previous password `OldDemoPass1!` was refused because it matched a history hash, and a never-used password passed. |
| 8 | Honeypot | Bots fill every field they find; a hidden field catches them without a visible CAPTCHA. | The registration form carries `website`, hidden with CSS and `tabindex="-1"`. If it arrives non-empty the server logs the event, shows the ordinary success page and **saves nothing** — the bot cannot tell it was caught. | I | Submitted a valid registration with the hidden field filled: page said "Registration received", `users` gained 0 rows. The same data with the field empty created the account, proving the refusal was caused by the field alone. |
| 9 | Activity log | Without a trail you cannot tell an attack from a typo, and you cannot answer "who did what, from where". | `log_event()` writes `event_type`, typed username, user id, IP, browser and details for every event in section 13.4 (register, verify, log-ins, OTP send/fail, CAPTCHA fail, CSRF reject, lockout tiers, IP block, reset, password change, alert email, admin access). | A, I | Opened the dashboard and read the rows produced by the tests above: each carries a timestamp, the source IP `::1`, the browser string, and the typed username — including the raw SQL payload, escaped on screen. |
| 10 | Error handling | A PHP or SQL error printed to the browser reveals paths, table names and queries. | `ini_set('display_errors', '0')` in `includes/app_config.php`; every `catch` writes to `error_log()` and shows a neutral sentence ("A system error occurred. Please try again later."). PHP's `error_log` is `C:\xampp\php\logs\php_error_log`, outside `htdocs`, and `includes/`, `logs/` and `scripts/` carry deny-all rules. | C, I, A | Requested `/includes/security.php`, `/includes/database.php`, `/logs/mail.log` and `/database/court_reservation_db.sql` directly — all four answered **403**. Submitted broken input (wrong types, missing fields) and no stack trace or query text appeared. |
| 11 | Secrets | A committed SMTP app password or AES key is a permanent leak: Git keeps deleted commits. | The real configuration lives at `C:/xampp/bkb_config/config.php`, outside the web root. `.gitignore` excludes `config.php`, `logs/` and `*.log`. The committed `config.sample.php` holds placeholders only. The web server denies `config*.php` and `database.php`. | C | Walked the entire history with `git log --all -p` and searched for the SMTP app password, the AES key and `smtp_pass` values — no match in any commit; `config.sample.php` contains `''` and `change-this-to-a-long-random-secret-string`. |
| 12 | Security headers | Without `X-Frame-Options` the site can be framed and click-jacked; without `nosniff` a browser may guess a wrong content type and execute it. | `send_security_headers()` sends `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff` and `Referrer-Policy: same-origin` on every page, plus `Cache-Control: no-store` for signed-in users. `.htaccess` sends the same headers and unsets `X-Powered-By`. | C, I | Read the headers on `index.php` and on a signed-in page: `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`, `Cache-Control: no-store`. |
| 13 | Encryption at rest | A stolen database dump exposes every Government ID, which is sensitive personal information under RA 10173. | `encrypt_field()` uses `openssl_encrypt` with AES-256-CBC (`hash('sha256', key, true)` as the key) and a fresh 16-byte random IV per value, stored with the IV. `decrypt_field()` runs only on `user/account.php`, for the row belonging to the signed-in owner. | C | Read `users.gov_id_enc` in the database: it holds base64 ciphertext such as `vF1c4aL97lga+Txi8O…`, never `1234-5678-9001`; the key is 32 random bytes in `C:/xampp/bkb_config/config.php`, outside the repository. Opened `user/account.php` as `playerdemo1` and the page decrypted the same row to `2345-6789-0012`; another user's page shows only their own. |

---

## Evidence log (raw output of the tests above)

Protections 5 and 7, run against the live system:

```
== PROTECTION 5: IP BLOCKING (threshold 13 in 10 min) ==
  attempt 12 -> Invalid username or password.
  attempt 13 -> Invalid username or password.
  attempt 14 -> Too many failed attempts from your network. Please try again later.
  LOGIN_FAILED rows written = 13
  ip_blocks row = Too many failures in 10 minutes until 2026-11-07 11:48:55

== PROTECTION 7: PASSWORD HISTORY (last 3) ==
  history rows kept = 2
  BkbAdmin2026!      (the current password) -> refused (current password)
  OldDemoPass1!      (a previous password)   -> refused (found in password_history)
  BrandNewFresh1!    (a never-used password) -> accepted
```

Protection 6, run against the live system:

```
== PROTECTION 6: SESSION HARDENING ==
  signed-in user/account.php   -> 200 | Cache-Control: no-store
  auth/logout.php              -> 302 | no-store
  user/account.php with cookie -> 302 auth/login.php  (back button cannot restore it)
  after 600s idle              -> 302  (session wiped)
  log-in page shows            -> "You were logged out because you were inactive."
```

Protections 1–4, 8–10, 12–13:

```
index 200 | x-frame=DENY | nosniff=yes | httponly=yes | samesite=Lax
/auth/forgot_password.php   200 step 1 only   (a typed URL cannot skip to the new password)
/logs/mail.log             403
/includes/security.php     403
/database/court_reservation_db.sql 403
/scripts/monitor.php       403
SQLi: payload ' OR '1'='1 -> HTTP 200, "Invalid username or password."
enumeration: nosuchuser123 -> Invalid username or password.
             playerdemo1   -> Invalid username or password.   identical=yes
CSRF token removed -> "Your session expired. Please try again."
XSS: raw-payload-in-response=no | escaped-payload=yes
honeypot filled -> "Registration received" (silent refusal), user-created=0
control (same data, hidden field empty) -> user-created=1
gov_id_enc is ciphertext (vF1c4aL97lga+Txi8O...), not plain text
password hash prefix $2y$10$ (bcrypt) | password_history rows=2
user/account.php as playerdemo1 -> Government ID 2345-6789-0012 (owner only), Cache-Control: no-store
user/account.php, no session -> 302 to /bkb_reservation/auth/login.php
```
