# Business upgrade: progress

Branch `feature/business-upgrade` (pull request into `main`, not deployed). Continue from this file if the work is interrupted.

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

# Prompt 2: easier dashboard

## Step 1: what is there today

Roles: SA super admin, A admin, AC admission consultant, VO visa officer, CRM CRM staff, CE content editor, SEO SEO manager. Agents and customers have no page here. The roles come from the route rules and `RolePermissionSeeder`; the live site may have extra permissions granted by hand.

### Admin pages and the roles that can open them

| Page | Roles |
| --- | --- |
| `/admin/access-test` | SA A |
| `/admin/activity-logs` | SA |
| `/admin/affiliates` | SA A |
| `/admin/affiliates/create` | SA A |
| `/admin/affiliates/{affiliate}` | SA A |
| `/admin/affiliates/{affiliate}/edit` | SA A |
| `/admin/agents` | SA A |
| `/admin/agents/create` | SA A |
| `/admin/agents/{agent}` | SA A |
| `/admin/agents/{agent}/edit` | SA A |
| `/admin/appointments` | SA A AC VO CRM |
| `/admin/backups` | SA A |
| `/admin/billing/documents/{document}` | SA A AC CRM |
| `/admin/billing/documents/{document}/edit` | SA A AC CRM |
| `/admin/billing/{type}` | SA A AC CRM |
| `/admin/billing/{type}/create` | SA A AC CRM |
| `/admin/bookings` | SA A |
| `/admin/bookings/{booking}` | SA A |
| `/admin/business-facts` | SA |
| `/admin/categories` | SA A |
| `/admin/contact-directory` | SA A CE |
| `/admin/content` | SA A CE SEO |
| `/admin/content-approvals` | SA |
| `/admin/content/create` | SA A CE |
| `/admin/content/{entry}/edit` | SA A CE |
| `/admin/content/{entry}/preview` | SA A CE |
| `/admin/courses` | SA A AC |
| `/admin/courses/{course}/edit` | SA A |
| `/admin/currencies` | SA A |
| `/admin/destinations` | SA A CE |
| `/admin/destinations/create` | SA A CE |
| `/admin/destinations/{destination}/edit` | SA A CE |
| `/admin/destinations/{destination}/listings/{listing}/edit` | SA A CE |
| `/admin/dues` | SA A AC CRM |
| `/admin/eligibility-rules` | SA A AC |
| `/admin/eligibility-rules/{rule}/edit` | SA A |
| `/admin/features` | SA |
| `/admin/flight-enquiries` | SA A |
| `/admin/flight-enquiries/{enquiry}` | SA A |
| `/admin/forums` | SA A CRM CE |
| `/admin/homepage` | SA A |
| `/admin/institutions` | SA A |
| `/admin/institutions/create` | SA A |
| `/admin/institutions/{institution}` | SA A |
| `/admin/institutions/{institution}/edit` | SA A |
| `/admin/integrations` | SA |
| `/admin/languages` | SA A |
| `/admin/launch-checklist` | SA A |
| `/admin/legal-documents` | SA A |
| `/admin/master-data` | SA A |
| `/admin/media` | SA A CE SEO |
| `/admin/menus` | SA A |
| `/admin/menus/create` | SA A |
| `/admin/menus/{item}/edit` | SA A |
| `/admin/messages` | SA A CRM |
| `/admin/messages/log` | SA A CRM |
| `/admin/news-ticker` | SA A CE SEO |
| `/admin/news-ticker/create` | SA A CE |
| `/admin/news-ticker/{newsItem}/edit` | SA A CE |
| `/admin/offers` | SA A CE SEO |
| `/admin/offers/create` | SA A CE |
| `/admin/offers/{offer}/edit` | SA A CE |
| `/admin/online-payments` | SA A AC |
| `/admin/payments` | SA A AC |
| `/admin/payments/create` | SA A AC |
| `/admin/payments/{payment}` | SA A AC |
| `/admin/refunds` | SA A AC |
| `/admin/refunds/{refund}` | SA A AC |
| `/admin/reports` | SA A |
| `/admin/reviews` | SA A CE SEO |
| `/admin/rewards` | SA A |
| `/admin/role-test` | SA A |
| `/admin/roles` | SA A |
| `/admin/roles/create` | SA |
| `/admin/roles/{role}` | SA A |
| `/admin/roles/{role}/edit` | SA |
| `/admin/seo` | SA A SEO |
| `/admin/service-destinations` | SA A CE |
| `/admin/service-enquiries` | SA A CRM |
| `/admin/service-enquiries/{enquiry}` | SA A CRM |
| `/admin/settings` | SA A |
| `/admin/settings/manage` | SA A |
| `/admin/student-applications` | SA A AC VO |
| `/admin/student-applications/students/{student}/create` | SA A AC VO |
| `/admin/student-applications/{application}` | SA A AC VO |
| `/admin/student-applications/{application}/documents/{document}` | SA A AC VO |
| `/admin/student-enquiries` | SA A AC CRM |
| `/admin/student-enquiries/{enquiry}` | SA A AC CRM |
| `/admin/students` | SA A |
| `/admin/students/create` | SA A |
| `/admin/students/{student}` | SA A |
| `/admin/students/{student}/edit` | SA A |
| `/admin/study-destinations` | SA A CE SEO |
| `/admin/study-destinations/{studyDestination}/edit` | SA A CE |
| `/admin/system-logs` | SA |
| `/admin/team` | SA A CE SEO |
| `/admin/team/create` | SA A CE |
| `/admin/team/{teamMember}/edit` | SA A CE |
| `/admin/tour-packages` | SA A CRM CE SEO |
| `/admin/tour-packages/create` | SA A CRM CE |
| `/admin/tour-packages/{tourPackage}/edit` | SA A CRM CE |
| `/admin/tour-packages/{tourPackage}/preview` | SA A CRM CE SEO |
| `/admin/translations` | SA A CE SEO |
| `/admin/upcoming-success` | SA A AC VO |
| `/admin/users` | SA A |
| `/admin/users/create` | SA A |
| `/admin/users/{user}` | SA A |
| `/admin/users/{user}/edit` | SA A |

