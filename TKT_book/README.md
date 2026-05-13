# CineMaster Pro — TKT_book
**Movie Ticket Booking System | Master Degree CS Project**
**Stack: HTML + CSS + PHP + MySQL (XAMPP)**

---

## Seat Layout — 200 Seats per Screen

```
        ◈ SCREEN THIS WAY ◈

  ┌─────────────────────────────────┐
  │  RECLINER  (Rows A–B)  ₹500    │  20 seats
  ├─────────────────────────────────┤
  │  PREMIUM   (Rows C–F)  ₹300    │  40 seats
  ├─────────────────────────────────┤
  │                                 │
  │  STANDARD  (Rows G–T)  ₹150    │ 140 seats
  │                                 │
  └─────────────────────────────────┘

  20 Rows (A–T) × 10 Seats = 200 Seats per Screen
  Aisle gap between seat 5 and seat 6 (each row)
  Max 10 seats per booking (client + server enforced)
```

| Zone     | Rows | Seats | Price |
|----------|------|-------|-------|
| Recliner | A–B  | 20    | ₹500  |
| Premium  | C–F  | 40    | ₹300  |
| Standard | G–T  | 140   | ₹150  |
| **Total**|      | **200**|      |

---

## Project Structure

```
TKT_book/
├── index.php              ← Home (Now Showing)
├── movies.php             ← All movies + filters
├── movie.php              ← Movie detail + showtimes
├── booking.php            ← 200-seat selection map
├── confirm_booking.php    ← Booking processor
├── ticket.php             ← View + print ticket
├── bookings.php           ← My tickets
├── login.php
├── register.php
├── logout.php
├── submit_review.php
├── database.sql           ← Import this first
├── includes/
│   ├── config.php
│   ├── auth.php
│   ├── header.php
│   └── footer.php
├── assets/
│   ├── css/style.css
│   └── js/main.js
└── admin/
    ├── index.php          ← Dashboard
    ├── movies.php         ← CRUD movies
    ├── shows.php          ← CRUD shows
    ├── theaters.php       ← CRUD theaters
    ├── users.php          ← Manage users
    ├── bookings.php       ← All bookings
    ├── offers.php         ← Promo codes
    ├── audit.php          ← Audit log
    └── includes/
        └── admin_sidebar.php
```

---

## Setup Instructions

### 1. Copy Project
```
C:\xampp\htdocs\TKT_book\
```

### 2. Import Database
1. Start **Apache** and **MySQL** in XAMPP
2. Open **phpMyAdmin** → `http://localhost/phpmyadmin`
3. Click **Import** → select `TKT_book/database.sql` → **Go**

> This creates the `tkt_book` database with all 14 tables and seeds
> 200 seats per screen (8 screens = 1,600 total seats).

### 3. Configure DB Port
Open `includes/config.php`:
```php
define('DB_PORT', '3307');   // change to 3306 if default
define('DB_USER', 'root');
define('DB_PASS', '');
```

### 4. Open in Browser
```
http://localhost/TKT_book/
```

---

## Demo Credentials

| Role  | Email                  | Password  |
|-------|------------------------|-----------|
| Admin | admin@tktbook.com      | admin123  |
| User  | sundar@tktbook.com     | user123   |
| User  | priya@tktbook.com      | user123   |

---

## Features

| Module              | Description                                           |
|---------------------|-------------------------------------------------------|
| Home                | Now Showing + Coming Soon grids                       |
| Movie Catalogue     | Filter by genre, language, rating, status             |
| Movie Detail        | Info, date-based showtimes, user reviews              |
| **Seat Selection**  | **200-seat map (20×10), scrollable, zone-colored**   |
| **Seat Zones**      | **Recliner/Premium/Standard with visual dividers**   |
| Booking Engine      | Offer codes, 2% convenience fee, payment method      |
| Max Seat Cap        | 10 seats per booking (JS + PHP enforced)              |
| Ticket              | Printable ticket with barcode strip                   |
| My Tickets          | Booking history, print any ticket                     |
| Admin Dashboard     | Stats, recent bookings, today's shows                 |
| Admin Movies        | Full CRUD with modal forms                            |
| Admin Shows         | Schedule management                                   |
| Admin Theaters      | Theater + screen management                           |
| Admin Users         | Ban/unban, role management                            |
| Admin Bookings      | View all, cancel bookings, revenue total              |
| Admin Offers        | Promo code CRUD with enable/disable                   |
| Audit Log           | Paginated action log with IP tracking                 |

---

## Database Tables (14)

| # | Table         | Purpose                            | Key Points            |
|---|---------------|------------------------------------|-----------------------|
| 1 | users         | Auth + roles                       | admin / user roles    |
| 2 | genres        | Movie genres                       | 8 genres seeded       |
| 3 | languages     | Movie languages                    | 5 languages seeded    |
| 4 | movies        | Movie catalog                      | 7 movies seeded       |
| 5 | theaters      | Theater info                       | 3 theaters seeded     |
| 6 | screens       | Screens per theater                | 20 rows × 10 = 200   |
| 7 | seat_types    | Recliner/Premium/Standard          | 3 types, 3 prices     |
| 8 | seats         | 200 seats per screen               | 1,600 total seeded    |
| 9 | shows         | Movie show schedules               | 27 shows seeded       |
|10 | bookings      | Booking transactions               | ref, status, payment  |
|11 | booking_seats | Seat ↔ booking junction            | price locked at time  |
|12 | reviews       | User reviews (1–5 stars)           | updates movie rating  |
|13 | offers        | Promo codes                        | 4 offers seeded       |
|14 | audit_log     | System audit trail                 | IP + action logged    |

---

## Design System

| Property | Value |
|----------|-------|
| Background | `#0a0a0a` (near black) |
| Accent 1   | `#CFB53B` (gold) |
| Accent 2   | `#C0392B` (red) |
| Heading font | Syne 700/800 |
| Body font    | DM Sans 400/500 |
| Mono font    | Space Mono 400/700 |
| No gradients | ✓ |
| No white bg  | ✓ |
| Print-ready  | ✓ |
