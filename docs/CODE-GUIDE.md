# Code guide

Read this before the viva. It explains how a request travels through the code and where each feature lives.

## 1. How one page works

Every page starts with the same line:

```php
require_once __DIR__ . '/includes/init.php';
```

`includes/init.php` then:
1. sets the time zone and loads `config.php`;
2. loads the helper files (database, functions, auth, upload, ranking, fraud, deposits, eSewa, components);
3. sends the security headers and starts the session.

After that, a typical page does these things in order:

```php
$user = require_role('tenant');      // 1. who may open this page? (403 if not allowed)
if (is_post()) { check_csrf(); ... } // 2. if a form was sent: check the CSRF token, validate, save
$rows = db_all('SELECT ... WHERE id = ?', [$id]);   // 3. read data with a prepared statement
require 'includes/header.php';       // 4. print the page: header, HTML (escaped with e()), footer
```

Files ending in `_action.php` only accept POST (`require_post()`), change data, then redirect.

## 2. The files in `includes/`

| File | What it does | Main functions |
|---|---|---|
| `db.php` | One PDO connection and small query helpers | `db()`, `db_all()`, `db_one()`, `db_value()`, `db_run()` |
| `functions.php` | Session start, security headers, escaping, CSRF, flash messages, formatting, audit log, notifications | `e()`, `csrf_field()`, `check_csrf()`, `require_post()`, `flash()`, `audit_log()`, `notify()`, `is_local_path()` |
| `auth.php` | Login state, roles, brute-force limit, input checks | `current_user()`, `require_role()`, `login_user()`, `is_locked_out()`, `valid_password()` |
| `recommender.php` | The ranking algorithm (no database calls) | `haversine_km()`, `fit_*()`, `score_room()`, `rank_rooms()`, `explain_room()` |
| `deposits.php` | Deposit amount, release, refund, automatic release | `deposit_for_rent()`, `release_deposit()`, `refund_deposit()`, `auto_release_deposits()` |
| `esewa.php` | eSewa signing and checking | `esewa_form_fields()`, `esewa_read_callback()`, `esewa_check_status()` |
| `fraud.php` | Warnings for the admin | `check_listing_fraud()` |
| `upload.php` | Safe image upload | `save_uploaded_image()`, `uploaded_files()` |
| `components.php` | Reusable HTML | `render_room_card()`, `status_badge()`, `render_stars()` |
| `header.php`, `footer.php`, `error_page.php` | The page frame | |

## 3. Where is each feature?

| Feature | Open |
|---|---|
| Ranking and match percent | `includes/recommender.php`, used by `search.php` |
| Search filters and sorting | `search.php` |
| Visit clash check | `tenant/book.php` |
| Deposit amount (10%) | `deposit_for_rent()`; set in `landlord/booking_action.php` |
| eSewa start | `tenant/pay.php` |
| eSewa checks | `tenant/esewa_return.php` |
| Hold, release, refund | `includes/deposits.php`; buttons in `tenant/dashboard.php`, `tenant/booking_action.php`, `admin/payment_action.php` |
| Fraud warnings | `includes/fraud.php`, shown in `admin/listings.php` |
| Landlord verification | `register.php` (ID upload), `admin/users.php`, `admin/user_action.php` |
| Login lockout | `includes/auth.php`, `login.php` |
| Admin charts | `admin/dashboard.php` (`bar_chart()` writes plain HTML) |
| Map | `assets/js/app.js` (uses Leaflet only to draw) |
| Styling | `assets/css/style.css` (colours are variables at the top) |

## 4. Settings you can change (`config.php`)

| Setting | Meaning |
|---|---|
| `DEPOSIT_PERCENT` | Deposit as a percent of the monthly rent (10) |
| `SERVICE_FEE_PERCENT` | Basobas fee on a released deposit (5) |
| `AUTO_RELEASE_HOURS` | Hours after the visit before automatic release (48) |
| `VISIT_MINUTES`, `VISIT_DAYS_AHEAD` | Slot length (30) and how far ahead one can book (14) |
| `MAX_LOGIN_ATTEMPTS`, `LOCKOUT_MINUTES` | Lockout rule (5 in 15 minutes) |
| `SESSION_TIMEOUT` | Inactivity time before logout (1800 seconds) |
| `MAX_UPLOAD_BYTES`, `MAX_IMAGES_PER_ROOM` | Photo limits (2 MB, 5 photos) |
| Default weights | The `DEFAULT` values in `database/schema.sql`, table `tenant_preferences` |

## 5. Add a new page (example)

1. Create `tenant/example.php`.
2. Start with `require_once __DIR__ . '/../includes/init.php';` and `$user = require_role('tenant');`.
3. Read data with `db_all()` and a `?` placeholder for every user value.
4. For a form: put `<?= csrf_field() ?>` inside it and call `check_csrf()` first when `is_post()`.
5. Print every value with `e()`.
6. Add a link in `includes/header.php`.

## 6. Questions you may be asked

| Question | Short answer |
|---|---|
| Why prepared statements? | The SQL and the data are sent separately, so data cannot change the SQL. |
| Why `e()` on every output? | It turns `<` and `"` into safe text, so saved script cannot run. |
| What does the CSRF token do? | A form from another site does not know our secret token, so it is rejected. |
| Why does the booking use a transaction with `FOR UPDATE`? | So two simultaneous requests cannot both pass the clash check. |
| Why is the deposit amount not in the form? | The browser can be changed by the user. The server reads the rent from the database. |
| Why call eSewa's status API too? | The return link can be typed by anyone. Only eSewa itself can say the money arrived. |
| Why multiply cosine by the mean fit? | Cosine ignores size: an evenly average room would score 1.0. See [03-ALGORITHMS](03-ALGORITHMS.md). |
| Why no cron job? | XAMPP has no easy scheduler, so due deposits are released when a dashboard opens. The release is safe to repeat. |
| What is simulated? | The payout and the refund. They are recorded in the database; eSewa test mode moves no money. |