### Forms, their fields and what the browser requires

The count is of different field names in the page file. A repeated row or a list built in a loop counts once.

| Form | Fields | Required now | All fields |
| --- | --- | --- | --- |
| homepage/index | 36 | site_name, hero_title, seo_title, seo_description | site_name, site_tagline, logo, phone, email, address, hours, footer_description, …_url, destination_autoplay_interval, show_…, hero_eyebrow, hero_image, hero_title, hero_accent, hero_subtitle, hero_side_text, …_title, …_subtitle, app_title, app_subtitle, google_play_url, app_store_url, newsletter_title, newsletter_subtitle, journey_title, journey_background, journey_copy, seo_title, seo_description, canonical_url, robots, og_title, og_image, og_description, twitter_card |
| study-destinations/form | 33 | slug | slug, name_in_sentence, name_bn_locative, name_bn, hero_title, hero_title_bn, intro, intro_bn, hero_media_id, hero_alt, hero_alt_bn, intakes, intakes_bn, visa_name, visa_name_bn, visa_authority, visa_authority_bn, processing_time, processing_time_bn, processing_source_url, processing_source_label, currency_code, bdt_rate, bdt_rate_checked_on, items[…][…][body], items[…][…][body_bn], items[…][…][amount], items[…][…][title], items[…][…][title_bn], items[…][…][source_url], items[…][…][source_label], items[…][…][needs_verification], items[…][…][remove] |
| content/form | 30 | title, slug, sort_order | title, slug, category, sort_order, summary, body, title_bn, summary_bn, body_bn, country_id, location, contact_phone, contact_email, website_url, latitude, longitude, cover_media_id, gallery_media_ids[], source_urls_text, intake, consent_reference, consent_recorded_at, related_destination_ids[], related_entry_ids[], review_status, last_verified_at, review_notes, seo_title, seo_description, canonical_url |
| tour-packages/form | 30 | title, destination, days | title, destination, days, nights, price_adult, cover_image, summary, items[days][…][title], items[days][…][description], items[days][…][title_bn], items[days][…][description_bn], price_child, seats, included, not_included, terms, items[departures][…][date], remove_images[], gallery_images[], title_bn, destination_bn, summary_bn, included_bn, not_included_bn, terms_bn, slug, meta_title, meta_description, cover_image_alt, sort_order |
| destinations/form | 25 | name, country_id, sort_order | name, slug, country_id, name_bn, region, category, sort_order, summary, summary_bn, description, description_bn, best_time_to_visit, how_to_get_there, travel_tips, latitude, longitude, meta_title, meta_description, cover_image, cover_image_alt, gallery_image, gallery_alt, recommended_ids[], is_featured, is_published |
| menus/form | 16 | label_en, icon, sort_order | label_en, label_bn, parent_id, link_type, route_target, external_url, fragment, description_en, description_bn, icon, feature, visibility, roles[], sort_order, open_in_new_tab, is_active |
| billing/form | 15 | customer_name | customer_name, customer_phone, customer_email, items[lines][…][description], items[lines][…][quantity], items[lines][…][unit_price], …, service, discount, service_charge, vat_rate, locale, currency, customer_address, terms |
| rewards/index | 13 | name, customer_email, points, reason | name, slug, starts_on, ends_on, points_expire_after_days, description, earning_rules, terms, is_published, reward_program_id, customer_email, points, reason |
| student-applications/show | 12 | status, document_type, document, scheduled_at, body | status, student_note, internal_note, internal_notes, review_note, document_type, document, scheduled_at, mode, staff_user_id, location_or_link, body |
| institutions/_form | 11 | name | name, email, phone, website_url, logo_media_id, registration_number, country_id, status, address, notes, is_public |
| legal-documents/index | 11 | title, document_type, issuer, original_pdf, confirm_official_source, confirm_redacted_copy | title, document_type, issuer, reference_number, issued_at, expires_at, original_pdf, redacted_pdf, remove_redacted_copy, confirm_official_source, confirm_redacted_copy |
| agents/_form | 10 | name, email, status | name, email, phone, company_name, partner_type, website_url, registration_number, country_id, status, notes |
| affiliates/_form | 9 | name, email, referral_code, status | name, email, phone, organization_name, referral_code, website_url, country_id, status, notes |
| contact-directory/index | 9 | label, phone | label, phone, contact_name, department, availability, sort_order, is_active, is_public, kind |
| courses/_fields | 9 | institution_id, name | institution_id, name, study_level, subject, duration_months, tuition_note, tuition_fee_myr, source_url, is_active |
| destinations/_listing-fields | 9 | type, name, sort_order | type, name, area, price_range, description, website_url, map_url, sort_order, is_published |
| eligibility-rules/_fields | 9 | study_level, sort_order | study_level, qualifications[], min_gpa, min_english, max_gap_years, sort_order, note_en, note_bn, is_active |
| offers/form | 9 | title, sort_order, summary | title, slug, service, sort_order, valid_from, valid_until, summary, terms, is_published |
| students/_form | 9 | first_name, last_name, email, reference_code | first_name, last_name, email, phone, reference_code, date_of_birth, country_id, status, notes |
| appointments/index | 7 | none | days[], start, end, slot_minutes, days_ahead, notice_hours, modes[] |
| news-ticker/form | 7 | text | text, text_bn, url, badge, starts_at, ends_at, is_published |
| payments/create | 7 | amount, currency, method, paid_on, purpose | amount, currency, method, paid_on, payer_reference, purpose, receipt |
| student-applications/_fields | 7 | destination_country_id | destination_country_id, institution_id, course_id, course_intake_id, course_name, intake, assigned_consultant_id |
| team-members/form | 7 | name, role_title, sort_order | name, role_title, sort_order, photo, remove_photo, bio, is_published |
| media/index | 6 | image, alt_text | image, collection, alt_text, caption, sort_order, is_published |
| refunds/show | 6 | provider_note, method, paid_on | review_note, provider_note, method, paid_on, payment_reference, proof |
| appointments/_update | 5 | scheduled_at | scheduled_at, mode, staff_user_id, location_or_link, status |
| forums/index | 5 | name | visibility, requires_approval, is_active, name, description |
| messages/index | 5 | none | sms, whatsapp, bn, en, template |
| payments/show | 5 | amount, method, reason | status, verification_note, amount, method, reason |
| seo/index | 5 | from_path, to_url | title, description, from_path, to_url, status_code |
| student-enquiries/show | 5 | none | status, assigned_to_user_id, email, follow_up_at, internal_notes |
| users/create | 5 | name, email, role, password, password_confirmation | name, email, role, password, password_confirmation |
| users/edit | 5 | name, email, role | name, email, role, password, password_confirmation |
| news-ticker/index | 4 | none | news_enabled, news_speed, news_label, news_label_bn |
| content/approvals | 3 | confirm_reviewed, confirm_sources, reason | confirm_reviewed, confirm_sources, reason |
| features/index | 3 | none | enabled, …, message |
| flight-enquiries/show | 3 | none | status, quoted_total_bdt, admin_notes |
| service-enquiries/show | 3 | none | status, assigned_to_user_id, internal_notes |
| translations/index | 3 | none | locale, search, value |
| billing/show | 2 | cancel_reason | online_part_amount, cancel_reason |
| courses/edit | 2 | starts_on | starts_on, application_deadline |
| courses/index | 2 | none | search, institution |
| menus/index | 2 | none | header_tagline, header_tagline_bn |
| roles/create | 2 | name | name, permissions[] |
| roles/edit | 2 | name | name, permissions[] |
| service-destinations/index | 2 | country_id | sort_order, country_id |

