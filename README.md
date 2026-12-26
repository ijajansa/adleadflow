# AdLeadFlow — Phase 5 (agency / reseller)

Simplified Meta (Facebook + Instagram) ads portal for tier-3 business owners
(salon, coaching, real estate, clinic, shop, restaurant, gym). Owner registers,
pays a small platform fee, creates an ad in 4 easy steps (photo/offer → area →
budget → WhatsApp), and customer enquiries land in the leads inbox + WhatsApp.
Automation ranks best vs weakest ad and suggests what to do in plain language.

**Stack:** Laravel 12 + Inertia + React + Tailwind 4 + MySQL (MariaDB verified locally).
**Design:** Meta blue + WhatsApp green, simple Hinglish-friendly language, big buttons,
full-width panel, server-side pagination, newest-first lists, superadmin parity
(superadmin can open any business and do everything the owner can).

## Run it (your machine)

```bash
# 1. Create MySQL database: adleadflow
cp .env.example .env        # set DB_DATABASE / DB_USERNAME / DB_PASSWORD
composer install
npm install
php artisan key:generate
php artisan migrate --seed  # idempotent seeder, safe to re-run
npm run build
php artisan serve           # http://localhost:8000
php artisan storage:link    # for uploaded ad photos
```

Demo logins (fictional data, password for all: `password`):

| Role | Email |
|---|---|
| Superadmin | admin@adleadflow.test |
| Business owner (Glow Studio Salon, Satna) | owner@adleadflow.test |
| Staff | staff@adleadflow.test |
| Coaching owner | coaching@adleadflow.test |
| Clinic owner (trial) | clinic@adleadflow.test |

Tests: `php artisan test` — 33 passed (203 assertions) at phase 2, incl. Http::fake Meta OAuth/sync, WhatsApp template+status webhook, Razorpay order/verify/webhook + GST invoice, wallet debit/low-balance pause, Hindi toggle, tenant isolation. Verified fresh + re-seed + rollback/upgrade on SQLite and MariaDB 10.11; live Meta/WhatsApp/Razorpay NOT verified (no real keys/app approval yet) — simulator/test mode until keys are added. Daily automation + simulator:
`php artisan schedule:run` (cron: `* * * * * php artisan schedule:run`).

## What is built (phase 1)

1. **Roles & business** — superadmin / owner / staff (staff: ads + leads only, no
   billing/Meta). Registration with category, city, WhatsApp number; 14-day free
   trial; plans Trial ₹0 / Basic ₹499 / Pro ₹999 with server-enforced active-ad
   limits; wallet + recharge; test-mode payments, Razorpay-ready structure.
2. **Meta connection** — Facebook Page / Instagram / ad account fields, access
   token stored **encrypted**, own-account vs agency-account mode, honest
   not-connected / demo-mode states. `MetaAdsService` builds real Graph API
   payloads (Campaign → AdSet targeting/budget → Lead Form → Creative → Ad) and
   launches live only when connected + `META_SIMULATOR=false`; otherwise
   simulator mode with `sim_*` ids and realistic metrics/leads.
3. **Campaign wizard** — 5 easy steps with live ad preview: photo/video upload +
   headline + offer; city/pincode/radius + age/gender + category interest
   presets; daily budget + days with estimated lead range; WhatsApp number +
   lead questions; review + launch. Campaign list: pause/resume, edit budget,
   duplicate, demo-day simulator button.
4. **Leads inbox** — status tabs (new/contacted/converted/lost) with counts,
   search, server pagination, lead detail popup, wa.me chat links, WhatsApp
   alert log, new-lead popup + sound via 15s polling. Meta Lead Ads webhook
   (`GET/POST /webhooks/meta-leads`) with verify-token handshake, HMAC signature
   check, dedupe by `meta_lead_id`.
5. **Automation insights** — per-ad leads/spend/cost-per-lead ranking, best vs
   weakest, plain-language suggestions (scale winner +20%, pause weak, change
   photo/headline, widen area), auto rules (pause if CPL > ₹X, scale winner)
   that only create suggestions — owner approves before anything changes.
6. **Dashboard** — spend, enquiries, cost per customer, wallet, 7-day chart,
   best ad, recent leads, pending suggestions.

Seeded demo numbers reconcile exactly: 4 salon ads, ₹11,620 spent, 177 enquiries
(= lead rows = daily metrics), avg ₹66/customer; best Nail Art ₹40, weakest
Facial ₹140.


## Phase 2 — live Meta & WhatsApp structure

1. **Meta OAuth connect** — "Facebook se login karo" button builds the Facebook
   Login dialog URL with scopes `ads_management, leads_retrieval,
   pages_manage_ads, pages_read_engagement, business_management,
   instagram_basic`; callback is state-protected, exchanges code →
   short-lived → **long-lived token** (encrypted at rest), fetches Pages /
   Instagram business accounts / ad accounts, owner selects Page + ad
   account, token-expiry warning (7 days) + daily `adleadflow:token-check`
   WhatsApp alert, disconnect. Superadmin **App Review Checklist** page
   tracks every approval step + server env status + sync logs.
