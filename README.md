# VELOCE — Car Rental Management System

A college-ready PHP 8 / MySQL car rental project with a cinematic dark interface, AJAX fleet search, a customer garage and a protected admin console using the shared customer sign-in. The experience is car rental for everyday journeys and getaways; the visual direction borrows the supplied premium automotive references and their scrolling/motion style.

## Features

- Responsive homepage, fleet, vehicle detail, booking, about, contact, dedicated help centre, verification and authentication pages. Gallery, Stories, Trip, Location, Demo, Cities and Services pages are not part of the current navigation or routing.
- Live AJAX fleet filters for brand, category, transmission, fuel, seats, text and price, plus sorting and progressive loading.
- Account registration/login, customer booking history, saved vehicles, cancellation, profile/password update, validated licence upload, post-trip reviews and invoice download.
- Booking date-overlap validation, live availability checks, add-ons, coupons, Indian rupee pricing with 18% GST estimate and simulated card/UPI/cash payment record. The demo never collects card data or processes a real payment.
- Admin dashboard with counts and charts, searchable/paginated car inventory, create/edit/bulk car actions, homepage featured-car controls, scheduled announcements, booking workflow, user block/role controls, message closure, review moderation, coupons and CSV export.
- PDO prepared statements, password hashing, session ID regeneration, CSRF-protected state-changing forms, escaping, role gates and upload size/type helper framework.
- Python MySQL seeder and separate printable HTML invoice generator.
- India-focused platform phase: renter, host and car verification queues with manual admin review, co-driver verification linkage, and booking date/pickup modification with availability and price recalculation.

- Global fleet search in the navigation, dark-only theme, motion-aware text/image reveals. Booking status updates remain stored for the user, while the bell/dropdown interface has been removed. Ask Veloce offers rule-based answers and keeps recent messages for the browser session.
- Silver graphite palette, moving highway hero, the cloud transition overlay between pages has been removed, animated sign-in, GSAP heading reveals, ScrollTrigger parallax/counters, Swiper vehicle slider, marquees and reduced-motion support.

## Requirements

- XAMPP or WAMP with Apache, PHP 8.1+ and MySQL/MariaDB.
- PHP extensions: `pdo_mysql`, `fileinfo` (for uploads), `mbstring`.
- Optional Node.js 20+ and npm are needed only when running the Nodemailer mail worker locally.
- Optional Python 3.9+ for utilities; network access is needed for CDN fonts, scripts and remote Unsplash images.

## India-market cars and photos

The starter database includes over 70 Indian-market and international variants across Maruti Suzuki, Tata, Mahindra, Hyundai, Kia, Toyota, Honda, MG, Skoda, Volkswagen, Renault, Nissan and other brands. `config/car_images.php` maps Indian fleet model names to matching photos in their public CarWale galleries; listings without a confirmed model match use a labeled VELOCE illustration instead of an unrelated car photo. Car recommendations default to price: low to high.

## XAMPP setup

1. Copy this folder into `C:\xampp\htdocs\car-rental` (or the WAMP `www` directory).
2. Open XAMPP Control Panel and start **Apache** and **MySQL**.
3. Visit `http://localhost/phpmyadmin`, create/import using the **Import** tab and select `database/car_rental.sql`. The script creates and selects `car_rental` itself; it seeds more than 70 international and Indian vehicle variants, including Maruti Suzuki, Tata, Mahindra, Hyundai and Kia.
4. Import `database/platform_foundation.sql` into the same database once, after the base schema. Then import `database/phase3_admin.sql`; it enables the admin role and homepage announcement table. These migrations add renter/host roles, KYC review, notifications, support, payouts, refunds, audit logs and the email outbox. Do not re-import migrations after they succeed.

5. Copy `.env.example` to `.env` and set the database connection. For XAMPP defaults use `DB_USER=root`, an empty `DB_PASS`, and `DB_PORT=3306` (use `3307` if that is the port shown in your XAMPP panel). The project reads `.env` without Composer. `BASE_URL` is optional; the code defaults to the site root.
6. Visit `http://localhost/car-rental/`.
7. Set `ADMIN_ACCESS_PASSWORD` in your private `.env`, visit `http://localhost/car-rental/admin/`, and enter a valid email label plus the configured admin password. The email is used as the admin audit identity; it does not need to match a renter account. Never commit `.env` or the admin password.

If another local service already occupies port `3306`, change XAMPP's MySQL port and set the same value in `.env` as `DB_PORT`. Open the project at `http://localhost/car-rental/` when it is placed under XAMPP's `htdocs` folder.

### Persistent database for the public Vercel deployment

The included Vercel Docker image can run its seeded MariaDB for a classroom preview, but that database lives inside a serverless container and is not durable shared storage. For a site whose accounts/bookings must survive restarts and scale across instances, create a remote MySQL-compatible database (for example, TiDB Cloud Starter), then import `database/car_rental.sql`, `database/platform_foundation.sql`, and `database/phase3_admin.sql` in that order into the hosted database.