### Menu (approved by the owner on 25 December 2026)

- **Overview:** Dashboard, Approvals, Reports
- **Customers & Enquiries:** Service enquiries, Flight enquiries, Bookings, Agents, Affiliates, SMS and WhatsApp, Forums, Rewards
- **Study Abroad:** Student enquiries, Students, Applications, Appointments, Institutions, Courses & intakes, Eligibility rules, Study destinations, Upcoming success
- **Travel & Tours:** Tour packages, Destinations, Offers, Services & countries
- **Finance:** Quotations, Invoices, Dues, Payments, Online payments, Refunds
- **Website:** Homepage, Website content, Media library, Menus & branding, Business facts, Contact directory, Team, News ticker, Reviews, Legal documents, SEO & redirects, Translations
- **System:** Users, Roles & permissions, Settings, Feature control, API & integrations, Backups, Activity logs, System logs, Launch checklist, Lists: countries, currencies, languages, categories

Every page stays and keeps its address. Categories, currencies, countries and languages become one "Lists" entry with tabs. Homepage gets its own menu entry.

New role `finance`: quotations, invoices, dues, payments, online payments, refunds, receipts. It may record and verify payments and ask for, approve and pay refunds, but never both steps of the same record. Two-factor authentication is required.

Sample short form (Destinations, 25 fields): 5 shown first (name, region, category, photo, summary; only the name is required for a draft), 20 in closed groups: More options 8, Bengali 3, Photos 3, SEO 3, Publishing 3.

