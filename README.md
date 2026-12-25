# Basobas

**A secure room and flat finder for Kathmandu valley, with smart ranking, safe visit booking, chat and an eSewa (test mode) deposit.**

Final year project, BCA, Tribhuvan University. Built with HTML, CSS, JavaScript, core PHP and MySQL on Apache (XAMPP). No framework, no PHP packages.

![Home page](docs/screenshots/01-home.png)

## What it does

Students and workers who move to Kathmandu valley usually find rooms through brokers and social posts. Basobas puts verified rooms in one place and ranks them for each person.

| Role | What they can do |
|---|---|
| **Tenant** | Confirm the email with a code. Set budget, college or office, and what matters most. See rooms **ranked with reasons**. Save favourites. Request a visit at a free time slot and **change the time** later. **Chat** with the landlord. Pay a deposit. **Cancel**. Review a room after a completed visit. |
| **Landlord** | Register with an ID photo. After the admin verifies it, post rooms with **photos and videos** and a map pin found by **searching a place**. Answer visit requests (the fee is shown before approving). Chat with tenants. **Delete** rooms. Edit the profile. |
| **Admin** | Approve rooms (with automatic warnings, a **Flagged** tab, and one-click filters). Verify landlords and give a reason when removing verification. Solve deposit disputes. Add other admins. See login attempts and unlock users. See analytics and the audit log. |

### More than add, edit and delete

- **Ranking algorithm** written from scratch: weighted cosine similarity plus the Haversine distance formula ([how it works](docs/03-ALGORITHMS.md)). "Nearest" works with a chosen college or with **Use my location**.
- **Clash-free visit booking.** Two tenants can never get the same time slot (database transaction with a row lock). Moving a visit is checked in the same way. The move-in date can never be before the visit.
- **Deposit held until the visit is done.** The tenant pays by eSewa, Basobas holds it, then releases it to the landlord or refunds it. **The landlord pays the 5% platform fee**, not the tenant ([details](docs/05-PAYMENT-AND-DEPOSITS.md)).
- **Email confirmation with a one-time code (OTP)**, sent by our own SMTP code, or shown on screen in demo mode.
- **Notifications** with icons: click one to open the exact booking or room, delete it, filter unread.
- **Chat** between tenant and landlord, tied to each visit request. The admin can read it for disputes.
- **Fraud controls:** landlord ID verification, admin approval, warnings for the same map point, very low prices and copied photos, hidden rooms for unverified landlords, reviews only after a completed visit ([details](docs/04-SECURITY-AND-FRAUD.md)).
- **Security layer written by hand:** bcrypt passwords, prepared statements, output escaping, CSRF tokens, session hardening, login lockout with an admin unlock page, upload checks for photos and videos, role and ownership checks, audit log.
- **Payment fallback.** If your Wi-Fi blocks the eSewa test site, a clearly labelled **demo payment page** takes over, so the deposit flow can still be shown.
- Map view (Leaflet and OpenStreetMap, with place search), admin charts drawn with plain HTML and CSS, filters and sorting on every list (cancelled and rejected at the end).

| Tenant dashboard | Notifications |
|---|---|
| ![Tenant dashboard](docs/screenshots/11-tenant-dashboard.png) | ![Notifications](docs/screenshots/12-notifications.png) |

| Ranked search with reasons | Landlord dashboard |
|---|---|
| ![Ranked search](docs/screenshots/10-search-ranked.png) | ![Landlord dashboard](docs/screenshots/20-landlord-dashboard.png) |

More screenshots are in [docs/screenshots](docs/screenshots).

## Quick start (Windows + XAMPP)

The full guide with troubleshooting is **[docs/SETUP_MANUAL.md](docs/SETUP_MANUAL.md)**. The short version:

