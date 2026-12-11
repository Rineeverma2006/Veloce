# VELOCE — Car Rental Management System

A college-ready PHP 8 / MySQL car rental project with a cinematic dark interface, AJAX fleet search, a customer garage and a protected admin console. The experience is car rental for everyday journeys and getaways; the visual direction borrows the supplied premium automotive references and their scrolling/motion style.

## Features

- Responsive homepage, fleet, vehicle detail, booking, about, contact, dedicated help centre, verification and authentication pages. Gallery, Stories, Trip, Location, Demo, Cities and Services pages are not part of the current navigation or routing.
- Live AJAX fleet filters for brand, category, transmission, fuel, seats, text and price, plus sorting and progressive loading.
- Account registration/login, customer booking history, saved vehicles, cancellation, profile/password update, validated licence upload, post-trip reviews and invoice download.
- Booking date-overlap validation, live availability checks, add-ons, coupons, Indian rupee pricing with 18% GST estimate and simulated card/UPI/cash payment record. The demo never collects card data or processes a real payment.
- Admin dashboard with counts, revenue/type charts, vehicle editor and multi-image upload, brand/category management, booking workflow, user blocking, message closure, review moderation, coupons and CSV export.
- PDO prepared statements, password hashing, session ID regeneration, CSRF-protected state-changing forms, escaping, role gates and upload size/type helper framework.
- Python MySQL seeder and separate printable HTML invoice generator.
- India-focused platform phase: renter, host and car verification queues with manual admin review, co-driver verification linkage, and booking date/pickup modification with availability and price recalculation.

- Global fleet search in the navigation, dark-only theme, a header notification inbox, and motion-aware text/image reveals. Ask Veloce offers rule-based answers and keeps recent messages for the browser session.
- Silver graphite palette, moving highway hero, cloud wipes between pages and sections, animated sign-in, GSAP heading reveals, ScrollTrigger parallax/counters, Swiper vehicle slider, marquees and reduced-motion support.

## Requirements

- XAMPP or WAMP with Apache, PHP 8.1+ and MySQL/MariaDB.
- PHP extensions: `pdo_mysql`, `fileinfo` (for uploads), `mbstring`.
- Optional Node.js 20+ and npm are needed only when running the Nodemailer mail worker locally.
- Optional Python 3.9+ for utilities; network access is needed for CDN fonts, scripts and remote Unsplash images.

## India-market cars and photos

The starter database includes over 70 Indian-market and international variants across Maruti Suzuki, Tata, Mahindra, Hyundai, Kia, Toyota, Honda, MG, Skoda, Volkswagen, Renault, Nissan and other brands. CarWale is used only as a reference for model names and segment specifications; its images are not copied or hotlinked. Cards use 16 optimized local WebP car photos so they load reliably in the demo. Most are representative category imagery; the Tata Nexon, Kia Seltos and Hyundai Creta mappings use model-specific images. Photos are sourced from Unsplash and are not copied or hotlinked from CarWale. Indicative mileage/range values are stored in the database. Car recommendations default to price: low to high.

## XAMPP setup

1. Copy this folder into `C:\xampp\htdocs\car-rental` (or the WAMP `www` directory).
2. Open XAMPP Control Panel and start **Apache** and **MySQL**.
3. Visit `http://localhost/phpmyadmin`, create/import using the **Import** tab and select `database/car_rental.sql`. The script creates and selects `car_rental` itself; it seeds more than 70 international and Indian vehicle variants, including Maruti Suzuki, Tata, Mahindra, Hyundai and Kia.
4. Import `database/platform_foundation.sql` into the same database once, after the base schema. This adds renter/host roles, OTP and login rate-limit storage, KYC review tables, host and vehicle verification records, notifications, support, payouts, refunds, audit logs and the asynchronous email outbox. Do not re-import this migration after it succeeds.

5. Copy `.env.example` to `.env` and set the database connection. For XAMPP defaults use `DB_USER=root`, an empty `DB_PASS`, and `DB_PORT=3306` (use `3307` if that is the port shown in your XAMPP panel). The project reads `.env` without Composer. `BASE_URL` is optional; the code defaults to the site root.
6. Visit `http://localhost/car-rental/`.
7. To view the control room, visit `http://localhost/car-rental/admin/`.

If another local service already occupies port `3306`, change XAMPP's MySQL port and set the same value in `.env` as `DB_PORT`. Open the project at `http://localhost/car-rental/` when it is placed under XAMPP's `htdocs` folder.