Owner's two rules with the approval:

1. A refund above a limit can be approved only by a super admin. The limit is a setting (`finance.refund_super_admin_limit`, 50,000 BDT until it is changed). Refunds in another currency always go to a super admin, and nobody approves their own request.
2. The menu names exist in English and Bengali. The menu shows the chosen language, the other language is the tooltip, and the quick search finds both.

## Step 2: menu and role dashboards

- Seven sections that open and close and are remembered, current page marked, drawer on phones, quick search with English and Bengali words. Menu, search and dashboards read the route middleware (`App\Services\Admin\AdminAccess`), so they always follow the server rules.
- One dashboard for each staff role with real numbers inside that person's data access, each linked to the matching list. People with several roles can switch.
- Customer and agent portals stay separate pages; the customer dashboard and account page were shortened and translated, and placeholder entries without a page behind them were removed.

## Step 3: short forms

All larger admin forms use `resources/views/components/admin/form/*`: few fields first, closed groups that open on an error, typed text kept, a warning before leaving, upload or library photo inside the form, "Save as draft", "Duplicate" and quick edit in the lists. Homepage, study destinations and business facts save section by section.

| Form | Fields before | Shown first now | Needed for a first save |
|---|---|---|---|
| Homepage | 36 | 5 (one section) | 1 |
| Study destination | 33 | 4 (one section) | 0 (a draft) |
| Website content: FAQ | 30 | 2 | 2 |
| Website content: other types | 30 | 4 to 6 | 1 to 2 |
| Tour package | 30 | 6 | 3 (5 to publish) |
| Destination | 25 | 5 | 1 (2 to publish) |
| Menu item | 16 | 3 | 2 |
| Invoice, quotation | 15 | 6 | 4 |
| Reward programme | 13 | 3 | 1 |
| Institution, legal document | 11 | 4 | 2 to 3 |
| Agent | 10 | 4 | 2 |
| Affiliate, contact, offer, course, student | 9 | 4 | 1 to 3 |
| Payment | 7 | 5 | 3 |

## Step 4: the whole website can be edited

### How it works

Almost every public text already went through the translation system, so **Admin › Website pages** is an editor on top of it and not a second content system:

- `App\Services\Content\PageCatalog` lists the pages and reads their texts, sections, photos and button links from the Blade files.
- Publishing saves texts as translation overrides (the same ones as Admin › Translations) and sections, photos and links in the settings group `pages`. An empty field is the built-in text.
- `page_revisions` keeps one draft and the last 20 versions of each page. `?page_preview=<page>` shows the draft, to staff with `content.manage` only.
- HTML is removed when saving and all output is escaped. Links must be `#part`, `/page` or `https://`. Values such as `:phone` must stay in a text.
- "Edit this page" on the public pages is visible only to staff who may edit them.

### What was written in code, and where it is edited now

| Where | Texts | Photos | Other |
|---|---|---|---|
| Header, footer, phone buttons, enquiry forms | Website pages | logo: Homepage | links: Menus; phone, address, social: Homepage and Business facts |
| Homepage | Website pages | Website pages (hero) | service cards: Menus; steps: page section `how-it-works`; costs and numbers: Business facts; FAQ: Website content |
| About, Why us | Website pages, page sections | Website pages, Team, Media library | numbers and licence: Business facts |
| Support, B2B, search, map, mobile app, offers, reviews, rewards, forums, articles | Website pages | in each item | items in their own lists |
| Study in Malaysia, Study in Singapore | Website pages | Website pages | costs: Business facts; courses, institutions, guides in their lists |
| Other study countries | Study destinations; shared headings: Website pages | Study destinations | |
| Guides, institutions, course finder, eligibility, cost calculator, appointment | Website pages | Website pages (top photo) | rules, courses and opening hours in their lists |
| Every service page (visa, flights, hotels, tours, work visa …) | Website pages, one entry for each service | none | fees: Business facts; countries: Services & countries |
| Tour packages, Explore Bangladesh | Website pages for headings, the items in their forms | items | |
| Privacy, Terms | Website pages, or one long text as page section `privacy-policy` / `terms` | none | |
| Search title and description | SEO & redirects, Website pages | Homepage (sharing photo) | |

