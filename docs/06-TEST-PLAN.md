# 6. Test plan and results

## 6.1 Strategy

| Level | What | How |
|---|---|---|
| Unit | The ranking algorithm, Haversine, fee, visit dates, email masking, safe redirects, eSewa signature | `php tests/test_recommender.php` (26 checks) and `php tests/test_rules.php` (31 checks) |
| Functional | Every feature for every role | The test cases in 6.3, done by hand in the browser |
| Security | The attacks in [04-SECURITY-AND-FRAUD.md](04-SECURITY-AND-FRAUD.md) | Test cases S1 to S14 |
| Result analysis | Is the ranking better than a plain filter? | [08-EVALUATION-GUIDE.md](08-EVALUATION-GUIDE.md) |

## 6.2 What the author ran before handing over

| Run | Result |
|---|---|
| Unit tests (`test_recommender.php`, `test_rules.php`) | 26 and 31 passed, 0 failed |
| 188 automated end-to-end checks over HTTP against a running copy (PHP 8.3, MariaDB 10.11): every role, bookings, deposits, disputes, reviews, uploads, fraud flags, registration with the email code, and the attacks in section 4 | 188 passed, 0 failed |
| 177 more checks for the second version (including the review fixes): changing a visit time, move-in rule, notifications and deep links, filters and sorting, chat, deleting rooms, videos, pin and area check, adding admins, removing verification, profile and password, login unlock, IDs and search in admin pages, flagged tab, demo payment page, status-check settings | 177 passed, 0 failed |
| Email sending against a fake mail server (login, envelope, base64 body, no header injection, server down) | 10 passed, 0 failed |
| Real browser (Edge): place search on the map (live OpenStreetMap), pin and area, "Use my location" with a simulated position | 11 passed, 0 failed |
| Upgrade script `migrate_v2.sql` on a database made with the first version, run twice | Result identical to a fresh install (133 columns compared), data kept |
| Edge run of all main pages for every role, desktop and phone width | No JavaScript errors and no Content-Security-Policy violations |
| `php -l` on every PHP file | No syntax errors |

**Honest limits of these runs:**

- The real eSewa test server could not be reached from the author's network, **neither by the server nor by the browser**. The payment return flow was tested against a local stand-in for its status API, and the demo payment page was tested fully. Repeat the payment once on your own network (case P1).
- Email was tested against a fake mail server on the same computer, with encryption switched off (`SMTP_SECURE` = `none`). The encrypted `tls` and `ssl` modes and real Gmail were **not** tested. Try a real address once (setup manual, "Real emails").
- The clash check was tested for correct logic and for lock behaviour at database level, but not with two truly simultaneous browser requests.
- Tested in Edge. Try Chrome and Firefox as well.
- The folder protection (`.htaccess` files that block `private/`, `includes/`, `database/`, `tests/` and script execution in `uploads/`) is applied only by Apache. The author's test server did not apply it, so **test cases S10 and S11 must be checked on your XAMPP**.
- The seed data is small (28 rooms). It shows how things work; it does not measure performance at scale.
- The automatic test scripts depend on the author's computer and are not in the repository. The test cases below reproduce them by hand.

Please re-run the test cases below on your own laptop and put your own results and screenshots in the report. Your results are the ones the examiners will ask about.

## 6.3 Test cases

Use the demo accounts from the README. "Expected" is what you should see.

### Accounts (A)

| ID | Steps | Expected |
|---|---|---|
| A1 | Register a tenant with valid data | Account created, you are sent to the code page (then see E1 to E8) |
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

### Email confirmation (E)

| ID | Steps | Expected |
|---|---|---|
| E1 | Register a new tenant | You land on "Confirm your email". In demo mode the code is shown in a yellow box |
| E2 | Try to open the dashboard before confirming | Sent to the login page |
| E3 | Log in with the right password before confirming | Sent to the code page and a new code is made |
| E4 | Type a wrong code | "That code is not correct" |
| E5 | Type 5 wrong codes, then a sixth | "Too many wrong tries for this code" |
| E6 | Press "Send a new code" at once | "Please wait ... seconds" |
| E7 | Wait 60 seconds, press it again | A new code is sent and the old one stops working |
| E8 | Type the right code | You are logged in and the email is marked confirmed |
| E9 | Register the same email again before confirming | It is allowed (the first try could not log in) |
| E10 | Set up `config.local.php` for Gmail and register with a real email | The code arrives by email and is **not** shown on the screen |

