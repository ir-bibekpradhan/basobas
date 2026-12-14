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

Real payments and bank payouts, chat between tenant and landlord, rental agreements, road distance, mobile app, Nepali language, learning the weights from user clicks, email or SMS messages.

## 1.6 Assumptions

- Rent is in Nepali rupees (NPR) per month.
- One visit slot is 30 minutes. The deposit is 10% of the monthly rent and Basobas keeps 5% of the deposit as a service fee. These numbers are settings in `config.php`.
- The eSewa integration uses the public test environment.
