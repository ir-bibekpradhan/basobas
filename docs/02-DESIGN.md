# 2. System design

The diagrams below are images so they can be pasted into the project report. The editable sources are in [`diagrams/src`](diagrams/src) (Mermaid text files).

## 2.1 Architecture

A normal three-layer web application: the browser shows pages, PHP on Apache makes every decision, MySQL stores the data. The browser is never trusted: the server re-checks roles, amounts, time and ownership.

![Architecture](diagrams/architecture.png)

## 2.2 Use case diagram

![Use cases](diagrams/use-case.png)

## 2.3 Data flow diagrams

**Level 0 (context)**

![DFD level 0](diagrams/dfd-level0.png)

**Level 1**

![DFD level 1](diagrams/dfd-level1.png)

## 2.4 Entity relationship diagram

![ER diagram](diagrams/er-diagram.png)

### Tables in short

| Table | Purpose |
|---|---|
| `users` | All accounts. `role` is tenant, landlord or admin. `email_verified` is set by the emailed code. Landlords have `is_verified`, the admin's reason when verification was removed, and an ID photo name. |
| `login_attempts` | Every login try, used for the lockout. |
| `areas`, `landmarks` | Neighbourhoods and colleges/offices with coordinates. |
| `rooms`, `room_images` | Listings and their photos. The photo hash is used to find copied photos. |
| `fraud_flags` | Warnings shown to the admin. |
| `tenant_preferences` | Budget, landmark, wanted facilities and the five weights for the ranking. |
| `favourites` | Saved rooms. |
| `bookings` | A visit request plus the deposit: status, deposit status, dispute, fee and payout. |
| `payments` | One row for each eSewa attempt, with a unique transaction ID. |
| `reviews` | One review per completed booking (`booking_id` is unique). |
| `email_otps` | The one-time codes sent by email (stored hashed, with expiry and wrong-try counter). |
| `room_videos` | Videos of a room (photos are in `room_images`). |
| `messages` | The chat of one visit request. |
| `notifications` | Messages to users, with an icon kind and a link to the exact page. |
| `audit_logs` | A record of important actions. |

## 2.5 Booking and payment sequence

![Sequence](diagrams/sequence-booking-payment.png)

## 2.6 Deposit states

![Deposit states](diagrams/deposit-states.png)

## 2.7 Ranking flow

![Ranking flow](diagrams/ranking-flow.png)

## 2.8 Page map

| Area | Pages |
|---|---|
| Public | `index.php`, `search.php`, `room.php`, `login.php`, `register.php`, `verify_email.php`, `logout.php`, `profile.php`, `messages.php`, `notifications.php`, `notification_action.php` |
| Tenant (`tenant/`) | `dashboard.php`, `preferences.php`, `book.php`, `booking_action.php`, `favourite.php`, `pay.php`, `pay_demo.php`, `esewa_return.php`, `esewa_failed.php`, `review.php` |
| Landlord (`landlord/`) | `dashboard.php`, `room_form.php`, `room_status.php`, `room_delete.php`, `bookings.php`, `booking_action.php` |
| Admin (`admin/`) | `dashboard.php`, `listings.php`, `listing_action.php`, `users.php`, `user_action.php`, `admin_new.php`, `payments.php`, `payment_action.php`, `security.php`, `audit.php`, `document.php` |

Files that end in `_action.php` only accept a form submission (POST with a CSRF token). They change data and then redirect, so a refresh cannot repeat the action.

## 2.9 Design decisions

| Decision | Reason |
|---|---|
| Core PHP, one file per page | The university asks for our own modules, and it is easy to follow in a viva. |
| PDO with prepared statements | Stops SQL injection. |
| The server decides amounts, times and ownership | The browser can be changed by the user. |
| Deposit goes to Basobas first | Makes it possible to hold it until the visit is done. |
| No cron job: deposits are released when a dashboard opens | XAMPP has no easy scheduler. The release is safe to repeat. |
| Room edits go back to `pending` | Stops a landlord from changing a room after it was approved. |
| Leaflet only for drawing the map | Ranking, distance and booking do not use it. |
| Notifications carry a link and a kind | One click opens the exact booking or room (`?booking=ID`, `?room=ID`), and the page shows only that item. |
| Rooms are never really deleted | A landlord's delete sets the status to `deleted`. Old bookings, payments and reviews still make sense. |
| Email codes with our own SMTP client | No mail library. Demo mode shows the code on screen so the project runs without an email server. |
| A built-in demo payment page | College Wi-Fi often blocks the eSewa test site. The page is labelled, uses the same signing and checks, and can be switched off. |
| Rooms of an unverified landlord are hidden | One SQL rule (`public_room_sql()`) used by search, the home page, the room page and booking. |
| The platform fee is paid by the landlord | It is taken from the deposit before the payout, so the tenant sees one clear amount. |