### What stays in code, and why

- Validation, security, payment and login messages: a wrong edit could mislead a customer or hide a problem.
- The signed-in flight, hotel and tour search and booking steps, and booking records: they describe what the provider returned and are shown only while a provider is live.
- Customer and agent portal labels: they can be changed under Translations.
- Order of the top of a page and of enquiry forms: they always stay, so a visitor can always send an enquiry.
- Structured data for search engines: it is made from the edited facts.

### Sample data

Visitors could not see sample hotels, tours or prices before (without a live provider they get the enquiry page). The unused sample hotels, sample tours, sample visa answers and the "Demo Preview" texts were removed from the code as well. The hotel room and guest steps keep their sample layout only on a local computer.

## Final checks of prompt 2

Checked in a real browser (Edge, 1366 and 390 px) on a separate MariaDB test database:

- All roles sign in, land on their own dashboard, and every page of their menu opens (no errors, no sideways scrolling on phones).
- One tour package, FAQ, offer, destination, study destination, success story, photo and invoice were made through the short forms.
- One text was changed on every page listed in Admin › Website pages, published, seen on the public page and put back.

Found and fixed on the way:

- `/tour-packages` failed for signed-in staff once a package was published: "Edit this page" picked up records from the list. It now uses only the record in the address.
- The Google Play and App Store links were saved in one settings group and read from another, so the Mobile app page never opened.
- The headings of the article lists, the cards on Travel services, the "Where to stay" headings and the lower footer links were missing in the page editor.
- The editor now says when a page has nothing published yet and visitors are sent to the homepage.
- The invoice form says that a phone number or an email is needed. The photo picker opens in the middle.

# Prompt 3: check of the whole website (25 December 2026)

Everything ran on a separate MariaDB test database with test data. SMS and payment providers were local fakes and emails went to a log file. **Nothing was tested with a real provider or on the live server.**

## Bugs found and fixed

| How serious | Bug | Cause | Fix | Test |
|---|---|---|---|---|
| High | Published security warnings: 155 in 20 PHP packages, 3 in npm | Old versions | Updated inside the same major versions; all install on PHP 8.3. Both audits report 0 | Complete suite |
| High | Saving any feature in Feature control switched it off, and it could not be switched on again | The form sends `1`/`0`, the code accepted only true/false; the old tests sent true/false | Form values are converted | `test_the_dashboard_form_switches_a_feature_off_and_on_again` |
| High | Appointments, follow-ups and "today" lists were up to 6 hours wrong | Times typed in Dhaka time were compared with the server's UTC clock | The office clock is used everywhere | `test_appointments_follow_the_office_clock_not_the_server_clock` |
| High | No team email for partner referrals, `/enquiries/{service}`, the older Singapore form and flight enquiries | Only some forms sent `NewLeadReceived` | Every lead form sends it | Lead and agent portal tests |
| Medium | Tries on one form blocked other forms ("Too many attempts") | Laravel counts all plain `throttle` routes of a visitor together | `ThrottleEachRoute` counts per route | `FormLimitsTest` |
| Medium | "Forgot password" showed which emails have an account | Different answers | Same answer for every address | `WhyUsAndAccountTypesTest` |
| Medium | No limit by IP address on sign-up and password reset | Missing limiter | 6 per minute | `WhyUsAndAccountTypesTest` |
| Medium | `DatabaseSeeder` could create `test@example.com` on a live server | No environment check | Creates it only on a local computer | `test_the_full_seeder_adds_no_account_on_a_live_server` |
| Medium | An edited search title could close the script tag on the hotels, tours and visa pages (script injection by staff) | JSON without tag escaping | Tags are escaped | `test_a_search_title_cannot_close_the_script_tag_of_the_structured_data` |
| Medium | The Payments switch did not stop online payment of invoices | Only flight payments checked it | No new payment can start; started ones are still confirmed | `test_switching_payments_off_in_feature_control_stops_new_online_payments` |
| Medium | Partners were promised an approval email that was never sent; the team was not told about applications | Never built | `PartnerApplicationUpdate` | `AgentPortalTest` |
| Medium | Malaysia students read that Singapore's ICA decides their pass | One fixed text | Text follows the country | `test_the_student_reads_who_really_decides_in_the_chosen_country` |
| Medium | A past appointment could not be marked completed or no-show | "Must be in the future" was checked on every save | Checked only when the time changes | Same test as the office clock |
| Medium | Times were shown in UTC in 28 places | Database time printed directly | `OfficeDate::time()` | Admin and student tests |
| Medium | Homepage search title could be set in two places and one was ignored | Two settings | Saving the homepage form clears the other one | `test_the_last_saved_search_text_wins_wherever_it_was_saved` |
| Medium | A refused role form showed no message | Error had no place on the page | Errors that no field shows appear at the top of the page | `test_a_typed_role_name_is_tidied_and_a_refused_one_says_why` |
| Medium | Edit and Delete were cut off in the settings list at 1366 px | Wide table | The last column stays visible | Checked in the browser |
| Low | Pages still linked to features that were switched off | Links without a check | Links follow Feature control | `test_pages_do_not_link_to_features_that_are_switched_off` |
| Low | Search did not find services by their Bengali name | Only English names were searched | Both languages | `test_search_finds_a_service_by_its_bengali_name` |
| Low | "Support hours" on the homepage form did nothing while Business facts had office hours | Two settings | The form says so | Translation coverage |
| Low | Leads of signed-in customers were saved without their account email | Not filled in | Filled in unless another address was typed | `test_a_signed_in_customer_does_not_have_to_type_the_account_email` |
| Low | After a paid refund the invoice looked due again without explanation | No hint | A note and a link on the refund page | `DuesAndRefundsTest` |
| Low | The same setting was read about 20 times for a page | No memory within one request | `Cache::memo()`: homepage 82 to 59 queries | `test_a_setting_is_looked_up_only_once_in_a_request` |
| Low | `admin/access-test` and `admin/role-test` were left over; unused homepage views; settings that changed nothing | Old development code | Removed or hidden | Route and settings tests |
| Low | Wrong or English texts: Malaysia guides called Singapore guides, "Reference" shown as "Licence number", messages and labels in English in Bengali mode | Copied or missing translations | Corrected | `TranslationCoverageTest` and page tests |
| Low | The status of a waiting partner was hidden under "More options" | Wrong group | Shown at once | Agent admin test |

