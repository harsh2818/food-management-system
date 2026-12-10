# FoodHub – Food Management System (PHP + MySQL + XAMPP)

Restaurant ordering system with a customer site and an admin panel.

## Demo logins
| Role | Email | Password |
|---|---|---|
| Admin | admin@food.com | Admin@123 |
| Customer | customer@food.com | Customer@123 |
| Customer | riya@food.com / amit@food.com | Customer@123 |
| Delivery partner | delivery@food.com | Delivery@123 |

Change these passwords (Profile page) before sharing the site with anyone.

## Features
**Customer**
- Register, login, **forgot / reset password** (demo mode: the reset link is shown on screen because XAMPP has no mail server), profile and **change password**
- Menu with search, category pills, **veg / non-veg filter**, sorting, **bestseller badge**, **star ratings**
- Dish page with reviews (you can rate a dish after an order containing it is delivered)
- **Favourites** (heart icon)
- Cart with **coupon codes**, **GST 5%**, **delivery charge** (free above ₹500)
- Checkout shows the full item list and bill before you place the order
- **Payment:** Cash on Delivery or **UPI (demo)** page. No real money moves. (Razorpay can replace `pay.php` later; it needs API keys and internet.)
- Orders page with **status timeline**, cancel pending orders, printable **invoice**

**Delivery partner**
- Sees orders the kitchen marked *Preparing*, **accepts** one (first come, first served), then marks it **Delivered** (cash is recorded as paid)

**Admin**
- Dashboard and **reports** (daily sales chart, best sellers, sales by category, payment split, coupon usage, ratings, deliveries per partner)
- Categories, food items (image upload, veg/non-veg), orders (filter, change status), **coupons**
- **Users:** create admins / delivery partners / customers, **block / unblock** users

**Order flow:** Pending → (admin) Preparing → (delivery partner accepts) Out for Delivery → (partner) Delivered

**Security:** PDO prepared statements, `password_hash`, CSRF tokens, output escaping, hashed single-use reset tokens, blocked users are logged out immediately, safe image upload.

Pricing rules (delivery fee, free-delivery limit, GST %) are constants at the top of `includes/functions.php`.

> The sample data includes 15 demo orders and some reviews so the reports and bestseller badges have something to show.
> Importing `database.sql` **deletes and recreates all tables**, so only import it on a fresh setup.

## Setup with XAMPP

### Windows
1. Download XAMPP from https://www.apachefriends.org and install it (default folder `C:\xampp`).
2. Copy this whole project folder to `C:\xampp\htdocs\food-management-system`
3. Open **XAMPP Control Panel** → click **Start** for **Apache** and **MySQL**.
4. Open http://localhost/phpmyadmin → **Import** tab → choose `database.sql` → **Go**.
   (It creates the `food_management` database and sample data.)
5. Open http://localhost/food-management-system/

### Linux
1. Download the Linux installer from apachefriends.org, then:
   `chmod +x xampp-linux-*-installer.run && sudo ./xampp-linux-*-installer.run`
2. From the project folder run `bash deploy-to-xampp.sh` (copies the project into htdocs and fixes upload permissions; re-run it after any code change)
3. `sudo /opt/lampp/lampp start`
4. Import `database.sql` at http://localhost/phpmyadmin, then open http://localhost/food-management-system/

### macOS
Same as Windows; htdocs is `/Applications/XAMPP/htdocs`.

## Moving the project to a friend's laptop
1. **On your laptop**: zip the project folder (it already contains `database.sql`).
   If you added orders/users/items you want to keep, re-export the database first:
   phpMyAdmin → `food_management` → **Export** → Quick, SQL → save as `database.sql` and replace the one in the folder.
   Uploaded food photos live in `uploads/` and travel inside the zip.
2. Send the zip (pen drive / Google Drive / WhatsApp).
3. **On the friend's laptop**: install XAMPP, unzip into `htdocs`, start Apache + MySQL, import `database.sql`, open the URL. (Same steps as above.)
4. If their MySQL root has a password, edit `config/db.php` (`DB_PASS`).
5. Needs internet for Bootstrap styling (loaded from a CDN).

## Troubleshooting
- **Port 80 busy / Apache won't start**: close Skype/IIS, or change Apache port in XAMPP Config → `httpd.conf` (`Listen 8080`), then use `http://localhost:8080/...`
- **Port 3306 busy**: stop other MySQL services.
- **"Database connection failed"**: MySQL not started, or `database.sql` not imported, or wrong password in `config/db.php`.
- **Image upload fails**: make sure `uploads/` is writable (Linux/macOS: `chmod 777 uploads`).
- **Page links 404**: project must sit inside `htdocs`.

## Food photos
The sample dishes use photos from Wikimedia Commons (CC licences). Authors and licences are listed in `uploads/CREDITS.md`. Replace them any time from Admin → Food Items.

## Structure
```
config/db.php        database settings
includes/            shared header/footer/helpers (pricing rules live here)
admin/               admin panel (reports, coupons, users, orders, items)
delivery/            delivery partner dashboard
uploads/             uploaded food images
database.sql         schema + sample data
```

## Quick setup from GitHub (friend's laptop)

1. Install XAMPP and start **Apache** and **MySQL** in its control panel.
2. `git clone <repo-url>` and open the folder.
3. Run the setup file:
   - Windows: double-click `setup.bat`
   - Linux/macOS: `bash setup.sh`
4. Open http://localhost/food-management-system/ (admin: admin@food.com / Admin@123).

To get later updates: `git pull`, then run the setup file again. Warning: it re-imports `database.sql` and resets the data.
