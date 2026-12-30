# Razorpay TEST Payments Setup

Classic Events uses Razorpay Standard Checkout through the official PHP SDK. The integration is test-mode only; live mode is deliberately disabled in code.

## Current implementation

- The existing `booking` and `registration` tables remain the source of truth.
- Payment totals are recalculated from the saved booking total on the server. Browser amounts are not accepted.
- Pay Later remains the default option. Online payments become selectable only when all three test credentials are configured.
- Razorpay orders, payment attempts, idempotent payment events, and webhook event IDs are stored in separate `ce_payment_*` tables.
- A booking is marked Paid only after the server verifies the Checkout signature, fetches the payment from Razorpay, and confirms the order, amount, INR currency, owner, and captured status. A valid signed webhook can also confirm provider state.
- An expired reservation is cancelled. A late capture, duplicate capture, or mismatched capture is marked for administrator refund review.
- Admins can request full or partial refunds for verified captured TEST payments. Refunds remain pending until Razorpay confirms them; duplicate submissions are blocked while reconciliation is pending.
- Card numbers, CVV, and UPI PIN are handled by Razorpay Checkout and are never stored by this application.

## Requirements

- XAMPP PHP 8.0 or later with `curl`, `json`, `mysqli`, and `openssl`.
- MariaDB on `127.0.0.1:3307`, database `classic_events`.
- PHP reservation timestamps use `Asia/Kolkata`, matching this MariaDB server's `Asia/Calcutta` clock. Keep them equivalent so online reservations are not treated as expired.
- Composer and outbound HTTPS access to Razorpay for creating orders and fetching payment state.
- A public HTTPS callback URL for Razorpay webhooks. Localhost alone is not reachable by Razorpay.

The database connection remains in `Database/connect.php`; do not change it for payment setup.

## 1. Install the official PHP SDK

From PowerShell:

```powershell
Set-Location 'C:\xampp\htdocs\Event-Management-System-master'
& 'C:\xampp\php\php.exe' 'C:\xampp\private\composer.phar' install --no-dev --prefer-dist --no-interaction
```

The project configures Composer to install packages under `third_party\vendor`; the directory is denied by Apache and excluded from source control. Keep `composer.lock` with the project.

## 2. Back up the database and apply the migration

Take a fresh MariaDB backup before applying the schema. The migration is intended to run once against `classic_events`:

```text
migrations\20261225_razorpay_test_payments.sql
```

Apply it using phpMyAdmin connected to MariaDB port `3307`, or the MariaDB client, with `classic_events` selected. It adds the online-payment reservation fields to `booking` and creates the four `ce_payment_*` tables. It does not delete, rewrite, or seed booking/catalogue rows. Do not apply it a second time.

The integration was developed after a verified pre-change backup at:

```text
C:\xampp\private\ClassicEvents-payment-backup-20261225_130514
```

That backup is a recovery point, not a replacement for a new backup before deployment.

A later backup taken before the webhook/refund live changes is also available at:

```text
C:\xampp\private\classic_events-pre-webhook-20261225-1550.sql
```

For this local installation, the migration has been applied and verified: the original 4 bookings, 125 catalogue items, and 320 catalogue packages remain unchanged, and the new payment tables contain no transactions.

## 3. Add Razorpay test credentials outside the web root

In the Razorpay Dashboard, switch to **Test Mode** and create a test API key pair. Then create:

```text
C:\xampp\private\classic-events-payment.env
```

The file must contain:

```dotenv
RAZORPAY_MODE=test
RAZORPAY_KEY_ID=rzp_test_replace_with_test_key_id
RAZORPAY_KEY_SECRET=replace_with_test_key_secret
RAZORPAY_WEBHOOK_SECRET=replace_with_a_separate_webhook_secret
```

Replace the example values locally; never commit this file or paste its values into issue trackers, chat, screenshots, browser JavaScript, or application logs. Restrict access to the Windows account running Apache, `SYSTEM`, and administrators. The default path is outside `C:\xampp\htdocs`. Alternatively, provide these variable names through the Apache process environment.

`RAZORPAY_MODE` must remain `test`. Any other value disables online payment. `.env.example` is only a blank reference and is not the credential file loaded by this payment integration.

If Apache uses `open_basedir`, permit read access to `C:\xampp\private\classic-events-payment.env`; do not move the secret file into the public document root.

## 4. Configure a test webhook

In the Razorpay Dashboard's Test Mode, add a webhook endpoint:

```text
https://michelle-day-leonard-pharmacology.trycloudflare.com/webhook
```

This is the current ephemeral Cloudflare Quick Tunnel URL for the local TEST setup; recheck it if the tunnel process restarts.

Use the secret already generated in `C:\xampp\private\classic-events-payment.env` as the webhook secret in the Razorpay Dashboard. Do not paste it into chat, tickets, screenshots, or source control. Subscribe to:

- `payment.authorized`
- `payment.captured`
- `payment.failed`
- `refund.created`
- `refund.processed`
- `refund.failed`

For local testing, use the restricted webhook proxy rather than tunneling Apache port 80:

```powershell
& 'C:\xampp\php\php.exe' -S '127.0.0.1:18081' -t 'C:\xampp\htdocs\Event-Management-System-master\tools' 'C:\xampp\htdocs\Event-Management-System-master\tools\webhook_proxy_router.php'
& 'C:\Users\ap477\AppData\Local\Programs\cloudflared\cloudflared.exe' tunnel --url 'http://127.0.0.1:18081' --no-autoupdate
```

The proxy forwards only `POST /webhook` to `payment_webhook.php`; all other paths and methods are rejected. Configure the generated HTTPS hostname with the `/webhook` path in the Razorpay TEST Dashboard. Do not use `http://127.0.0.1:80` as the tunnel origin. A Quick Tunnel URL is ephemeral and has no uptime guarantee. The webhook validates `X-Razorpay-Signature` against the exact raw request body and deduplicates `X-Razorpay-Event-Id`.

Dashboard access requires an authorized Razorpay account login and may require MFA. After signing in to TEST Mode, add the webhook URL, use the exact secret from the private env file, select the six supported events above, and save. A webhook is not considered verified until a genuine signed TEST event is received and processed.

## 5. Test the customer flow

1. Sign in to Classic Events and create a booking with **Pay Later**. Confirm it still reaches the existing receipt flow.
2. Configure test credentials, create another booking, and choose **Pay Online with Razorpay (TEST)**.
3. Confirm Checkout shows the server-created order amount in INR. Available UPI, card, and net-banking methods depend on the Razorpay test account.
4. Use only Razorpay's test instruments. Confirm success, failure, dismissal, pending status, and retry behavior on the receipt and in Payment History.
5. Confirm the booking becomes Paid only after server-side capture verification. Confirm each webhook event is idempotent and that a delayed or duplicate capture is flagged for review instead of charging the booking twice.
6. Check Admin → Payments for verified-payment, collected-revenue, pending, failed, search, date-filter, and detail views.
7. In Admin → Payments → Payment details, use the refund form only for a captured TEST payment. The application records the request before calling Razorpay and requires provider confirmation; reconcile a pending result instead of submitting a duplicate.
8. Do not test by modifying production booking records or by creating a LIVE transaction.

If credentials are unavailable, Pay Later continues to work, the online option remains disabled, and no Razorpay request is made. Isolated mock workflow checks must use a disposable QA database and must not write synthetic payments into `classic_events`.

Run the isolated QA harness with:

```powershell
Set-Location 'C:\xampp\htdocs\Event-Management-System-master'
& 'C:\xampp\php\php.exe' 'tests\payment_workflow_qa.php'
```

It reads only the production table definitions, creates a random QA database without copying booking/customer rows, runs mock state/signature/webhook and expiry checks with dummy credentials, then drops that QA database. It does not contact Razorpay or write to the production database. The current default database account is the same local MariaDB `root` account used by `Database\connect.php`; set `CE_QA_DB_HOST`, `CE_QA_DB_PORT`, `CE_QA_DB_USER`, and `CE_QA_DB_PASSWORD` for a different local QA account with create/drop privileges.

## 6. Application endpoints

- Customer Checkout: `payment_checkout.php?id=<booking-id>`
- Customer verification: `payment_verify.php` (POST; invoked by Checkout JavaScript)
- Provider failure-state lookup: `payment_failure.php` (POST)
- Razorpay webhook: `payment_webhook.php` (POST)
- Customer history: `payments.php`
- Admin payment management: `Admin/payments.php`
- Admin payment details: `Admin/payment_details.php?id=<local-order-row-id>`

## Production activation checklist

Live payments are **not ready** and changing the environment mode alone will not enable them. Before any production activation:

- Complete isolated QA and Razorpay test-mode transactions/webhook verification.
- Review the migration, backup/restore, reservation expiry policy, refund/reconciliation procedure, and operational alerting.
- Obtain explicit production approval; create production-only API and webhook credentials in the Razorpay Dashboard.
- Store production secrets outside the web root with restricted ACLs and rotate all test credentials out of production.
- Conduct a security review and a controlled code change that explicitly supports live mode; the current code intentionally rejects it.
- Apply the reviewed production migration during a backed-up deployment window and verify Pay Later, customer ownership, webhook replay protection, receipts, and admin reporting.
- Enable live transactions only after monitoring, incident response, and manual refund handling are ready.

No LIVE credentials have been configured and no LIVE transactions have been initiated. The TEST webhook is enabled for the URL above and the six supported events, but genuine signed delivery has not yet been verified. Razorpay TEST Checkout attempts were started; the provider still reports them as `created`, with no captured payment and no webhook event received.