### Persistent database for the public Vercel deployment

The included Vercel Docker image can run its seeded MariaDB for a classroom preview, but that database lives inside a serverless container and is not durable shared storage. For a site whose accounts/bookings must survive restarts and scale across instances, create a remote MySQL-compatible database (for example, TiDB Cloud Starter), then import `database/car_rental.sql` followed once by `database/platform_foundation.sql` into that hosted database.

In Vercel → Marketplace, connect a TiDB Cloud cluster to the VELOCE project. Its integration supplies `TIDB_HOST`, `TIDB_PORT`, `TIDB_USER` and `TIDB_PASSWORD`; `TIDB_*` takes precedence over local Docker defaults. Import the schema into an empty `car_rental` database, then set `TIDB_DATABASE=car_rental` (or `DB_NAME=car_rental`). To initialize from your computer, copy provider credentials into a private `.env` and run `python python/setup_database.py`; it refuses to overwrite non-empty databases. Alternatively import `database/car_rental.sql` followed once by `database/platform_foundation.sql` in the provider SQL editor. Set `APP_ENV=production` and `DB_SSL_MODE=verify`; set `DB_SSL_CA` only if your provider requires a CA. The container skips its bundled demo MariaDB when `TIDB_HOST` is set, stores sessions and private uploads in the external database and verifies TLS. Redeploy after connecting.

The repository does not create a hosted database or enable paid usage billing. External DB credentials are still required before production state is durable. For remote DBs, private uploads are stored as access-controlled database blobs; local XAMPP uses `PRIVATE_UPLOAD_DIR` outside the web root. `api/health.php` reports whether storage is external without exposing credentials. Transactional SMTP is opt-in: set `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS` and `MAIL_FROM`; PHP writes to the MySQL outbox and the optional Node/Nodemailer worker sends and retries asynchronously. Without those values no real email is sent. Keep random `OTP_PEPPER`, `KYC_PEPPER` and `APP_KEY` values in the host environment.

You can also use PHP's built-in web server for local development when MySQL/MariaDB is already running: open a terminal in the project directory and run `php -S 127.0.0.1:8000`, then visit `http://127.0.0.1:8000`. Restart the terminal after installing PHP if the `php` command is not yet available on PATH.

The live fleet and all booking estimates use Indian rupees (₹), grouped with Indian digit formatting. The local XAMPP database includes Indian-market cars and keeps the demo GST estimate at 18%.

### Demo credentials

- Admin: `admin@example.com` / `password`
- Customer: `driver@example.com` / `password`
- Host: `host@example.com` / `password`

These seeded passwords are for a disposable local demonstration. Change them before using any non-demo deployment.

### Phase 1 authentication and roles

- New accounts select **Rent a car** or **Host my car**. Host accounts are created as drafts and do not get live listings before verification.
- Passwords are hashed, login/signup endpoints have persistent IP/account throttles, active/blocked status is checked from the database, and sessions rotate at login.
- Signup email verification, phone-number lookup login OTP and password reset use hashed, single-use, 10-minute codes with throttling. In local mock mode codes appear for the demo. Production email delivery needs SMTP configuration; phone numbers identify the account and the code is sent to its registered email.
- Admin accounts carry `super_admin`, `reviewer`, `operations`, or `finance` roles. The platform migration seeds permission mappings; existing admin routes are mapped to capabilities.
- A local mock OTP is available for the seeded demo driver after importing the platform migration. Password sign-in remains available.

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

To enable transactional email locally, install Node dependencies with `npm install`, set SMTP values in `.env`, and run `node services/mailer/worker.js` in a second terminal. Registration, sign-in OTP, reset, verification review, booking and cancellation messages are queued in MySQL. Without SMTP variables, the worker remains disabled and local mock codes appear on screen.

## Vercel deployment

The root `Dockerfile` and `Caddyfile` package the PHP site with FrankenPHP for Vercel's Container preset. The Docker build initializes a demo MariaDB database from both SQL files; the container starts that seeded database with the PHP server, so the preview can be opened without a separate database account. Do not use the XAMPP database on `localhost` for a hosted deployment.

The bundled Vercel demo database and uploads are ephemeral. To make accounts and bookings durable, connect the app to an external MySQL-compatible database and verify `/api/health.php` reports `durable_storage:true`. SMTP is also opt-in: set `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS` and `MAIL_FROM`; the PHP app stores messages in MySQL outbox and the Node/Nodemailer worker delivers them asynchronously.

## Images and assets

