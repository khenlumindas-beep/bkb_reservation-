# Demo Run Sheet

One page, about twelve minutes. Times are what to aim for, not limits.

## Before the room opens

1. XAMPP control panel → **Start Apache**, **Start MySQL**. Both rows green.
2. Open the inbox **`eunice.lorenzo@csucc.edu.ph`** in a second window. Every code for
   every demo account lands there.
3. Open `http://localhost/bkb_reservation/` in the browser you will present from.
4. Have `docs/test-accounts.md` open beside you for the passwords.

Nothing else needs starting: the site creates its tables on first request.

## The run

| # | Time | Do | Say |
|---|---|---|---|
| 1 | 0:40 | Landing page | "Players book a full or half court; every account is verified before it can book." |
| 2 | 0:20 | Type `…/admin/dashboard.php` while logged out | "The page decides on the server, not in the browser." → 403 |
| 3 | 1:30 | Open **Register** and show both tabs — do not submit | "Four fields only this system needs, of three kinds: a formatted number, a dropdown, free text — plus the encrypted Government ID." |
| 4 | 0:30 | Back to log-in, `admindemo` + **wrong** password | "Same sentence for a wrong password and for a username that does not exist." |
| 5 | 0:20 | Two more wrong passwords | "Third failure: the account freezes for 19 seconds, the counter goes to the activity log, and the owner gets one alert email — one per tier, not one per try." |
| 6 | 1:30 | Wait out the countdown, `admindemo` / `BkbAdmin2026!` | "Right password, but a code goes to the inbox. It lasts four minutes, three tries, one use." |
| 7 | 0:30 | Read the code from the inbox, enter it | "New session ID at this moment, so a stolen cookie from before log-in is worthless." |
| 8 | 1:30 | Admin **Dashboard** | "Seven tiles, failed log-ins per hour, top IPs, the flags, and the last 50 events — everything the log recorded while we were failing on purpose." |
| 9 | 1:00 | **Reservations** → **My account** | "The Government ID is ciphertext in the database; it decrypts only on your own page." |
| 10 | 0:20 | **Log out** | "Session wiped, back button cannot bring it back." |
| 11 | 2:30 | Forgot Password → `playerdemo1` + CAPTCHA → pick *"What dish did you cook for the first time?"* → `adobo` twice → code from inbox → Change Password | "The answer counts toward the same lockout as a password, and the page never says which part was wrong." |
| 12 | 0:40 | Try `OldDemoPass1!` | "The last three passwords are refused." Then **Cancel** — do not change the demo password. |

## If something sticks

- **Code did not arrive in four minutes.** Press **Resend code** (one per minute, three
  per 15). Give the inbox a refresh.
- **Account frozen.** The countdown is honest — 19, 38 or 76 seconds. Keep talking, then
  continue; do not reload the login page.
- **CAPTCHA rejected.** It is single-use and case-insensitive; the new image appears by
  itself. Never reload the page to "get a better one" after typing — the code changes.
- **No mail at all.** Set `'smtp_enabled' => false` in `C:/xampp/bkb_config/config.php`;
  codes then go to `logs/mail.log` and nothing leaves the machine. Put it back to `true`
  afterwards.
- **MySQL refuses to start.** XAMPP panel → MySQL → Start. If it still will not come up,
  the data folder is intact; restart the panel rather than repairing anything.

## What the instructor may try

Type `…/auth/change_password.php` directly → bounced to the start of the reset.
Remove the CSRF field and submit → "Your session expired. Please try again."
Open `…/logs/mail.log` or `…/database/court_reservation_db.sql` → 403.
Enter `' OR '1'='1` as the username → "Invalid username or password."

## After the rehearsal

Attempts leave rows behind. To hand over a clean database again:

```
Get-Content -Raw database/court_reservation_db.sql | C:\xampp\mysql\bin\mysql.exe -u root
```

Then log in once as `admindemo` to confirm the seeded password still works, and log out.
