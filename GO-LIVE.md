# Going live — Universal POS (SaaS)

Run this on the server at any time to see what is left:

```
php artisan pos:go-live-check
```

It lists every item as OK, FIX (must be done) or WARN (advice), with the fix next to it.

## 1. Server and domain

- PHP 8.1+ with the usual Laravel extensions, MySQL 8, and the MySQL client tools (`mysqldump`, for backups).
- A domain with an **SSL certificate (HTTPS)**. SSLCommerz needs HTTPS to send customers back after paying.
- Give the web server user write access to `storage/` and `bootstrap/cache/`.

## 2. `.env` on the server

```
APP_ENV="live"
APP_DEBUG="false"
APP_URL="https://your-domain"
SESSION_SECURE_COOKIE=true

# only if mysqldump is not on the PATH (Windows)
# DB_DUMP_BINARY_PATH="C:/path/to/mysql/bin"
```

Then run:

```
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

## 3. Scheduler (cron)

Payment (baki) reminders, daily backups and other jobs run from Laravel's scheduler. Add **one** cron job:

```
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

On Windows use Task Scheduler to run `php artisan schedule:run` every minute.

## 4. Payments (Superadmin > Super Admin Settings > Payment Gateways)

- **SSLCommerz:** enter your live Store ID and Store password, untick **Sandbox**.
- **Offline payment:** if it is enabled, fill in the details (for example your bKash/Nagad merchant number).

## 5. Email and SMS

- **Email:** real SMTP details (Superadmin settings or `MAIL_*` in `.env`).
- **SMS (per business):** Business Settings > SMS Settings: pick the gateway, enter the API key and sender ID, press **Send test SMS**.
- **Baki reminders:** Notification Templates > Payment reminder > turn on **Auto send SMS**.

## 6. Backups

- They run daily at 01:30 once the scheduler runs (step 3). Make one now with `php artisan backup:run`.
- They appear in **Administer Backup**. Copy them off the server regularly (or set `BACKUP_DISK` to an off-site disk).

## 7. Final check

```
php artisan pos:go-live-check
```

All lines should be OK (warnings are advice). Then make a test subscription with a small real payment.

## Courier booking (Steadfast, Pathao, RedX)

Each shop sets this up itself: **Settings → Courier**.

- **Steadfast:** API key + Secret key from the Steadfast merchant panel. Steadfast has no sandbox, so the first booking is a real parcel.
- **Pathao:** client ID, client secret, merchant email and password, then press *Test and load stores* and pick the pickup store. Tick *Sandbox* to try it first.
- **RedX:** API access token from the RedX merchant panel; pickup store ID is optional.

Then on **Sell → All sales** or **Shipments**, the row menu has **Book courier**. The cash-on-delivery amount is filled with what the customer still owes.

The scheduler runs `php artisan pos:courier-sync` every hour (live/production only), so delivered or cancelled parcels update the sale's shipping status. It can also be run by hand.

When the courier pays you the cash it collected, open **Sell → Courier payouts → Record payout**, tick the parcels on the courier's statement and enter its charges. Each sale gets its payment and the charges are saved as an expense. A payout recorded by mistake can be undone from the same page.

## Offline POS

If the internet drops, cashiers can keep making **cash sales** on `/pos/offline`. The sales wait on the device and are sent when the connection is back.

- It needs **HTTPS** (step 1). Browsers do not allow offline pages on a plain `http://` address.
- Each device must open the normal POS **once with internet**, so it can save the product list. Open it daily to keep prices and stock current.
- Do not clear the browser's data while sales are waiting: they exist only on that device until sent.
- Sales marked *Needs attention* were refused by the server (for example, not enough stock). Fix the cause, then press *Send now*.

## VAT registers and Mushak-9.1 worksheet

- Where: Reports → VAT registers and return (needs the "View Tax report" permission; the return also needs access to all locations).
- Before a shop uses it: add its BIN in Business settings, set the VAT rate on each product, and add the BIN of each VAT-registered supplier.
- The worksheet does not submit anything. The shop copies the figures into the online return.
- The formulas follow NBR's Mushak-9.1 user guide v1.13 (2021). Rules changed in 2026 (quarterly filing came and went, new form Mushak-9.1.1), so have a VAT consultant check the first return.

## Subscribers and fees

- **There is no public sign-up.** The domain opens the login page. Your team adds each shop in **Subscribers -> Add subscriber**: shop, owner login, plan, fee and extra features. The next page shows the login details to copy or send on WhatsApp.
- Before the first real subscriber: set package prices (Packages), your support phone (Settings, first tab) and your bKash/Nagad/bank details (Settings -> Payment).
- **Fee collection** lists who owes money, whose plan is ending and what came in. Use *Receive fee* and *Renew* there.
- The shop owner sees an alert on every page (not on the selling screen) from the number of days set in **Reminders and SMS** before the plan ends, when a fee is due, and after it ends. Staff only see it once the plan has ended.
- Automatic reminders go out at 09:00 on set days (N, 3, 1 and 0 days before the end; 1 and 7 days after; 3 days before a due date, on it, then weekly). They need the scheduler (step 3). Without it they go out only on days someone opens the superadmin Overview. Emails also need real mail settings. WhatsApp reminders are opened and sent by hand.
- Extra features (payment accounts, orders, expiry, restaurant tools...) are switched on per shop in **Subscriber -> Edit**.
- **After a plan ends** the shop can sell for 5 more days (change it in **Reminders and SMS**; 0 = stop at once). Then new sales stop and old records stay visible. Free trials get no extra days.
- **SMS**: enter your own gateway account in **Reminders and SMS**, save, send a test, then tick the automatic option. Nothing is sent before that.
- **Instalments and free trials** are chosen under *Payment* when you add or renew a shop. An unpaid fee can also be split later on the shop's page.
- **Staff**: give each team member their own login and tick what they may do. Only the owner can delete shops, remove payments, change settings or see the **Activity history**.
- **Support tickets** come from the *Help* menu in each shop. Screenshots are kept in `storage/app/private`, so include that folder when you copy the site.
- **Notice to all shops** shows a message on every shop page except the selling screen.
- **Income report** has an Excel download. Deleting a shop also removes its fees from the report; stop its login instead to keep them.
- **Error log** in the System menu shows application errors, for the platform owner only.