## What was checked

- **Browser (1366 and 390 px, English and Bengali):** 61 public pages, search, every enquiry form, eligibility, cost calculator, course finder, appointment booking; sign-up for three account types, email check, password reset, sign-in limit; quotation to invoice, part payment, cash payment, refund with a second person, receipt; student application, documents, messages; partner sign-up to referral; tour package to invoice; menus, homepage, media, reviews, forum.
- **Roles:** 9 roles on 137 pages and records. No server error, and forbidden pages answer 403. Another customer's bill, PDF and receipt answer 404.
- **Feature switches:** all 11 were switched off and on. The page closes, no link to it was left on the pages checked, and it opens again.
- **Wrong input:** empty and too large values, files with a false type, script text, a double click on submit (one record only), forged payment messages.
- **Scheduled tasks:** each was run once. Backup and restore were tested in prompt 1.
- **Secrets:** none found in the code or the Git history.

## Still open

- Not tested live: SSLCommerz, bKash, SMS, WhatsApp, off-server backup storage, outgoing email, real phones.
- The migrations have not been run on a copy of the live data. Staging comes first (`docs/DEPLOYMENT.md`, section 3).
- Some long descriptions in older admin pages are English only.
- An admission consultant cannot verify documents. Only an admin or the visa officer of that application can. The owner should confirm this rule.
- `docs/DEPLOYMENT.md` in this public repository names the server address and says that Webmin is open to the internet. Restrict Webmin first; the owner should then decide whether these details stay public.

## Final checks of prompt 3

| Check | Result |
|---|---|
| Complete test suite (PHP 8.3, SQLite) | 1272 passed, 0 failed, 10,624 assertions |
| `npm run build` | Passed |
| Pint | Every PHP file changed in this branch passes. About 110 older files that this branch does not touch (mostly the Duffel flight code) do not follow the style; they were left alone |
| `composer audit`, `npm audit` | 0 known problems |
| Migrations on MariaDB 10.11 | 79 forwards, all back, 79 forwards again |
| `ProductionSeeder` twice on MariaDB | Same 603 rows and the same checksum after both runs; 0 accounts created |
| Config, route, view and event cache | All built; five pages answered 200 with the caches on; caches cleared again |
| `php artisan app:production-readiness` on the local computer | 6 FAIL, 1 WARN, 16 PASS |

The six FAIL lines are expected on a local computer, because its `.env` is for development: environment is not production, debug is on, the address has no HTTPS, the log level is debug, cookies do not require HTTPS, and no email service is set. The WARN is the missing `public/storage` link. On the live server every one of them must pass.

