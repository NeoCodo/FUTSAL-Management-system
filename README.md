# Futsal Management System

A full PHP + MySQL futsal court booking system: public landing page, login/register,
role-based dashboard (admin/player), bookings with conflict detection, payments,
court & user management, and a reports page with live Chart.js graphs.

## 1. Requirements
- A local server stack with PHP 8+ and MySQL — **XAMPP**, **WAMP**, or **MAMP** all work.
- (Optional) Python 3.9+ if you want to use the bonus analytics script in `python/`.

## 2. Install
1. Copy this whole `futsal-system` folder into your server's web root:
   - XAMPP (Windows): `C:\xampp\htdocs\futsal-system`
   - XAMPP (Mac/Linux): `/Applications/XAMPP/htdocs/futsal-system` or `/opt/lampp/htdocs/futsal-system`
2. Start **Apache** and **MySQL** from the XAMPP control panel.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`), click **Import**, and import
   `database/schema.sql`. This creates the `futsal_system` database, all tables, and
   3 demo users + 3 demo courts.
4. Open `includes/db_connect.php` and confirm `$DB_USER` / `$DB_PASS` match your MySQL
   setup (XAMPP default is user `root` with an **empty** password — already set).

## 3. Run it
Visit: `http://localhost/futsal-system/`

**Demo logins** (from the seed data):
| Role   | Email               | Password   |
|--------|---------------------|------------|
| Admin  | admin@futsal.com    | admin123   |
| Player | ravi@futsal.com     | player123  |

## 4. What's inside
```
futsal-system/
├── index.php              Public landing page (hero + featured courts)
├── login.php / register.php / logout.php
├── dashboard.php          Role-based stats, upcoming bookings, recent payments
├── bookings.php           Create/view/delete bookings, slot-conflict checking
├── courts.php             Admin: add/edit/delete courts
├── payments.php           Admin: record/delete payments · Player: view history
├── users.php              Admin: manage user accounts
├── settings.php           Change password, notification prefs, court pricing
├── reports.php            Chart.js revenue & booking trend graphs
├── export_reports.php     CSV export + print-ready PDF report
├── includes/
│   ├── db_connect.php     MySQL connection (edit your credentials here)
│   ├── functions.php      Session bootstrap, auth guards, CSRF, sanitizing
│   ├── header.php / sidebar.php / footer.php
├── assets/
│   ├── css/style.css      Full theme (green/navy, matches the mockup)
│   └── js/main.js
├── database/schema.sql    Full schema + seed data
└── python/                Optional offline analytics (see below)
```

## 5. Security notes (fixed vs. the original version)
- **All SQL now uses prepared statements** — no more string-interpolated queries.
- **CSRF tokens** on every form and every delete action (deletes are POST, not GET links).
- **Output escaping** (`htmlspecialchars`) everywhere user data is echoed, to prevent XSS.
- **`session_start()` runs first**, before any HTML output, so auth redirects work reliably.
- **Password changes verify the current password** before allowing a new one.
- Booking **price is calculated server-side** from the court's price, never trusted from the form.

## 6. Demo payment flow (no real gateway yet)
There's now a full "pay for your booking" flow, but it's a **sandbox simulation** — no real
eSewa/Khalti/Stripe account is wired in, and no real money moves:

- After a player books a court (`bookings.php`), they're sent to `checkout.php` to pick a
  payment method: simulated eSewa, simulated Khalti, simulated Card, or Cash at Venue.
- `mock_gateway.php` mimics a hosted checkout page for the online options — whatever's typed
  in the card/mobile fields is cosmetic and isn't stored or validated.
- Confirming payment inserts a real row into the `payments` table and flips the booking's
  `status` to `confirmed`, then shows `payment_success.php`.
- `bookings.php` now shows a **Paid / Pay Now / Unpaid** column per booking so it's obvious
  what still needs payment.

**To go live with a real gateway later:** replace the `simulatePay` handling in
`mock_gateway.php` with actual API calls (e.g. eSewa's `/api/epay/main` or Khalti's
`epayment/initiate` endpoint), and verify the gateway's callback/signature server-side before
inserting the `payments` row — don't trust the browser like this demo does.

## 7. Optional: Python analytics
`python/generate_analytics.py` is a standalone script (not required for the website to work)
that connects to the same database and generates extra PNG charts + a text summary in
`python/output/`. Handy if you want deeper offline analysis than the built-in Reports page.

```bash
cd python
pip install -r requirements.txt
python generate_analytics.py
```

## 7. Customizing
- Colors/theme: edit the CSS variables at the top of `assets/css/style.css`.
- Time slots: edit the `<select name="time_slot">` options in `bookings.php`.
- Add real court photos: replace the SVG/gradient thumbnails in `index.php` /
  `bookings.php` with `<img>` tags pointing at files you add under `assets/img/`.
