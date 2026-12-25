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
| **Fake email addresses** | Registering with someone else's email | The email must be confirmed with a 6 digit one-time code (OTP). The code is stored hashed, expires after 10 minutes, locks after 5 wrong tries, and a new one can be asked only once a minute (5 per hour). Until it is confirmed the account cannot log in. | `includes/otp.php`, `verify_email.php` |
| **Finding out which emails are registered** | Reading the login message | One generic message, "Wrong email or password.", for a wrong password, an unknown email **and a disabled account**. A dummy password check keeps the timing the same. | `login.php` |
| **Locking out real users** | Someone types wrong passwords for your email | The admin has a **Login security** page that lists locked emails and addresses and can unlock them at once. | `admin/security.php` |
| **Rooms of a landlord who lost verification** | A removed landlord keeps selling | When the admin removes verification (a reason is required), all of that landlord's rooms disappear from search, room pages and booking until verified again. The landlord sees the reason in the profile. | `public_room_sql()`, `profile.php` |
| **Silent new admins** | Someone creates an admin account | Only an existing admin can add one, must type their own password again, and it is written to the audit log. The public form can never create an admin. | `admin/admin_new.php` |
| **Pin that does not match the address** | A room shown in the wrong place | The pin must be within 5 km of the chosen area, otherwise the room is not saved and the landlord is told which area the pin is closest to. | `landlord/room_form.php` |
| **Fake videos** | A script uploaded as a video | The first bytes of the file must be a real MP4 or WEBM, at most 25 MB, saved under a random name. | `includes/upload.php` |
| **Pages sending data to other sites** | A script talking to a stranger's server | The Content-Security-Policy allows exactly one outside address for scripts to talk to: the OpenStreetMap place search. Videos only from our own site. | `send_security_headers()` |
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
| **Fake accounts** | Many accounts for spam | Email confirmation with a code, strong password rule, a limit of 5 new accounts per IP address per hour, login lockout. |
| **Pin placed far from the address** | A listing that pretends to be in a better area | The map pin is checked against the chosen area (see above). |

The fraud checks only **warn**. The admin decides. They live in [`includes/fraud.php`](../includes/fraud.php) and run each time a room is saved.

### How does the system know what is fraud?

**It does not know.** No website can. What Basobas does is look for **patterns that often go with fraud** and show them to the admin, who decides. Each warning is a simple rule you can read in [`includes/fraud.php`](../includes/fraud.php):

| Warning | The rule | A normal reason it can happen |
|---|---|---|
| Same map point as another landlord | Another landlord has a room within about 30 metres | Two landlords in the same apartment building |
| Rent far below the area average | Rent is below half of the average for the same area and room type (needs at least 3 similar rooms) | A real bargain, a very small room |
| Copied photo | The exact same photo file is on another landlord's room | The same building photographed by two owners, or a re-post by the same family |

So a warning means *please look at this room*. The admin sees them in the **Flagged** tab, next to the sentence "A warning is not proof". The other controls (ID check, admin approval, deposit held until the visit, reviews only after a visit) are what really protect a tenant. In the report, describe the warnings as *risk indicators*, not as fraud detection.

### Limits (be honest in the report)

- A website cannot prove that a room exists. These controls reduce fraud and leave a record; they do not remove it. Tell tenants to confirm the room at the visit before paying more.
- Email confirmation with a code (OTP) is included. Phone (SMS) OTP is not, because it needs a paid SMS service. In demo mode the code is shown on the screen, so demo mode must never be used on a real website.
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
