# Feni Live Bakery — Bug Analysis

**Tarikh:** 2026-10-31
**Project:** Ultimate POS (Laravel 9.52.4), local Laragon setup (`http://fenilivebakery.test`, PHP 8.2)

Ei report e code ar config dekhe ja bug pawa geche ta **phase** hisebe shajano. Ek ek phase ek ek kore solve korun. Protiti phase shesh hole site ta ekbar check kore porer phase e jan.

Ekhon porjonto shudhu local-e chalanor jonno `.env` er `APP_URL`, `APP_ENV`, `APP_DEBUG` change kora hoyeche. Kono code change kora hoy nai.

## Kivabe check kora hoyeche

- `app/`, `routes/`, `config/`, `database/` er shob PHP file e `php -l` (syntax check) chalano hoyeche. Kono syntax error nai, shudhu 5 ta deprecation warning ache.
- App boot kore protiti route-er controller class ar method ache kina check kora hoyeche.
- Code e jei view file er naam use kora hoyeche (`view()`, `@include`, `@extends`) segulo ache kina check kora hoyeche.
- Linux server-e upload korle file naam-er boro/choto haat (case) mismatch hobe kina scan kora hoyeche. **Kono mismatch nai.**
- Registration, payment link, impersonation (sign in as user) er code haat diye pora hoyeche.

## Phase gulo ek nojore

