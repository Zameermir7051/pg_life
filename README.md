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
