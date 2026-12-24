# Business upgrade: progress

Branch `feature/business-upgrade` (local only, not pushed, not deployed). Continue from this file if the work is interrupted.

| # | Feature | Status |
|---|---|---|
| 1 | Two-factor authentication for staff | Done, tested |
| 2 | Quotation, invoice and money receipt PDFs | Not started |
| 3 | Dues and refunds | Not started |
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