| Phase | Ki | Koyta | Code change? | Kotota kaj |
|-------|----|-------|--------------|------------|
| [Phase 1](#phase-1--config-thik-kora) | Config thik kora | 5 | Na, shudhu `.env` / json | 10 minute |
| [Phase 2](#phase-2--security) | Security | 1 | Haa, choto | 15 minute |
| [Phase 3](#phase-3--500-error-ar-bhanga-route) | 500 error ar bhanga route | 4 | Haa, choto | 30 minute |
| [Phase 4](#phase-4--registration-form) | Registration form | 4 | Haa | 1 ghonta |
| [Phase 5](#phase-5--online-payment-link) | Online payment link | 1 (5 ta bhag) | Haa | 1-2 ghonta |
| [Phase 6](#phase-6--cleanup-ar-bhobishyot) | Cleanup ar bhobishyot | 4 | Haa, choto | Proyojon moto |

## Progress checklist

- [x] **Phase 1** (2026-10-31)
  - [x] 1.1 `APP_URL` / `APP_ENV` / `APP_DEBUG`
  - [x] 1.2 Public registration bondho
  - [x] 1.3 `ADMINISTRATOR_USERNAMES` set
  - [x] 1.4 `modules_statuses.json` thik
  - [x] 1.5 Mail setup (ashtai `log` e; asol SMTP baki)
- [x] **Phase 2** (2026-10-31)
  - [x] 2.1 "Sign in as user" security hole
- [x] **Phase 3** (2026-10-31)
  - [x] 3.1 `PaymentAccountController` route (+ duplicate sells route, duplicate `logout` naam)
  - [x] 3.2 Payment link e bhul token dile 500
  - [x] 3.3 Dead route (`myfatoorah/process` baki — vendor package er)
  - [x] 3.4 Restaurant `show` view nai
- [x] **Phase 4** (2026-10-31)
  - [x] 4.1 Validation error hariye jay (+ register page e error dekhano)
  - [x] 4.2 Validation message bhul
  - [x] 4.3 Disposable email bypass
  - [x] 4.4 Affiliate referral middleware nai (comment thik kora, feature banano hoy nai)
- [x] **Phase 5** (2026-10-31)
  - [x] 5.1 `confirmPayment` er bug gulo (+ Stripe zero-decimal currency)
- [x] **Phase 6** (2026-10-31)
  - [ ] 6.1 Quotation / packing list PDF view nai — feature bondho rakha hoyeche, view banano hoy nai
  - [x] 6.2 Optional parameter required er age
  - [x] 6.3 Installer PHP version check
  - [x] 6.4 Envato purchase code — main app theke system tai bad (2026-12-24)
  - [x] 6.5 `custom_views` folder nai (notun pawa)

## Shob phase er por baki kaj

- **6.1:** Quotation / packing list PDF feature lagle 2 ta view file banate hobe.
- **1.5:** Sotti email pathate SMTP details (jemon Gmail app password) bosate hobe.
- **3.3:** `GET /myfatoorah/process` (vendor package er route) — MyFatoorah byabohar na korle kichu korar dorkar nai.
- **Live e deploy korle:** `APP_DEBUG="false"`, `APP_ENV="live"`, ar `APP_URL` e asol domain din.

---

## Phase 1 — Config thik kora

Kono code change lage na, shudhu `.env` ar `modules_statuses.json`. `.env` change korar por chalan:
```
php artisan optimize:clear
```

### 1.1 `APP_URL` / `APP_ENV` / `APP_DEBUG` — ✅ kora hoyeche

`APP_URL="https://localhost"` chilo. [AppServiceProvider.php:42-46](../app/Providers/AppServiceProvider.php#L42-L46) URL `https` hole shob link https e force kore. Laragon e SSL na thakay CSS/JS load hoto na ar login kaj korto na.

Ekhon:
```
APP_URL="http://fenilivebakery.test"
APP_ENV="local"
APP_DEBUG="true"
```
Live e dile `APP_DEBUG="false"` korte hobe.

### 1.2 Public registration bondho kora

**Gurutto:** High

`.env` e `ALLOW_REGISTRATION=true`. Tai `/register` ba `/business/register` khule je keu notun business ar user khulte pare. Ek business er data onno business dekhte pay na, tobu database e oporichito account jombe. Kono reCAPTCHA o chalu nai (`ENABLE_RECAPTCHA="false"`).

**Fix:** ✅ Kora hoyeche
```
ALLOW_REGISTRATION=false
```
Test: `/register` ar `/business/register` ekhon home page e redirect kore.

Eta korle Phase 4 er registration bug gulo baire theke ar dekha jabe na. Tai Phase 4 pore korlei chole.

### 1.3 `ADMINISTRATOR_USERNAMES` set kora

**Gurutto:** Medium

[AuthServiceProvider](../app/Providers/AuthServiceProvider.php) e `backup`, `superadmin`, `manage_modules` permission shudhu ei list er user der deya hoy. List khali, tai keu Backup ar Module page khulte pare na.

**Fix:** ✅ Kora hoyeche
```
ADMINISTRATOR_USERNAMES=azmir2002
```
Test: `azmir2002` er ekhon `superadmin` ar `backup` permission ache.

### 1.4 `modules_statuses.json` thik kora

**Gurutto:** Low

22 ta module `true` kora, kintu `Modules/` folder nai. Tai kono module (Essentials, Accounting, Manufacturing...) ashole load hoy na.

**Fix:** ✅ Kora hoyeche — shob 22 ta `false` kora. Pore kono module (Modules folder shoho) jog korle oi module ta abar `true` korun.

### 1.5 Mail setup

**Gurutto:** Medium (email lagle)

`MAIL_MAILER="sendmail"`, kintu Windows/Laragon e `sendmail` nai. Tai invoice email, password reset email jabe na.

**Ashtai fix:** ✅ `MAIL_MAILER="log"` kora hoyeche. Ekhon email pathano hole error hoy na, email ta `storage/logs/` e log hoye thake.

**Asol fix (baki):** Sotti email pathate chaile SMTP diye set korun, jemon Gmail:
```
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=apnar-email@gmail.com
MAIL_PASSWORD=gmail-app-password
MAIL_ENCRYPTION=tls
```

---

## Phase 2 — Security

### 2.1 "Sign in as user" diye je kono user hisebe login kora jay

**Gurutto:** High
**Jayga:** [app/Http/Controllers/ManageUserController.php:464-481](../app/Http/Controllers/ManageUserController.php#L464-L481)

```php
if (! auth()->user()->can('superadmin') && empty(session('previous_user_id'))) {
    abort(403);
}
...
Auth::loginUsingId($id);
```

Session e `previous_user_id` thaklei check pass hoye jay. Kintu `$id` ar `previous_user_id` ek kina seta check kora hoy na. Superadmin kono user hisebe login korar por (`save_current` diye) oi user er session e `previous_user_id` set thake. Tokhon oi user `/sign-in-as-user/{je kono id}` khule onno je kono user hisebe login korte pare, onno business er Admin o.

Phase 1.3 e superadmin set korar por ei feature ta ashole chalu hobe, tai eta Phase 1 er porei thik kora dorkar.

**Fix:** Superadmin na hole shudhu ager user e ferot jete din:
```php
$is_superadmin = auth()->user()->can('superadmin');
if (! $is_superadmin && (int) $id !== (int) session('previous_user_id')) {
    abort(403, 'Unauthorized action.');
}
```

**Test:** Superadmin hisebe onno user e "sign in as" korun, tarpor URL e onno ekta user ID diye `/sign-in-as-user/{id}` khulun. 403 ashte hobe. "Back to ..." button kaj korte hobe.

**✅ Kora hoyeche:** [ManageUserController.php:466-469](../app/Http/Controllers/ManageUserController.php#L466-L469) e upore deya fix ta lagano hoyeche. Temporary user diye (database rollback kore) test kora hoyeche:

| Case | Result |
|------|--------|
| Superadmin → staff user (`save_current` diye) | Allowed |
| Impersonated staff → onno user | 403 |
| Impersonated staff → ferot superadmin e | Allowed |
| Shadharon staff (`previous_user_id` nai) → admin | 403 |

---

## Phase 3 — 500 error ar bhanga route

Choto choto fix. Egulo korle URL sorasori khulle 500 error ar ashbe na, ar `php artisan route:cache` kaj korbe.

### 3.1 `PaymentAccountController` route bhanga

**Gurutto:** Medium
**Jayga:** [routes/web.php:151](../routes/web.php#L151)

```php
Route::resource('payment-account', 'PaymentAccountController');
```

Ei naam e kono controller nai (account er kaj `AccountController` kore). `/payment-account` khulle 500 error ashe. `php artisan route:list`, `route:cache` ar `optimize` command gulo `Class "PaymentAccountController" does not exist` error diye fail kore.

**Fix:** Line ta muche din.

**Test:** `php artisan route:list` error chara cholte hobe.

**✅ Kora hoyeche.** Fix korte giye aro duto jinish pawa geche, segulo o thik kora hoyeche:
- **Duplicate sells route:** `routes/web.php` e 10 ta sells route (`/toggle-subscription`, `/sells/drafts`, `Route::resource('sells', ...)` ityadi) duibar chilo. Prothom copy ta string controller naam (`'SellController@getDrafts'`) diye lekha, ja ei project e resolve hoy na. Niche er copy ta prothom ta ke override korto bole ekhon cholto. Prothom copy ta muche deya hoyeche.
- **Duplicate `logout` route naam:** `Auth::routes()` `POST /logout` ke `logout` naam dey, ar `GET /logout` ke abar ekoi naam deya chilo. Eta `php artisan route:cache` ke fail korato. `GET /logout` theke `->name('logout')` shoriye deya hoyeche. Header er logout link `action()` diye URL banay, tai eta te kono prabhab nai.

Ekhon `php artisan route:list` ar `php artisan route:cache` duto i kaj kore.

### 3.2 Payment link e bhul token dile 500 error

**Gurutto:** Medium
**Jayga:** [app/Http/Controllers/SellPosController.php:1972-1977](../app/Http/Controllers/SellPosController.php#L1972-L1977)

```php
$transaction = Transaction::where('invoice_token', $token)->...->first();
$business = $transaction->business;   // $transaction null hole ekhane crash
...
if (!empty($transaction) && ...)       // null check ta pore kora
```

Bhul ba purono `/pay/{token}` link khulle "Something went wrong" er bodole 500 error ashe.

**Fix:** `$transaction` null kina seta `->business` access korar age check korun.

**Test:** `http://fenilivebakery.test/pay/abc123` khulle 500 na, "Something went wrong" ashte hobe.

**✅ Kora hoyeche.** `$transaction` khali hole shuru tei "Something went wrong" dekhiye thame. Test: `/pay/abc123` → 200, "Something went wrong, please try again later".

### 3.3 Dead route (route ache, method nai)

**Gurutto:** Low

Egulo `Route::resource()` diye register hoyeche kintu controller e oi method nai. UI theke kothao link kora nai, kintu URL sorasori khulle 500 error ashe.

**Fix:** `->only([...])` ba `->except([...])` diye bad din, ba alada route hole line ta muche din.

| Route | Missing method |
|-------|----------------|
| `DELETE /account/account/{account}` | `AccountController@destroy` |
| `GET /cash-register/{id}/edit`, `PUT /cash-register/{id}`, `DELETE /cash-register/{id}` | `CashRegisterController@edit/update/destroy` |
| `GET /customer-group/{id}` | `CustomerGroupController@show` |
| `GET /discount/{id}` | `DiscountController@show` |
| `DELETE /invoice-layouts/{id}` | `InvoiceLayoutController@destroy` |
| `GET /myfatoorah/process` | `MyFatoorahController@process` |
| `GET /purchase-return/{id}/edit`, `PUT /purchase-return/{id}` | `PurchaseReturnController@edit/update` |
| `GET /reports/get-opening-stock` | `ReportController@getOpeningStock` |
| `GET /sales-commission-agents/{id}` | `SalesCommissionAgentController@show` |
| `GET /sell-return/create`, `GET /sell-return/{id}/edit`, `PUT /sell-return/{id}`, `GET /sell-return/get-product-row` | `SellReturnController@create/edit/update/getProductRow` |
| `PUT /sells/{id}`, `DELETE /sells/{id}` | `SellController@update/destroy` |
| `POST /backup` | `BackUpController@store` |

**✅ Kora hoyeche** (`myfatoorah/process` chara). Protiti `Route::resource()` e `->only([...])` ba `->except([...])` deya hoyeche, ar `/reports/get-opening-stock` ar `sell-return/get-product-row` er alada route muche deya hoyeche.

`GET /myfatoorah/process` route ta `vendor/myfatoorah/laravel-package` er service provider register kore, tai seta ekhane change kora hoy nai. MyFatoorah gateway byabohar na korle eta kono shomoshsha kore na.

**Test:** Admin hisebe login kore 18 ta main page (Home, Sells, POS, Products, Purchases, Purchase/Sell return, Cash register, Customer group, Discount, Account, Invoice layout, Commission agent, Backup, Tables, Modifiers, Profit-loss report) khola hoyeche. Shob gulo 200 dey. Muche dewa route gulo (`/payment-account`, `/reports/get-opening-stock`, `/customer-group/1`) ekhon 500 er bodole 404/405 dey.

### 3.4 Restaurant table / modifier set er `show` view nai

**Gurutto:** Low

- [app/Http/Controllers/Restaurant/TableController.php:115](../app/Http/Controllers/Restaurant/TableController.php#L115) → `restaurant.table.show`
- [app/Http/Controllers/Restaurant/ModifierSetsController.php:171](../app/Http/Controllers/Restaurant/ModifierSetsController.php#L171) → `restaurant.modifier_sets.show`

Ei URL gulo sorasori khulle 500 error ashe. UI theke link nai.

**Fix:** Route theke `show` bad din (3.3 er moto `->except(['show'])`).

**✅ Kora hoyeche.** `tables` ar `modifiers` resource e `->except(['show'])` deya hoyeche.

---

## Phase 4 — Registration form

Phase 1.2 e registration bondho korle egulo baire theke dekha jabe na. Registration abar chalu korar age egulo thik korte hobe.

### 4.1 Registration form er validation error hariye jay

**Gurutto:** High (registration chalu thakle)
**Jayga:** [app/Http/Controllers/BusinessController.php:131-256](../app/Http/Controllers/BusinessController.php#L131-L256)

`$request->validate([...])` call ta `try { ... } catch (\Exception $e)` er bhitore ache. Validation fail hole Laravel `ValidationException` throw kore, ar seta `\Exception` er child class. Tai catch block eta dhore fele.

**Ki hoy:** Keu registration form e bhul ba kom tottho dile (jemon username age theke ache, zip code khali), field-wise error dekhay na. Tar bodole shudhu "Something went wrong" ashe, ar log e protibar ekta `EMERGENCY` entry jome.

**Fix:** `validate()` call ta `try` er baire niye ashun, ba catch er shuru te `ValidationException` abar throw korun:
```php
} catch (\Illuminate\Validation\ValidationException $e) {
    throw $e;
} catch (\Exception $e) {
```

**Test:** Registration form e age theke thaka username (`azmir2002`) diye submit korun. "Something went wrong" na, username field er niche error ashte hobe.

**✅ Kora hoyeche.** `catch (\Exception)` er age `ValidationException` abar throw kora hoy, tai Laravel form e error niye ferot pathay.

Fix korte giye aro ekta jinish pawa geche: [register_form.blade.php](../resources/views/business/partials/register_form.blade.php) shudhu reCAPTCHA er error dekhay, onno field er error dekhanor code nai. Tai backend thik korleo error page e dekha jeto na. [register.blade.php](../resources/views/business/register.blade.php) e form er upore `@include('layouts.partials.error')` jog kora hoyeche. Ei partial ta purchase page gulo o use kore, ar shob error ekta lal box e dekhay.

### 4.2 Registration validation message bhul

**Gurutto:** Low
**Jayga:** [app/Http/Controllers/BusinessController.php:150-168](../app/Http/Controllers/BusinessController.php#L150-L168)

- `'email.email'` key duibar ache. Ditiyo ta (unique message) prothom ta ke override kore, tai email er format bhul holeo "already been taken" dekhay. Ditiyo ta hobe `'email.unique'`.
- `password.required` ar `password.min` message e attribute hisebe `business.username` deya, tai error e "Username" dekhay.
- `'name.currency_id'` key bhul, hobe `'currency_id.required'`.

4.1 thik na kora porjonto ei message gulo dekha jabe na, tai 4.1 er por korun.

**✅ Kora hoyeche.** Tin ta key i thik kora hoyeche.

### 4.3 Disposable email block kora shohoje bypass hoy

**Gurutto:** Medium
**Jayga:** [app/Http/Controllers/BusinessController.php:523-537](../app/Http/Controllers/BusinessController.php#L523-L537)

Disposable email (jemon mailinator) check shudhu AJAX helper `postCheckEmail` e ache, ar seta tokhoni chole jokhon browser `is_disposable_email` pathay. Asol registration (`postRegister`) e `indisposable` rule nai. Tai JavaScript off kore ba sorasori POST kore disposable email diye register kora jay, `DO_NOT_ALLOW_DISPOSABLE_EMAIL=true` korleo.

**Fix:** Setting chalu thakle `postRegister` er email rule e `indisposable` jog korun.

**✅ Kora hoyeche.** `DO_NOT_ALLOW_DISPOSABLE_EMAIL=true` thakle `postRegister` nijei email check kore, browser ki pathay ta dekhe na. Setting off thakle ager motoi kono check nai.

### 4.4 Affiliate referral middleware er kono code nai

**Gurutto:** Medium (affiliate feature lagle)
**Jayga:** [routes/web.php:88-96](../routes/web.php#L88-L96)

Comment e lekha ache `/register?ref=CODE` er code ta `CaptureAffiliateReferral` middleware cookie te rakhe. Kintu ei naam e kono class nai, [app/Http/Kernel.php](../app/Http/Kernel.php) e register kora nai, ar route e o lagano nai. Tai `ref` code kothao save hoy na, referral attribution kaj kore na.

**Fix:** Affiliate lagle middleware ta likhun. Na lagle comment ta muche din. `/register` redirect ta thakleo kono khoti nai.

**✅ Kora hoyeche (comment).** Cookie ta save korleo seta porar moto kono code nai — affiliate er kaj Superadmin module kore, ar oi module ei project e nai. Tai middleware banano hoy nai. Comment ta bodle sotti obostha lekha hoyeche: `?package=` form e pouchay, `?ref=` ekhon kothao pora hoy na. Affiliate system lagle seta notun feature hisebe banate hobe.

### Phase 4 test result

Registration shudhu test er jonno chalu kore, temporary data diye (database rollback kore) test kora hoyeche:

| Case | Result |
|------|--------|
| Age theke thaka username | "The username has already been taken." |
| Bhul email format | "The Email must be a valid email address." (age "already taken" dekhato) |
| Password khali | "The Password field is required." (age "Username" dekhato) |
| Currency khali | "The Currency field is required." |
| Disposable email, setting on | "This email is not allowed." |
| Disposable email, setting off | Registration hoy, `/login` e jay |
| Shob thik tottho | Registration hoy, `/login` e jay |
| Register page e error | Lal box e error dekhay |

Test er por database e ager motoi 1 user, 1 business.

---

## Phase 5 — Online payment link

Shudhu POS settings e "payment link" (customer ke online e taka dewar link) chalu korle ei phase lagbe. Byabohar na korle pore korun.

### 5.1 `confirmPayment` er bug gulo

**Gurutto:** Medium
**Jayga:** [app/Http/Controllers/SellPosController.php:2032-2094](../app/Http/Controllers/SellPosController.php#L2032-L2094)

- **Card payment "cash" hisebe save hoy:** `'method' => 'cash'` hardcode kora. Stripe/Razorpay theke payment ashleo report e cash dekhabe, tai cash register ar account er hisab milbe na.
- **Login chara, shudhu ID diye call kora jay:** Route ta `/confirm-payment/{id}` public, ar `invoice_token` diye na, sorasori transaction ID diye kaj kore. `invoicePayment()` er moto `status == 'final'` ar `enable_payment_link` check o nai.
- **Bhul gateway dile 500:** `$this->{'pay_' . $request->gateway}` — gateway er value `razorpay`/`stripe` chara onno kichu hole PHP `Error` throw kore. `catch (\Exception)` `Error` dhore na, tai page 500 dekhay.
- **Amount float:** `$total_payable * 100` integer e round kora hoy na (jemon `19.99 * 100 = 1998.9999...`). Stripe integer amount chay.
- **Pura paid invoice:** `$total_payable` 0 ba negative holeo gateway call hoy.

**Fix:**
- Gateway whitelist korun: `in_array($request->gateway, ['razorpay', 'stripe'])`
- Amount `(int) round($total_payable * 100)` korun
- `$total_payable <= 0` hole ferot pathan
- `method` e gateway er naam rakhun
- Route ID er bodole token diye korun, ar `status` / `enable_payment_link` check korun

**✅ Kora hoyeche.**
- Route ekhon `/confirm-payment/{token}`. Transaction `invoice_token` diye khoja hoy, tai ID anumaan kore onno invoice e payment pathano jay na. [guest_payment_form.blade.php](../resources/views/sale_pos/partials/guest_payment_form.blade.php) er 2 ta form o token pathay.
- Invoice `final` na hole, ba POS settings e payment link off thakle, payment neya hoy na.
- Shudhu `razorpay` ar `stripe` gateway chole. Onno value dile 500 er bodole "Something went wrong" niye payment page e ferot jay.
- Baki taka 0 ba kom hole gateway call hoy na.
- Payment `card` hisebe save hoy (gateway er naam `gateway` column e thake).
- Notun `gatewayAmount()` method amount ke integer e round kore. Payment page (`data-amount`) ar backend charge ekhon ekoi method use kore, tai duto te ekoi amount jay.

Fix korte giye arekta bug pawa geche: page e Stripe er `data-amount` zero-decimal currency (JPY, KRW ityadi) er jonno `* 100` korto na, kintu backend shob shomoy `* 100` korto. Tai oi currency te customer page e jei amount dekhto, tar 100 gun charge hoto. `gatewayAmount()` eta o thik kore. BDT te eta kono prabhab felto na.

**Test** (temporary invoice ar fake gateway diye, database rollback kore; asol Stripe/Razorpay call kora hoy nai):

| Case | Result |
|------|--------|
| `gatewayAmount(19.99, BDT)` | 1999 |
| `gatewayAmount(199.995, BDT)` | 20000 (round) |
| `gatewayAmount(1500, JPY)` | 1500 |
| Payment link off | Payment neya hoy nai |
| Gateway `evil` | 500 na, payment page e ferot, kichu save hoy nai |
| Thik Stripe payment (৳199.99) | Save hoyeche: `card`, `stripe`, 19999 paisa charge, invoice `paid` |
| Already paid invoice | Gateway abar call hoy nai |
| Token er bodole ID | Invoice khuje pay na |
| Payment page | Render hoy |

---

## Phase 6 — Cleanup ar bhobishyot

Ekhon kono shomoshsha kore na, kintu kono feature chalu korle ba PHP update korle shomoshsha hobe.

### 6.1 Quotation / packing list PDF er view file nai

**Jayga:** [app/Http/Controllers/SellPosController.php:2822](../app/Http/Controllers/SellPosController.php#L2822), [:2861](../app/Http/Controllers/SellPosController.php#L2861)

`sale_pos.receipts.download_quotation_pdf` ar `sale_pos.receipts.download_packing_list_pdf` view file nai. Ekhon `config/constants.php` e `enable_download_pdf => false`, tai route gulo 403 dey. Feature ta chalu korle 500 error ashbe.

**Fix:** Feature chalu korar age view file duto banan.

**Kora hoy nai.** Feature ta `config/constants.php` e bondho (`enable_download_pdf => false`), tai ekhon route gulo 403 dey, 500 na. View er design (ki ki tottho, kon layout) apnar proyojon er upor nirbhor kore, tai anumaan kore banano hoy nai. Feature lagle bolben.

### 6.2 Optional parameter required parameter er age

- [app/Utils/TransactionUtil.php:4832](../app/Utils/TransactionUtil.php#L4832) — `$start_date`, `$end_date`, `$location_id`, `$user_id` optional, kintu tader pore `$permitted_locations` required.
- [app/Http/Controllers/MyFatoorahController.php:81](../app/Http/Controllers/MyFatoorahController.php#L81) — `$package_id = null` er pore required parameter ache.

PHP 8.x e eta deprecation warning dey, ar default value gulo kono kaje lage na. Bhobishyot er PHP version e error hote pare.

**Fix:** Optional parameter gulo shesh e niye jan, ba default value muche din. Caller gulo o check korte hobe.

**✅ Kora hoyeche.**
- `getGrossProfit()`: `$permitted_locations` ke `= null` default deya hoyeche. Function er code already khali value ke "kono location filter nai" hisebe dhore. Ekmatro caller shob argument pathay, tai kono prabhab nai.
- `getPayLoadData()`: `$package_id` er `= null` muche deya hoyeche. Ekmatro caller shob argument pathay.

`php -l` e ar kono deprecation warning ashe na. Profit-loss report page 200 dey, ar `getGrossProfit()` location shoho o chara duto bhabei cholche.

### 6.3 Installer er PHP version check er logic bhul

**Jayga:** [app/Http/Controllers/Install/InstallController.php:104](../app/Http/Controllers/Install/InstallController.php#L104)

```php
$output['php'] = (PHP_MAJOR_VERSION >= 7 && PHP_MINOR_VERSION >= 1);
```

Major ar minor alada kore check kora, tai PHP 8.0 (minor 0) fail kore, ar 9.0 o fail korbe. Ashole composer PHP 8.1 chay. App already install kora, tai ekhon eta shudhu notun install e problem kore.

**Fix:** `version_compare(PHP_VERSION, '8.1.0', '>=')`

**✅ Kora hoyeche.**

### 6.4 Envato purchase code

`.env` e `ENVATO_PURCHASE_CODE="12345678"` placeholder. Ekhon license check comment kora ([IsInstalled.php](../app/Http/Middleware/IsInstalled.php)), tai app chole. Kintu update ba reinstall e asol code lagbe.

**Fix:** Asol purchase code din.

**2026-12-24:** Main app er web installer ar purchase code er code muche deya hoyeche. License form ekhon shudhu module install er jonno ache. Version update korte: `php artisan migrate --force`.

### 6.5 `custom_views` folder nai (notun pawa)

**Jayga:** [config/view.php:17](../config/view.php#L17)

View path er list e `base_path('custom_views')` ache — ekhane rakha view `resources/views` er ekoi naam er view er bodole use hoy (customize korar jonno). Kintu folder ta nai, tai `php artisan view:cache` (ar `php artisan optimize`) `The "custom_views" directory does not exist` error diye fail korto.

**✅ Kora hoyeche.** Khali `custom_views/` folder (`.gitkeep` shoho) banano hoyeche. Ekhon `php artisan view:cache` shob Blade template compile kore.