In Vercel → Marketplace, connect a TiDB Cloud cluster to the VELOCE project. Its integration supplies `TIDB_HOST`, `TIDB_PORT`, `TIDB_USER` and `TIDB_PASSWORD`; `TIDB_*` takes precedence over local Docker defaults. Import the schema into an empty `car_rental` database, then set `TIDB_DATABASE=car_rental` (or `DB_NAME=car_rental`). To initialize from your computer, copy provider credentials into a private `.env` and run `python python/setup_database.py`; it refuses to overwrite non-empty databases. Alternatively import `database/car_rental.sql`, `database/platform_foundation.sql`, and `database/phase3_admin.sql` in that order in the provider SQL editor. Set `APP_ENV=production` and `DB_SSL_MODE=verify`; set `DB_SSL_CA` only if your provider requires a CA. The container skips its bundled demo MariaDB when `TIDB_HOST` is set, stores sessions and private uploads in the external database and verifies TLS. Redeploy after connecting.

The repository does not create a hosted database or enable paid usage billing. External DB credentials are still required before production state is durable. For remote DBs, private uploads are stored as access-controlled database blobs; local XAMPP uses `PRIVATE_UPLOAD_DIR` outside the web root. `api/health.php` reports whether storage is external without exposing credentials. Transactional SMTP is opt-in: set `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS` and `MAIL_FROM`; PHP writes to the MySQL outbox and the optional Node/Nodemailer worker sends and retries asynchronously. Without those values no real email is sent. Keep random `OTP_PEPPER`, `KYC_PEPPER` and `APP_KEY` values in the host environment.

You can also use PHP's built-in web server for local development when MySQL/MariaDB is already running: open a terminal in the project directory and run `php -S 127.0.0.1:8000`, then visit `http://127.0.0.1:8000`. Restart the terminal after installing PHP if the `php` command is not yet available on PATH.

The live fleet and all booking estimates use Indian rupees (₹), grouped with Indian digit formatting. The local XAMPP database includes Indian-market cars and keeps the demo GST estimate at 18%.

### Demo credentials

- Admin: visit `/admin/` and sign in with any valid email label plus the private `ADMIN_ACCESS_PASSWORD` environment variable. The password is not stored in this repository.
- Customer: `driver@example.com` / `password`
- Host: `host@example.com` / `password`

These seeded passwords are for a disposable local demonstration. Change them before using any non-demo deployment.

### Phase 1 authentication and roles

- New accounts select **Rent a car** or **Host my car**. Host accounts are created as drafts and do not get live listings before verification.
- Passwords are hashed, login/signup endpoints have persistent IP/account throttles, active/blocked status is checked from the database, and sessions rotate at login.
- Signup is immediate after server-side validation; it creates the account and signs the renter in. Sign-in accepts the same email or Indian mobile number plus password. Signup/login do not require OTP. Password-reset codes remain available only for account recovery.
- Admin sign-in uses the `ADMIN_ACCESS_PASSWORD` environment secret. The typed email is stored as the reviewer identity; admin routes and actions still pass through the server-side admin guard.
- Renter and host accounts use normal email/phone plus password sign-in. Renter, host and car verification submissions are queued as `pending`/`submitted` for manual admin review; accepted profiles display `Verified`.

## Python tools

Install the connector once:

```bash
python -m pip install mysql-connector-python
```

Run from the project root, where MySQL is reachable:

```bash
python python/setup_database.py
python python/seed_data.py
python python/invoice_generator.py 1
python python/invoice_generator.py 1 invoices/trip.html
```

`setup_database.py` imports both SQL files into a fresh empty database, uses `DB_*` or `TIDB_*` settings from `.env`, and refuses to overwrite any existing tables. It asks you to type `CREATE`; non-interactive runs require `VELOCE_CONFIRM_CREATE=YES`. `seed_data.py` appends three clearly labelled demo vehicles and a demo guest, and is safe to repeat. `invoice_generator.py` reads an existing booking ID and creates a self-contained HTML invoice that opens or prints in a browser. The seed and invoice scripts use `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` and `DB_PASS` when supplied; otherwise they use the XAMPP defaults.

To enable transactional email locally, install Node dependencies with `npm install`, set SMTP values in `.env`, and run `node services/mailer/worker.js` in a second terminal. Password recovery, verification review, booking and cancellation messages are queued in MySQL. Without SMTP variables, the worker remains disabled; signup and sign-in do not depend on email.

## Vercel deployment

The root `Dockerfile` and `Caddyfile` package the PHP site with FrankenPHP for Vercel's Container preset. The Docker build initializes a demo MariaDB database from both SQL files; the container starts that seeded database with the PHP server, so the preview can be opened without a separate database account. Do not use the XAMPP database on `localhost` for a hosted deployment.

The bundled Vercel demo database and uploads are ephemeral. To make accounts and bookings durable, connect the app to an external MySQL-compatible database and verify `/api/health.php` reports `durable_storage:true`. SMTP is also opt-in: set `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS` and `MAIL_FROM`; the PHP app stores messages in MySQL outbox and the Node/Nodemailer worker delivers them asynchronously.

## Images and assets

