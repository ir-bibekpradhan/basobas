# 4. Security and fraud prevention

Every control here is written in our own code (no security library). The "Where" column shows the file to open in a viva.

## 4.1 Threats and defences

| Threat | What it means | Defence | Where |
|---|---|---|---|
| **Password theft** | A database leak shows passwords | `password_hash()` with bcrypt. Only the hash is stored. `password_verify()` checks it. | `register.php`, `login.php` |
| **SQL injection** | Typing SQL into a form | PDO prepared statements everywhere. User values never go into the SQL text. Filters and sorts that build SQL use only fixed words from our own lists. | `includes/db.php`, all pages |
| **Cross-site scripting (XSS)** | Saved script runs in other users' browsers | Every value is printed through `e()` (`htmlspecialchars`). A Content-Security-Policy allows scripts only from our own site and has no inline scripts. Map popups are built as DOM text, not HTML. | `includes/functions.php`, `assets/js/app.js` |
| **CSRF** | Another website makes your browser send a form | A secret token in every form, checked with `hash_equals()`. Logout and every action need a POST with a token. Session cookie is `SameSite=Lax`. | `csrf_field()`, `check_csrf()`, `require_post()` |
| **Session fixation and hijacking** | Stealing or planting a session ID | New session ID after login and logout. Cookie is `HttpOnly` (and `Secure` on HTTPS). 30 minute inactivity timeout. | `login_user()`, `start_secure_session()` |
| **Brute force** | Trying many passwords | After 5 failed tries in 15 minutes the email is locked (a higher limit applies per IP address). The same message is shown for wrong password and unknown email, and a dummy hash check keeps the timing equal. | `includes/auth.php`, `login.php` |
| **Forced browsing** | A tenant types an admin address | `require_role()` on every protected page, checked on the server on every request. | `includes/auth.php` |
| **Using another user's data** (IDOR) | Changing an ID in the address or form | Every query that changes data also checks the owner: `landlord_id = me`, `tenant_id = me`. Not found or not yours gives 404. | `landlord/*`, `tenant/*` |
| **Disabled accounts** | A disabled user keeps a session | The user row is loaded and `is_active` checked on every request. | `current_user()` |
| **Open redirect** | A login link sends the user to another site | The "go back after login" path is accepted only if it is a plain path on our own site. | `is_local_path()` |
| **Malicious upload** | A script uploaded as a picture | The real file type is read with `getimagesize()`. Only JPG, PNG, WEBP up to 2 MB. The file is renamed to a random name with the right extension. The upload folder blocks script execution. | `includes/upload.php`, `uploads/.htaccess` |
| **Private files exposed** | Anyone opens a landlord's ID photo | ID photos live in `private/ids`, which Apache blocks. Only the admin viewer script (`admin/document.php`) can show them, and it logs every view. | `private/.htaccess`, `admin/document.php` |
| **Clickjacking and content sniffing** | Page framed by another site | `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, CSP. | `send_security_headers()` |
| **Information leak** | Error details shown to visitors | `DEBUG` is off by default. Database errors show a friendly message only. | `config.php`, `includes/db.php` |
| **Payment tampering and replay** | Changing the amount, or reusing a success link | The server sets the amount. Signature, owner, amount, one-time use and eSewa's own status are all checked ([details](05-PAYMENT-AND-DEPOSITS.md)). | `tenant/esewa_return.php` |
| **Admin abuse and disputes** | Nobody knows who did what | Audit log of logins, approvals, payments, releases, refunds and ID views. Logs cannot be changed from the website. | `audit_log()`, `admin/audit.php` |

## 4.2 Fraud prevention

| Fraud | How it happens | Control |
|---|---|---|
| **Fake landlord** | Someone posts rooms they do not own | The landlord uploads an ID photo. The admin must verify it before the landlord can add any room. |
| **Fake or changed listing** | A room that does not exist, or a good room replaced after approval | Every new room and every edit waits for admin approval. |
| **Bait price** | A very low price to attract tenants | If the rent is below **half** of the average for the same area and room type (needs at least 3 comparable rooms), a warning is shown to the admin. |
| **Duplicate listing** | The same place posted by two landlords | A warning if another landlord has a room within about 30 metres. |
| **Stolen photos** | Photos copied from another listing | Each photo gets a SHA-256 hash. A warning if another landlord already uploaded the identical file. |
| **Deposit scam** | A landlord takes the deposit and disappears | The deposit goes to Basobas first and is **held** until the visit is done. The tenant can confirm, report a problem, or cancel for a refund. The admin solves disputes. |
| **Fake reviews** | Reviews from people who never visited | Only the tenant of a **completed** booking can review, once per booking (database `UNIQUE` key). |
| **Off-platform dealing and scraping** | Phone numbers collected from pages | The landlord's phone is shown only after the landlord approves that tenant's visit. |
| **Fake accounts** | Many accounts for spam | Strong password rule, a limit of 5 new accounts per IP address per hour, login lockout. |

The fraud checks only **warn**. The admin decides. They live in [`includes/fraud.php`](../includes/fraud.php) and run each time a room is saved.

### Limits (be honest in the report)

- A website cannot prove that a room exists. These controls reduce fraud and leave a record; they do not remove it. Tell tenants to confirm the room at the visit before paying more.
- Email verification and phone OTP are not included (they need an email or SMS service).
- The deposit hold is recorded in the database. Real escrow needs a payment provider and a registered business.
- The login throttle counts by email and IP address. Behind a shared network or a proxy, the IP limit could affect many users.

## 4.3 How each control was tested

Each row below is a test case in [06-TEST-PLAN.md](06-TEST-PLAN.md). For the report, take a screenshot of each blocked attack.

| Attack | Test |
|---|---|
| SQL injection | Put `' OR '1'='1` and `'; DROP TABLE users--` in search fields and the login email. Pages still work and the `users` table is intact. |
| XSS | Save a room whose title is `<script>alert(1)</script>`. It appears as text, never runs, in search, room page and admin page. |
| CSRF | POST an action without the token. The server answers 403. |
| Forced browsing | As a tenant, open `/admin/dashboard.php`. 403. |
| IDOR | As another landlord, POST to approve a booking or edit a room that is not yours. 404 and nothing changes. |
| Brute force | Five wrong passwords, then the correct one. Still locked. |
| Session fixation | Compare the session cookie before and after login. It changes. |
| Upload | Upload a PHP file renamed `.jpg`. Rejected. Upload a real PNG. The stored name is random. |
| Payment | Tampered signature, wrong amount, wrong owner, status not COMPLETE and a replayed link are all rejected. |
