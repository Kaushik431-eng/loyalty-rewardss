# Architecture

## Stack aur wajah
| Layer | Choice | Wajah |
|---|---|---|
| Backend | PHP 8 + PDO | Assignment ki requirement; prepared statements se SQL injection se bachav |
| Database | MySQL InnoDB | Transactions aur foreign keys chahiye (points ka hisaab) |
| Frontend | HTML, CSS, JS, Bootstrap 5 | Responsive UI jaldi ban jata hai, mobile par bhi chalta hai |
| Hashing | HMAC-SHA256 (codes), bcrypt (passwords) | Codes ka secret key `.env` mein, DB leak safe |

## Folder structure
- `public/` web ke liye khula folder (customer pages, `admin/` pages, assets)
- `includes/` business logic (`services.php`), DB connection, session, CSRF, header/footer
- `database/` `schema.sql`, `create_admin.php`
- `tests/` automated tests

Saara important logic `includes/services.php` mein hai, pages sirf form dikhate hain. Isliye tests bina browser ke chalte hain.

## System flow
```mermaid
flowchart LR
    F[Factory admin] -->|1. product + batch banata hai| S[(MySQL)]
    S -->|2. hash store, plain codes CSV| F
    F -->|3. codes print, boxes mein| B[Box]
    F -->|4. dispatch ke baad batch ACTIVE| S
    B -->|5. customer code padhta hai| C[Customer]
    C -->|6. code redeem| S
    S -->|7. points ledger entry| C
    C -->|8. reward claim| S
    F -->|9. claim approve / deliver| S
```

## Code redeem logic
```mermaid
flowchart TD
    A[Customer code bhejta hai] --> B{Login aur CSRF theek?}
    B -- nahi --> X[Reject]
    B -- haan --> C{5 se zyada galat attempts?}
    C -- haan --> Y[Block 15 min]
    C -- nahi --> D[Code ka HMAC hash]
    D --> E{UPDATE codes: status unused aur batch active}
    E -- 0 row --> Z[Fail log aur reject]
    E -- 1 row --> G[points_ledger mein earn entry]
    G --> H[Commit aur success log]
```

## Data model
```mermaid
erDiagram
    users ||--o{ codes : redeems
    users ||--o{ points_ledger : has
    users ||--o{ claims : makes
    users ||--o{ attempt_logs : generates
    products ||--o{ batches : has
    batches ||--o{ codes : contains
    rewards ||--o{ claims : for
    codes ||--o| points_ledger : earns
    claims ||--o{ points_ledger : spends
    users { int id string mobile string password_hash string role string status }
    products { int id string name int points }
    batches { int id int product_id string batch_no string status }
    codes { int id int batch_id string code_hash string status int redeemed_by }
    rewards { int id string name int points_required int stock }
    claims { int id int user_id int reward_id int points_spent string status }
    points_ledger { int id int user_id int code_id int claim_id int points string type }
    attempt_logs { int id int user_id string ip string action string result }
```

## Fraud aur reuse se bachav
| Khatra | Bachav |
|---|---|
| Code reuse | `UPDATE ... WHERE status='unused'` ek hi query mein check aur update; `points_ledger.code_id` UNIQUE |
| Code guess karna | 32^12 combinations, rate limit (user + IP) |
| DB leak | Sirf HMAC hash, secret `.env` mein |
| Chori hue boxes | Batch dispatch ke baad hi active |
| Do tab se double claim | User row update se lock, transaction, stock check `stock > 0` |
| CSRF | Har POST par token |
| XSS | Har output par `htmlspecialchars` |
| SQL injection | Sirf prepared statements |
| Session fixation | Login par `session_regenerate_id` |
| Customer admin page khole | `require_admin()` se 403 |

## Points ka hisaab
Balance kahin store nahi hota. `points_ledger` ka sum hi balance hai (earn +, spend -, refund +). Isse har point ka record rehta hai aur admin audit kar sakta hai.
