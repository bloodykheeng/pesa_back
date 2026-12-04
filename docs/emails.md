# Emails: how they go out, the per-account switch, and why bounces matter

## How an email goes out

Every email is queued (`App\Mail\ViewMail` for the Blade templates, `App\Services\AccountEmails` for account emails)
and sent by the worker (Supervisor `api.elevatepesa.com-worker`) through MailDog: `MAIL_HOST=mail.maildog.io`, port
587, STARTTLS, mailbox `admin@elevatepesa.com` (settings and password in `../deployment/contabo/`, never in git).
A failed send shows in Settings › Queues with the error.

What sends email today: password reset links, account emails (welcome, password changed, made inactive), the
"New Order Submitted" alert to every Admin, and messages to customers sent with email.

## The switch: "Send emails to this account" (since 5 Dec 2026)

`users.receives_emails`, on by default, set in Customers & staff › Edit account. Off: the account gets **no email at
all** (password resets included); bell alerts in the dashboard and pushes in the app still reach it.

It is enforced in one place, `App\Mail\SkipMutedRecipients`, a listener on Laravel's `MessageSending` (registered in
`AppServiceProvider`): just before any email leaves, queued ones in the worker included, recipients whose account has
emails off are dropped; with nobody left the email is not sent. So every email, present and future, honours it, and a
failed job retried later cannot reach a muted address. Each drop is logged at info level ("Email not sent to accounts
with emails switched off"). Tests: `tests/Feature/Admin/MutedEmailsTest.php` (real array mailer, not `Mail::fake`,
which skips the event).

## Why: bounces get the mailbox blocked

From 29 Nov 2026 every email failed with `535 5.7.8 authentication failed`, with a password nobody had changed. The
MailDog panel showed why: between 21 Nov and 4 Dec 8 of 17 emails bounced (47%), 8 of 10 to Gmail ("550 5.1.1 The
email account that you tried to reach does not exist"). Mail services lock a mailbox whose bounce rate is that high
(normal is under 5%). The bounces: the "New Order Submitted" alert to the seeded admin's placeholder
`johndoe@gmail.com` on every order, and welcome emails to customers who signed up with made-up addresses
(`francis@gmail.com`, `julias@gmail.com`, `asimwe1@gmail.com`...).

So: switch emails off for any account whose address bounces (MailDog › Email Logs, filter Bounced), and never seed a
staff account with an address nobody owns.
