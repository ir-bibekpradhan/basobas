# Setup manual (Windows + XAMPP)

This guide takes you from a blank Windows laptop to a running Basobas in about 20 minutes. Follow the steps in order. If something goes wrong, go to **Troubleshooting** at the end.

**You need:** a Windows 10 or 11 laptop, internet (to download XAMPP, to show map tiles and to test the eSewa payment), and about 1 GB of free disk space.

---

## Step 1. Install XAMPP

XAMPP is a free package that installs the web server (Apache), the database (MySQL/MariaDB) and PHP together.

1. Open <https://www.apachefriends.org/> and download XAMPP for Windows. Choose a version with **PHP 8.x**.
2. Run the installer. If Windows shows a warning about User Account Control, click **OK**.
3. Keep the default components (Apache, MySQL, PHP, phpMyAdmin). Install to the default folder **`C:\xampp`**.
4. At the end, tick "Start the Control Panel" and click **Finish**.

## Step 2. Start Apache and MySQL

1. In the **XAMPP Control Panel**, click **Start** next to **Apache** and next to **MySQL**.
2. Both names should turn **green**. Port numbers appear next to them (80, 443 for Apache and 3306 for MySQL).
3. If one of them does not turn green, see *Troubleshooting: Apache or MySQL will not start*.

## Step 3. Put the project in `htdocs`

1. Open `C:\xampp\htdocs\` in File Explorer.
2. Copy the whole project folder here and make sure the folder is named exactly **`basobas`** (small letters).
   - Right path: `C:\xampp\htdocs\basobas\index.php`
   - Wrong path: `C:\xampp\htdocs\basobas\basobas\index.php` (a folder inside a folder)
3. If you downloaded a ZIP from GitHub, unzip it and rename the folder from `basobas-main` to `basobas`.

Using Git instead:
```
cd C:\xampp\htdocs
git clone <repository-address> basobas
```

## Step 4. Import the database

1. Open <http://localhost/phpmyadmin> in your browser.
2. Click the **Import** tab at the top.
3. Click **Choose File**, select `C:\xampp\htdocs\basobas\database\schema.sql`, scroll down and click **Import** (or **Go**). You should see a green message. This creates the `basobas` database and its tables.
4. Click the **Import** tab again. Choose `database\seed.sql` and click **Import**. This adds the demo data.
5. In the left list you should now see a database named **basobas** with 14 tables.

> **Warning:** `schema.sql` deletes any existing database named `basobas` and creates it again. That is what you want the first time. Do not run it later if you want to keep data you added.

## Step 5. Open the website

Open <http://localhost/basobas/> in Chrome, Edge or Firefox. You should see the Basobas home page with rooms.

### Log in with a demo account

| Role | Email | Password |
|---|---|---|
| Admin | `admin@basobas.test` | `Admin@123` |
| Landlord (verified) | `landlord1@basobas.test` | `Landlord@123` |
| Landlord (not yet verified) | `landlord4@basobas.test` | `Landlord@123` |
| Tenant with preferences | `tenant1@basobas.test` | `Tenant@123` |
| Tenant without preferences | `tenant2@basobas.test` | `Tenant@123` |
| Tenant | `tenant3@basobas.test` | `Tenant@123` |

Tip for demos: use **different browsers** (for example Chrome for the tenant and Edge for the landlord), or a normal window and a private window, so two people can be logged in at once.

## Step 6. Check that everything works (5 minutes)

1. **Ranking:** log in as `tenant1`. Open **Find rooms**. The first card should be *Sunny single room near Pulchowk Campus* with a high match percentage and green and orange reasons under it.
2. **Map:** click **Show results on the map**. Pins should appear on a map (needs internet).
3. **Booking:** open any room, choose a date and time, and click **Send visit request**. Log in as the room's landlord (`landlord1` for rooms 1, 2, 9, 10, 13, 14) and approve it under **Dashboard, All visit requests**.
4. **Payment:** see the next section.
5. **Unit test of the algorithm:** open Command Prompt and run
   ```
   C:\xampp\php\php.exe C:\xampp\htdocs\basobas\tests\test_recommender.php
   ```
   You should see `26 passed, 0 failed`.

## Step 7. Test the eSewa payment (test mode)

No real money is used. You need internet.

1. Log in as `tenant1`. On the dashboard you will see the booking *Student hostel bed near Pulchowk* (approved, deposit unpaid).
2. Click **Pay Rs 550 with eSewa**. You are sent to the eSewa test page.
3. Log in with the public test account:
   - eSewa ID: `9806800001` (any of `9806800001` to `9806800005`)
   - Password: `Nepal@123`
   - MPIN: `1122`  and OTP/token: `123456`
4. After paying, you return to Basobas. The deposit status changes to **Held**.
5. Log in as the admin and open **Payments** to see the payment record.

If the page says *"We could not reach eSewa to confirm your payment"*, see *Troubleshooting: eSewa*.

If eSewa is not available during a demo, use **I will pay at the visit** instead. The landlord then confirms the deposit.

---

## Moving or renaming the folder

If the folder is not `C:\xampp\htdocs\basobas`, open `config.php` and change this line to match the folder name (with a slash in front):

```php
define('BASE_URL', getenv('BASOBAS_BASE_URL') !== false ? getenv('BASOBAS_BASE_URL') : '/basobas');
```
For example, a folder called `roomfinder` needs `'/roomfinder'`.

## Showing the site on a phone (same Wi-Fi)

1. On the laptop open Command Prompt and run `ipconfig`. Note the **IPv4 Address**, for example `192.168.1.20`.
2. In `config.php` change `SITE_ORIGIN` to `http://192.168.1.20` (this is used to build the return link from eSewa).
3. Allow Apache in **Windows Defender Firewall** if Windows asks.
4. On the phone open `http://192.168.1.20/basobas/`.

