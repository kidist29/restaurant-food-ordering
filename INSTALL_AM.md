# መጫኛ እና መሞከሪያ መመሪያ (XAMPP)

## 0. ቀላሉ መንገድ (phpMyAdmin ሳይጠቀሙ)
1. ፎልደሩን `C:\xampp\htdocs\` ውስጥ አስቀምጥ፣ Apache እና MySQL ን Start አድርግ።
2. `http://localhost/restaurant-food-ordering/install.php` ክፈት → **Install database** ን ተጫን። ዳታቤዙን ራሱ ይሠራል፣ ስህተት ካለ በጽሑፍ ያሳያል፣ እና admin / chef መግቢያ ማለፉን ያረጋግጣል።
3. ከጨረስክ `install.php` እና `setup-check.php` ን ሰርዝ።

## 1. መጫን (በ phpMyAdmin)
1. XAMPP ክፈት → **Apache** እና **MySQL** ን Start አድርግ።
2. የፕሮጀክቱን ፎልደር `restaurant-food-ordering` ወደ `C:\xampp\htdocs\` ኮፒ አድርግ።
3. ዳታቤዝ፦ `http://localhost/phpmyadmin` ክፈት → **Import** ታብ።
   - **አዲስ ጭነት:** `database/restaurant_db.sql` ን ብቻ Import አድርግ (አንድ ፋይል፣ ሁሉንም ያካትታል — የሼፍ መለያም ጭምር)። ደጋግመህ Import ብታደርገው ችግር የለውም፤ ምንም አይሰረዝም፣ የ admin እና chef የይለፍ ቃሎች ወደ `Admin@123` / `Chef@123` ይመለሳሉ።
   - **ቀድሞ `restaurant_db` ካለህ (ዳታ መጠበቅ ከፈለግህ):** `database/migrations/005_roles_addresses_status_history.sql` ን ብቻ Import አድርግ። ምንም አይሰርዝም፤ ደጋግመህ ብትሮጠው ችግር የለውም።
4. `config/database.php` ውስጥ የ DB ተጠቃሚ/የይለፍ ቃል ካልተለመደ አስተካክል።
5. ድረ-ገጹ፦ `http://localhost/restaurant-food-ordering/`

## 2. የሙከራ መለያዎች
| ሚና | መግቢያ | ተጠቃሚ / ይለፍ ቃል |
|---|---|---|
| Admin | `/admin/login.php` | `admin` / `Admin@123` |
| Chef | `/admin/login.php` | `chef` / `Chef@123` |
| Customer | `/register.php` | አዲስ ራስህ ተመዝገብ |

ከመጀመሪያ መግቢያ በኋላ የይለፍ ቃሎችን ቀይር።

## 3. የሚሞከሩ ነገሮች
**ደንበኛ:** መመዝገብ → መግባት → ምግብ ወደ ካርት መጨመር → Checkout (Cash on Delivery) → `My Orders` ውስጥ ትዕዛዙን ማየት → Pending ሲሆን መሰረዝ (ስቶክ ይመለሳል)።

**Admin:** `Admin → Orders` → ትዕዛዝ ክፈት → Pending → **Confirmed** አድርግ። ዝርዝሩ ውስጥ የ **Payment Status** (pending/paid/failed) እና **Status History** ይታያሉ። Ready → (Out for Delivery) → **Delivered** ሲሆን የ COD ክፍያ ወደ `paid` ይቀየራል።

**Chef:** በ `chef` መግባት → ወደ `Kitchen Orders` ይወስድሃል። Confirmed ትዕዛዞች ብቻ ይታያሉ → **Preparing** → **Ready**። ወደ ሌሎች admin ገጾች (ለምሳሌ `/admin/foods.php`) ለመግባት ብትሞክር ወደ ኩሽና ገጽ ይመልስሃል።

**ደህንነት:** 5 ጊዜ የተሳሳተ የይለፍ ቃል → ለአጭር ጊዜ ይታገዳል። ደንበኛ የሌላውን ደንበኛ ትዕዛዝ ማየት አይችልም። ከስቶክ በላይ ማዘዝ አይቻልም።

## 4. ጠቃሚ ማስታወሻ
- ለ production በ `config/config.php` ውስጥ `APP_ENV` ን `production` አድርግ (ስህተቶች ወደ `logs/` ይመዘገባሉ)።
- ሁኔታዎች ቅደም ተከተል፦ Pending → Confirmed → Preparing → Ready → (Out for Delivery) → Delivered።

## 5. መግባት ካልተቻለ (Incorrect password)
1. `http://localhost/restaurant-food-ordering/setup-check.php` ክፈት (ከራስህ ኮምፒውተር ብቻ ይሠራል)።
2. ሁሉም ሰንጠረዦች "found" መሆናቸውን እና የ admin / chef መለያዎች መኖራቸውን ተመልከት። "MISSING" ካለ `restaurant_db.sql` ን እንደገና Import አድርግ (መጀመሪያ `restaurant_db` ን Drop)።
3. **Reset admin + chef passwords** ን ተጫን → `admin` / `Admin@123`፣ `chef` / `Chef@123` ይሆናሉ።
4. ከጨረስክ በኋላ `setup-check.php` ን ሰርዘው።
