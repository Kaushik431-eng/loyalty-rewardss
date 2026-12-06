# AI Log

Tool: Claude. Yeh log is project ke kuch asli interactions ka hai. **Live demo se pehle isme apne khud ke prompts aur galtiyan zaroor jodein.**

## Prompts
1. **Roadmap:** "Assignment requirement ke hisaab se PHP + Bootstrap mein project roadmap do." Result: phases, tables, folder structure.
2. **Code kahan likhna hai:** Redeem ka snippet puchha. AI ne bina phase bataye poori `redeem.php` de di.
3. **Poora project:** "Steps do aur poora project folder bana ke do."
4. **Tests:** AI ne MySQL na hone par SQLite se tests chalaye aur 20 tests likhe.

## Jab AI galat tha

### Galti 1: Rate limit sirf user par tha
- **Kya galat tha:** Pehle `redeem.php` mein 5 galat attempts ki limit sirf `user_id` par thi.
- **Kaise pakda:** Review karte waqt socha ki attacker bahut saare account bana lega aur har account se 5 guess karega.
- **Fix:** `attempt_logs` mein `ip` aur `action` ke saath IP limit (20 attempts) bhi lagayi. Test: `Blocked after 5 wrong attempts`.

### Galti 2: Code ka status naam aur batch check mismatch
- **Kya galat tha:** Roadmap ke snippet mein code status `active` tha, jabki batch ko active karna hai. Isse "chori hue box ka code" wali requirement poori nahi hoti thi, kyunki batch ka status check hi nahi tha.
- **Kaise pakda:** Fraud flow likhte waqt (box dispatch se pehle code kaam na kare) snippet se compare kiya.
- **Fix:** Code status `unused/redeemed` kiya aur redeem query mein `batch_id IN (SELECT id FROM batches WHERE status='active')` joda. Test: `Inactive batch code reject`, `Blocked batch code reject`.

### Galti 3: Claim mein double-spend ka khatra
- **Kya galat tha:** Balance check aur points kaatne ke beech do request ek saath aa sakti thi.
- **Kaise pakda:** Concurrency par sochte waqt.
- **Fix:** Claim ke shuru mein user row update karke lock liya, aur stock `WHERE stock > 0` se kam kiya.

### Galti 4: Order galat tha
- **Kya galat tha:** AI ne project shuru karne se pehle Phase 5 ka code de diya, jo database ke bina chal hi nahi sakta tha.
- **Fix:** Phase order dobara bataya aur code poore project ke andar sahi jagah rakha.
