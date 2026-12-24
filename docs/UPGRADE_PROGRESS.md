# Business upgrade: progress

Branch `feature/business-upgrade` (local only, not pushed, not deployed). Continue from this file if the work is interrupted.

| # | Feature | Status |
|---|---|---|
| 1 | Two-factor authentication for staff | Done, tested |
| 2 | Quotation, invoice and money receipt PDFs | Done, tested |
| 3 | Dues and refunds | Done, tested |
| 4 | Online payment (SSLCommerz, bKash) | Built, tested with faked providers only, switched off |
| 5 | Automatic backup | Done. Restore proven on local MariaDB; no real off-server storage tested |
| 6 | SMS and WhatsApp updates | Built, tested with faked providers only, everything off. SMS provider not chosen yet |
| 7 | Tour packages | Done, tested. No real package was entered |

Baseline before any change: 1109 tests passed.

## 1. Two-factor authentication

- Fortify's own two-factor feature with confirmation and password confirmation. Secrets and recovery codes are stored encrypted.
- Required for `super-admin`, `admin` and anyone holding `users.manage`, `roles.manage`, `payments.record`, `payments.verify` or a refund permission. So `admission-consultant` needs it too, because that role records payments.
- Staff without it can sign in but reach only the setup page (also on public pages), sign-out, password confirmation and email verification.
- Turning it on, off, or a reset removes that person's API tokens. A staff token issued earlier is refused until 2FA is set up. The API login needs `two_factor_code`.
- Commands: `app:create-super-admin`, `app:reset-two-factor {email}`.
- `LoginAccountSeeder` does nothing outside local and testing, and `ProductionSeeder` no longer calls it. Existing accounts are not touched.
- `UserFactory` users have 2FA on by default; use `withoutTwoFactor()` for the other case.

**Owner must do:** change the password of any starter account on the live site (Launch Checklist shows them in red). Every admin needs an authenticator app on the day of deployment.

## 2. Quotations, invoices, money receipts

- Quotations and invoices share one table (`billing_documents`) and one workflow class (`BillingDesk`). Money receipts are in `money_receipts`, one per verified payment.
- A quotation gets its number when it is created, an invoice when it is issued, so deleted ideas leave no gaps. Nothing is ever deleted. The year in the number follows Dhaka time.
- "Make invoice" produces a draft invoice, so staff can check it before issuing.
- Reissuing cancels the old document, opens a corrected draft and moves the payments to the new invoice when that is issued.
- Staff without `student-applications.view-all` see documents they made, those of their assigned applications and (with enquiry access) those of service enquiries.
- New permissions: `billing.view`, `billing.manage` (admin, admission consultant, CRM staff), `billing.cancel` (admin).
- PDFs use mPDF with Hind Siliguri (SIL Open Font Licence, in `resources/fonts`). Bengali and English quotation, invoice and receipt PDFs were opened and looked at. A PDF sent to a customer is kept on the private disk `billing_documents`.
- Daily job `app:expire-quotations`. PDF making needs the PHP `gd` extension on the server.

**Owner must do:** enter the trade licence number in Admin > Business facts; the PDFs leave it out while it is empty.

## 3. Dues and refunds

- Total, paid, refunded and due are always worked out from verified payments and paid refunds (`InvoiceBalance`). No balance is stored.
- A payment recorded for an invoice also shows on the enquiry or application it belongs to. It cannot be more than what is still open, counting payments that wait for verification. Older payments stay unlinked and keep working.
- Refund steps: requested, approved or rejected, paid. The requester cannot approve, super admin included. Waiting and approved refunds already reserve their amount. An approved refund that was not paid can still be stopped.
- After a refund is paid the due goes up again by that amount. If the service itself was cancelled, cancel the invoice as well and nothing is due.
- New permissions: `refunds.request` (admin, admission consultant), `refunds.approve`, `refunds.pay` (admin). Seeing refunds needs `payments.view`.
- Checked on MariaDB 10.11 with six processes at once: 90 invoices got 90 continuous numbers, and refunds and part payments stopped below the limit. The three new migrations ran forwards, back and forwards again with data in the tables.

