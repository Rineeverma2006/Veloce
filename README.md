# VELOCE — Car Rental Management System

A college-ready PHP 8 / MySQL car rental project with a cinematic dark interface, AJAX fleet search, a customer garage and a protected admin console. The experience is car rental for everyday journeys and getaways; the visual direction borrows the supplied premium automotive references and their scrolling/motion style.

## Features

- Responsive homepage, fleet, vehicle detail, booking, about, services, gallery, contact, dedicated help centre and authentication pages.
- Live AJAX fleet filters for category, transmission, fuel, seats, text and price, plus sorting.
- Account registration/login, customer booking history, saved vehicles, cancellation, profile/password update, validated licence upload, post-trip reviews and invoice download.
- Booking date-overlap validation, live availability checks, add-ons, coupons, Indian rupee pricing with 18% GST estimate and simulated card/UPI/cash payment record. The demo never collects card data or processes a real payment.
- Admin dashboard with counts, revenue/type charts, vehicle editor and multi-image upload, brand/category management, booking workflow, user blocking, message closure, review moderation, coupons and CSV export.
- PDO prepared statements, password hashing, session ID regeneration, CSRF-protected state-changing forms, escaping, role gates and upload size/type helper framework.
- Python MySQL seeder and separate printable HTML invoice generator.
- India-focused platform phase: searchable 100+ city directory, 50+ airport landing records, verified host/car onboarding and manual admin review, renter/co-driver verification linkage, city-level ratings, and booking date/pickup modification with availability and price recalculation.
- Destination directory: city cards show landmark photography (including Gateway of India, India Gate and Indore Rajwada), and city pages include a local itinerary note, airport links, current listing availability and verified guest reviews. Where a Commons image has moved, the page attempts to load that city's own Wikipedia lead image. Cities without completed-trip reviews show an honest first-review prompt instead of invented ratings.
- Global fleet search in the navigation, saved dark/light themes, and motion-aware text/image reveals across the site. The login page uses an animated automotive background instead of a steering-wheel graphic.
- Silver graphite palette, moving highway hero, cloud wipes between pages and sections, animated sign-in, GSAP heading reveals, ScrollTrigger parallax/counters, Swiper vehicle slider, marquees and reduced-motion support.

## Requirements

- XAMPP or WAMP with Apache, PHP 8.1+ and MySQL/MariaDB.
- PHP extensions: `pdo_mysql`, `fileinfo` (for uploads), `mbstring`.
- Optional Python 3.9+ for utilities; network access is needed for CDN fonts, scripts and remote Unsplash images.

## India-market fleet and photos

The starter database now adds 52 more India-market car variants across Maruti Suzuki, Tata, Mahindra, Hyundai, Kia, Toyota, Honda, MG, Skoda, Volkswagen, Renault, and Nissan. CarWale gallery CDN photos are mapped per model in `config/car_images.php`; each entry also records its source gallery for attribution. Other cars use the existing varied photo fallback catalog. Fleet recommendations default to price: low to high.

## XAMPP setup

1. Copy this folder into `C:\xampp\htdocs\car-rental` (or the WAMP `www` directory).
2. Open XAMPP Control Panel and start **Apache** and **MySQL**.
3. Visit `http://localhost/phpmyadmin`, create/import using the **Import** tab and select `database/car_rental.sql`. The script creates and selects `car_rental` itself; it seeds 28 vehicles across 12 international and Indian brands, including Maruti Suzuki, Tata, Mahindra, Hyundai and Kia.
4. Import `database/platform_foundation.sql` into the same database once, after the base schema. This adds renter/host roles, OTP and login rate-limit storage, cities/pickup areas/airports, KYC document and review tables, host and vehicle verification records, booking extensions, trip checklists, notifications, support, payouts, refunds, audit logs, and normalized indexes/foreign keys. Do not re-import this migration after it succeeds.
   The migration seeds more than 100 Indian city directory entries and 50+ airport guides. These are destination guides and sample pickup records; they do not represent an active physical delivery network.
5. Copy `.env.example` to `.env` and set the database connection. For XAMPP defaults use `DB_USER=root`, an empty `DB_PASS`, and `DB_PORT=3306` (use `3307` if that is the port shown in your XAMPP panel). The project reads `.env` without Composer. `BASE_URL` is optional; the code defaults to the site root.
6. Visit `http://localhost/car-rental/`.
7. To view the control room, visit `http://localhost/car-rental/admin/`.

