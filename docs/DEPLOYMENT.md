# AdLeadFlow — Deployment & Go-Live Guide

## Server requirements
- PHP 8.2+ (8.3 recommended) with pdo_mysql, mbstring, xml, curl, gd, zip, bcmath
- MySQL 8 / MariaDB 10.6+, Composer, Node 20+ (build only), HTTPS
- Cron every minute + queue worker (database queue is fine)

## First deploy
```bash
composer install --no-dev --optimize-autoloader
npm install && npm run build
cp .env.production.example .env   # fill DB + APP_URL + keys, never commit .env
php artisan key:generate
php artisan migrate --force
php artisan storage:link
php artisan optimize
php artisan adleadflow:health
```
Point the domain document root to `public/`.

## Cron + queue
```cron
* * * * * cd /path/to/adleadflow && php artisan schedule:run >> /dev/null 2>&1
```
Run a queue worker (Supervisor/systemd): `php artisan queue:work --tries=3`.
Scheduled work: simulator 09:00, Meta sync 09:30, token check 10:00,
A/B evaluation 10:30, wallet debit 21:00, automations hourly,
weekly report Monday 09:00, backup 02:00.

## Go-live checklist
1. Create a real superadmin (non-test email), log in, verify.
2. `php artisan adleadflow:backup`, then `php artisan adleadflow:remove-demo --force`.
3. Set seller GSTIN, plan prices, support contacts.
4. Razorpay: add **test** keys first (`rzp_test_...`), test wallet recharge
   with card 4111 1111 1111 1111, then switch to live keys. Add webhook
   `https://your-domain/webhooks/razorpay` (payment.captured / order.paid)
   with the same webhook secret as `.env`.
5. Meta: complete Business verification + App Review for
   `ads_management` and `leads_retrieval` (Superadmin → App Review
   Checklist). Add OAuth redirect + Lead Ads webhook, connect a Page/ad
   account, then set `META_SIMULATOR=false`.
6. WhatsApp: create WABA + number, approve `new_lead_alert` template,
   add keys in Panel → WhatsApp Settings, subscribe status webhook.
7. SMTP mail settings for weekly report emails.
8. Test end to end: register → create ad → lead arrives → WhatsApp alert →
   follow-up reminder → weekly report → wallet recharge → invoice.
9. `php artisan adleadflow:health` must be green.

## Honest limitations
- Until Meta App Review is approved, ads run in simulator mode — no real
  ad is created and no Meta money is spent.
- Until WhatsApp Cloud API keys + an approved template exist, WhatsApp
  alerts are logged as simulated with wa.me links — never faked as sent.
- Razorpay test keys never move real money; live keys do.
- Shared hosting works for the panel; cron + queue worker support varies —
  a small VPS is recommended for sync/automations/backup reliability.
