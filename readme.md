# 🏍️ BikeServe Pro — Bike Service Centre Management System

## 📁 Complete File Structure

```
bike-service/
│
├── index.php                          ← Root redirect
├── database.sql                       ← Full DB schema + seed data
│
├── includes/
│   ├── config.php                     ← DB config + helper functions
│   ├── admin_sidebar.php              ← Admin sidebar nav
│   ├── admin_header.php               ← Admin HTML header + header bar
│   └── admin_footer.php              ← Admin footer + global JS
│
├── assets/
│   ├── css/
│   │   └── style.css                  ← Full dark industrial theme CSS
│   └── js/
│       └── (inline in pages)
│
├── admin/                             ← 🔐 ADMIN PORTAL
│   ├── login.php                      ← Admin login
│   ├── logout.php
│   ├── dashboard.php                  ← Stats, recent bookings, charts
│   ├── customers.php                  ← CRUD customers + search
│   ├── customer_detail.php            ← Full customer profile view
│   ├── bikes.php                      ← CRUD bikes + filters
│   ├── bike_detail.php                ← Full bike profile + service history
│   ├── mechanics.php                  ← CRUD mechanics
│   ├── bookings.php                   ← Create/manage bookings + status
│   ├── services.php                   ← Record services (checklist + parts)
│   ├── billing.php                    ← Bills list + print bill + payment
│   ├── spare_parts.php                ← Parts inventory + restock
│   ├── reports.php                    ← Revenue reports + analytics
│   ├── feedback.php                   ← View customer reviews
│   ├── profile.php                    ← Admin profile update
│   └── notifications.php
│
└── customer/                          ← 👤 CUSTOMER PORTAL
    ├── login.php                      ← Login + Register
    ├── logout.php
    ├── sidebar.php                    ← Customer nav sidebar
    ├── dashboard.php                  ← Summary + reminders + quick links
    ├── my_bikes.php                   ← View bikes + service history per bike
    ├── book_service.php               ← Book new service appointment
    ├── my_services.php                ← Full service history + checklists
    ├── my_bills.php                   ← All bills + download
    ├── feedback.php                   ← Rate services (star rating)
    ├── notifications.php              ← Booking confirmations
    └── profile.php                    ← Update profile + change password
```

---

## 🚀 Setup Instructions

### Step 1: Install XAMPP/WAMP
- Download XAMPP: https://www.apachefriends.org
- Start **Apache** and **MySQL** from XAMPP Control Panel

### Step 2: Copy Project
```
Copy the bike-service/ folder to:
C:\xampp\htdocs\bike-service\     (Windows)
/opt/lampp/htdocs/bike-service/   (Linux)
```

### Step 3: Create Database
1. Open **phpMyAdmin** → http://localhost/phpmyadmin
2. Click **"New"** → Database name: `bike_service_db` → Create
3. Click on `bike_service_db` → **Import** tab
4. Upload `database.sql` → Click **Go**

### Step 4: Configure Database (if needed)
Edit `includes/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');        // your MySQL password
define('DB_NAME', 'bike_service_db');
define('APP_URL',  'http://localhost/bike-service');
```

### Step 5: Access the System
- **Admin Portal:** http://localhost/bike-service/admin/login.php
- **Customer Portal:** http://localhost/bike-service/customer/login.php

---

## 🔐 Default Credentials

### Admin
| Field | Value |
|-------|-------|
| Email | admin@bikeservice.com |
| Password | Admin@123 |

### Customer
Register via the Customer Portal, or have admin add one via Customers page.

---

## ✨ Features Summary

### Admin Portal
| Feature | Description |
|---------|-------------|
| 📊 Dashboard | Live stats: customers, bikes, services, revenue |
| 👥 Customers | Add/Edit/Delete + search + view full profile |
| 🏍️ Bikes | Register bikes with full vehicle details |
| 🔧 Mechanics | Manage mechanics + track performance |
| 📅 Bookings | Create bookings, assign mechanic, update status |
| 🛠️ Services | Full service recording with checklist + spare parts |
| 💰 Billing | Auto-generated bills with GST, print/download |
| ⚙️ Spare Parts | Inventory management + low stock alerts + restock |
| 📈 Reports | Revenue by month, service analytics, top customers |
| ⭐ Feedback | View all customer ratings and comments |
| 🔔 Notifications | Real-time booking alerts |

### Customer Portal
| Feature | Description |
|---------|-------------|
| 🏠 Dashboard | Summary of bikes, bookings, reminders |
| 🏍️ My Bikes | View all registered bikes + service history |
| 📅 Book Service | Choose service type, date, time |
| 🛠️ Service History | Detailed history with checklist per service |
| 💰 My Bills | View + download/print all bills |
| ⭐ Feedback | Rate completed services with star rating |
| 🔔 Notifications | Booking confirmations + service reminders |
| 👤 Profile | Update info + change password |

---

## 🗄️ Database Tables

| Table | Purpose |
|-------|---------|
| `admin` | Admin accounts |
| `customers` | Customer accounts |
| `bikes` | Registered bikes |
| `mechanics` | Mechanic records |
| `service_bookings` | Booking requests |
| `services` | Detailed service records |
| `spare_parts` | Parts inventory |
| `service_parts` | Parts used per service |
| `billing` | Generated bills |
| `feedback` | Customer reviews |
| `notifications` | System notifications |
| `service_reminders` | Next service reminders |

---

## 🔧 Technology Stack
- **Frontend:** HTML5, CSS3, Vanilla JS
- **Backend:** PHP 7.4+
- **Database:** MySQL 5.7+
- **Server:** XAMPP / WAMP
- **Fonts:** Rajdhani + Exo 2 (Google Fonts)
- **Theme:** Dark Industrial with Orange Accents

---

## 📞 Support
For issues or customization, check your PHP error logs at:
`C:\xampp\php\logs\php_error_log`