Hero and travel imagery are documented in `assets/images.json`. Vehicle cards use original local SVG illustrations until exact-model, locally licensed photos are available. No CarWale images or CDN URLs are included. Fonts and Bootstrap, Font Awesome, GSAP, ScrollTrigger, Swiper, jQuery and AOS use public CDNs.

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

**How is authentication handled?** Passwords use PHP `password_hash` and `password_verify`. On login the session ID rotates; customer and admin session records are separate, and privileged pages check the admin role. CSRF tokens protect state-changing forms and output is escaped with `htmlspecialchars`.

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

The expanded platform flows are added without replacing the original VELOCE pages. Import the original schema first, then the additive migration once. Before testing, create `C:\\xampp\\htdocs\\car-rental\\.env` from `.env.example`, set `BASE_URL=/car-rental`, start Apache and MySQL, and make sure `PRIVATE_UPLOAD_DIR` points to a writable directory outside `htdocs`.

1. **Foundation, authentication and roles:** `database/platform_foundation.sql`, `.env.example`, `config/`, `includes/functions.php`, `includes/otp.php`, `api/auth-otp.php`, `pages/register.php`, `pages/login.php`, `pages/verify.php`, and admin role guards. Test renter/host signup, email/password login, email OTP, blocked account rejection and admin role login. Local mock mode displays its code. Configure SMTP and `OTP_PROVIDER=smtp` for real email delivery; do not expose mock codes on a real service.
2. **Home, search and vehicle detail:** `pages/home.php`, `pages/fleet.php`, `pages/car.php`, `api/cars.php`, `api/availability.php`, and `assets/js/app.js`. Test brand/category/transmission/fuel/seat/price filters, text search, low-to-high default sort, progressive loading, car details and add-to-wishlist. Search updates by AJAX.
3. **Verification and review:** `pages/verification.php`, `api/driver-verification.php`, `api/host-verification.php`, `includes/verification_provider.php`, `includes/private_uploads.php`, `api/private-document.php`, `admin/verifications.php`, `admin/verification-review.php`. Test pending, approved and rejected states and verify a renter cannot book without approved driver KYC. Provider checks and face matching use the mock/manual-review adapter.
   Host accounts also get a dedicated **Host & car verification** workspace at `index.php?page=host-verification`. It contains separate host KYC and car document/photo submissions, expiry fields, review status, and links to the admin verification queue. A car is not published until an admin approves it. Co-drivers must have their own approved renter verification before the booking can be confirmed; the booking stores the verified co-driver account and verification record.
4. **Booking and checkout:** `includes/booking_pricing.php`, `pages/booking.php`, `api/quote.php`, `api/booking-create.php`, `api/cancel.php`, `api/extend.php`, `pages/dashboard.php`, `pages/payment-failed.php`. Test coupon/pricing totals, expired licences, unavailable dates, duplicate overlap prevention, simulated success/failure, invoice and cancellation estimate. Payment is simulated and does not integrate Razorpay or charge a card.
5. **Host and vehicle review:** `pages/host.php`, `api/host-car-create.php`, `api/host-booking.php`, `api/host-calendar.php`, `admin/car-verifications.php`, `admin/car-review.php`, `api/car-image.php`. Test host KYC gate, required document/photo validation, pending listings, admin review, approval visibility, booking response and blocked dates.

7. **Support and inbox:** `pages/help.php`, `pages/ticket.php`, `assets/js/help-bot.js`, `api/support-ticket.php`, `api/ticket-reply.php`, and the notifications APIs. Test FAQ search, ticket creation and replies, admin status updates, the Ask Veloce widget, and the header notification bell.
8. **Verification and setup:** PHP syntax check: `Get-ChildItem -Recurse -Filter *.php | % { C:\\xampp\\php\\php.exe -l $_.FullName }`; JavaScript syntax check: `node --check assets/js/app.js`, `node --check assets/js/help-bot.js`, `node --check assets/js/theme-motion.js` and `node --check services/mailer/worker.js`. These source syntax checks pass. A full database/browser/email pass requires an imported schema, a running MySQL-compatible database, and SMTP credentials; those external services were not available in this workspace session.

### Scope notes for the submission

This is a coursework model, not a production rental operator. Payments and third-party identity screening are simulated/manual; real GPS, keyless entry, roadside dispatch, host payouts and CMS editing are not connected. Some listing photos are representative segment images rather than exact trims; no CarWale photos are copied. Do not enter real payment or identity documents unless you have secured and configured the deployment.

