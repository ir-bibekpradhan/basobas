# Basobas

**A secure room and flat finder for Kathmandu valley, with smart ranking, safe visit booking and an eSewa (test mode) deposit.**

Final year project, BCA, Tribhuvan University. Built with HTML, CSS, JavaScript, core PHP and MySQL on Apache (XAMPP). No framework, no PHP packages.

![Home page](docs/screenshots/01-home.png)

## What it does

Students and workers who move to Kathmandu valley usually find rooms through brokers and social posts. Basobas puts verified rooms in one place and ranks them for each person.

| Role | What they can do |
|---|---|
| **Tenant** | Set budget, college or office, and what matters most. See rooms **ranked with reasons**. Save favourites. Request a visit at a free time slot. Pay a deposit with eSewa. Review a room after a completed visit. |
| **Landlord** | Register with an ID photo. After the admin verifies it, post rooms with photos and a map pin. Approve or reject visit requests. Receive the deposit. |
| **Admin** | Approve listings (with **fraud warnings**), verify landlords, solve deposit disputes, see analytics and the audit log. |

### More than add, edit and delete

- **Ranking algorithm** written from scratch: weighted cosine similarity plus the Haversine distance formula ([how it works](docs/03-ALGORITHMS.md)).
- **Clash-free visit booking.** Two tenants can never get the same time slot (database transaction with a row lock).
- **Deposit that is held until the visit is done.** Tenant pays by eSewa, Basobas holds it, then releases it to the landlord (5% service fee) or refunds it ([details](docs/05-PAYMENT-AND-DEPOSITS.md)).
- **Fraud controls:** landlord ID verification, admin approval, duplicate-location and bait-price warnings, copied-photo detection, reviews only after a completed visit ([details](docs/04-SECURITY-AND-FRAUD.md)).
- **Security layer written by hand:** bcrypt passwords, prepared statements, output escaping, CSRF tokens, session hardening, login lockout, upload checks, role and ownership checks, audit log.
- Map view (Leaflet and OpenStreetMap, for display only), admin charts drawn with plain HTML and CSS, in-app notifications.

| Ranked search with reasons | Room page with map |
|---|---|
| ![Ranked search](docs/screenshots/10-search-ranked.png) | ![Room page](docs/screenshots/13-room.png) |

## Quick start (Windows + XAMPP)

The full guide with pictures-in-words and troubleshooting is **[docs/SETUP_MANUAL.md](docs/SETUP_MANUAL.md)**. The short version:

1. Install [XAMPP](https://www.apachefriends.org/) (PHP 8.x). Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Put this folder in `C:\xampp\htdocs\` and name it exactly **`basobas`**.
3. Open `http://localhost/phpmyadmin`, go to **Import**, import `database/schema.sql`, then `database/seed.sql`.
4. Open **http://localhost/basobas/**.

### Demo accounts (created by `seed.sql`)

| Role | Email | Password |
|---|---|---|
| Admin | `admin@basobas.test` | `Admin@123` |
| Landlord (verified) | `landlord1@basobas.test` | `Landlord@123` |
| Landlord (waiting for verification) | `landlord4@basobas.test` | `Landlord@123` |
| Tenant (has preferences) | `tenant1@basobas.test` | `Tenant@123` |
| Tenant (no preferences yet) | `tenant2@basobas.test` | `Tenant@123` |

The seed data has 28 rooms, bookings in every state, reviews, a pending bait-price listing with fraud warnings, and an open deposit dispute, so every screen has something to show. Dates are relative to the day you import.

## Documentation

| File | What is inside |
|---|---|
| [SETUP_MANUAL.md](docs/SETUP_MANUAL.md) | Step by step install on Windows, test payment, troubleshooting |
| [01-REQUIREMENTS.md](docs/01-REQUIREMENTS.md) | Functional and non-functional requirements |
| [02-DESIGN.md](docs/02-DESIGN.md) | Architecture, use case, ER, DFD diagrams, page map, database tables |
| [03-ALGORITHMS.md](docs/03-ALGORITHMS.md) | Ranking, Haversine, clash check, with worked examples |
| [04-SECURITY-AND-FRAUD.md](docs/04-SECURITY-AND-FRAUD.md) | Threat and defence tables, how each one is tested |
| [05-PAYMENT-AND-DEPOSITS.md](docs/05-PAYMENT-AND-DEPOSITS.md) | Who pays whom, deposit states, eSewa checks |
| [06-TEST-PLAN.md](docs/06-TEST-PLAN.md) | Test cases, results, honest limits |
| [07-USER-MANUAL.md](docs/07-USER-MANUAL.md) | How to use each role |
| [08-EVALUATION-GUIDE.md](docs/08-EVALUATION-GUIDE.md) | How to measure the ranking (precision at 5) for the result chapter |
| [09-REPORT-OUTLINE.md](docs/09-REPORT-OUTLINE.md) | Chapter plan for the TU project report |
| [CODE-GUIDE.md](docs/CODE-GUIDE.md) | Where everything is in the code, for the viva |
| [presentation/](presentation) | Proposal slides (short and detailed) and the presenter guide |

## Project structure

```
basobas/
  index.php, search.php, room.php, login.php, register.php ...   public pages
  tenant/    preferences, booking, payment (eSewa), review
  landlord/  dashboard, add/edit room, visit requests
  admin/     dashboard, listings, users, payments, audit log
  includes/  the code behind the pages (database, security, ranking, deposits, eSewa ...)
  assets/    CSS, JavaScript, Leaflet map library
  database/  schema.sql and seed.sql
  tests/     unit test for the ranking algorithm
  docs/      documentation and diagrams
  uploads/   room photos (public)      private/  landlord ID photos (blocked from the browser)
```

## Test the ranking algorithm

```
C:\xampp\php\php.exe tests\test_recommender.php
```
Expected: `26 passed, 0 failed`. The test reproduces the worked example from the proposal slides.

## Limits (please read)

- **Payment is eSewa test mode only.** No real money moves. The deposit "hold", "release" and "refund" are recorded in the database; they are not real bank transfers. Going live needs a registered business and an eSewa merchant account.
- Distance is a straight line (Haversine), not the road distance.
- Map tiles and the eSewa test payment need internet.
- Room coordinates in the seed data are approximate and for demonstration.
- Built and tested for a local XAMPP server. It is not hardened for the public internet (see the last section of the setup manual).

## Credits

[Leaflet](https://leafletjs.com) (BSD 2-Clause) draws the maps. Map data is from [OpenStreetMap](https://www.openstreetmap.org/copyright) contributors. eSewa test credentials are the public ones from eSewa's developer documentation.

No license file is included yet. Add one if you plan to share the code beyond your college.