If another local service already occupies port `3306`, change XAMPP's MySQL port and set the same value in `.env` as `DB_PORT`. Open the project at `http://localhost/car-rental/` when it is placed under XAMPP's `htdocs` folder.

### Persistent database for the public Vercel deployment

The included Vercel Docker image can run its seeded MariaDB for a classroom preview, but that database lives inside a serverless container and is not durable shared storage. For a site whose accounts/bookings must survive restarts and scale across instances, create a remote MySQL-compatible database (for example, TiDB Cloud Starter), then import `database/car_rental.sql` followed once by `database/platform_foundation.sql` into that hosted database.

In Vercel → Marketplace, connect a TiDB Cloud Starter or Essential cluster to the VELOCE project. Its integration supplies `TIDB_HOST`, `TIDB_PORT`, `TIDB_USER` and `TIDB_PASSWORD`, which the app reads automatically. Import the schema into a fresh `car_rental` database, then set `DB_NAME=car_rental` in Vercel. To initialize from your computer, copy the provider credentials into `.env` and run `python python/setup_database.py`; the script refuses to overwrite a non-empty database. Alternatively, import `database/car_rental.sql` followed by `database/platform_foundation.sql` in TiDB's SQL editor. Set `APP_ENV=production`, `DB_SOCKET=` (empty), `DB_SSL_MODE=verify`, and `DB_SSL_CA=/etc/ssl/cert.pem` only if the provider requires a CA file. Keep database passwords private. With a non-local host, the container skips its bundled demo MariaDB and PDO verifies TLS to the hosted database. Redeploy after connecting.

The code intentionally does not create a hosted database or enable paid usage billing. A free-tier quota can pause database connections when it is exhausted; check the provider’s current limits and backups before treating the deployment as a real rental business. For remote production DBs, private verification, vehicle and trip images are stored as access-controlled database blobs automatically (or set `PRIVATE_UPLOAD_MODE=database`); local XAMPP uses `PRIVATE_UPLOAD_DIR` outside the web root. The `api/health.php` endpoint reports whether a database is connected and whether it is external; it does not expose credentials. Existing databases can add the upload table by importing `database/migrations/2026_12_private_upload_blobs.sql` once.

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
- Phone OTP uses a replaceable delivery boundary. Local `OTP_PROVIDER=mock` shows the code on screen for demos and makes no SMS/email call. Production mode needs a real delivery adapter and a private `OTP_PEPPER`; no paid provider is required for local testing.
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

## Vercel deployment

The root `Dockerfile` and `Caddyfile` package the PHP site with FrankenPHP for Vercel's Container preset. The Docker build initializes a demo MariaDB database from both SQL files; the container starts that seeded database with the PHP server, so the preview can be opened without a separate database account. Do not use the XAMPP database on `localhost` for a hosted deployment.

The Vercel demo database and uploaded verification documents are ephemeral; each container starts from the same seeded image, and Vercel may replace or scale containers, which resets or separates demo data. This setup is for opening and trying the coursework site, not production bookings. Use XAMPP for durable local data, or replace the embedded database with a managed MySQL service and persistent private object storage before relying on hosted accounts and uploads.

## Images and assets

Car and travel photos are referenced from Unsplash and documented in `assets/images.json`. Indian car model photos are mapped in `config/car_images.php`; destination landmarks are mapped in `config/city_content.php` and linked to their Wikimedia Commons file pages. A network connection is needed for remote images and fonts. For an offline presentation, replace these URLs with locally licensed images in `assets/img`. City cards use a city-specific Wikipedia lead-image fallback if a Commons file is unavailable. Fonts and the Bootstrap, Font Awesome, GSAP, ScrollTrigger, Swiper, jQuery and AOS libraries use public CDN links.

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

- Schema and initial sample records: `database/car_rental.sql`.
- Database settings: `config/db.php`; project URL setting: `config/config.php`.
- Availability, date totals and simulated payment processing: `pages/booking.php`.
- Admin actions are permission-gated in `admin/action.php`.
- Customer driving licence uploads are validated for type and size by `api/profile.php` and stored under `uploads/licenses/`.
- Consultation enquiries are validated and saved by `api/contact.php`; the public contact page also supports a standard server-rendered submission.

## Platform phase delivery

The expanded platform flows are added without replacing the original VELOCE pages. Import the original schema first, then the additive migration once. Before testing, create `C:\\xampp\\htdocs\\car-rental\\.env` from `.env.example`, set `BASE_URL=/car-rental`, start Apache and MySQL, and make sure `PRIVATE_UPLOAD_DIR` points to a writable directory outside `htdocs`.

