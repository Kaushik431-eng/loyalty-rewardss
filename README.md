# Customer Loyalty Rewards System

Ek factory owner ke liye reward system. Factory ke products boxes mein bikte hain. Har box ke andar ek **unique secret code** wala card hota hai. Customer code enter karke points kamata hai aur points se rewards claim karta hai.

**Deployed link:** (abhi nahi hai)

## Features
**Customer:** register/login, code redeem, points balance aur history, reward catalog, reward claim, claim status.

**Factory owner (admin):** products aur points set karna, batch banana, codes generate karke CSV download karna, batch activate/block, rewards aur stock manage, claims approve/reject/deliver, customers block/unblock, dashboard stats, failed attempts log.

## Tech stack
PHP 8 (PDO, sessions), MySQL (InnoDB), HTML, CSS, JavaScript, Bootstrap 5.

## Setup (XAMPP)
1. Project folder `htdocs/loyalty-rewards` mein rakhein. Apache aur MySQL start karein.
2. phpMyAdmin mein **Import** tab se `database/schema.sql` import karein (database `loyalty_db` ban jayega).
3. `.env.example` ko copy karke `.env` banayein aur `CODE_SECRET` mein lamba random text daalein. `.env` kabhi commit nahi hoti.
4. Admin account banayein (terminal, project folder mein):
   ```
   php database/create_admin.php 9999999999 YourPassword "Owner Name"
   ```
5. Browser mein kholein: `http://localhost/loyalty-rewards/public/`

## Pehli baar use karne ka flow
1. Admin login karein, **Products** mein product aur points add karein.
2. **Batches** mein batch banayein. CSV download hoti hai (plain codes sirf yahin milte hain, ek hi baar).
3. Batch ko **Activate** karein. Activate sirf tab karein jab boxes dispatch ho jayein.
4. **Rewards** mein rewards add karein.
5. Customer register karke code redeem kare, phir reward claim kare.
6. Admin **Claims** mein approve karke deliver mark kare.

## Tests
```
php tests/run.php
```
Yeh in-memory SQLite par 20 automated tests chalata hai (MySQL ki zaroorat nahi). Manual test plan: `TEST_PLAN.md`.

## Documents
`ASSUMPTIONS.md`, `ARCHITECTURE.md`, `AI_LOG.md`, `TEST_PLAN.md`
