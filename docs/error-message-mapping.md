# Error Message Mapping

Every rule is enforced on the server. `includes/validation.php` returns the
message or `null`, and `auth/register.php` prints it under the field it belongs
to (or in `alert alert-error` for the whole form). The browser shows the identical
strings from `assets/security.js` so the player sees the problem before
submitting, but deleting that file only removes the shortcut — the server still
refuses.

No message says "Invalid input". Each one names the field and the rule that
failed.

After the individual rules run, `auth/register.php` scans every submitted value
once more for two spaces in a row and raises `Double space is not allowed.` on
any field that still carries them, so a text box added later cannot quietly lose
the check. The scan skips a field that already has a more specific message, the
two extension boxes (they are shown to the player as `extension`), and the
optional Middle Name (deliberately loose).

## Core validation rules (registration)

`{label}` is replaced by the field's name: **First Name**, **Middle Name**,
**Family Name**, or **Security answer 1/2/3**.

| Field | Rule | Exact message |
|---|---|---|
| ID Number | empty | `ID Number is required.` |
| ID Number | contains a letter | `ID Number must contain numbers only. Letters are not allowed.` |
| ID Number | contains a space (double spacing) | `ID Number must not contain spaces.` |
| ID Number | not `xxxx-xxxx` | `ID Number must follow the format xxxx-xxxx.` |
| ID Number | already in `users` | `This ID Number is already registered.` |
| First / Family Name | empty | `{label} is required.` |
| First / Family Name | shorter than 2 letters | `{label} must be at least 2 characters.` |
| First / Family Name | longer than 50 | `{label} must be at most 50 characters.` |
| First / Family Name | contains a digit | `Numbers are not allowed in {label}.` |
| First / Family Name | contains anything but letters and spaces | `Special characters are not allowed in {label}.` |
| First / Family Name | two spaces in a row | `Double space is not allowed.` |
| First / Family Name | every letter capitalised | `Do not use all capital letters.` |
| First / Family Name | the same letter three times in a row (`Aaann`) | `Three consecutive identical letters are not allowed.` |
| First / Family Name | starts with a lower-case letter, or is not Title Case (`dela cruz`, `Dela cruz`) | `First letter of your name must be capital.` |
| Middle Name (optional, blank allowed) | starts with a lower-case letter | `Middle Name must start with a capital letter.` |
| Middle Name (optional, blank allowed) | shorter than 2 letters | `Middle Name must be at least 2 characters.` |
| Middle Name (optional, blank allowed) | contains a digit | `Numbers are not allowed in Middle Name.` |
| Middle Name (optional, blank allowed) | contains anything but letters and spaces | `Special characters are not allowed in Middle Name.` |
| Middle Name (optional, blank allowed) | two spaces in a row | `Double space is not allowed.` |
| Middle Name (optional, blank allowed) | the same letter three times in a row (`Juaaan`) | `Three consecutive identical letters are not allowed.` |
| Middle Name (optional, blank allowed) | longer than 50 | `Middle Name must be at most 50 characters.` |
| Middle Name (optional, blank allowed) | not Title Case (`dela cruz`, `Dela cruz`) | `Middle Name must be in Title Case.` |
| Name Extension | letters only, 1–5 characters, optional final period (`Jr.`, `Sr.`, `III`) | `Name Extension may contain letters only.` |
| Name Extension | starts with a lower-case letter | `Name Extension must start with a capital letter.` |
| Name Extension | "Other" chosen but the box left empty | `Please type your name extension.` |
| Birthdate | empty | `Birthdate is required.` |
| Birthdate | not a real date | `Please enter a valid birthdate.` |
| Birthdate | after today | `A birthdate in the future is not allowed.` |
| Birthdate | younger than 18 | `You must be at least 18 years old to register.` |
| Email | empty | `Email is required.` |
| Email | longer than 100 characters | `Email must be at most 100 characters.` |
| Email | contains a space | `Email must not contain spaces.` |
| Email | not a valid address | `Please enter a valid email address.` |
| Email | already in `users` | `This email is already registered.` |
| Purok / Street | starts with a lower-case letter | `Purok / Street must start with a capital letter.` |
| Purok / Street | empty | `Purok / Street is required.` |
| Purok / Street | shorter than 3 or longer than 50 | `Purok / Street must be 3 to 50 characters.` |
| Purok / Street | anything but letters, digits and spaces | `Purok / Street may contain letters, digits and spaces only.` |
| Purok / Street | two spaces in a row | `Double space is not allowed.` |
| Barangay / Municipality / City / Province / Country | starts with a lower-case letter | `{label} must start with a capital letter.` |
| Barangay / Municipality / City / Province / Country | empty | `{label} is required.` |
| Barangay / Municipality / City / Province / Country | shorter than 2 or longer than 50 | `{label} must be 2 to 50 characters.` |
| Barangay / Municipality / City / Province / Country | anything but letters and spaces | `{label} may contain letters and spaces only.` |
| Barangay / Municipality / City / Province / Country | two spaces in a row | `Double space is not allowed.` |
| Barangay / Municipality / City / Province / Country | not Title Case (the connector words `del`, `de`, `la`, `ng` may stay small, as in `Agusan del Norte`) | `{label} must be in Title Case.` |
| ZIP Code | empty | `ZIP Code is required.` |
| ZIP Code | not exactly 4 digits | `ZIP Code must be exactly 4 digits.` |
| Jersey Number | empty | `Jersey Number is required.` |
| Jersey Number | not 1 or 2 digits | `Jersey Number must be 1 or 2 digits.` |
| Skill Level | nothing chosen | `Please choose your skill level.` |
| Skill Level | a value that is not in the dropdown | `Please select a valid skill level.` |
| Emergency Contact | empty | `Emergency Contact Number is required.` |
| Emergency Contact | not 11 digits starting with `09` | `Contact number must be 11 digits and start with 09.` |
| Government ID | empty | `Government ID is required.` |
| Government ID | not `xxxx-xxxx-xxxx` | `Government ID must follow the format xxxx-xxxx-xxxx.` |
| Username | empty | `Username is required.` |
| Username | does not start with a letter, or has a symbol | `Username must start with a letter and contain letters and digits only.` |
| Username | shorter than 6 | `Username must be at least 6 characters.` |
| Username | longer than 20 | `Username must be at most 20 characters.` |
| Username | already in `users` | `This username is already taken.` |
| Password | empty | `Password is required.` |
| Password | two spaces in a row | `Double space is not allowed.` |
| Password | shorter than 8 | `Password must be at least 8 characters.` |
| Password | longer than 64 | `Password must be at most 64 characters.` |
| Password | no letter or no digit | `Password is too weak. Use letters and numbers.` |
| Re-enter Password | does not match | `Passwords do not match.` |
| Security question 1/2/3 | left blank | `Please choose a security question.` |
| Security question 1/2/3 | not in the bank | `Please choose a question from the list.` |
| Security question 1/2/3 | the same question twice | `Please choose three different questions.` |
| Security answer 1/2/3 | empty | `Security answer N is required.` |
| Security answer 1/2/3 | shorter than 2 or longer than 50 | `Security answer N must be 2 to 50 characters.` |
| Security answer 1/2/3 | anything but letters and spaces | `Security answer N may contain letters and spaces only.` |
| Security answer 1/2/3 | two spaces in a row | `Double space is not allowed.` |
| Privacy consent | box not ticked | `You must agree to the Privacy Notice to register.` |
| CAPTCHA | wrong or expired code | `Please solve the CAPTCHA correctly.` |

