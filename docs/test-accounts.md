# Test Accounts

Three accounts are seeded in `database/court_reservation_db.sql`. All three are
already **email-verified**, so the demo can go straight to log-in (the log-in OTP
still arrives, because that is a separate code). All three point at one mailbox —
`eunice.lorenzo@csucc.edu.ph` — which is the mailbox to keep open on demo day,
because every code for every demo account lands there.

| Role | ID Number | Username | Password | Inbox |
|---|---|---|---|---|
| Admin | `2026-9001` | `admindemo` | `BkbAdmin2026!` | `eunice.lorenzo@csucc.edu.ph` |
| User | `2026-9002` | `playerdemo1` | `BkbPlayer2026!` | `eunice.lorenzo@csucc.edu.ph` |
| User | `2026-9003` | `playerdemo2` | `BkbPlayer2026!` | `eunice.lorenzo@csucc.edu.ph` |

Security questions (the three the seed gives: Q6, Q1, Q3) and the answers for
all three accounts:

| Question | Answer |
|---|---|
| Q6 — What was the first song you learned by heart? | `bahay kubo` |
| Q1 — What was the name of your first pet? | `bantay` |
| Q3 — Who was your favorite teacher in high school? | `cruz` |

Answers are stored as bcrypt hashes of the lowercased text, so `Bahay Kubo` or
`BAHAY KUBO` also works on the Forgot Password page.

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
recent password." demonstrable on the Change Password page.

## If a password is changed during rehearsal

The seeded passwords only work until someone uses Change Password. To get back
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
