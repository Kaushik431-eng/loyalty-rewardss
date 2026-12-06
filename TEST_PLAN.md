# Test Plan

## Automated (`php tests/run.php`)
In-memory SQLite par 20 tests, result: **20 passed, 0 failed**. Covered: duplicate mobile, short password, login sahi/galat, unique codes, plain code store nahi hota, inactive batch, valid redeem, code reuse (same aur dusra user), lowercase/hyphen code, 5 galat attempts par block, blocked batch, kam points, claim, stock zero, galat status jump, reject par refund, double refund nahi, blocked user login.

## End-to-end (HTTP requests se check kiya, result: pass)
Admin login, product add, batch generate aur CSV download, activate, reward add, customer register/login, code redeem (100 points), reuse reject, claim, admin approve. Saare 14 pages par PHP warning nahi. Customer ka admin page 403. CSRF token ke bina POST 403.

## Manual test (MySQL par aap bharein)
| # | Test | Expected | Result |
|---|---|---|---|
| 1 | schema.sql import | 8 tables ban gaye | pass|
| 2 | Admin login | Owner Dashboard khulta hai |pass |
| 3 | Customer register, mobile dobara | Error aata hai | |
| 4 | Batch generate | CSV download, DB mein plain code nahi | |
| 5 | Inactive batch ka code | Reject | |
| 6 | Batch activate, code redeem | Points add | |
| 7 | Wahi code dobara | Reject | |
| 8 | 5 galat code | 15 min block, logs page mein dikhe | |
| 9 | Kam points se claim | Button disabled / reject | |
| 10 | Claim, admin reject | Points wapas, stock wapas | |
| 11 | Customer URL se `/admin/dashboard.php` | Access denied | |
| 12 | Admin customer block kare | Customer turant logout | |
