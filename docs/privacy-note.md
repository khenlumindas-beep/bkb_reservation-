# Privacy Note (RA 10173 — Data Privacy Act of 2012)

The system collects the minimum needed to run a verified court reservation:
who the player is, that they are old enough and a resident, that the account
belongs to them, and a record of what happens to the account. Under RA 10173 the
fields fall into two groups: **personal information** and **sensitive personal
information** (section 3(l) — information about an individual's health,
education, genetic or sexual life, or a government-issued identifier).

## Fields collected, and why

| Field | Group | Why the system needs it | How it is protected |
|---|---|---|---|
| `registration_id` (ID Number, e.g. 2026-0147) | Personal | Primary key. Identifies the player and stops the same person registering twice (`This ID Number is already registered.`). | Never shown to other users; owner sees it on `user/account.php`. |
| `username` | Personal | The name the player signs in with; unique so accounts cannot collide. | Compared with prepared statements; identical error message for wrong user and wrong password. |
| `password` | Credential (treated as sensitive) | Authenticates the player. | bcrypt hash with per-hash salt (`$2y$10$`), never stored or logged in plain text. |
| `first_name`, `middle_name`, `family_name`, `extension` | Personal | Names the reservation and lets the court marshal identify who is playing. | Validated, escaped on output; visible to the owner and on admin reservation pages. |
| `birthdate`, `age` | Personal | The system may only accept players who are 18 or older; age is derived from the birthdate on the server. | Owner-only on `user/account.php`; not displayed on public pages. |
| `purok_street`, `barangay`, `municipal_city`, `province`, `country`, `zip_code` | Personal | Residency check (the court is for residents of the barangay/city) and a postal address for official notices. | Owner-only; escaped wherever shown. |
| `email` | Personal | Destination for the registration OTP, the log-in OTP and the security alert emails — the only channel that reaches the real owner. | Unique, validated, lowercased; never shown to other users. |
| `jersey_number` | Personal (low sensitivity) | Identifies the player on the court sheet. | Owner and admin only. |
| `skill_level` | Personal (low sensitivity) | Describes the player's experience level so the court marshals can organise balanced matches. | Chosen from a fixed list; owner and admin only. |
| `emergency_contact` | Personal — belongs to **another person** | Contacted only if the player is injured on the court. The player is told to give this number with that person's knowledge. | Owner and admin only; never used for marketing or sign-in. |
| `gov_id` → `gov_id_enc` | **Sensitive personal information** (government-issued identifier) | Proves the account belongs to a real, identified person, as the handout requires for a verified player account. | AES-256-CBC with a random IV per value; the database holds ciphertext only; decrypted on `user/account.php` for the signed-in owner alone, never for admins. |
| `security_questions.answer1..3` | Personal (can reveal family/school details) | The fallback proof of identity when a player forgets the password. | bcrypt hash of the lowercased answer; never displayed back to anyone. |
| `otp_codes.code_hash` | Credential | The one-time code that proves control of the email address. | Hashed, single-use, expires in 5 minutes, wrong-attempt limit per code. |
| `activity_log`: `ip_address`, `user_agent`, `username_typed`, `event_type`, `created_at` | Personal (device and network identifiers) | Security monitoring: detecting brute force, lockouts, CSRF and bot registrations, and answering "who did what, from where". | Read-only page for admins; values escaped before display; no plain-text credentials in any row. |
| `consent_at` | Personal (proof of consent) | Records when the player accepted this notice, which is how consent is demonstrated under RA 10173. | Set once by the server at registration. |

## How the data is handled

- **Consent.** The registration form will not submit without ticking the Privacy
  Notice box (`You must agree to the Privacy Notice to register.`), and the
  timestamp is stored in `users.consent_at`. The notice the box links to is
  `privacy.php`.
- **Purpose limitation.** Each field above is used for the purpose listed and
  nothing else. The Government ID is not used to log in, the emergency contact
  is not used for announcements, and the address is not published.
- **Least privilege and access.** A player sees only their own record on
  `user/account.php`. Admins see reservations and the security dashboard, never a
  player's Government ID or security answers. Nobody can read a password or an
  answer, because only hashes are stored.
- **Storage and transfer.** Data lives in the local MySQL database on the
  demonstration machine. The only outside party is the SMTP provider (Google
  Workspace for `csucc.edu.ph`), which carries the OTP and alert emails and
  therefore sees the recipient address and the message body — no ID numbers, no
  passwords.
- **Retention.** The account and its reservation record are kept while the
  player uses the court. Security rows (`activity_log`, `security_flags`,
  `ip_blocks`) are kept only long enough to investigate an incident, then
  exported or removed by an administrator. `password_history` is trimmed to the
  three newest hashes on every change; `otp_codes` are useless after their
  five-minute expiry.
- **Security safeguards.** Prepared statements for every query, output escaping,
  CSRF tokens, bcrypt for passwords and answers, AES-256 for the Government ID,
  a private configuration file outside the web root, and no PHP/SQL error text
  shown to users.
- **Rights of the data subject.** A player may ask to see their record (already
  available on `user/account.php`), correct it, object to a use, or have the account
  erased. Requests go to the system administrator, who can edit reservations
  through the admin pages and remove an account on request. Erasure removes the
  user row, the security questions, the OTPs and the password history; the
  security log is retained because it is the record of security events, with the
  typed username and IP kept only as long as needed for an investigation.
- **Breach response.** If the database or the configuration file is exposed, the
  affected users are notified by email, the AES key and every password are
  rotated, and the incident is written into `security_flags` and the
  `activity_log`.

## What this note deliberately does not collect

No phone number is required for sign-in (only an emergency contact is stored), no
photo or ID image is uploaded — only the ID *number* — and there is no analytics,
tracking pixel or third-party script on any page. The only external resources are
the Google Fonts stylesheet and the favicon, neither of which receives player
data.
