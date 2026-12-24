# Business upgrade: progress

Branch `feature/business-upgrade` (local only, not pushed, not deployed). Continue from this file if the work is interrupted.

| # | Feature | Status |
|---|---|---|
| 1 | Two-factor authentication for staff | Done, tested |
| 2 | Quotation, invoice and money receipt PDFs | Done, tested |
| 3 | Dues and refunds | Done, tested |
| 4 | Online payment (SSLCommerz, bKash) | Not started |
| 5 | Automatic backup | Not started |
| 6 | SMS and WhatsApp updates | Not started |
| 7 | Tour packages | Not started |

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