---

# Prompt 4: the approved design on the whole website (25 December 2026)

## What changed

- **Homepage:** the approved design is in `public/css/egh-polish.css`, copied unchanged. It was compared with the reference at 390, 768, 1280 and 1536 px in English and Bengali.
- **Other public pages:** one component, `<x-site.page-hero>`, makes every page hero, with one photo in an aircraft window. `public/css/egh-pages.css` gives the other pages and the portals the same buttons and cards. The admin panel keeps its own look.
- **Photos:** 27 new Unsplash photos and 5 Creative Commons photos, all WebP, with a smaller copy for phones and tiles. See `docs/IMAGE_CREDITS.md`. The credit line in the footer shows only the Creative Commons photos that are in use.
- **Forms:** after a mistake the page now opens at the message. Before, a visitor on a phone saw only the top of the page.

## Where staff change the photos

| Photo | Place in the dashboard |
|---|---|
| Top photo of every page, homepage windows (and a phone version), first card, estimate, questions, flying plane on or off | Website › Website pages › the page › Photos |
| Photo of a homepage service card, also for a new card | Website › Menus & branding › Homepage service tiles |
| Places, tour packages, articles, team | Their own forms, as before |

An empty field shows the built-in photo. Uploads may be JPG, PNG or WebP up to 4 MB; the real file type is checked. The website keeps a WebP copy of at most 1600 px and a phone copy of at most 828 px.

## Deployment note

One new migration, `2026_12_25_180000_add_photo_to_menu_items_table`, adds three empty columns to `menu_items`. It can be rolled back; only card photos chosen after the release would be lost.

## Homepage size and time

Same computer and same data, 10 Mbit/s and 60 ms delay, median values. A local measurement, not the live server.

| Screen | Before | After |
|---|---|---|
| 390 px | 332 KB, load about 1.0 s, main content 0.9 s | 391 KB, load 1.0 to 1.2 s, main content 1.0 to 1.2 s |
| 1280 px | 546 KB, load about 1.05 s, main content 1.15 s | 615 KB, load about 1.15 s, main content 1.3 s |

## Real photos needed from the owner

- The office, the team, and students with a success story (with their permission).
- The campuses of the listed institutions.
- Kuakata, the Sundarbans, Saint Martin's Island, Sreemangal, Rangamati and Kaptai Lake, Paharpur, Bagerhat, Mahasthangarh, Sonargaon and Panam Nagar, Puthia. Until then these cards show a plain colour, never another place.
- Each tour package.

## Tests that expected the old look

- `StudyDestinationTest`: the hero photo is now painted in the window, so its description is in `aria-label` with `role="img"` instead of the `alt` of an `<img>`. The test still requires the same words.
- `ServicePageContentTest`: the related links now start with a photo. The helper that reads their titles skips it; the expected titles are the same.
- `SiteImagesTest`: now also covers `images/pages` and `images/polish`. The phone copy of a photo uses the credit of the photo itself.

## Final checks of prompt 4

| Check | Result |
|---|---|
| Complete test suite (PHP 8.3, SQLite) | 1288 passed, 0 failed, 11,072 assertions |
| Browser: 65 public addresses at 390 and 1280 px, English and Bengali | No broken image, sideways scrolling, overlapping hero text or console error |
| Portals: customer and agent pages at 390 and 1280 px | Open and fit the screen |
| Reduce motion, keyboard focus, form errors and success, 3, 4, 6 and 7 cards | Checked in the browser |
| Dashboard: upload, wrong file, draft, preview, publish, back to the default, earlier version, plane off | Checked in the browser and in `SitePhotosTest` |
| `npm run build`, Pint | Passed |

Not tested live: real phones and the live server.

---

# Prompt 5: the locked homepage (29 December 2026)

It replaces the look of prompt 4 (aircraft windows, boarding pass form, moving route) on the homepage and, after the owner approved it, on every other public page. The admin panel keeps its own look.

## Where things are

- `resources/views/home.blade.php` prepares the data; each section is one file in `resources/views/home/`.
- `public/css/egh-site-v3.css` has the shared parts (colours, header, footer, buttons, headings); `public/css/egh-home-v3.css` has the homepage sections; `public/css/egh-pages.css` has every other page. They work on pages whose body has the class `eh-body`, which all public, sign-in and error pages have.
- `resources/views/components/site/page-hero.blade.php` is the light top band of the other pages, with a real photo on the right.
- `HomepageSections` reads study countries, places and articles. `RetiredPageContent` lists saved texts, photos and links that the new design no longer shows.

## Where staff change each section

Texts, button links, photos, the order and show or hide of every section: **Website > Website pages > Homepage**. Words between two stars are red, for example `Our *Services*`.

