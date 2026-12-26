# Suppression overview & safe CSV import

## What this adds

1. **Suppression overview** (`/suppression`) — per-workspace counts and list of unsubscribed / bounced / complained subscribers (NL UI via `lang/nl.json`).
2. **Suppression-safe CSV import** — matching emails that already have `unsubscribed_at` set are **never** re-subscribed; they are skipped and counted in the flash summary.

Status source of truth: `sendportal_subscribers.unsubscribed_at` + `unsubscribe_event_id` (1 bounce, 2 complaint, 3 admin, 4 subscriber). Message-level bounce/complaint counts are shown as extra context when present.

App-layer only (same pattern as credits): routes, controllers, services, views — no vendor edits, no secrets committed.

## How to test (local Herd)

### Prerequisites

- App at `~/Herd/sendportal`, DB migrated, logged in with a workspace.
- Optional: set user locale to `nl` in profile to see Dutch copy.

### Suppression overview

1. Open **Onderdrukking / Suppression** in the sidebar (`/suppression`).
2. Create or edit subscribers so you have at least one of each:
   - Bounce: set unsubscribed + reason bounce (or trigger a permanent SES bounce webhook in a non-prod mailbox).
   - Complaint: unsubscribe event complaint.
   - Manual unsubscribe (admin or subscriber).
3. Confirm the four summary cards and the table.
4. Use filters **Bounced / Complained / Unsubscribed / All**.
5. Open a row → subscriber detail still shows the event reason.

### Safe CSV import

1. Note an email that is already unsubscribed/bounced/complained.
2. Go to Subscribers → Import.
3. Confirm the info banner about suppression + link to the overview.
4. Upload a CSV that includes:
   - one new email,
   - the suppressed email (changed name),
   - one active email to update.
5. Expect flash like: created 1, updated 1, skipped 1 suppressed out of 3.
6. Verify the suppressed subscriber still has `unsubscribed_at` and the old name; active/new rows updated/created.

Example CSV:

```csv
id,email,first_name,last_name
,new@example.com,New,Person
,suppressed@example.com,ShouldNotApply,Name
,active@example.com,Updated,Person
```

### Automated tests

```bash
cd ~/Herd/sendportal
php artisan test --filter='ImportSubscriberServiceTest|SuppressionOverviewTest|SuppressionSafeImportTest'
```

### Secrets

Do not commit `.env`, AWS/SES keys, or API tokens. Use Herd/local env and GitHub Actions secrets only.