Hero and travel imagery are documented in `assets/images.json`; model-specific fleet photos are mapped in `config/car_images.php`. Where the fleet has no confirmed model photo, the card shows a labeled VELOCE illustration rather than another car. Fonts and Bootstrap, Font Awesome, GSAP, ScrollTrigger, Swiper, jQuery and AOS use public CDNs.

## Folder guide

```text
admin/       Admin login, dashboard, actions and CSV report
api/         JSON fleet/wishlist/contact endpoints, invoice and stats endpoints
assets/      Styles, interactions, image URL manifest and local image directory
config/      DB connection and application configuration
database/    Importable MySQL schema and sample data (20 vehicles)
includes/    Shared navigation/footer, database helpers, security and escaping
pages/       Public site pages and customer account/booking views
python/      MySQL sample seeder and HTML invoice generator
uploads/     Writable location reserved for validated license and car images
```

## How it works (viva Q&A)

**How does a booking work?** A signed-in customer selects a car, dates, locations and add-ons. PHP calculates rental days, add-ons, 18% estimated tax (GST) and total, inserts a booking, booking add-ons and a simulated payment in a database transaction, then displays its booking ID and invoice link.

**How do you prevent double booking?** The availability condition is `existing.pickup_date < requested.return_date AND existing.return_date > requested.pickup_date` for pending, confirmed or active reservations. The handler starts a transaction and locks the car row before checking and inserting so two requests cannot reserve the same car at once. Adjacent rentals are allowed.

**Where is AJAX used?** The fleet UI sends filter values to `api/cars.php` with `fetch`; the endpoint builds a prepared query and returns JSON HTML/count without a full page reload. Wishlist toggles use `api/wishlist.php`.

**How is authentication handled?** Passwords use PHP `password_hash` and `password_verify`. On login the session ID rotates; admin permissions are based on the verified user role and checked server-side on every admin page and action. CSRF tokens protect state-changing forms and output is escaped with `htmlspecialchars`.

**Is payment real?** No. The app records a simulated choice and reference only. It has no payment gateway and never asks for a card number.

## Screenshots

The main presentation views are the home page, fleet filters, vehicle detail and booking estimate, customer garage, and admin control room. Open the local site using the setup above to review each screen; the project source does not include captures from a particular machine or browser.

## Implementation notes

- Schema and initial sample records: `database/car_rental.sql` (70+ vehicle variants).
- Database settings: `config/db.php`; project URL setting: `config/config.php`.
- Availability, date totals and simulated payment processing: `pages/booking.php`.
- Admin actions are permission-gated in `admin/action.php`.
- Customer driving licence uploads are validated for type and size by `api/profile.php` and stored under `uploads/licenses/`.
- Consultation enquiries are validated and saved by `api/contact.php`; the public contact page also supports a standard server-rendered submission.

## Platform phase delivery

The platform phases are layered onto the original VELOCE site. Import the base schema, then both additive migrations in order before testing. For XAMPP, set `BASE_URL=/car-rental` and use a writable `PRIVATE_UPLOAD_DIR` outside `htdocs`.

1. **Foundation and authentication:** `database/platform_foundation.sql`, `config/`, `includes/functions.php`, `api/auth-otp.php`, `pages/register.php`, and `pages/login.php`. Test renter/host signup, password login, blocked-account rejection and protected-page return.
2. **Home, search and vehicle detail:** `pages/home.php`, `pages/fleet.php`, `pages/car.php`, `api/cars.php`, `api/availability.php`, and `assets/js/app.js`. Test filters, low-to-high default sort, progressive loading, car details and wishlist.
3. **Verification and review:** renter, host and car submissions and admin review queues. KYC provider checks and face matching use the mock/manual-review adapter; cars are hidden until approved.
4. **Booking and checkout:** `pages/booking.php`, `api/quote.php`, `api/booking-create.php`, `api/cancel.php`, `pages/dashboard.php` and invoice routes. Test overlap prevention, coupons, simulated payment, booking history and cancellation.
5. **Host and vehicle review:** host listings, calendar, handover/return flows and verification queues. Hosted cars require approval before public search.
6. **Admin control room:** import `database/phase3_admin.sql`, set `ADMIN_ACCESS_PASSWORD` privately, open `/admin/`, and sign in. Use Renter & host verification and Car verification & inspection to approve/reject submissions, then confirm the user-facing status changes to Verified.
7. **Support and inbox:** help centre, tickets and Ask Veloce. Booking notifications remain stored and visible through booking activity; the header bell has been removed.
8. **Phase 4 and source checks:** the cloud page-transition overlay has been removed; other motion remains. PHP and JavaScript source syntax checks pass. A complete live DB/SMTP flow requires an imported schema, MySQL-compatible database and mail credentials.
### Scope notes for the submission

This is a coursework model, not a production rental operator. Payments and third-party identity screening are simulated/manual; real GPS, keyless entry, roadside dispatch, host payouts and CMS editing are not connected. Some listing photos are representative segment images rather than exact trims; no CarWale photos are copied. Do not enter real payment or identity documents unless you have secured and configured the deployment.

