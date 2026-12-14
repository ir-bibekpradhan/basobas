# 3. Algorithms

All three are written by hand in PHP. The code is in [`includes/recommender.php`](../includes/recommender.php) and [`tenant/book.php`](../tenant/book.php). The ranking is tested by [`tests/test_recommender.php`](../tests/test_recommender.php).

## 3.1 Room ranking: weighted cosine similarity

**Goal:** show the rooms that best match each tenant's own priorities at the top, and say why.

![Ranking flow](diagrams/ranking-flow.png)

### Step 1: fit scores (each between 0 and 1)

| Criterion | Rule | Example |
|---|---|---|
| Price | 1 if rent is within the budget, else `1 - (rent - budget) / budget`, not below 0 | Budget 10,000 and rent 11,000 gives 0.9 |
| Distance | `1 - distance / maximum distance`, not below 0 | 1 km with a 5 km limit gives 0.8 |
| Type | 1 if the type matches (or the tenant chose "any"), else 0 | Wants single room, room is a hostel: 0 |
| Facilities | wanted facilities the room has / wanted facilities | Wants wifi and water, has wifi: 0.5 |
| Rating | average rating / 5. A room with no reviews gets 0.5 | 4.0 stars gives 0.8 |

A criterion that does not apply gets weight 0 and is ignored: no landmark chosen (distance), type "any", or no facilities ticked.

### Step 2: weights

The tenant sets five sliders from 0 to 100. The defaults are price 30, distance 30, type 15, facilities 15, rating 10. In the formulas below `w` is the weight and `f` is the fit.

### Step 3: score

- Room vector `a = (w1·f1, w2·f2, w3·f3, w4·f4, w5·f5)`.
- Ideal room vector `b = (w1, w2, w3, w4, w5)` (all fits equal to 1).
- Cosine similarity: `cos = (a · b) / (|a| × |b|)`.
- Weighted mean fit: `M = (Σ w·f) / (Σ w)`.
- **Final score = cos × M.**

### Why multiply by M?

Cosine similarity only compares the *direction* of two vectors. A room that scores 0.5 on every criterion points in exactly the same direction as a perfect room, so its cosine is **1.000**. Multiplying by the mean fit gives that room **0.5**, which is what it deserves. Cosine alone rewards balance; the mean fit rewards overall quality; the product needs both. This is a design decision, and the unit test checks it.

### Worked example

Tenant: budget Rs 10,000, within 5 km of the campus, wants a single room with wifi and water. Weights 0.30, 0.30, 0.15, 0.15, 0.10.

| Room | Fits (P, D, T, F, R) | Cosine | Mean fit M | Final |
|---|---|---|---|---|
| A: Rs 9,000, 1 km, right type, wifi only, 4.0 stars | 1.0, 0.8, 1, 0.5, 0.8 | 0.985 | 0.845 | **0.832** |
| B: Rs 11,000, 0.5 km, wrong type, wifi and water, 4.5 stars | 0.9, 0.9, 0, 1, 0.9 | 0.950 | 0.780 | **0.741** |
| C: Rs 6,000, 4 km, right type, wifi and water, no reviews | 1.0, 0.2, 1, 1, 0.5 | 0.868 | 0.710 | **0.616** |

Calculation for Room A by hand:

```
w squared      = 0.09, 0.09, 0.0225, 0.0225, 0.01
a . b          = 0.09x1.0 + 0.09x0.8 + 0.0225x1 + 0.0225x0.5 + 0.01x0.8 = 0.20375
|a|            = sqrt(0.09 + 0.0576 + 0.0225 + 0.005625 + 0.0064) = sqrt(0.182125) = 0.4268
|b|            = sqrt(0.235) = 0.4848
cosine         = 0.20375 / (0.4268 x 0.4848) = 0.985
M              = (0.30 + 0.24 + 0.15 + 0.075 + 0.08) / 1.0 = 0.845
final          = 0.985 x 0.845 = 0.832
```

### Explanation shown to the user

For every room the page lists the strongest and weakest fits, for example *"Within your budget", "0.2 km from Pulchowk Campus (IOE)", "No wifi"*. This is built in `explain_room()`.

### Complexity

For `n` rooms: five fit scores per room, then a sort. About `O(n log n)`.

### Limits

- The weights are starting values. Tune them by testing ([evaluation guide](08-EVALUATION-GUIDE.md)).
- A small dataset means a trend, not proof.
- The score does not learn from clicks (future work).

## 3.2 Haversine distance

The straight-line distance in kilometres between two GPS points on the curved Earth:

```
a = sin²(dLat/2) + cos(lat1) × cos(lat2) × sin²(dLon/2)
distance = 2 × R × asin( sqrt(a) )        R = 6371 km
```
Latitude and longitude are converted to radians first. Example: (27.70, 85.30) to (27.68, 85.33) is about **3.7 km**.

A flat formula (Pythagoras on degrees) would be wrong because a degree of longitude is shorter than a degree of latitude. Limit: it is a straight line, not the road distance.

## 3.3 Visit clash check

Each visit has a start `s` and an end `e` (30 minutes later). Two visits for the same room **overlap** when:

```
s < e2   AND   s2 < e
```

| Existing | New | Overlap? |
|---|---|---|
| 10:00 - 10:30 | 10:15 - 10:45 | Yes |
| 10:00 - 10:30 | 10:30 - 11:00 | No (the new one starts exactly when the old one ends) |
| 10:00 - 10:30 | 09:30 - 10:00 | No |

### Why a transaction with a lock?

Without a lock, two tenants pressing the button at the same moment could both pass the check and both be saved. In `tenant/book.php` the steps are:

1. `BEGIN` a transaction.
2. `SELECT ... FROM rooms WHERE id = ? FOR UPDATE` locks the room row. A second request for the same room **waits here**.
3. Count overlapping pending or approved visits. If any: roll back and say the time is taken.
4. Otherwise insert the booking and `COMMIT`.

The second request then runs step 3 and sees the first visit. The lock behaviour was tested with two database connections (the second one has to wait for the first).
