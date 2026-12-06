# Assumptions

Requirement mein jo gaps the, unhe yeh maan kar bhara gaya. Har assumption ke saath wajah likhi hai.

| # | Gap | Assumption | Wajah |
|---|---|---|---|
| 1 | Customer purchase kaise prove kare | Har box ke andar sealed card par unique code. Code sirf box kholne par dikhta hai | Bina khareede code nahi milta; kisi extra hardware ki zaroorat nahi |
| 2 | Ek code kitni baar | Ek code, ek baar | Simple aur fraud-proof |
| 3 | Code ka format | 12 characters, `A-Z` aur `2-9` (confusing `O,0,I,1,L` nahi), `random_int()` se. Space aur hyphen ignore, lowercase chalega | Padhne mein galti kam; 32^12 combinations, guess karna practically impossible |
| 4 | Codes kaise store hon | Database mein sirf HMAC-SHA256 hash. Plain code sirf generate karte waqt CSV mein | DB leak ho to bhi koi code use nahi kar sakta |
| 5 | Printing | Factory CSV ko printer ko deti hai. Printing system is project ke bahar hai | Assignment ka focus system design hai |
| 6 | Chori hue codes | Batch tabhi `active` hota hai jab boxes dispatch ho jayein. Naya batch `inactive` banta hai | Factory se chori hue boxes ke codes kaam nahi karenge |
| 7 | Login | Mobile number + password. OTP nahi | SMS gateway paid hota hai; password bcrypt hash mein |
| 8 | Points | Har product ke alag points, product table mein | Mehnge product par zyada reward |
| 9 | Points expiry | Points expire nahi hote (version 1) | Requirement mein nahi hai |
| 10 | Rewards | Physical gift ya voucher. Delivery factory manually karti hai. Claim karte hi points kat jate hain, reject hone par wapas milte hain | Online payment ya courier integration out of scope |
| 11 | Claim status | pending, approved, delivered, rejected. Sirf allowed order mein badal sakta hai | Galat status change se points do baar refund na hon |
| 12 | Brute force | 5 galat attempts par user 15 minute ke liye block. Ek IP se 20 galat attempts par bhi block | Sirf user par limit ho to attacker kai account bana lega |
| 13 | Admin | Admin sirf command line se banta hai (`database/create_admin.php`). Register page se nahi | Koi khud ko admin nahi bana sakta |
| 14 | Customer block | Admin customer block kare to uska session turant bekaar. Har request par status check hota hai | Fraud karne wale ko turant rokna |
| 15 | Timezone | Asia/Kolkata | Client India mein hai |
| 16 | Concurrency | InnoDB transaction aur single-statement update se race condition roki gayi | Do log ek saath same code dalein to sirf ek ko points |
| 17 | HTTPS | Production mein HTTPS maana gaya hai. Local XAMPP par nahi | Session cookie secure rakhne ke liye |
