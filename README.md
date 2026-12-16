# PG Life — Student Accommodation Website

A full-stack, responsive Paying Guest (PG) accommodation platform built for the **Internshala Trainings: Student Accommodation Website** project.

## Tech Stack
- **Frontend:** HTML5, CSS3, Bootstrap 5, JavaScript (ES6+), React 18 (Components)
- **Backend:** PHP 8 (PDO Prepared Statements, Session Auth, JSON REST/AJAX Endpoints)
- **Database:** MySQL (Normalized 5-table relational schema)
- **Interactivity:** Fetch-based AJAX filtering, live shortlist toggling, toast notifications, and skeleton loaders

## Features Implemented
1. **Responsive Landing & Property Listing (`index.php`, `property_list.php`)**
   - Browse PG properties across Delhi, Mumbai, Bengaluru, Hyderabad, and Pune.
   - Filter dynamically by **City**, **Budget**, **Gender** (`male`, `female`, `unisex`), **Search**, and **Sort** without page reload.
2. **React Component Integration (`js/components/PropertyListApp.jsx`, `ShortlistApp.jsx`)**
   - Modular React components handle property cards, live AJAX filter queries, loading skeletons, and shortlist management.
3. **Property Details (`property_detail.php`)**
   - Bootstrap image gallery carousel with interactive thumbnails, categorized amenities, star rating breakdown (Cleanliness, Food, Safety), and live AJAX "Mark as Interested" button.
4. **User Authentication & Dashboard (`api/signup_submit.php`, `api/login_submit.php`, `dashboard.php`)**
   - Secure signup/login with `password_hash()` and `password_verify()`, PHP sessions, and a personal shortlist dashboard.
5. **Normalized MySQL Database (`database/pg_life.sql`)**
   - Five tables (`users`, `properties`, `amenities`, `property_amenities`, `interested_users`) with primary/foreign keys and cascading deletes.

---

## Local Setup (XAMPP / WAMP / MAMP)
1. Extract this folder into `C:\xampp\htdocs\pg-life\` (or `/Applications/XAMPP/htdocs/pg-life/`).
2. Start **Apache** and **MySQL** in XAMPP Control Panel.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`), create or import `database/pg_life.sql`.
4. Copy `.env.example` to `.env` and confirm your DB credentials (`DB_USER=root`, `DB_PASS=` for default XAMPP).
5. Open `http://localhost/pg-life/` in your browser.
   - *Quick UI Preview without XAMPP:* Open `preview_demo.html` directly in Chrome/Edge to preview the responsive React UI immediately.

---

## Push to GitHub
```bash
git init
git add .
git commit -m "Initial commit: Student Accommodation Website (PG Life)"
git branch -M main
git remote add origin https://github.com/<your-username>/student-accommodation-website.git
git push -u origin main
```

---

## Deploy Live for Free (InfinityFree / AwardSpace)
1. Create a free account on **InfinityFree** (`infinityfree.com`) and add a free subdomain.
2. Open the **Control Panel → MySQL Databases**, create a database, and note the **MySQL Hostname**, **Database Name**, **Username**, and **Password**.
3. Open **phpMyAdmin** for that database and import `database/pg_life.sql` (remove the `CREATE DATABASE` / `USE` lines at the top if shared hosting restricts them).
4. Upload all project files into the `htdocs/` folder via File Manager or FTP.
5. Create a `.env` file in `htdocs/` with your live InfinityFree MySQL credentials:
   ```env
   DB_HOST=sqlXXX.infinityfree.com
   DB_NAME=if0_XXXXXXX_pglife
   DB_USER=if0_XXXXXXX
   DB_PASS=your_db_password
   ```
6. Visit your live subdomain URL and capture screenshots of the **Property Listing Page**, **Property Detail Page**, and **AJAX interaction** (filter update or shortlist toast) for submission!
