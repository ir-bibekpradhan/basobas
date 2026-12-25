# 1. Requirements

## 1.1 Purpose

Basobas helps tenants find a room or flat in Kathmandu valley, lets landlords list rooms safely, and gives an admin tools to keep the platform honest.

## 1.2 Users

| User | Description |
|---|---|
| Guest | A visitor who is not logged in. Can search and view approved rooms. |
| Tenant | Looks for a room. Needs an account. |
| Landlord | Owns rooms. Needs an account and admin verification. |
| Admin | Runs the platform. Created by the database seed, never by the website. |
| eSewa (external) | The payment service. Test mode only. |

## 1.3 Functional requirements

### Accounts
| ID | Requirement |
|---|---|
| F1 | A visitor can register as tenant or landlord with name, email, Nepali mobile number and password. |
| F2 | A landlord must upload an ID photo. Only the admin can see it. |
| F3 | A user can log in and out. The system locks login after 5 wrong attempts in 15 minutes. |
| F4 | The admin can verify or un-verify a landlord, and disable or enable an account. |

### Rooms
| ID | Requirement |
|---|---|
| F5 | A verified landlord can add a room: title, description, type, rent, area, address, facilities, map pin and 1 to 5 photos. |
| F6 | Every new or edited room waits for admin approval before it is visible. |
| F7 | The system warns the admin about suspicious rooms: same map point as another landlord, rent below half of the area average, a photo already used by another landlord. |
| F8 | A landlord can mark a room rented or available again. |

### Search and ranking
| ID | Requirement |
|---|---|
| F9 | Anyone can search with filters (area, type, rent range, facilities) and sort the results. |
| F10 | A tenant can save preferences: budget, college or office, maximum distance, room type, wanted facilities and five importance weights. |
| F11 | With preferences saved, rooms are ranked by a match score and each room shows the reasons. |
| F12 | Results can be shown on a map. A room page shows its location. |
| F13 | A tenant can save favourite rooms. |

### Booking and deposit
| ID | Requirement |
|---|---|
| F14 | A tenant can request a 30-minute visit slot between 8:00 and 18:00, up to 14 days ahead. |
| F15 | Two tenants can never hold the same slot for the same room, even if they click at the same moment. |
| F16 | The landlord can approve or reject a request. The deposit (10% of rent) is set when the landlord approves. |
| F17 | The tenant can pay the deposit with eSewa, or choose to pay at the visit. |
| F18 | An eSewa payment is accepted only after the signature, the owner, the amount, the one-time use and eSewa's own status check all pass. |
| F19 | A paid deposit is held. It is released to the landlord (minus a 5% fee) when the tenant confirms the visit, or automatically 48 hours after the visit if there is no complaint. |
| F20 | The tenant can cancel before the visit and get a held deposit back, or report a problem after the visit. The admin solves disputes by refunding or releasing. |

### Reviews, messages and control
| ID | Requirement |
|---|---|
| F21 | A tenant can review a room once per completed visit. Nobody else can review. |
| F22 | Users get in-app notifications about approvals, visits and payments. |
| F23 | The admin sees counts, charts (rooms and average rent per area, bookings by status), money totals and an audit log of important actions. |
| F24 | A new account must confirm its email with a 6 digit one-time code (OTP) before it can log in. The code expires after 10 minutes, locks after 5 wrong tries and can be sent again once a minute. |
| F25 | A tenant can change the time of a visit (the landlord approves the new time again). A deposit that is already held stays held. The move-in date must be on or after the visit date. |
| F26 | A tenant can cancel an open visit. A held deposit is refunded. |
| F27 | Tenant and landlord can chat about a visit request. The admin can read it. |
| F28 | Notifications have icons, can be filtered, deleted and marked read, and clicking one opens exactly the booking or room it is about. |
| F29 | Every list has filters and sorting, and cancelled or rejected items come last by default (tenant bookings, landlord requests and rooms, admin users, listings, payments and audit log). |
| F30 | A landlord can delete their own room (kept in the database for the history). A room with an open visit or a deposit on hold cannot be deleted. |
| F31 | A landlord can add videos (MP4 or WEBM) to a room. |
| F32 | The map pin is placed by searching a place or clicking, no coordinates are typed, and the pin must match the chosen area. |
| F33 | Search can sort by nearest to a chosen college or office, or to the user's own location. |
| F34 | Every user has a profile page: change name, phone and password. A landlord sees the verification status and reason, and can send a new ID. |
| F35 | When an admin removes a landlord's verification, a reason is required, and the landlord's rooms are hidden until verified again. |
| F36 | An admin can add other admins (typing their own password again to confirm). |
| F37 | The admin can see login attempts, who is locked, and unlock them. IDs of rooms, bookings, payments and users are shown and searchable in the admin pages. |
| F38 | If the eSewa test site cannot be reached, a clearly labelled demo payment page is used so the deposit flow still works. |

## 1.4 Non-functional requirements

| ID | Requirement | How it is met |
|---|---|---|
| N1 | Security | Hashed passwords, prepared statements, output escaping, CSRF tokens, session hardening, role and ownership checks, upload checks, audit log ([details](04-SECURITY-AND-FRAUD.md)). |
| N2 | Usability | Responsive layout that works on phones; clear messages; forms keep what the user typed after an error. |
| N3 | Performance | Search and ranking of a few hundred rooms finish in well under a second on a laptop. Larger data would need pagination in SQL and indexes. |
| N4 | Portability | Runs on any Windows laptop with XAMPP; no framework or package manager needed. |
| N5 | Maintainability | Plain PHP, one file per page, shared code in `includes/`, comments on the non-obvious parts. |
| N6 | Data protection | Landlord phone numbers are shown only after a visit is approved. ID photos are stored outside public access. |

## 1.5 Out of scope (future work)

Real payments and bank payouts, rental agreements, road distance, mobile app, Nepali language, learning the weights from user clicks, SMS messages (emails are supported through SMTP).

## 1.6 Assumptions

- Rent is in Nepali rupees (NPR) per month.
- One visit slot is 30 minutes. The deposit is 10% of the monthly rent and Basobas keeps 5% of the deposit as a service fee. These numbers are settings in `config.php`.
- The eSewa integration uses the public test environment.

- A visit must happen on or before the move-in date.
- The landlord pays the platform fee (5% of the deposit). The tenant pays only the deposit.