1. **Foundation, authentication and roles:** `database/platform_foundation.sql`, `.env.example`, `config/`, `includes/functions.php`, `includes/otp.php`, `api/auth-otp.php`, `pages/register.php`, `pages/login.php`, `pages/verify.php`, and admin role guards. Test renter/host signup, email/password login, mock phone OTP, blocked account rejection, and admin role login. Mock mode does not send SMS. Codes appear locally with `APP_ENV=local`; for this public classroom demo, Vercel production has `OTP_DEMO_MODE=true`, so the code is displayed on-screen. Do not use mock OTP mode for real customer accounts.
2. **Home, search and vehicle detail:** `pages/home.php`, `pages/fleet.php`, `pages/car.php`, `api/cars.php`, `api/availability.php`, and `assets/js/app.js`. Test city/time/category filters, sort order, blackout dates, overlapping reservations, car details and add-to-wishlist. Search updates by AJAX.
3. **Verification and review:** `pages/verification.php`, `api/driver-verification.php`, `api/host-verification.php`, `includes/verification_provider.php`, `includes/private_uploads.php`, `api/private-document.php`, `admin/verifications.php`, `admin/verification-review.php`. Test pending, approved and rejected states and verify a renter cannot book without approved driver KYC. Provider checks and face matching use the mock/manual-review adapter.
   Host accounts also get a dedicated **Host & car verification** workspace at `index.php?page=host-verification`. It contains separate host KYC and car document/photo submissions, expiry fields, review status, and links to the admin verification queue. A car is not published until an admin approves it. Co-drivers must have their own approved renter verification before the booking can be confirmed; the booking stores the verified co-driver account and verification record.
4. **Booking and checkout:** `includes/booking_pricing.php`, `pages/booking.php`, `api/quote.php`, `api/booking-create.php`, `api/cancel.php`, `api/extend.php`, `pages/dashboard.php`, `pages/payment-failed.php`. Test coupon/pricing totals, expired licences, unavailable dates, duplicate overlap prevention, simulated success/failure, invoice and cancellation estimate. Payment is simulated and does not integrate Razorpay or charge a card.
5. **Host and vehicle review:** `pages/host.php`, `api/host-car-create.php`, `api/host-booking.php`, `api/host-calendar.php`, `admin/car-verifications.php`, `admin/car-review.php`, `api/car-image.php`. Test host KYC gate, required document/photo validation, pending listings, admin review, approval visibility, booking response and blocked dates.
6. **Trip handover and return:** `pages/trip.php`, `api/trip-checklist.php`, `api/keyless.php`, `api/sos.php`. Test handover and return odometer/fuel/photo checklist, mocked GPS/keyless controls, active-trip SOS request, extra kilometre/late/fuel/damage estimate and deposit balance. GPS and keyless actions are simulations; fuel charge uses a documented demo calculation of ₹100 per missing 10 percentage points.
7. **Support and landing content:** `pages/help.php`, `pages/ticket.php`, `pages/notifications.php`, `assets/js/help-bot.js`, `api/support-ticket.php`, `api/ticket-reply.php`, `api/notifications-read.php`, `admin/support.php`, `admin/support-action.php`, `pages/city.php`, `pages/airport.php`, `pages/terms.php`, `pages/privacy.php`, `pages/blogs.php`, and `.htaccess`. Test ticket creation and replies, admin status updates, notifications, FAQ bot, `/in/mumbai`, and `/airport/BOM` with Apache rewrite enabled. The bot is rule-based; email/SMS delivery and a CMS editor are not configured.
8. **Verification and setup:** PHP syntax check: `Get-ChildItem -Recurse -Filter *.php | % { C:\\xampp\\php\\php.exe -l $_.FullName }`; JavaScript syntax check: `node --check assets/js/app.js` and `node --check assets/js/help-bot.js`. Then follow the XAMPP import instructions and exercise the browser steps above. A full database/browser pass must be run on a machine with the migration imported and MySQL listening; it was not possible in this workspace session.

### Scope notes for the submission

This is a coursework demo, not a production payment/identity service. Bike rental is out of scope. Razorpay test checkout, real OTP/email/SMS, external driving-licence/face matching, live GPS, real keyless entry, dispute resolution, host payouts, and CMS editing are not connected. Their applicable mock interfaces or display flows are present where described above, but no real third-party transactions or verification occur. Do not enter real payment or identity data. Public city and airport pages use query routing and the supplied Apache rewrite rules for friendly paths.