## 4. Online payment

**Tested only with faked provider answers. No real SSLCommerz or bKash call was made.**

- `PaymentGateways` reads any number of gateways from `config/payments.php`. Adapters: `SslCommerzGateway`, `BkashGateway`. A direct Nagad adapter can be added as another entry; today Nagad comes through the SSLCommerz page.
- Customers pay from My bills or a signed link (default 7 days), in full or by the part amount staff allow on the invoice. BDT only.
- The browser result is only a hint. The server asks the provider and compares reference, transaction number, amount and currency. A mismatch, a risky payment or a transaction number staff already typed in goes to "Needs review" and is not counted.
- A confirmed payment becomes a verified payment record (method `online_sslcommerz` or `online_bkash`) with a money receipt. Repeated and late messages change nothing.
- `app:recheck-online-payments` runs every five minutes and gives up after 25 hours.
- Provider refunds need the two-person approval first and are reserved before sending, so they cannot go out twice.
- Sandbox is the default. In production a sandbox gateway is never offered to customers, because test money would settle real invoices. Test the sandbox on a local or staging copy.
- The feature switch "payments" and all Duffel settings are unchanged. Invoice payments are switched on only with `SSLCOMMERZ_ENABLED` / `BKASH_ENABLED`.

Documentation limits:
- The SSLCommerz documentation site refused automated reading. Endpoints and fields come from the official SSLCommerz libraries on GitHub. Not confirmed: the exact shape of the transaction lookup answer and the words for a finished refund. So a lookup result is always checked again with the validation API, and staff mark an SSLCommerz refund as paid after looking in the merchant panel.
- bKash documents only the sandbox address. The live address must come from bKash (`BKASH_LIVE_BASE_URL`).
- The bKash pages disagree on whether the token needs a "Bearer" prefix. The bare token is sent; `BKASH_AUTHORIZATION_PREFIX=Bearer` changes that.

**Owner must supply:** SSLCommerz store ID and store password (sandbox, then live), Nagad activated on that merchant account; bKash username, password, app key, app secret (sandbox, then live) and the live address. SSLCommerz IPN address: `https://eagleglobalhub.com/api/webhooks/payments/sslcommerz`.

## 5. Automatic backup

- `app:backup` (daily 02:30 Dhaka, or "Back up now" through the queue) uses `spatie/laravel-backup` 10.3.3. One procedure: `docs/BACKUP_RESTORE.md`.
- All of `storage/app/private`, `storage/app/public` and the database, AES-256. No password, no archive; this also holds for the package's own command.
- 14 daily, 8 weekly, 12 monthly. Alerts by email for a failed, missing or old backup.
- Admin › Backups for admins; only a super admin can start one. No restore in the browser. Also shown in API & Integrations and the launch checklist.
- `app:backup-restore-test` restored a real MariaDB dump into a separate database (77 tables, 525 rows) and refused the live name, a wrong password and a missing database.
- Only the S3 driver was added (`league/flysystem-aws-s3-v3`). SFTP needs `league/flysystem-sftp-v3`, which was not approved.
- This computer has no `mysqldump` or `sqlite3` program, so "Back up now" fails here with the normal SQLite database. The test used a temporary portable MariaDB.

**Owner must supply:** an S3-compatible bucket outside the server with its key, secret, region and endpoint; a long archive password kept in a password manager; an empty database for the restore test on the server.

## 6. SMS and WhatsApp updates

**Tested only with faked provider answers. No real SMS or WhatsApp message was sent.**