| Section | Content comes from |
|---|---|
| Menus, footer columns, Our Services cards | Website > Menus & branding |
| Logo, phone, email, address, social links | Website > Homepage |
| Study Destinations | Study destinations (published ones) |
| Guide links | Appear when a guide or institution is published |
| Our Simple Process | Page section "how-it-works" (a time after `|` shows as small red text) |
| Explore Bangladesh | Destinations: published, with a photo, featured first, at most 6 |
| Get Inspired | Website content > Get Inspired: the 4 newest |
| Common Questions | Website content > FAQ: the first 5 |
| Our numbers, yearly costs, trade licence, Google rating, map | Business facts |
| Partners, success stories, team | Shown only with a logo, a published story or a team photo |

## The other public pages

- Same colours, headings, buttons, cards and form fields as the homepage. Texts, routes, forms and rules are unchanged.
- Legal, error, sign-in and account pages stay calm, without a large photo. The student and partner portals only got the matching buttons and cards.
- The hero of the homepage has its WhatsApp button again. It shows only when the phone number in the dashboard is usable.
- Removed because nothing uses them any more: `egh-polish.css`, two Poppins fonts and five photos in `public/images/polish`.
- Fixed on the way: lists and paragraphs written in Bengali lost the letter অ, because the line split worked on bytes. It now works on letters.

## Homepage size and time

Same computer and same data, 10 Mbit/s and 60 ms delay, median of 4. A local measurement, not the live server.

| Screen | Before | After |
|---|---|---|
| 390 px | 395 KB, load 1.2 s, main content 1.2 s | 603 KB at first, 947 KB after scrolling to the end, load 1.7 s, main content 1.4 s |
| 1440 px | 610 KB, load 1.6 s, main content 1.5 s | 1006 KB at first, 1772 KB after scrolling to the end, load 2.0 s, main content 1.9 s |

The new homepage is heavier because it has about 40 photos instead of 10. Hero photos load first; photos further down load when a visitor comes near them.

## Tests that expected the old look

| Test | Change and reason |
|---|---|
| `HomepageMockupContractTest` | New order of sections and new class names. The cards have no button text any more: the test now checks that the whole card is the link |
| `HomepageServiceCardsTest`, `SitePolishTest` | New class names, shorter built-in card texts, up to seven cards in one row |
| `HomepageNewsTickerTest` | New class name of the hero |
| `MalaysiaFirstSiteTest` | New headline; step times are no longer built in, so it checks the EMGS step and the "never promise approval" note, and that Malaysia comes before Singapore |
| `SeoAndPerformanceTest`, `SiteImagesTest` | New hero photos; the size and credit check now also covers `images/home` and `images/study` |
| `SitePhotosTest` | Photos are `<img>` instead of a background. The plane credit follows the plane (on, off, replaced). A service card shows an uploaded photo or its icon |
| `WebsitePagesTest`, `HomepageContentManagementTest` | They used old homepage sentences as examples; now they use texts of the new page |
| `StudyDestinationTest` | The hero photo is a real `<img>` with alt text again, no longer a background with a label |

New: `HomepageSectionsTest` (shown, hidden while empty, feature off, editable in both languages, permission, old saved order, old values kept, WhatsApp button only with a usable number) and a test in `WhyUsAndAccountTypesTest` that Bengali lists keep every letter.

Complete suite: 1304 passed, 0 failed, 11,385 assertions.

# Prompt 7: animations and effects (29 December 2026)

The locked design is unchanged while nothing moves. New on screen: a search icon and saved-items list in the top bar, hearts on tour, place and course cards, on/off switches in the dashboard, and a "Received" stamp after a form is sent.

- Everything is in `public/css/egh-motion.css` and `public/js/egh-motion.js` (together at most 12 KB compressed, checked by `MotionTest`). The page arrival (reveal) and the guard against sending a form twice stay in `egh-sg-nav.js`.
- Switch: Admin › Website pages › Homepage › "Animations". It covers the whole public site and is on by default. The news ticker keeps its own switch.
- With reduced motion or the switch off nothing moves and everything still works. Without JavaScript the search icon is a link to the search page, the hearts stay hidden and delete buttons ask with the normal confirmation.
- Hold to delete covers forms with `_method=DELETE` and `confirm()`. Refunds, payments, invoices and the two-factor reset keep the confirmation.
- Saved items stay in the visitor's own browser (`localStorage`, key `egh-saved`); nothing is sent to the server.
- Lighthouse, phone, homepage, run in turns on the same computer (median of 5): performance 82 before and 84 after, layout shift 0 before and after. Single runs vary by about 10 points on this computer.

Complete suite: 1315 of 1316 passed. The one failure (`CourseFinderTest`, it looks for the exact start of a course card) was fixed in the page, not in the test, and passed on the rerun.
