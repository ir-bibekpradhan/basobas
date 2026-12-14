# 8. Evaluating the ranking (for the result analysis chapter)

**Question:** is the Basobas ranking better than a plain filter?

**Measure:** *precision at 5*. For one search, take the top 5 rooms. Volunteers mark each room *relevant* or *not relevant* for the person described. Precision at 5 is `relevant rooms in the top 5 / 5`. Average it over all searches, for each method.

## 8.1 What you need

- At least **20 test searches**. Each is a small "person": budget, college or office, room type, wanted facilities, what matters most.
- At least **3 to 5 volunteers** (classmates) who judge the rooms.
- A bigger set of rooms than the demo data helps. Add 60 to 100 rooms (you can add them as landlords or edit `seed.sql`). With only 28 rooms, the two methods will often return similar lists.

## 8.2 The two methods

| Method | How to get the top 5 |
|---|---|
| **A: Basobas ranking** | Log in as a tenant, set the preferences of the test person, open *Find rooms*, sort *Best match*. Note the top 5. |
| **B: Plain filter** | Log out (or choose another sort). Use the filters for the same person (max rent, room type, area) and sort by *Rent: low to high*. Note the top 5. |

## 8.3 Steps

1. Write the 20 test persons in a table (see the template below).
2. For each person, record the top 5 of method A and of method B.
3. **Mix the lists**: for each person, make one sheet with the rooms from A and B together, **without saying which method found them**, in random order. Remove duplicates.
4. Give the sheets to the volunteers. For every room they write 1 (relevant: "I would visit this room") or 0.
5. Use the majority vote of the volunteers for each room.
6. For each person and each method, count the 1s among its own top 5 and divide by 5.
7. Average over the 20 persons.

## 8.4 Templates

**Test persons**

| No. | Budget | Place | Room type | Wanted facilities | Most important |
|---|---|---|---|---|---|
| 1 | 8,000 | Pulchowk Campus | single room | wifi, water | distance |
| 2 | 15,000 | Thamel | flat | parking | price |

**Results**

| No. | Method A relevant (of 5) | Method B relevant (of 5) | Precision A | Precision B |
|---|---|---|---|---|
| 1 | | | | |
| **Average** | | | | |

## 8.5 How to write the result

- Report both averages and the table.
- Say how many searches, rooms and volunteers you used. Say that the volunteers did not know which method found each room.
- If A is better, say by how much and show one or two example searches where the reasons helped. If A is **not** better, report that and discuss why (weights, small data, volunteers' taste). An honest result with analysis is a good result.
- Mention the limit: a small number of searches shows a trend, not proof.
- Optional: try different default weights (for example price 40, distance 40) and report whether precision changes.

## 8.6 Optional: sanity checks on the ranking

Check that the algorithm behaves sensibly. For example, make a room much cheaper, or add a review, and confirm that its rank moves in the expected direction. The unit test in `tests/test_recommender.php` does this for the formulas.
