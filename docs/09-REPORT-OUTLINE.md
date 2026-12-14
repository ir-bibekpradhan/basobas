# 9. Report outline (TU final year project)

This follows the usual chapter plan for a BCA project report. Check it against your college's template and your supervisor's instructions. The right column shows where to find the material in this repository.

| Part | Content | Material |
|---|---|---|
| **Front pages** | Title page, certificates, acknowledgement, abstract, table of contents, list of figures, tables and abbreviations | Write these yourself |
| **Chapter 1. Introduction** | Background, problem statement, objectives, scope and limitations, development methodology (incremental), report organisation | `presentation/` slides and presenter guide, [README](../README.md) |
| **Chapter 2. Background study and literature review** | How rooms are found today; recommendation systems (content-based, cosine similarity); Haversine formula; web security (OWASP Top 10); payment gateways (eSewa) | References below. Write in your own words. |
| **Chapter 3. System analysis** | Requirement analysis (functional and non-functional), feasibility (technical, operational, economic, schedule), data modelling (ER), process modelling (DFD) | [01-REQUIREMENTS](01-REQUIREMENTS.md), [02-DESIGN](02-DESIGN.md) (use case, ER, DFD images) |
| **Chapter 4. System design** | Architecture, database schema, interface design (screenshots), algorithm design, security design, payment design | [02-DESIGN](02-DESIGN.md), [03-ALGORITHMS](03-ALGORITHMS.md), [04-SECURITY-AND-FRAUD](04-SECURITY-AND-FRAUD.md), [05-PAYMENT-AND-DEPOSITS](05-PAYMENT-AND-DEPOSITS.md), `database/schema.sql`, `docs/screenshots/` |
| **Chapter 5. Implementation and testing** | Tools and technologies, module description with key code, unit/integration/system testing, test cases and results, security test screenshots | [CODE-GUIDE](CODE-GUIDE.md), [06-TEST-PLAN](06-TEST-PLAN.md), your own test run |
| **Chapter 6. Result analysis** | Precision at 5, ranking against a plain filter, security results, performance notes | [08-EVALUATION-GUIDE](08-EVALUATION-GUIDE.md) |
| **Chapter 7. Conclusion and future work** | What was achieved, limits, future work | Limits in the README and in sections 4.2 and 5.1 |
| **References and appendices** | References, user manual, setup manual, sample code, screenshots | [07-USER-MANUAL](07-USER-MANUAL.md), [SETUP_MANUAL](SETUP_MANUAL.md) |

## Suggested references

- OWASP Foundation. *OWASP Top 10 Web Application Security Risks*. owasp.org
- Manning, C. D., Raghavan, P., Schütze, H. (2008). *Introduction to Information Retrieval*. Cambridge University Press. (cosine similarity)
- Sinnott, R. W. (1984). Virtues of the Haversine. *Sky and Telescope*, 68(2), 159.
- PHP Manual: `password_hash`, PDO, sessions. php.net
- eSewa Developer Documentation (ePay). developer.esewa.com.np
- Leaflet documentation. leafletjs.com. OpenStreetMap. openstreetmap.org
- MySQL Reference Manual. dev.mysql.com

## Tips

- Every figure needs a number and a caption. The diagrams in `docs/diagrams/*.png` are high resolution and can be pasted into Word.
- Use your **own** screenshots and test results. Do not copy the numbers from this repository; examiners ask about what you ran.
- In the limitations section say clearly: test-mode payment, simulated payout, straight-line distance, small dataset.
- Be ready to explain every algorithm on paper without looking at the code ([03-ALGORITHMS](03-ALGORITHMS.md) has the worked example).