2. **Live campaign sync** — `adleadflow:sync` (daily 09:30, idempotent)
   pulls per-ad daily insights (spend/impressions/clicks/leads) into daily
   metrics, recomputes campaign totals, syncs campaign status, pushes
   pause/resume + daily-budget changes to Meta, resolves interest names to
   Meta interest IDs via targeting search, fetches full lead fields
   (`leadgen_id`) from Graph API when the webhook arrives without inline
   data. Meta API errors are translated to simple Hinglish.
3. **WhatsApp Business Cloud API** — per-business settings page (Phone
   Number ID, WABA ID, display phone, encrypted token, template
   name/language), **template message** lead alerts to owner + assigned
   staff, test-send button, delivery/read status webhook
   (`GET/POST /webhooks/whatsapp`) updating alert logs, honest simulated +
   wa.me fallback without keys. Leads can be **assigned to staff** from the
   inbox; staff gets the WhatsApp alert.
4. **Wallet auto-debit + Razorpay** — daily ad spend debits the wallet
   idempotently per campaign-day (`adleadflow:wallet-debit`, also inside
   sync); balance below the business threshold (default ₹500) auto-pauses
   active ads + WhatsApp alert once/day. Razorpay order → checkout.js →
   signature-verified completion, webhook (`payment.captured`/`order.paid`)
   idempotent, **GST invoice** per payment (18% inclusive breakup, seller/
   buyer GSTIN, printable). Test mode without keys.
5. **Hindi UI toggle** — English/हिंदी switcher in the sidebar (persisted
   per user) for nav, dashboard, campaign wizard steps and leads inbox.

### Live setup steps (in order)

1. Meta Business + Page + ad account with payment method; developer app
   (Business type). Add OAuth redirect URI
   `https://your-domain/meta-connect/oauth/callback` and privacy URL
   `https://your-domain/privacy`.
2. Submit App Review for `ads_management`, `leads_retrieval`,
   `pages_manage_ads` with screencasts (wizard, leads inbox, WhatsApp
   alert). Track progress in Superadmin → App Review Checklist.
3. `.env`: `META_APP_ID`, `META_APP_SECRET`, `META_OAUTH_REDIRECT`,
   `META_WEBHOOK_VERIFY_TOKEN`; subscribe Lead Ads webhook
   `https://your-domain/webhooks/meta-leads` (leadgen field).
4. WhatsApp: create WABA + phone number, approve template
   `new_lead_alert` with body params {{1}} name {{2}} phone {{3}} city
   {{4}} ad headline; set keys in Panel → WhatsApp Settings (or
   `WHATSAPP_*` env), subscribe status webhook
   `https://your-domain/webhooks/whatsapp`.
5. Razorpay: live `RAZORPAY_KEY/SECRET`, webhook
   `https://your-domain/webhooks/razorpay` with `RAZORPAY_WEBHOOK_SECRET`;
   set `SELLER_GSTIN` for invoices.
6. Cron: `* * * * * php artisan schedule:run` (simulator 09:00, sync
   09:30, token check 10:00, wallet debit 21:00).
7. Owner connects Facebook via OAuth, selects Page/ad account, then set
   `META_SIMULATOR=false`. **Until then everything is simulator/test mode —
   no real ad, WhatsApp message or payment happens.**

Upgrade from phase 1 (keep `.env`, data safe):
`composer install && npm install && npm run build && php artisan migrate --force && php artisan db:seed --force`

## Going live with Meta (honest gaps)

Phase 1 runs in **simulator mode by default** — no real ad is created and no
money moves until all of this is done:

1. Create a Meta Business account + Facebook Page + ad account with a payment
   method (or use one agency ad account: `META_AGENCY_AD_ACCOUNT_ID`).
2. Create a Meta developer app; submit **App Review** for `ads_management`,
   `leads_retrieval`, `pages_manage_ads`, `business_management` with a screencast
   of the wizard + leads inbox. This is the long pole (days–weeks).
3. Set `META_APP_ID`, `META_APP_SECRET`, `META_WEBHOOK_VERIFY_TOKEN` in `.env`;
   register webhook `https://your-domain/webhooks/meta-leads` (leadgen field).
4. Business connects Page/ad account + long-lived token in **Connect Facebook**.
5. Set `META_SIMULATOR=false`. Ads then launch via Marketing API; leads arrive
   via webhook. (Live lead-field fetch + insights sync from Graph API is the
   first phase-2 task — webhook currently accepts `field_data` in the payload.)
6. WhatsApp alerts: set `WHATSAPP_PHONE_NUMBER_ID` + `WHATSAPP_ACCESS_TOKEN`
   (WhatsApp Business Cloud API, template message approval needed for
   owner alerts outside 24h window). Without it, alerts are logged as
   `simulated` with wa.me links — never faked as sent.
7. Payments: set `RAZORPAY_KEY/SECRET/WEBHOOK_SECRET` and wire Razorpay
   checkout + webhook signature verification (structure in place, test mode now).

