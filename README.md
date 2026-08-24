#NEVERALONE
Habari mkuu, hope uko well as per now.
#Neveralone ni project ambayo itakuwa designed kwa lengo la kutatua changamoto ya kukutanisha wafanyabiashara wadogo wadogo mtaani specifically "Mawinga" pamoja na watu wanaohitaji huduma hizo kwa njia rahisi zaidi.
Mfano: Kijana X ana simu rakini pia anashida ya dharura hivyo anatafuta mtu wa kumuuzia as soon as possible. Kupitia project hii, X atapewa nafasi kwa ajili ya kutangaza simu yake kwa wateja akiambatanisha picha pamoja na bei.

HOW DOES IT WORK?
Mtumiaji anapoingia kwenye website hii moja kwa moja ataelekezwa kwenye homepage ambayo itakuwa na navigation links mbili 1. Public chat 2. Market place. User akiclick link yoyote ile itampeleka moja kwa moja kwenye registration page kwanza ili afungue account. Normal user atakuwa na profile pic na username for identity. Baada ya kufungua account user ataruhusiwa kulogin na kuingia kwenye page yoyote miongoni mwa hizo zilizoko kwenye navigation links.
Kwa yeyote atakayehitaji kutangaza biashara yake atatakiwa kusubscribe either monthly plan(20k) au anuual (100k) ili apewe dashboard yake kwaajiri ya kupost bdhaa zake na kumanage wateja.

-Kutakuwa pia na page ya admin login pamoja na admin dashboard kwaajiri ya manage kila kitu kinachoendelea

HOW WE GET PROFIT
Kila mfanyabiashara atakayetaka kufanya matangazo ya biashara yake kwa mwezi mmoja atalipia 20k lakini kwa mwaka mzima itakuwa 100k.
Mfano. kwa subscribers 200 wa mwezi tu, faida itakuwa ni 200 x 20k = 4M

JINSI GANI TUTAPATA USERS
1. Kutakuwa na page ya kuchat ambayo itakuwa ni free for anyone. Hapa itakuwa ni main stage kwaajiri ya kushawishi users mbalimbali wanaotaka kufanya business advertisement wafanye subscription
2. Through whatsapp groups, status, facebook, tiktok na social media platform zingine tutazitumia kutangaza hii project (website)
3. Through search engine optimization ya google ili iwe ni rahisi kuifikia website yetu kwa mtu yeyote akisearch google.
4. Kutoa offers mbalimbali kwa wale subscribers ambao wamekuwa consistent

REQUIREMENTS/INTEGRATION
1. Database
- Hii itakuwa kwa ajiri ya kutunza registered users, transaction history pamoja na kutrack subscriptions

2. Payment gateway
- Payments zote na authentications should be automatic ambapo itabidi tuchague payment agent ambaye atakuwa ni reliable na mwenye gharama nafuu

3. Hosting platform/ Server
- Hii ni kwaajiri ya kuhost project nzima pamoja na media ambazo zitakuwa uploaded, kwahiyo itabidi iwe secure, fast and reliable.

4. Domain name
- Tutapurchase domain name ambayo itakuwa rahisi na relevant kulingana na project husika.

5. SEO (Search Engine Optimization)
- Gharama kwenye SEO ya google ili kurahisisha uonekanaji wa website yetu kwenye search results

PAGES ZITAKAZOKUWEPO
1. Loading page
- Kila mtu anapovisit website anaanzia hapa kwanza muda ambao website inaload

2. Homepage
- Then anakuwa redirected hapa ambapo ndo kutakuwa na navigation links

3. Public chat
- Hapa ndo sehemu ambapo user yeyote aliyesajiriwa ataruhusiwa kuchat na kubadirishana mawazo. No any media should be allowed here

4. Business corner
- Hii ni page ambayo wale subscribers wataruhusiwa kupost biashara zao. Hapa itaruhusiwa kupost media kama picha au media za bidhaa zao.

5. Marketplace
- Hapa ni sehemu ambapo kila aina ya bidhaa itakuwa displayed hivyo user atatakiwa kufilter by category ni bidhaa/huduma gani anatafuta.

6. Id market
- Hii ni page kwa ajiri ya bidhaa/huduma za user mmoja kulingana na selected id

7. Chat with admin(private)
- Hii ni option kwa wale subscribed users kuwawezesha kuchat na developer kwa ajiri ya kuripot changamoto au issue yoyote iwapo imetokea.

8. Reviews
- Hii ni page ambayo any user anaweza kucomment au kutoa review yoyote kuhusiana na anachofikiria

9. Register
- Hapa ndo ambapo user anafungua account yake pale anapoanza/anapovisit website yetu kwa mara ya kwanza

10. Login
- Hapa user hatatakiwa kulogin kila muda anapovisit website unless amevisit through new device au session yake imeexpire

11. Admin login
- Hapa ni sehemu ya website owners kulogin. This page must be strictly hidden and forbidden(403) from other regular or subscribed users

12. Admin dashboard
- Here is where we manage and track everything

13. Payment
- Hii ni page ambayo itahandle subscription, payment na business plan

14. Subscriber dashboard
- Hii ni dashboard ya mfanyabiashara aliyesubscribe ili kumwezesha kupost na kutangaza biashara au huduma zake

15. Terms/Policy
- Hapa ni sehemu ambapo tunaweka kanuni, sheria na makubaliano baina yetu na all users ambao watakuwa wanatumia website yetu

####### BRAND COLORS ######
-- Blue
-- Gold
-- Black
-- White

Hope this will be helpful and informative.
Toa feedback yako au niulize kuhusu sehemu yoyote ambayo utakuwa hujaelewa @Charlie

---

## UPDATES (Charlie Branch)
Kwenye branch hii ya `charlie`, tumefanya maboresho makubwa kwenye upande wa admin kulingana na the latest codes kutoka main branch:

1. **Admin Panel Refactoring:** Tume-extract the shared layout (sidebar na HTML styling) kwenda kwenye `includes/admin_header.php` na `includes/admin_footer.php` ili kurahisisha code reusability.
2. **Dedicated Admin Pages:** Tumetenganisha the single admin dashboard page into dedicated pages kwa kila section. Hii inajumuisha:
   - **Dashboard:** For high-level system overview.
   - **User Management (`admin_users.php`):** Kwa ajili ya searching, filtering by subscription plan, na kumanage roles.
   - **Payment Logs (`admin_payments.php`):** Kwa ajili ya financial analytics na kutrack transactions zote.
   - **Activity Logs (`admin_logs.php`):** For tracking user na system actions.
4. **PalmPesa Integration (Payment Gateway):** Tumefanikiwa ku-integrate the system na PalmPesa API. Hii inaruhusu direct USSD push kwa ajili ya malipo ya subscriptions, pamoja na webhook handler inayoweza ku-upgrade akaunti ya user automatically pindi malipo yanapokamilika (angalia `api/callback.php` na `includes/palmpesa_api.php`).

### ⚙️ How to Configure PalmPesa API
Ili kuwezesha malipo kupitia PalmPesa, unatakiwa kuweka API credentials zako:
1. Nenda kwenye file la `config/palmpesa.php`.
2. Badilisha `YOUR_API_TOKEN_HERE` iwe na actual PalmPesa API token yako.
3. Badilisha `YOUR_USER_ID_HERE` iwe na actual PalmPesa User ID yako.
*Note: Make sure webhook endpoint yako (`api/callback.php`) ipo publicly accessible ili PalmPesa waweze kutuma the payment confirmation.*

Maboresho haya yamefanywa kwa umakini mkubwa chini ya uangalizi wa charlie.