Browser-only helpers (they never replace the server rule):

- `Please type the characters shown.` — the CAPTCHA box was left empty.
- `This field is required.` — fallback for any `required` field with no rule of its own.
- `Double space is not allowed.` — shown the moment two spaces are typed, on every
  text box including the two password boxes, instead of waiting for blur or submit.
- The ID Number box drops every character that is not a digit or a dash as it is
  typed, so a letter can never be entered in the first place; the server still
  refuses `ID Number must contain numbers only. Letters are not allowed.` for a
  hand-crafted POST.
- `Please complete your registration before we proceed.` — the Register button was
  pressed while a tab still had an empty or invalid field. The page opens that tab,
  focuses the first field that failed, and raises a dialog in the middle of the screen
  over a dimmed page (OK, a click on the dimmed part, or Escape closes it) so the card
  behind it never moves; nothing is sent. The dialog is an opaque card, not a tinted
  strip, and it sits above the header bar so the whole page reads as blocked rather
  than as one message floating on top of the form. It stays until it is dismissed - it
  is an answer the user has to give, not a toast that expires while they are reading
  it - and focus moves to its OK button and returns to the field that failed.

## Where a message appears

The red line under a field sits inside that field's own group, directly under the
input, so it describes that field and moves nothing else: only the row that is
actually wrong gets taller. The register grid was built to absorb that. The card is
content-sized (`flex: 0 0 auto`) and every cell is `align-self: start`, so a row that
carries a message grows downwards and the page scrolls if the error state needs more
room, instead of the card squeezing its own fields. This replaced an earlier rule that
lifted every message out of the flow with `position: absolute; top: 100%`: it kept the
card at one height, and drew each sentence across the next row's label once two tabs
made the grid tight. The dialog above is drawn over the page rather than inside it, so
it never moves anything at all.

## Keeping the register page on one screen

The register card is the tallest page in the system, so it has three height tiers in
`assets/style.css`. Above 800px of viewport height it uses the roomy frame. From 800px
down to about 590px it tightens its own frame instead of scrolling: the thin system
strip and the site footer step aside (the header still carries Home and Log in), the
tab bar and buttons lose a few pixels, the field rows come closer together, and the
error line shrinks to fit the gap. Below that the page scrolls by design, because
nothing is ever hidden or cut off. Measured with headless Chrome: 624px of viewport
on a 1280x720 window and 672px on a 1366x768 window both report a document height
equal to the viewport, on both tabs and with twenty-one field errors showing.

## System and flow messages

