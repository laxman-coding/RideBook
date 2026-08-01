# 🚗 RideBook

A ride-booking web application for Amritsar — passengers pick a route, compare
three vehicle classes, get a distance-based fare quote, and pay through a
simulated checkout, while an admin panel tracks every booking, user, and rupee
of revenue.

Built with plain PHP and MySQL — no framework, no build step. Drop it in
`htdocs`, import one SQL file, and it runs.

---

## Screenshots

### Booking a ride

![Booking form and fare preview](docs/screenshots/booking.png)

*Pickup and drop are chosen from the route graph, not typed. The fare panel
updates from the shortest path found by Dijkstra — 9 km at the Cab Economy
rate of ₹50 + ₹12/km comes to ₹158.*

### Payment and confirmation

| | |
|---|---|
| ![Payment method selection](docs/screenshots/payment.png) | ![Booking confirmed](docs/screenshots/confirmation.png) |
| *Card, UPI or Net Banking. The screen is a simulation — no card data is transmitted or stored.* | *The fare is recomputed server-side before the booking is written, so it matches the quote exactly.* |

### Admin dashboard

![Admin dashboard with stats and recent bookings](docs/screenshots/admin.png)

*Total users, bookings, completed-ride revenue and today's count, with the five
most recent bookings and their status.*

---

## Tech stack

| Layer | Technology |
|---|---|
| Backend | PHP 8 (procedural, no framework) |
| Database | MySQL / MariaDB |
| Frontend | HTML5, hand-written CSS, vanilla JavaScript |
| Auth | PHP sessions + `password_hash()` / `password_verify()` (bcrypt) |
| Config | `.env` file loaded by a small custom parser (`includes/env.php`) |
| Server | Apache via XAMPP |

**Zero runtime dependencies** — no Composer, no npm, no CDN. Everything the app
needs ships in the repository.

---

## Features

### Passenger side

- **Registration & login** — email/phone validation, 8-character minimum
  password, duplicate-email check, bcrypt-hashed passwords, session-guarded
  pages.
- **Shortest-path fare engine** — the city network is stored as a weighted
  graph in `city_distances`, and `includes/fare.php` runs **Dijkstra's
  algorithm** over it to find the true shortest route between any two points,
  not just direct pairs. Cities with no direct edge still get a correct
  distance through intermediate stops. Pricing is resolved in one place
  (`quote_trip()`), so the preview the passenger sees and the row the database
  stores are computed by the same code path.
- **Three vehicle classes** with independent pricing pulled from the
  `fare_settings` table (editable without touching code):

  | Vehicle | Base fare | Per km |
  |---|---|---|
  | 🚗 Cab Economy | ₹50 | ₹12 |
  | 🏍️ Bike Lite | ₹20 | ₹7 |
  | 🛺 E-Rickshaw | ₹15 | ₹5 |

- **Quick-ride shortcuts** — one-tap presets for common Amritsar routes
  (campus → Golden Temple, GNDU → Airport, Amritsar → Wagah Border).
- **Simulated payment flow** — Card / UPI / Net Banking selection with a fare
  summary, followed by an animated booking-confirmation screen.
  *No real payment gateway is integrated and no card data is stored.*
- **Ride history** — every past booking with route, distance, vehicle, fare,
  and live status badge.

### Admin side

- **Dashboard** — total users, total bookings, completed-ride revenue,
  today's bookings, pending count, and the five most recent bookings at a
  glance.
- **Booking management** — filter by status and move any booking through
  `pending → accepted → completed → cancelled`.
- **User management** — every registered user with their ride count and
  lifetime spend, plus cascade delete.
- **Separate session namespace** — admin auth is isolated from passenger auth,
  so a logged-in passenger can never reach `/admin`.

### Engineering notes

- Fare rules and route distances live in the database, so pricing and coverage
  change without a deploy.
- The route graph is undirected — one row in `city_distances` covers both
  travel directions.
- Every secret is read from `.env`; nothing sensitive is committed.

---

## Project structure

