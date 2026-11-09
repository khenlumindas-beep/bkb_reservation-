# Test Accounts

> **The live database is empty on purpose.** Every table was cleared on
> 9 November 2026 so the final run starts from nothing and the first ID Number
> typed is a real student number. The accounts below are therefore not in MySQL
> right now — they live inside `database/court_reservation_db.sql`, and importing
> that file puts them back exactly as described here.

## Standing account in the live database

The live database holds one account, created after the reset so the dashboard can
be opened on demo day:

| Role | ID Number | Username | Password | Email |
|---|---|---|---|---|
| Admin | `2023-0206` | `khen.lumindasa` | `Khen@Bkb2026` | `khen.lumindas@csucc.edu.ph` |

It is **email-verified**, its three questions are the seed's Q7, Q2 and Q4 with the
answers below, and it has one row in `password_history`. The row was written
directly in MySQL (section 13.1 says the admin is never made through the form), so
its username carries a dot that the registration rule would refuse. Because it
already owns `2023-0206`, that ID Number is registered — when you demonstrate the
registration form, use a different genuine student number.

Three demo accounts are kept in `database/court_reservation_db.sql`. After that
dump is imported all three are present and already **email-verified**, so the
demo can go straight to log-in (the log-in OTP still arrives, because that is a
separate code). All three point at one mailbox —
`eunice.lorenzo@csucc.edu.ph` — which is the mailbox to keep open on demo day,
because every code for every demo account lands there.

| Role | ID Number | Username | Password | Inbox |
|---|---|---|---|---|
| Admin | `2026-9001` | `admindemo` | `BkbAdmin2026!` | `eunice.lorenzo@csucc.edu.ph` |
| User | `2026-9002` | `playerdemo1` | `BkbPlayer2026!` | `eunice.lorenzo@csucc.edu.ph` |
| User | `2026-9003` | `playerdemo2` | `BkbPlayer2026!` | `eunice.lorenzo@csucc.edu.ph` |

Security questions (the three the seed gives: Q7, Q2, Q4) and the answers for
all three accounts:

| Question | Answer |
|---|---|
| Q7 — What was the name of your elementary school? | `san jose elementary` |
| Q2 — Who was your best friend in elementary school? | `mark` |
| Q4 — What is your mother's maiden first name? | `cruz` |

Answers are stored as bcrypt hashes of the lowercased text, so `San Jose Elementary`
or `SAN JOSE ELEMENTARY` also works on the Forgot Password page.

## Starting from the empty database (the real run)

With the tables cleared, the first thing to do is register with a genuine
student number:

1. Open `auth/register.php` and type your own ID Number, for example
   `2024-0113`. The three questions are the seed's Q7, Q2 and Q4, and the
   password must be at least 10 characters.
2. Confirm the code that arrives by email.
3. That account is an ordinary user. To give it the dashboard as well, promote
   it once:

   ```sql
   UPDATE users SET role = 'admin' WHERE username = 'your-username';
   ```

   Registration always writes `user`; the column accepts `user` or `admin`.

Nothing about the seed has to be entered by hand, and no row has to exist first:
the limits 10 / 6–17 / 26 / 15-30-60 / 3 / 5 / 14 and the questions Q7, Q2, Q4 are
already in force on the empty database, because they are computed from the
student number in the configuration.

## What each account is for

- **admindemo** — signs in and opens **Dashboard** (security monitoring) and
  **Reservations** (edit/confirm/cancel). This is the account that shows the
  activity log, the failed-attempt counters and the monitoring flags.
- **playerdemo1** — the ordinary player: books a court, opens **My account** and
  sees the Government ID decrypted to `2345-6789-0012` (nobody else's page shows
  it), and is the account used to demonstrate lockout and Forgot Password.
- **playerdemo2** — a second ordinary player, so the demo can show that one
  player's page never reveals another player's data.

All three have two entries in `password_history`
(`OldDemoPass1!`, `OldDemoPass2!`), which is what makes "You cannot reuse a
recent password." demonstrable in the Change Password step of Forgot Password.

## If a password is changed during rehearsal

The seeded passwords only work until someone completes a password reset. To get back
in, use **Forgot Password** with the account's username and the answers above, or
re-import the dump:

```
mysql -u root court_reservation_db < database/court_reservation_db.sql
```

## Other rows in the dump

The dump also keeps older test accounts (`admin`, `player01`, `juantest`) and the
reservation/flag/OTP rows created while the project was being built. They exist
to satisfy the "at least 5 test records per table" requirement — their inboxes
are `example.com` placeholders, so they cannot complete a log-in OTP and are not
part of the demo.
