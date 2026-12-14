# 5. Payment and deposits

## 5.1 Who pays whom

| Step | Who pays whom | What the system does |
|---|---|---|
| 1. The tenant pays the deposit with eSewa | Tenant → Basobas | The money goes to the platform. Deposit status: **held**. |
| 2. The visit happens | Nothing moves | The tenant checks that the room is real and as described. |
| 3. Release | Basobas → Landlord | Status: **released**. Basobas keeps a **5% service fee**. |
| 4. Cancel or dispute | Basobas → Tenant | Status: **refunded**. The admin decides disputes. |

- **Deposit amount:** 10% of one month's rent, set by the server when the landlord approves the visit.
- **Release rule:** the tenant presses *release*, **or** the deposit is released automatically 48 hours after the visit if the tenant did not report a problem.
- **Pay at the visit:** the tenant can instead pay the landlord directly. The landlord marks it received. No fee is taken and Basobas holds nothing (`paid_direct`).
- The numbers (10%, 5%, 48 hours) are settings in `config.php`.

### What is real and what is simulated

| Part | Status |
|---|---|
| The tenant's eSewa payment | Real **test-mode** payment, with full server-side verification. No real money. |
| "Held", "released", "refunded", landlord payout | Recorded in the database only. eSewa test mode does not pay anyone out. |
| Going live | Needs a registered business, an eSewa merchant account and its own keys (kept outside the code). |

## 5.2 Deposit states

![Deposit states](diagrams/deposit-states.png)

`bookings.deposit_status` is one of `none`, `unpaid`, `held`, `released`, `refunded`, `paid_direct`. `bookings.dispute_status` is `none`, `open` or `resolved`. A deposit with an open dispute is never released automatically.

## 5.3 eSewa flow (ePay v2, test mode)

![Sequence](diagrams/sequence-booking-payment.png)

1. **Start (`tenant/pay.php`).** The server checks the booking belongs to the tenant, is approved and unpaid. It creates a `payments` row with a unique transaction ID (`BSB-<booking>-<time>-<random>`) and builds the form. **The amount comes from our database.** The form is signed: `HMAC-SHA256` over `total_amount=…,transaction_uuid=…,product_code=…` with the secret key, base64 encoded.
2. **eSewa.** The browser posts the form to `https://rc-epay.esewa.com.np/api/epay/main/v2/form`. The tenant pays with a test account.
3. **Return (`tenant/esewa_return.php`).** eSewa sends the tenant back with a base64 `data` value. Nothing in it is trusted until all of these pass:

| Check | If it fails |
|---|---|
| The signature on the returned data is valid, it covers the status, amount, transaction ID and product code, and the product code is ours | "could not be verified", nothing changes |
| The payment belongs to the logged-in tenant | "does not belong to your account" |
| The payment is still `initiated` (not used before) | "already confirmed" or "can no longer be used". Replaying the link does nothing |
| The returned amount equals the stored amount (eSewa may write `1,150.0`, the commas are removed) | Payment marked `failed` |
| The returned status is `COMPLETE` | Payment marked `failed` |
| **eSewa itself says `COMPLETE`** when the server asks the status API directly | If eSewa cannot be reached, nothing is confirmed and the tenant can retry the same link later |

4. **Save.** In one database transaction: payment → `success` (with eSewa's reference), booking → `held`. The `UPDATE ... WHERE status = 'initiated'` makes the change safe even if the link is opened twice at the same time.

### Test accounts (public, from eSewa's developer documentation)

| Item | Value |
|---|---|
| eSewa ID | `9806800001` to `9806800005` |
| Password | `Nepal@123` |
| MPIN | `1122` |
| OTP / token | `123456` |
| Product code | `EPAYTEST` |

The secret key in `config.php` is also eSewa's published **test** key. Never put a real key in the code.

### What was tested here

The signature algorithm was checked against an independent HMAC calculation, and the whole return flow was tested against a local stand-in for eSewa's status API (success, tampered data, wrong amount, wrong owner, not complete, replay). The author's network could not reach the real eSewa test server, so **the real eSewa round trip must be tried once on your own laptop** (see the setup manual, Step 7). If eSewa changes the test URLs or response, update the constants at the top of `config.php` and the field names in `includes/esewa.php`.

## 5.4 Money numbers on the admin pages

| Number | Meaning |
|---|---|
| Deposits held by Basobas | Sum of deposits in status `held` |
| Paid out to landlords | Sum of `payout_amount` for released deposits (deposit minus fee) |
| Service fees earned | Sum of `fee_amount` for released deposits |