## Seeing PHP errors while developing

In `config.php`, change `DEBUG` to `true`:
```php
define('DEBUG', true);
```
PHP errors will then be shown on the page. Change it back to `false` before a demo.

## Resetting the demo data

Import `schema.sql` and then `seed.sql` again (Step 4). Photos you uploaded stay in the `uploads` folder; you can delete them by hand.

---

## Troubleshooting

| Problem | What to do |
|---|---|
| **Apache will not start** (port 80 or 443 in use) | Another program uses the port (often Skype, IIS or VMware). Close it, or in XAMPP click **Config** then **Service and Port Settings** and change Apache's port to 8080. Then open `http://localhost:8080/basobas/` and set `SITE_ORIGIN` to `http://localhost:8080` in `config.php`. |
| **MySQL will not start** (port 3306 in use) | Another MySQL is running. Stop it in Windows **Services**, or change the MySQL port in XAMPP and set the same number in `config.php` (`DB_PORT`). |
| `Cannot connect to the database` | MySQL is not running (Step 2), or the database is not imported (Step 4). If you set a MySQL password, put it in `DB_PASS` in `config.php`. |
| Pages open but have **no colours or layout** | The folder name is wrong. See *Moving or renaming the folder*. |
| `404 Not Found` on every page | The path is `htdocs\basobas\basobas\...` (folder inside a folder). Move the files one level up. |
| **Blank white page** | Set `DEBUG` to `true` (see above) to see the error. Also check `C:\xampp\apache\logs\error.log`. |
| Cannot **upload photos** | Photos must be JPG, PNG or WEBP and under 2 MB each. Check the folder `basobas\uploads` exists and Windows allows writing to it. |
| **Map is grey** or has no tiles | The map tiles need internet. Check your connection. |
| **"Too many wrong attempts"** at login | You are locked out for 15 minutes after 5 wrong passwords. To unlock now, in phpMyAdmin open the `basobas` database, table `login_attempts`, and click **Empty**. |
| **"The form could not be verified"** | The page was open for too long or cookies are blocked. Refresh the page and try again. |
| **eSewa:** "We could not reach eSewa to confirm" | 1) Check the internet. 2) The eSewa test server may be down; try later or use *pay at the visit*. 3) A certificate error is common with older XAMPP: open `C:\xampp\php\php.ini`, search for `curl.cainfo`, remove the `;` at the start of the line and set it to a certificate file, for example `curl.cainfo="C:\xampp\apache\bin\curl-ca-bundle.crt"`. If that file does not exist, download `cacert.pem` from <https://curl.se/docs/caextract.html> and use its path. Save, then **Stop and Start** Apache in the Control Panel. |
| **eSewa:** returned to Basobas with "could not be verified" | Do not open old payment links again. Start a new payment from the dashboard. |
| A `.sql` import in phpMyAdmin fails with a size error | Open `C:\xampp\php\php.ini`, raise `upload_max_filesize` and `post_max_size` to `20M`, restart Apache. The seed file is small, so this is rare. |

## Before you use it for anything real

Basobas is a student project made for a local demo. Before showing it to real users on the internet you would need at least:

- change all demo passwords and delete the demo accounts;
- set a password for the MySQL `root` user and create a separate database user with limited rights;
- set `DEBUG` to `false`;
- use HTTPS (the session cookie then becomes `Secure` automatically);
- replace the eSewa test keys with your own merchant keys, kept outside the code;
- a registered business and an eSewa merchant account for real payments.
