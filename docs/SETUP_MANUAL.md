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
5. In the left list you should now see a database named **basobas** with 17 tables.

> **You installed the first version of Basobas earlier?** Do **not** run schema.sql again (it would delete your data). Instead open phpMyAdmin, click the **basobas** database, open the **SQL** tab, paste the whole content of database/migrate_v2.sql and click **Go**. It adds the new tables and columns (email codes, chat, videos ...) and keeps everything you have. It is safe to run twice.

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

**New accounts:** the demo accounts above are already email-confirmed. When someone **registers**, Basobas asks for a 6 digit code. In the default **demo mode** no email is sent: the code is shown on the screen in a yellow box, so the project works without any email server. To send real emails, see *Real emails* below.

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
   You should see `26 passed, 0 failed`. Then run `C:\xampp\php\php.exe C:\xampp\htdocs\basobas\tests\test_rules.php` (the fee, visit date, email and payment-signature rules). You should see `31 passed, 0 failed`.

## Step 7. Test the payment (test mode)

No real money is used. Basobas has **three payment modes** (setting `PAYMENT_MODE` in `config.php`):

| Mode | What happens |
|---|---|
| `auto` (default) | If your computer can reach the eSewa test site, you pay there. If not (college Wi-Fi often blocks it), Basobas shows its own **demo payment page** (clearly labelled "not eSewa") so the whole deposit flow still works. |
| `esewa` | Always the real eSewa test site. If it cannot be reached, the payment fails. Use this when you want to show real eSewa. |
| `demo` | Always the demo page. No internet needed. Good for a presentation in a room with bad Wi-Fi. |

**Try it:**

1. Log in as `tenant1`. On the dashboard you will see *Student hostel bed near Pulchowk* (approved, deposit unpaid).
2. Click **Pay Rs 550 with eSewa**.
3. **If eSewa is reachable**, you are sent to eSewa. Log in with the public test account: eSewa ID `9806800001` (to `9806800005`), password `Nepal@123`, MPIN `1122`, OTP/token `123456`.
   **If not**, you see the yellow **DEMO PAYMENT PAGE**. Click **Pay Rs 550 (demo)**.
4. You return to Basobas. The deposit status changes to **Held**.
5. Log in as the admin and open **Payments**. The payment shows its gateway (eSewa or *demo page*).

Note in your report whether the payment went through eSewa or the demo page. The admin Payments page always shows which one it was.

**The status check.** After eSewa sends the tenant back, Basobas also asks eSewa's status server directly. The setting `ESEWA_STATUS_CHECK` decides what happens if that server cannot be reached: `if_reachable` (default, test mode) accepts the signed result and writes a note in the audit log; `required` refuses to confirm until the status server answers. Use `required` for anything real.

**Behind a proxy?** If your college sends internet traffic through a proxy, put its address in `ESEWA_PROXY` (for example `http://proxy.college.edu.np:8080`) inside `config.local.php`.
## Real emails (optional)

By default (`MAIL_MODE` is `demo`) no email is sent and the 6 digit code is shown on the screen. That is fine for a demo, but **never use demo mode on a real website**, because anyone could read the code.

To send real emails through Gmail (free):

1. In your Google account turn on **2-Step Verification**, then create an **App password** (Google account, Security, App passwords). It is a 16 letter password just for this project.
2. In the project folder create a file named **`config.local.php`** (it is ignored by Git, so your password never goes to GitHub) with this content:
   ```php
   <?php
   define('MAIL_MODE', 'smtp');
   define('SMTP_HOST', 'smtp.gmail.com');
   define('SMTP_PORT', 587);
   define('SMTP_SECURE', 'tls');
   define('SMTP_USER', 'your.address@gmail.com');
   define('SMTP_PASS', 'your 16 letter app password');
   define('MAIL_FROM', 'your.address@gmail.com');
   ```
3. Register a new account with a real email address. The code arrives by email and is **not** shown on the screen any more.

If the email cannot be sent, the register page says so. Check the user name and app password, and that your Wi-Fi allows port 587. Sent emails in demo mode are also copied to `private/mail.log` (blocked from the browser).

## Photo and video upload limits

Photos are limited to 2 MB each and videos to 15 MB each (MP4 or WEBM, 2 per room). Everything a landlord can send at once (5 photos and 2 videos, 40 MB) fits the XAMPP defaults (`upload_max_filesize` 40M and `post_max_size` 40M in `C:\xampp\php\php.ini`). For bigger videos, raise `MAX_VIDEO_BYTES` in `config.php` **and** `post_max_size` in `php.ini` (for example to 100M), then **restart Apache**. If an upload is too big for the server, Basobas shows a message instead of a blank page.

## Upgrading from the first version

See the note under Step 4: run `database/migrate_v2.sql` once. The new files are copied over the old ones. Nothing else needs to change. If you had made your own changes to `config.php`, copy them again, because `config.php` now has new settings.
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

Note: phones only allow **Use my location** on `https` pages or on `localhost`, so that button does not work over the Wi-Fi address. Choose a college or office under *Distance from* instead.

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
| **Payment: the eSewa page does not open** or says it could not be reached | Your Wi-Fi probably blocks the eSewa test site. In the default mode (uto) Basobas then shows its demo payment page. Try your phone hotspot to reach the real eSewa. To always show the demo page, set PAYMENT_MODE to demo. |
| **Email code never arrives** | In demo mode nothing is emailed: look for the yellow box on the verify page. In smtp mode check config.local.php (see *Real emails*). You can press *Send a new code* after 60 seconds. |
| **Cannot log in: locked** | Five wrong passwords lock the email for 15 minutes. An admin can unlock it at once: **Admin, Login security, Unlock**. |
| **Video upload fails** | Only MP4 or WEBM, up to 15 MB. Phone videos are often bigger: record a shorter clip or lower the quality. Check upload_max_filesize and post_max_size in php.ini (see *Photo and video upload limits*). |
| **The map search finds nothing** | The place search needs internet. Try another spelling, or click on the map to drop the pin. |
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