```
ride_booking/
├── index.php                  # Landing page
├── .env.example               # Config template (copy to .env)
├── includes/
│   ├── env.php                # Minimal .env parser + env() helper
│   ├── db.php                 # MySQL connection from env vars
│   ├── helpers.php            # h() HTML escaping, js() JS escaping
│   └── fare.php               # Route graph, Dijkstra solver, pricing
├── user/
│   ├── register.php           # Signup + validation
│   ├── login.php              # Passenger login
│   ├── dashboard.php          # Quick rides & popular places
│   ├── booking.php            # Route + fare preview
│   ├── payment.php            # Payment method selection (simulated)
│   ├── booking_confirm.php    # Reprices, persists booking, confirmation
│   ├── history.php            # Past rides
│   ├── logout.php
│   └── images/                # Route thumbnails
├── admin/
│   ├── login.php              # Admin login (bcrypt hash from .env)
│   ├── dashboard.php          # Stats overview
│   ├── bookings.php           # Status management
│   ├── users.php              # User management
│   └── logout.php
└── database/
    └── schema.sql             # Tables + seed fares and routes
```

---

## Setup

### Requirements

- XAMPP (or any Apache + PHP 8 + MySQL stack)
- No Composer or npm needed

### 1. Clone into your web root

```bash
cd C:/xampp/htdocs
git clone https://github.com/<your-username>/ride_booking.git
cd ride_booking
```

### 2. Create the database

Import the schema — this creates all four tables and seeds the fare rules and
a sample Amritsar route graph:

```bash
mysql -u root -p < database/schema.sql
```

Or in phpMyAdmin: **Import → choose `database/schema.sql` → Go**.

### 3. Configure environment

```bash
cp .env.example .env
```

Edit `.env` with your own values:

```ini
DB_HOST=localhost
DB_USER=root
DB_PASS=
DB_NAME=ride_booking

ADMIN_USERNAME=admin
ADMIN_PASSWORD_HASH=<bcrypt hash>
```

Generate the admin password hash:

```bash
php -r 'echo password_hash("your-password", PASSWORD_DEFAULT), PHP_EOL;'
```

Paste the output into `ADMIN_PASSWORD_HASH`. `.env` is gitignored and must
never be committed.

### 4. Run

Start Apache and MySQL in the XAMPP control panel, then open:

- Passenger app — <http://localhost/ride_booking/>
- Admin panel — <http://localhost/ride_booking/admin/login.php>

### 5. Add your own routes

Fares and coverage are data, not code:

```sql
INSERT INTO city_distances (from_city, to_city, distance_km)
VALUES ('Your Area', 'Amritsar', 6.5);

UPDATE fare_settings SET per_km_rate = 14 WHERE vehicle_type = 'car';
```

---

## Roadmap

- [ ] Real payment gateway integration (Razorpay / Stripe)
- [ ] Driver accounts and live ride assignment
- [ ] Map view of the computed route
- [ ] Email/SMS booking confirmations

---

## Security

- **Prepared statements everywhere.** Every query that touches a variable uses
  `mysqli_prepare()` with bound parameters. No user input is ever concatenated
  into SQL.
- **Escaped output.** All values rendered to a page pass through `h()`
  (`htmlspecialchars` with `ENT_QUOTES`); values embedded in JavaScript pass
  through `js()`, which JSON-encodes and escapes `<`, `&` and quotes so a
  payload cannot break out of a `<script>` block.
- **Server-side pricing.** Distance and fare are never accepted from the
  client. `booking_confirm.php` reprices every trip from `city_distances` and
  `fare_settings` before it writes a row, so editing the query string cannot
  change what gets charged or stored.
- **Whitelisted input.** City names and vehicle types are validated against the
  database; booking statuses and admin filters are checked against a fixed
  allow-list before reaching SQL or a redirect header.
- **Bcrypt passwords.** `password_hash()` on registration, `password_verify()`
  on login, for both passengers and the admin account. No plaintext, no MD5.
- **No committed secrets.** Credentials live in `.env`, which is gitignored.
- The payment screen is a UI simulation. No card data is transmitted or stored.

---

## License

Released under the MIT License — see `LICENSE`.
