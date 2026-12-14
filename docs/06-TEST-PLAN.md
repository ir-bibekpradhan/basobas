# 6. Test plan and results

## 6.1 Strategy

| Level | What | How |
|---|---|---|
| Unit | The ranking algorithm and the Haversine formula | `php tests/test_recommender.php` (26 checks) |
| Functional | Every feature for every role | The test cases in 6.3, done by hand in the browser |
| Security | The attacks in [04-SECURITY-AND-FRAUD.md](04-SECURITY-AND-FRAUD.md) | Test cases S1 to S14 |
| Result analysis | Is the ranking better than a plain filter? | [08-EVALUATION-GUIDE.md](08-EVALUATION-GUIDE.md) |

## 6.2 What the author ran before handing over

| Run | Result |
|---|---|
| Unit test of the algorithm | 26 passed, 0 failed |
| 170 automated end-to-end checks over HTTP against a running copy (PHP 8.3, MariaDB 10.11): every role, bookings, deposits, disputes, reviews, uploads, fraud flags, registration, and all the attacks in section 4 | 170 passed, 0 failed |
| Row-lock test with two database connections | The second request waits for the first |
| Browser run (Edge, desktop and phone width) of all main pages | No JavaScript errors and no Content-Security-Policy violations |
| `php -l` on every PHP file | No syntax errors |

**Honest limits of these runs:**

- The real eSewa test server could not be reached from the author's network. The payment return flow was tested against a local stand-in for its status API. Repeat the payment once on your own computer (case P1).
- The clash check was tested for correct logic and for lock behaviour at database level, but not with two truly simultaneous browser requests.
- Tested in Edge. Try Chrome and Firefox as well.
- The folder protection (`.htaccess` files that block `private/`, `includes/`, `database/`, `tests/` and script execution in `uploads/`) is applied only by Apache. The author's test server did not apply it, so **test cases S10 and S11 must be checked on your XAMPP**.
- The seed data is small (28 rooms). It shows how things work; it does not measure performance at scale.

Please re-run the test cases below on your own laptop and put your own results and screenshots in the report. Your results are the ones the examiners will ask about.

## 6.3 Test cases

Use the demo accounts from the README. "Expected" is what you should see.

### Accounts (A)

| ID | Steps | Expected |
|---|---|---|
| A1 | Register a tenant with valid data | Account created, you are logged in |
| A2 | Register with a weak password (`abc`) | Error: at least 8 characters, a letter and a number |
| A3 | Register with an email that exists | Error: already registered |
| A4 | Register as landlord without an ID photo | Error: must upload an ID photo |
| A5 | Log in with a wrong password | Generic error "Wrong email or password" |
| A6 | Log in with an email that does not exist | The **same** generic error |
| A7 | 5 wrong passwords, then the correct one | "Too many wrong attempts", locked for 15 minutes |
| A8 | Log out | Logged out. The dashboard needs a login again |
| A9 | Admin disables a tenant who is logged in | The tenant's next click sends them to the login page |

### Rooms and search (R)

| ID | Steps | Expected |
|---|---|---|
| R1 | As guest, search with area, type and max rent | Only matching approved rooms |
| R2 | Sort by rent low to high | Prices in ascending order |
| R3 | As `tenant1`, open Find rooms | Sorted by *Best match*, each card shows % match and reasons |
| R4 | Set preferences with a bad budget (`50`) | Error messages, nothing saved |
| R5 | As `landlord4` (not verified), open Add room | Redirected with a message about verification |
| R6 | Admin verifies `landlord4`, who then adds a room with a photo | Room saved as *pending* |
| R7 | Add a room with a pin outside Kathmandu valley | Error about the pin |
| R8 | Add a room without a photo | Error: add at least one photo |
| R9 | Approve the pending room as admin | It appears in search |
| R10 | Edit an approved room as its landlord | Status goes back to *pending* |
| R11 | Mark a room rented | It disappears from search |
| R12 | Add a room at the same pin as another landlord's room, with a very low rent | The admin sees fraud warnings |

### Booking and deposit (B)

| ID | Steps | Expected |
|---|---|---|
| B1 | Tenant requests a visit | "Visit request sent", landlord is notified |
| B2 | Another tenant requests the same room and time | "That time is already taken" |
| B3 | Request the next 30-minute slot | Accepted |
| B4 | Request a time like 10:15, 07:30, a past date, a date over 14 days ahead | Rejected with a message |
| B5 | Landlord approves | Deposit = 10% of rent, status *unpaid* |
| B6 | Another landlord tries to approve it (POST) | 404, nothing changes |
| B7 | Tenant chooses *I will pay at the visit*, landlord confirms received | Deposit status *paid direct*, no fee |
| B8 | After the visit time, the tenant presses *Release deposit* | Status *released*, fee 5%, landlord notified |
| B9 | Tenant reports a problem instead | Dispute *open*, deposit stays held |
| B10 | Admin refunds the dispute | Deposit *refunded*, dispute *resolved* |
| B11 | Tenant cancels before the visit with a held deposit | Booking cancelled, deposit refunded |
| B12 | Leave a held deposit more than 48 hours after the visit and open any dashboard | Released automatically (not if a dispute is open) |

### Payment (P)

| ID | Steps | Expected |
|---|---|---|
| P1 | Pay a deposit with eSewa test account (setup manual, Step 7) | Back on Basobas: payment successful, deposit *held* |
| P2 | Open the same return link again | "Already confirmed". Nothing is added twice |
| P3 | Cancel on the eSewa page | Back with "cancelled or failed", booking still *unpaid* |
| P4 | Edit the `data` value in the return link | "could not be verified" |
| P5 | Use another tenant's return link | "does not belong to your account" |

### Reviews and messages (V)

| ID | Steps | Expected |
|---|---|---|
| V1 | Try to review before the visit is completed | Access denied |
| V2 | Landlord marks the visit completed, tenant reviews | Review shown on the room page |
| V3 | Review the same booking twice | Blocked |
| V4 | Open notifications | The list is shown and the counter goes to zero |

### Security (S)

| ID | Steps | Expected |
|---|---|---|
| S1 | `' OR '1'='1` in the search area field and in the login email | No error, no extra results, no login |
| S2 | A room title `<script>alert(1)</script>` | Shown as text everywhere, never runs |
| S3 | Remove the CSRF token from a form and submit (browser developer tools) | 403 |
| S4 | As tenant, open `/basobas/admin/dashboard.php` | 403 |
| S5 | As tenant, open `/basobas/landlord/dashboard.php` | 403 |
| S6 | As landlord 2, open the edit page of landlord 1's room | 404 |
| S7 | Compare the session cookie before and after login (developer tools, Application tab) | It changes |
| S8 | Upload a `.php` file renamed `.jpg` | Rejected |
| S9 | Upload a real PNG | Stored under a random 32-letter name |
| S10 | Open `/basobas/private/ids/anyfile.png` and `/basobas/includes/db.php` in the browser | 403 (Apache blocks them) |
| S11 | Open `/basobas/uploads/` | No file list (403) |
| S12 | As a landlord, open `/basobas/admin/document.php?user_id=1` | 403 |
| S13 | Open `/basobas/logout.php` by typing the address | "only accepts form submissions" |
| S14 | Open the room page as a guest | The landlord's phone is hidden |

### Unit (U)

| ID | Steps | Expected |
|---|---|---|
| U1 | `C:\xampp\php\php.exe tests\test_recommender.php` | `26 passed, 0 failed` |

## 6.4 Test report table (copy into your report)

| ID | Description | Expected | Actual | Pass / Fail | Screenshot |
|---|---|---|---|---|---|
| A1 | | | | | |
