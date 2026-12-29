# PG Life — Student Accommodation Platform

A full-stack Paying Guest (PG) and student accommodation discovery, shortlisting, visit-scheduling, and administration platform built with **HTML5, CSS3, Bootstrap 5, JavaScript (ES6+), AJAX, React 18, PHP 8 (PDO), and MySQL**.

- **Live Website:** [https://mirzameer.site.je](https://mirzameer.site.je)
- **Repository:** [https://github.com/Zameermir7051/pg_life](https://github.com/Zameermir7051/pg_life)

---

## Features

### Student Experience
- **Dynamic City & Property Discovery:** Browse verified student PGs across dynamically managed cities (`index.php` and `property_list.php`) with instant filtering by city, gender (`Male`, `Female`, `Unisex`), rent range, keyword search, and sorting.
- **Fast Pure React 18 UI:** Uses lightweight React 18 `createElement` components (`PropertyListApp.js`, `ShortlistApp.js`) without heavy in-browser Babel transpilation, paired with lazy-loaded images and `.htaccess` GZIP/cache rules.
- **Detailed Property View (`property_detail.php`):** Multi-photo gallery carousel, cleanliness/food/safety rating breakdown, categorized amenities, one-click AJAX shortlisting, and an interactive **Schedule a Visit** form.
- **Student Dashboard (`dashboard.php`):** Displays student profile details, server-rendered + React-hydrated **My Interested / Shortlisted PGs**, **My Scheduled Visits**, and quick links to dedicated profile and security pages.

### Authentication & Account Security (Email OTP Verified)
- **Email OTP Signup (`api/send_otp.php`, `api/signup_submit.php`):** New student registrations require a 6-digit hashed, expiring Email OTP before account creation.
- **Forgot / Reset Password (`api/reset_password.php`):** Self-service password recovery via 6-digit Email OTP directly from the login modal.
- **Dedicated Change Password Page (`change_password.php`, `api/change_password.php`):** Standalone security page requiring current password + 6-digit Email OTP verification.
- **Dedicated Edit Profile & Dual-Email Verification (`edit_profile.php`, `api/update_profile.php`, `api/update_email.php`):**
  - Update personal details (Full Name, Phone Number, College/Institute, Gender).
  - Update Email Address with **dual-email OTP authentication** — requires verifying a 6-digit OTP sent to the **current email** and a separate 6-digit OTP sent to the **new email**.
- **HTTPS Email Delivery (`includes/mailer.php`):** Supports Brevo Transactional Email API / Google Apps Script Gmail Bridge over HTTPS port 443 (compatible with shared hosts like InfinityFree where PHP `mail()` is disabled).

### Owner Notifications & Admin Control Panel
- **Real-Time Owner Notifications (`includes/notify.php`):** Sends instant HTTPS push/message alerts (ntfy.sh / Telegram / Resend) whenever a student shortlists a PG or schedules a property visit.
- **Full Admin Control Panel (`admin.php`):** Password-protected, mobile-friendly management dashboard with CSRF protection and full CRUD for:
  - **Properties:** Add, edit, and delete PGs with rent, ratings, amenities checklist, gallery URLs, and direct photo uploads (`uploads/properties/`).
  - **Cities:** Add, edit, toggle visibility, and delete cities (automatically syncs with the homepage, footer, and search filters, and cascades city renames to properties).
  - **Amenities:** Add, edit, and delete PG amenities by category (`Building`, `Common Area`, `Bedroom`, `Washroom`).
  - **Users:** Search, create, edit, reset passwords, and remove student accounts.
  - **Visits & Leads (`admin.php?tab=leads` & `admin_leads.php`):** Track and manage scheduled property visits (with tap-to-call phone links) and shortlisted leads.

---

## Tech Stack

| Layer | Technologies |
| :--- | :--- |
| **Frontend** | HTML5, CSS3, Bootstrap 5.3, Bootstrap Icons, React 18 (pure `createElement`), Vanilla JS (Fetch/AJAX) |
| **Backend** | PHP 8+ (PDO prepared statements, `password_hash()` bcrypt, session auth, CSRF protection) |
| **Database** | MySQL / MariaDB (normalized 8-table schema with foreign keys and indexes) |
| **Email & Alerts** | HTTPS APIs (Brevo / Google Apps Script Gmail Bridge for OTPs; ntfy.sh / Telegram / Resend for lead alerts) |
| **Hosting** | InfinityFree (`mirzameer.site.je`) with HTTPS redirect & `.htaccess` GZIP/browser caching |

---

## Database Schema (`database/pg_life.sql`)

1. `users` — Student accounts, hashed passwords, phone, college, gender
2. `cities` — Dynamically managed cities, subtitles, icons, active status
3. `properties` — PG listings, city, address, rent, gender, ratings, images
4. `amenities` — Categorized PG facilities and Bootstrap icon classes
5. `property_amenities` — Many-to-many mapping between properties and amenities
6. `interested_users` — Many-to-many student shortlists
7. `visit_requests` — Scheduled property visits linked to properties and optional users
8. `email_otps` — Hashed, single-use, expiring 6-digit OTPs (`signup`, `reset`, `change`, `email_old`, `email_new`)

---

## Project Structure

```text
pg_life/
├── index.php                  # Homepage with dynamic cities & top-rated PGs
├── property_list.php          # React 18 filtered PG directory
├── property_detail.php        # Property details, gallery, shortlist & visit booking
├── dashboard.php              # Student dashboard (shortlisted PGs & scheduled visits)
├── edit_profile.php           # Edit personal details & dual-OTP email update
├── change_password.php        # Standalone OTP-verified password change page
├── admin.php                  # Full Admin Control Panel (Properties, Cities, Amenities, Users, Leads)
├── admin_leads.php            # Quick Owner Leads & Visits viewer
├── .htaccess                  # HTTPS redirect, GZIP compression & static asset caching
├── api/
│   ├── get_properties.php     # JSON listings + merged active cities filter
│   ├── get_shortlist.php      # Authenticated user's shortlisted PGs
│   ├── toggle_interest.php    # Shortlist toggle + owner notification trigger
│   ├── book_visit.php         # Schedule visit + owner notification trigger
│   ├── send_otp.php           # Generates & emails 6-digit OTPs for all 5 purposes
│   ├── signup_submit.php      # OTP-verified account registration
│   ├── login_submit.php       # Session authentication
│   ├── logout.php             # Session destroy
│   ├── reset_password.php     # OTP-verified forgot password reset
│   ├── change_password.php    # OTP-verified password update
│   ├── update_profile.php     # Personal details update
│   └── update_email.php       # Dual-email OTP verification & email update
├── includes/
│   ├── db_connect.php         # PDO MySQL connection & session helper
│   ├── header.php             # Shared navigation bar
│   ├── footer.php             # Dynamic city links footer & scripts
│   ├── auth_modals.php        # Login, OTP Signup & Forgot Password modals
│   ├── mailer.php             # HTTPS OTP email sender config
│   └── notify.php             # Owner lead notification & admin password config
├── js/
│   ├── common.js              # AJAX auth, OTP timers, toast notifications
│   ├── property_detail.js     # Shortlist toggle & visit scheduling handler
│   └── components/
│       ├── PropertyListApp.js # Pure React 18 property search & filter UI
│       └── ShortlistApp.js    # Pure React 18 dashboard shortlist manager
├── css/
│   └── style.css              # Custom styling & responsive rules
└── database/
    ├── pg_life.sql            # Complete unified 8-table schema + seed data
    ├── add_cities_table.sql   # Incremental migration: cities table
    ├── add_visit_requests.sql # Incremental migration: visit_requests table
    ├── add_email_otps.sql     # Incremental migration: email_otps table
    └── update_email_otps_enum.sql # Incremental migration: dual-email OTP purposes
```

---

## Setup & Deployment

### Local (XAMPP / WAMP / Laragon)
1. Clone the repository into `htdocs/pg_life`.
2. Open phpMyAdmin and import `database/pg_life.sql`.
3. Configure your database credentials in `includes/db_connect.php`.
4. Configure your OTP email provider in `includes/mailer.php` and owner password / notification channel in `includes/notify.php`.
5. Visit `http://localhost/pg_life/` (student site) or `http://localhost/pg_life/admin.php` (Admin Control Panel).

### InfinityFree Hosting
1. Import `database/pg_life.sql` into your InfinityFree MySQL database via phpMyAdmin.
2. Upload all project files into `htdocs/`.
3. Enter your InfinityFree MySQL host, database name, username, and password directly in `includes/db_connect.php`.
4. Set `$ADMIN_LEADS_PASSWORD` and your notification channel in `includes/notify.php`, and configure your HTTPS email bridge in `includes/mailer.php`.