### Version 2 features (N)

| ID | Steps | Expected |
|---|---|---|
| N1 | Request a visit with a move-in date before the visit date | "The move-in date must be on or after the visit date" |
| N2 | Change the time of your visit (Change time) | Status goes back to *pending*, the landlord is notified, the page shows only that booking |
| N3 | Change the time to a slot another tenant holds | "That time is already taken" |
| N4 | Move a visit that has a held deposit, then the landlord approves | The deposit stays *held* (not reset to unpaid) |
| N5 | Look at the Cancel button | Red, with a cross icon. Cancelling refunds a held deposit |
| N6 | Click a notification | The exact booking or room opens, showing only that item, and the notification is read |
| N7 | Delete one notification, then use "Mark all as read" and "Delete all" | Each works. Other users' notifications cannot be deleted |
| N8 | Open the tenant dashboard and the landlord requests list | Cancelled and rejected are at the end. Filters (chips) and sorting work |
| N9 | Send a message as tenant, answer as landlord, open as another tenant | Both see the chat, the other tenant gets "not found", the admin can read but not write |
| N10 | Delete a room that has an open visit | Refused with a message. A room without open visits is deleted and disappears everywhere |
| N11 | Upload an MP4 and a WEBM, then a text file renamed `.mp4`, then a 20 MB video | The two real videos work and play on the room page. The fake and the big one are refused |
| N12 | Add a room: search "Kalanki" in the map box and pick a result | The pin is dropped, the area becomes Kalanki, the address is filled. No latitude or longitude boxes are shown |
| N13 | Choose area New Baneshwor but place the pin in Kirtipur | "The address and the map do not match", nothing is saved |
| N14 | Search page: press "Use my location" | The list is sorted by distance from you. Without a place, "Nearest" explains what to do |
| N15 | As admin: add an admin with a wrong own password, then the right one | Refused, then created. The new admin can log in at once |
| N16 | As admin: remove a landlord's verification with no reason, then with a reason | Refused, then done. The landlord sees the reason in the profile and on the dashboard. Their rooms disappear from search |
| N17 | The landlord sends a new ID, the admin verifies again | The admin is notified. The rooms are back after verifying |
| N18 | Change the password on the profile page | Needs the current password. The old password stops working. You stay logged in |
| N19 | Lock a user with 5 wrong passwords, then open Admin, Login security | The user is listed as locked. Unlock lets them in at once |
| N20 | Admin: open the dashboard card "Rooms with warnings" | The Flagged tab opens with those rooms and the sentence that a warning is not proof |
| N21 | Admin payments page | Booking, payment, room and user IDs are shown, and search by ID works |
| N22 | Pay a deposit when eSewa cannot be reached | The yellow demo payment page appears, paying on it holds the deposit and the admin page marks it "demo page" |
| N23 | As a landlord, open a pending request | A box shows the deposit, the platform fee you pay and what you receive (for example Rs 800, Rs 40, Rs 760) |
| N25 | Move a paid visit, do not approve the new time, and let the time pass by 48 hours (or change the dates in phpMyAdmin) | No release button for the tenant. Then the deposit is refunded automatically and the visit is cancelled |
| N24 | Tenant dashboard: login with a disabled account | The same message as a wrong password. Nothing says "disabled" |


### Unit (U)

| ID | Steps | Expected |
|---|---|---|
| U1 | `C:\xampp\php\php.exe tests\test_recommender.php` | `26 passed, 0 failed` |
| U2 | `C:\xampp\php\php.exe tests\test_rules.php` | `31 passed, 0 failed` |

## 6.4 Test report table (copy into your report)

| ID | Description | Expected | Actual | Pass / Fail | Screenshot |
|---|---|---|---|---|---|
| A1 | | | | | |