1. Install [XAMPP](https://www.apachefriends.org/) (PHP 8.x). Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Put this folder in `C:\xampp\htdocs\` and name it exactly **`basobas`**.
3. Open `http://localhost/phpmyadmin`, go to **Import**, import `database/schema.sql`, then `database/seed.sql`.
4. Open **http://localhost/basobas/**.

**Already installed the first version?** Do not re-import. Run `database/migrate_v2.sql` instead (SQL tab in phpMyAdmin). Your data is kept.

### Demo accounts (created by `seed.sql`)

| Role | Email | Password |
|---|---|---|
| Admin | `admin@basobas.test` | `Admin@123` |
| Landlord (verified) | `landlord1@basobas.test` | `Landlord@123` |
| Landlord (waiting for verification) | `landlord4@basobas.test` | `Landlord@123` |
| Tenant (has preferences) | `tenant1@basobas.test` | `Tenant@123` |
| Tenant (no preferences yet) | `tenant2@basobas.test` | `Tenant@123` |

Seed accounts are already email-confirmed. A **new** account asks for a code: in the default demo mode the code is shown on the screen. The seed data has 28 rooms, bookings in every state, reviews, a chat, a pending bait-price listing with warnings, and an open deposit dispute. Dates are relative to the day you import.

## Documentation

| File | What is inside |
|---|---|
| [SETUP_MANUAL.md](docs/SETUP_MANUAL.md) | Step by step install on Windows, real emails, payment, upgrading, troubleshooting |
| [01-REQUIREMENTS.md](docs/01-REQUIREMENTS.md) | Functional and non-functional requirements |
| [02-DESIGN.md](docs/02-DESIGN.md) | Architecture, use case, ER, DFD diagrams, page map, database tables |
| [03-ALGORITHMS.md](docs/03-ALGORITHMS.md) | Ranking, Haversine, clash check, with worked examples |
| [04-SECURITY-AND-FRAUD.md](docs/04-SECURITY-AND-FRAUD.md) | Threat and defence tables, how fraud warnings work and what they cannot do |
| [05-PAYMENT-AND-DEPOSITS.md](docs/05-PAYMENT-AND-DEPOSITS.md) | Who pays whom, the fee calculation, eSewa checks, demo payment page |
| [06-TEST-PLAN.md](docs/06-TEST-PLAN.md) | Test cases, results, honest limits |
| [07-USER-MANUAL.md](docs/07-USER-MANUAL.md) | How to use each role |
| [08-EVALUATION-GUIDE.md](docs/08-EVALUATION-GUIDE.md) | How to measure the ranking (precision at 5) for the result chapter |
| [09-REPORT-OUTLINE.md](docs/09-REPORT-OUTLINE.md) | Chapter plan for the TU project report |
| [CODE-GUIDE.md](docs/CODE-GUIDE.md) | Where everything is in the code, for the viva |
| [presentation/](presentation) | Proposal slides (short and detailed) and the presenter guide |

## Project structure

```
basobas/
  index.php, search.php, room.php, login.php, register.php, verify_email.php,
  profile.php, messages.php, notifications.php ...                public pages
  tenant/    preferences, booking, payment (eSewa and demo page), review
  landlord/  dashboard, add/edit/delete room, visit requests
  admin/     dashboard, listings, users, payments, login security, audit log
  includes/  the code behind the pages (database, security, ranking, deposits, eSewa, email, OTP ...)
  assets/    CSS, JavaScript, Leaflet map library
  database/  schema.sql, seed.sql, migrate_v2.sql
  tests/     unit tests (ranking algorithm and the booking, fee and payment rules)
  docs/      documentation and diagrams
  uploads/   room photos and videos (public)      private/  landlord ID photos (blocked from the browser)
```

## Run the unit tests

```
C:\xampp\php\php.exe tests\test_recommender.php     (26 checks)
C:\xampp\php\php.exe tests\test_rules.php           (31 checks)
```
The first reproduces the worked example from the proposal slides. The second checks the fee rounding, the visit and move-in date rules, email masking, safe redirects and the eSewa signature.

## Limits (please read)

- **Payment is eSewa test mode only.** No real money moves. The deposit "hold", "release" and "refund" are recorded in the database; they are not real bank transfers. Going live needs a registered business and an eSewa merchant account.
- **Fraud warnings are automatic rule checks, not proof.** They tell the admin where to look. The admin decides.
- Distance is a straight line (Haversine), not the road distance.
- Map tiles, the place search and the eSewa test payment need internet.
- Room coordinates in the seed data are approximate and for demonstration.
- Built and tested for a local XAMPP server. It is not hardened for the public internet (see the last section of the setup manual).

## Credits

[Leaflet](https://leafletjs.com) (BSD 2-Clause) draws the maps. Map data and the place search are from [OpenStreetMap](https://www.openstreetmap.org/copyright) contributors (Nominatim). The icons are simple outline shapes in the style of [Feather icons](https://feathericons.com) (MIT). eSewa test credentials are the public ones from eSewa's developer documentation.

No license file is included yet. Add one if you plan to share the code beyond your college.