- `CustomerMessageObserver` reacts to saved enquiries, flight enquiries, applications, appointments, quotations, invoices, money receipts and refunds, after the database commit. Every error is swallowed there, so a message can never stop a payment or a status change. `app:send-due-reminders` (10:30 Dhaka) reminds once, 3 days before the due date.
- Admin › SMS and WhatsApp: each event and channel on or off, Bengali and English SMS text, WhatsApp template name, delivery log. Everything is off by default. Admins change it; CRM staff can look.
- Consent: website forms now say "This includes phone calls, email, SMS and WhatsApp", and ticking the box records consent for that number. **Older customers have no recorded consent and receive nothing** until they send a new form, switch it on in their account, or staff record it on the enquiry, application or invoice page. An agent's referral does not count as consent.
- Opt-out: a short link in every message, and My bills › SMS and WhatsApp updates. Only the customer can undo an opt-out.
- No duplicates: one log row per update with a unique key. At most three tries, only when the provider surely did not take the message. A timeout is not tried again.
- The log holds a masked number and no text. Phone numbers for consent are stored as a keyed hash, and the queue payload is encrypted. At most 10 messages a day per number; names with links are replaced.
- SMS goes to Bangladeshi mobiles only.
- Also fixed: between midnight and 6 am in Dhaka, staff could not record a payment with today's date, because the check used the UTC day.

**Pending:** the SMS provider's own request format. `HttpSmsSender` sends an HTTPS POST with configurable field names and success answer; that must be checked against the documentation of the provider the owner chooses.

**Owner must supply:** the SMS provider with its address, API key, sender ID and documentation; a Meta business account with `WHATSAPP_TOKEN`, `WHATSAPP_PHONE_NUMBER_ID` and approved templates in Bengali and English. The admin page lists the template names and the order of their values.

## 7. Tour packages

- Public pages: `/tour-packages` (filters: destination, length, highest price) and one page per package. The live tour search stays at `/tours`.
- Admin › Tour packages: short form first, the rest under "More options". Days can be added, removed and moved. "Duplicate package" copies the plan and makes its own copies of the photos, as a draft.
- Prices are in BDT. Publishing needs a price and a summary. Drafts are hidden from the list, search, sitemap and menus; staff have a preview. The menu item appears by itself with the first published package.
- "Book or enquire" makes a `ServiceEnquiry` that keeps the package name and prices of that moment, also after the package changes or is deleted. The page says it is a request, not a confirmed booking.
- "Make quotation" / "Make invoice" on the enquiry makes the draft in one click (adults and children as separate items) and opens the draft that already exists instead of making a second one. If there is no child price, staff fill in the form.
- New permissions: `tour-packages.view`, `tour-packages.manage` (admin, CRM staff, content editor; the SEO manager can only look).

**Owner must supply:** the real packages, prices and photos.

## Final checks (25 December 2026)

- Whole test suite: 1208 tests passed, none failed (1109 before this work).
- `npm run build` and Pint: no errors.
- MariaDB 10.11 with data: all new migrations back and forward again; users, payments, enquiries, permissions and menus unchanged.
- Browser (Edge, 1366 and 390 pixels wide) as super admin, admin, CRM staff, SEO manager, customer and guest. 2FA setup and login with a code worked. Forbidden pages answered 403.
- Full path in the browser: package, enquiry, quotation, customer accepts, invoice, part payment, dues, full payment, money receipt, refund with a second person.
- Fixed on the way: tick boxes in admin forms, visible links in My bills, and payment and refund times now follow the Dhaka clock.

## Before going live

1. Back up the live database first, then deploy and run the migrations.
2. Run `php artisan db:seed --class=ProductionSeeder --force`: it adds the new permissions and the menu item and keeps permissions already granted.
3. The scheduler (every minute) and the queue worker must run; payments, backups, reminders and messages need them.
4. PHP needs `gd`, `zip` and `mbstring`; the server needs `mysqldump`/`mariadb-dump` for backups.
5. Admins are asked to set up 2FA at their next sign-in. Emergency reset: see section 1.
6. Change any starter password that the launch checklist shows.