Other known gaps: wallet is not yet debited daily for ad spend (structure ready);
no Hindi UI toggle yet (copy is Hinglish-simple); interest targeting sends names
— live mode should resolve Meta interest IDs via targeting search API.

## Structure

- `app/Services/` — `MetaAdsService`, `MetaOAuthService`, `MetaSyncService`,
  `SimulatorService`, `WhatsAppService`, `WalletService`, `RazorpayService`,
  `InsightService`, `BudgetEstimator`
- `app/Http/Controllers/PanelController.php` — panel; `WebhookController.php` — Meta/Razorpay
- `config/adleadflow.php` — categories, CPL bands, interest/question presets
- `tests/Feature/AdLeadFlowPhase1Test.php` + `AdLeadFlowPhase2Test.php` (Http::fake Meta/WhatsApp/Razorpay)


## Phase 3 — automation auto-apply, follow-ups, scoring, multilingual

- **Auto-apply rules (owner-controlled):** master switch in Automation + per-rule AUTO switch + cooldown hours; both must be ON. Dedupe via `automation_runs`, hourly `adleadflow:automations`.
- **Weekly report:** WhatsApp + email structure every Monday 09:00 (`adleadflow:automations --weekly`), deduped per week, manual send button. Email is simulated/logged until SMTP is configured; WhatsApp simulated until Cloud API keys/template are live.
- **Lead follow-up reminders:** due time per lead (owner sets hours), hourly reminders to owner WhatsApp, deduped daily, hot leads first.
- **Duplicate protection:** same business + phone within 30 days flagged duplicate, WhatsApp alert skipped, badge in inbox.
- **Lead scoring:** 0–100 hot/warm/cold from phone validity, answers, city, name and ad cost-per-lead; shown in leads inbox.
- **Multilingual:** standard English default; Hindi, Marathi, Tamil, Telugu, Kannada switcher in sidebar, persisted per user, English fallback. Dashboard/nav/wizard/leads/common strings translated in proper scripts.

Upgrade from phase 2 (keep `.env`): `composer install && npm install && npm run build && php artisan migrate --force && php artisan db:seed --force && php artisan optimize:clear`


## Phase 4 — ad creative templates + A/B tests

- **24 ready-made templates** (3 per category: salon, coaching, real estate, clinic, shop, restaurant, gym, other) with ready headlines, offers, interests, questions and royalty-free generated SVG placeholder images in `public/images/templates/`. Owners can save their own templates with photo upload. Use Template pre-fills the campaign wizard.
- **A/B tests:** create Variant B from an existing ad or compare two existing ads, minimum enquiries per ad, winner declared by lower cost per customer, optional auto-pause loser, manual force-declare, daily `adleadflow:ab-tests` evaluation.
- Demo A/B test seeded for the salon business.

Upgrade from phase 3 (keep `.env`): `composer install && npm install && npm run build && php artisan migrate --force && php artisan db:seed --force && php artisan optimize:clear`


## Phase 5 — agency / reseller panel

- **Reseller role + panel:** client businesses list, create client business + owner, manage a client (dashboard/ads/leads/automation/templates/A-B), referral link `/register?ref=CODE` auto-attaches new businesses.
- **Commission:** default reseller % with per-business override; accrues once per paid **plan/platform fee only** (Razorpay/test), pending balance, earnings ledger. Wallet recharge is the client’s Meta ad budget passing through and earns **no commission** (demo: ₹999 plan at 20% = ₹199.80 pending; ₹2,500 wallet = ₹0). The 2026-12-26 migration removes still-unpaid wallet commissions accrued under the old rule; already-paid rows stay as historical payouts.
- **Payouts:** superadmin records payout against complete pending earnings (oldest first), payout history with method/reference.
- **Superadmin:** create resellers, assign/unassign businesses, set special commission, view any reseller.
- Demo: `agency@adleadflow.test` / `password`, code `SATNA20`, 20% plan-fee commission, ₹199.80 pending.

Upgrade from phase 4 (keep `.env`): `composer install && npm install && npm run build && php artisan migrate --force && php artisan db:seed --force && php artisan optimize:clear`

## Phase 6 — Launch polish (final)
- Landing/pricing in standard English with templates, A/B tests, auto-apply
  automation and reseller sections; FAQ; sitemap.xml + robots.txt.
- Appearance themes (7 gradients) saved per login — owner, staff/manager,
  reseller and superadmin each choose their own.
- Audit log (superadmin) for campaign, payout and appearance actions.
- Commands: `adleadflow:backup` (nightly 02:00, keeps 7),
  `adleadflow:health`, `adleadflow:remove-demo` (dry-run default; `--force`
  refuses without a real non-test superadmin).
- Security headers incl. HSTS on HTTPS + Permissions-Policy.
- `docs/DEPLOYMENT.md` go-live checklist + `.env.production.example`.

### Upgrade from phase 2 (keep your `.env` — Razorpay test keys stay)
```bash
composer install
php artisan migrate --seed
npm install && npm run build
php artisan optimize:clear
php artisan adleadflow:health
```
