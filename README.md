# Business Listing & Rating System

A Core PHP + MySQL + jQuery + AJAX application for managing business listings and star ratings.

---

## Tech Stack

- **Backend** — Core PHP (no framework)
- **Database** — MySQL 5.7+ / MariaDB 10.3+
- **Frontend** — Bootstrap 5, jQuery 3.7, Raty 2.8 (star ratings)
- **AJAX** — All CRUD and rating operations are page-refresh-free

---

## Features

- Add / Edit / Delete businesses via Bootstrap modals + AJAX
- Star rating system powered by the **Raty jQuery Plugin**
- Half-star support (0.5 increments, scale 0–5)
- Smart rating rule: if email **or** phone already rated a business → update; otherwise insert
- Real-time average rating recalculation and table update after every rating
- Client-side live search across the business table
- Row flash animation on update, slide-in on add
- Fully responsive (Bootstrap 5 grid)

---

## Project Structure

```
business-listing/
├── index.php               # Main listing page
├── database.sql            # Database schema + sample data
├── includes/
│   └── db.php              # Database connection (PDO config lives here)
├── ajax/
│   ├── business.php        # CRUD handler (add/update/delete/get/list)
│   └── rating.php          # Rating handler (submit)
└── assets/
    ├── css/
    │   └── style.css
    └── js/
        └── app.js
```

---

## Setup Instructions

### 1. Requirements

- PHP 7.4 or higher
- MySQL 5.7+ or MariaDB 10.3+
- A local server: **XAMPP**, **WAMP**, **Laragon**, or any Apache/Nginx + PHP setup

---

### 2. Clone / Copy files

Place the `business-listing/` folder inside your web root:

- XAMPP: `C:/xampp/htdocs/business-listing/`
- WAMP: `C:/wamp64/www/business-listing/`
- Linux/Mac: `/var/www/html/business-listing/`

---

### 3. Create the database

Open **phpMyAdmin** (or any MySQL client) and run:

```sql
SOURCE /path/to/business-listing/database.sql;
```

Or copy-paste the contents of `database.sql` into the SQL query window.

This will:
- Create the `business_listing` database
- Create `businesses` and `ratings` tables
- Insert 3 sample businesses and 4 sample ratings

---

### 4. Configure database credentials

Open `includes/db.php` and update:

```php
define('DB_HOST', 'localhost');   // your MySQL host
define('DB_USER', 'root');        // your MySQL username
define('DB_PASS', '');            // your MySQL password
define('DB_NAME', 'business_listing');
```

---

### 5. Run the project

Open your browser and go to:

```
http://localhost/business-listing/
```

---

## Usage

| Action | How |
|--------|-----|
| Add business | Click **Add Business** button → fill modal → Save |
| Edit business | Click the **pencil** icon on any row |
| Delete business | Click the **trash** icon → confirm |
| Rate a business | Click anywhere on the **star rating** column in a row |
| Search | Type in the search box (client-side, instant) |

---

## Rating Logic

When a user submits a rating for a business:

1. The system checks if the **email** or **phone** already exists for that business in the `ratings` table.
2. **If yes** → the existing rating record is overwritten (UPDATE).
3. **If no** → a new rating record is inserted (INSERT).
4. After save, the average rating is recalculated and the table updates instantly without a page refresh.

---

## Notes

- The Raty plugin images (star-on.png, star-off.png, star-half.png) are loaded from the Cloudflare CDN. If working offline, download them from the [Raty GitHub repo](https://github.com/wbotelhos/raty) and update the paths in `assets/js/app.js`.
- All user input is sanitized server-side via `htmlspecialchars` and `mysqli` prepared statements.
- The `ratings` table uses a foreign key with `ON DELETE CASCADE` — deleting a business removes all its ratings automatically.
