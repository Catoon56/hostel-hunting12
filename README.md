# HostelHunt — Hostel Hunting System

A PHP/MySQL marketplace where students find hostels near campus, view photos/video,
book a room, and pay by mobile money — with an automatic 90% vendor / 10% platform split.

## Requirements
- PHP 8.0+
- MySQL 5.7+ / MariaDB
- A local server: XAMPP, MAMP, Laragon, or `php -S localhost:8000` for quick testing

## Setup

1. **Import the database**
   ```
   mysql -u root -p < schema.sql
   ```

2. **Configure the database connection**
   Edit `config/database.php` with your MySQL username/password.

3. **Run it**
   ```
   php -S localhost:8000
   ```
   Then open `http://localhost:8000`

4. **Try the flow**
   - Register as a **Vendor** → go to Vendor Dashboard → "+ Add New Hostel"
     - Add room types (name, price, unit count)
     - Paste image/video URLs (upload to Cloudinary or any host first — see below)
     - New hostels are `status = pending` until an administrator approves them from
       the Admin Dashboard.
   - Register as a **Student** → browse hostels → open one → pick a room → Book Now
   - On the payment page, enter a phone number and submit
   - `DEMO_MODE = true` in `config/settings.php` auto-confirms the payment instantly,
     so you can test the whole flow without live Selcom credentials

## Going live with real mobile money payments

1. Get merchant credentials from Selcom (or AzamPay/ClickPesa if you prefer) and fill
   them into `config/settings.php` (`SELCOM_API_KEY`, `SELCOM_API_SECRET`, `SELCOM_VENDOR_ID`).
2. Set `DEMO_MODE = false`.
3. Configure your Selcom dashboard's webhook URL to point at:
   `https://yourdomain.com/selcom_webhook.php`
4. Test with sandbox credentials first (`SELCOM_BASE_URL` sandbox host is already set)
   before switching to the live host.

**Why a webhook and not just "payment succeeded" on the page?** Mobile money confirmation
happens on the customer's phone, not in their browser — the webhook is the only reliable
signal that money actually moved. Never mark a booking `confirmed` from a browser redirect alone.

## Cloud media (images/video)

The vendor form currently accepts pasted cloud URLs (upload to Cloudinary, S3, or
Firebase yourself, then paste the link). To make uploads happen in-browser instead:

- Sign up for Cloudinary, create an **unsigned upload preset**
- Fill `CLOUDINARY_CLOUD_NAME` and `CLOUDINARY_UPLOAD_PRESET` in `config/settings.php`
- Add Cloudinary's upload widget script to `vendor_hostel_form.php` and have it fill
  the `media_url[]` inputs automatically after upload — this avoids ever touching
  large files with your own PHP server

## Commission logic

Every booking stores `commission_amount` (10%) and `vendor_amount` (90%) at the moment
it's created (`includes/functions.php::calculate_split()`), so historical bookings stay
accurate even if you change `COMMISSION_RATE` later.

Selcom doesn't split payments automatically — it deposits the full amount into your
merchant wallet. Vendor payouts are a separate step: batch up each vendor's confirmed
`vendor_amount` (see the `vendor_payouts` table) and disburse via Selcom/AzamPay's B2C
API or bank transfer on a schedule (e.g. weekly).

## Access control and administration

- **Students** can browse, book, pay, and see only their bookings.
- **Vendors** can add/edit only their hostels and view their own bookings.
- **Administrators** can approve hostels, manage vendors, review every payment, see
  analytics, and inspect audit/security logs.
- Three consecutive incorrect passwords for an email create an alert for administrators.
  A successful login resets that consecutive-attempt count.

The seeded administrator is `admin@hostelhunt.local` with password `admin123`. Change it after first login.

## What's stubbed out / left for you to extend
- **Vendor payout batch job** — a scheduled script that sums confirmed bookings per
  vendor and calls Selcom's disbursement API
- **Room availability expiry** — if a student starts payment but never completes it,
  the reserved unit stays locked until the webhook marks it failed/cancelled; add a
  cron job to release units for bookings stuck in `pending_payment` past ~15 minutes

## File map

```
index.php                  Front controller / router
selcom_webhook.php          Public payment-confirmation endpoint (Selcom calls this)
config/database.php         DB connection
config/settings.php         Commission rate, Selcom keys, demo mode
includes/auth.php            Login/register/session/role guards
includes/functions.php       Helpers (formatting, commission split calculation)
includes/selcom.php          Mobile money order creation + signature verification
includes/header.php / footer.php   Shared layout
pages/                       One file per route
assets/css/style.css         Alibaba-inspired styling (orange/white, dense card grid)
schema.sql                   Full database schema
```