| Situation | Exact message | Where |
|---|---|---|
| Any POST without a valid CSRF token | `Your session expired. Please try again.` | every form handler |
| Registration saved, OTP sent | the verification form says a 6-digit code was sent; the code expires in 3 minutes | `register.php` |
| Registration finished but hidden honeypot filled | `Registration received` — nothing is saved, and the bot is told nothing else | `register.php` |
| OTP code already used or unknown | `Please request a new code.` | `otp_verify()` |
| OTP older than 3 minutes | `This code has expired. Please request a new one.` | `otp_verify()` |
| OTP wrong 3 times | `Too many wrong attempts. Please request a new code.` | `otp_verify()` |
| OTP digits wrong | `The code is incorrect.` | `otp_verify()` |
| Resend too soon | `Please wait N seconds before resending.` | registration, log-in, reset |
| Resend limit reached | `You have reached the resend limit. Try again in 15 minutes.` | registration, log-in, reset |
| Resend succeeded | `A new code was sent to your email.` | registration, log-in, reset |
| OTP email purpose (register / log-in / reset) | subject and first line read `Verify your account`, `Your log-in code` or `Password reset code`, after the system name | `security.php` |
| Log-in: unknown username **or** wrong password | `Invalid username or password.` (the same sentence for both) | `login.php` |
| Log-in: fewer than 2 failures | the recovery link is not shown at all | `login.php` |
| Log-in: 2 failures reached | `Forgot Password? Reset Here` | `login.php` |
| Log-in while locked | the Log-in button and `Please register here` are both disabled | `login.php`, `security.js` |
| Log-in while the account is locked | `Too many failed attempts. Please wait N seconds.` | `login.php` |
| Log-in while the IP is blocked | `Too many failed attempts from your network. Please try again later.` | `login.php` |
| Log-in CAPTCHA wrong | `Please solve the CAPTCHA correctly.` (logged, but not counted as a failed log-in) | `login.php` |
| Pending log-in lost | `Please log in again.` | `login.php` |
| Pending log-in older than 10 minutes | `Your log-in code expired. Please start again.` | `login.php` |
| Forgot Password: CAPTCHA wrong | `Please solve the CAPTCHA correctly.` | `forgot_password.php` |
| Forgot Password: question step opened | `Choose the following question` (only that account's own questions are listed) | `forgot_password.php` |
| Forgot Password: question not chosen | `Please choose one of your security questions.` | `forgot_password.php` |
| Forgot Password: the two answer boxes differ | `Answers do not match.` | `forgot_password.php` |
| Forgot Password: wrong answer | `The answer is incorrect.` | `forgot_password.php` |
| Forgot Password: wrong answers exhausted | `Too many failed attempts. Please wait N seconds.` | `forgot_password.php` |
| Forgot Password: reset must restart | `Please start the reset again.` | `forgot_password.php` |
| Reset OTP accepted | `A 6-digit reset code was sent to your email.` | `forgot_password.php` |
| Change Password step opened without the reset | Step one of Forgot Password is shown instead; a POST that skips ahead says `Please start the password reset again.` | `forgot_password.php` |
| Change Password: boxes differ | `Mismatch Password.` | `forgot_password.php` |
| Change Password: matches the current or a recent password | `You cannot reuse a recent password.` | `forgot_password.php` |
| Change Password saved | `Successfully Change Password. You can log in now.` | `forgot_password.php` → log-in page |
| Idle too long | `You were logged out because you were inactive.` | log-in page after the session is wiped |
| Account verified | `Your account is verified. You can log in now.` | log-in page |
| Booking: a field is empty | `Please fill in all fields.` | `booking/book.php` |
| Booking saved | `Reservation successful! We will confirm your booking soon.` | `booking/book.php` |
| Booking could not be saved (database) | `Could not save the reservation. Please try again.` | `booking/book.php` |
| Registration could not be saved (database) | `Registration could not be completed. Please try again.` | `register.php` |
| Reservation update failed | `Could not update the reservation. Please try again.` | `admin/admin.php` (edit mode) |
| Any uncaught database failure | `A system error occurred. Please try again later.` (HTTP 500) | `includes/database.php` |
| Non-admin opens an admin page | HTTP 403, `Access denied` | `require_admin()` |
| Monitor script opened in a browser | HTTP 404, `Page Not Found.` | `scripts/monitor.php` |
| Any address that is not a page: a `.php` or `.js` typed into the address bar, `includes/`, `logs/`, `scripts/`, `database/`, `vendor/`, or a URL that does not exist | HTTP 404, `Page Not Found.` | `.htaccess` (`ErrorDocument 404` + rewrite rules; the `.js`/`.css` rule fires only when the request carries no `Referer`, which is how a typed address differs from a `<script>` tag — see Design Decisions §9) |

## Why the two log-in failures share one sentence

A wrong username and a wrong password return the identical string
`Invalid username or password.` on purpose. If the wording differed, anyone
could post a list of names and learn which ones are real, and then aim the
lockout and the brute force only at those. The failure is still recorded
truthfully in `activity_log` (`LOGIN_FAILED`, with the exact text the attacker
typed) where only an administrator can read it.
