# BEMAK REAL ESTATE AGENCY MANAGEMENT SYSTEM
## Installation Guide

---

## REQUIREMENTS
- XAMPP / WAMP / LAMP (PHP 7.4+ and MySQL 5.7+)
- Web browser (Chrome, Firefox, Edge)
- No internet required — fully local system

---

## INSTALLATION STEPS

### Step 1 — Copy Files
Copy the entire `bemak/` folder into your web server root:
- XAMPP (Windows): `C:\xampp\htdocs\bemak\`
- WAMP (Windows):  `C:\wamp\www\bemak\`
- LAMP (Linux):    `/var/www/html/bemak/`

### Step 2 — Start Services
Open XAMPP Control Panel and start:
- ✅ Apache
- ✅ MySQL

### Step 3 — Create the Database
1. Open your browser and go to: `http://localhost/phpmyadmin`
2. Click **"New"** to create a new database
3. OR click **"Import"** tab → Browse → Select `bemak/database.sql` → Click **Go**
4. The database `bemak_db` will be created with all tables and sample data

### Step 4 — Configure Database (if needed)
Open `bemak/config/db.php` and update:
```php
define('DB_HOST', 'localhost');  // usually localhost
define('DB_NAME', 'bemak_db');   // database name
define('DB_USER', 'root');        // your MySQL username
define('DB_PASS', '');            // your MySQL password (blank for XAMPP default)
```

### Step 5 — Set Passwords
Visit: `http://localhost/bemak/setup_passwords.php`
This will set all user passwords to **admin123**
⚠️ DELETE `setup_passwords.php` after running it.

### Step 6 — Login
Visit: `http://localhost/bemak/login.php`

---

## DEFAULT LOGIN CREDENTIALS
| Username  | Password  | Role             |
|-----------|-----------|------------------|
| admin     | admin123  | Administrator    |
| clerk1    | admin123  | Clerk            |
| finance1  | admin123  | Finance Officer  |
| super1    | admin123  | Supervisor       |
| tenant1   | admin123  | Tenant           |

---

## FILE STRUCTURE
```
bemak/
├── config/
│   ├── db.php           # Database connection
│   └── auth.php         # Authentication helpers
├── pages/
│   ├── dashboard.php    # Main dashboard
│   ├── properties.php   # Property management
│   ├── owners.php       # Property owners
│   ├── tenants.php      # Tenant management
│   ├── payments.php     # Rent payments + receipts
│   ├── maintenance.php  # Maintenance requests
│   ├── inquiries.php    # Customer inquiries
│   ├── reports.php      # Report generation
│   └── users.php        # User management (Admin only)
├── includes/
│   ├── header.php       # Sidebar + navigation
│   └── footer.php       # Page footer
├── assets/
│   ├── css/style.css    # All styles (local, no CDN)
│   └── js/app.js        # All JavaScript (local, no CDN)
├── database.sql         # Complete database with sample data
├── login.php            # Login page
├── logout.php           # Logout
├── index.php            # Redirect to login
└── setup_passwords.php  # Run once to set passwords, then delete
```

---

## FEATURES
- ✅ Role-Based Access Control (5 roles)
- ✅ Property Management (add, view, update status)
- ✅ Property Owner Registration
- ✅ Tenant Registration & Checkout
- ✅ Rent Payment Recording (Cash, Mpesa, Bank, Cheque)
- ✅ Payment Approval Workflow (Pending → Approved)
- ✅ Receipt Generation & Printing
- ✅ Maintenance Request Tracking
- ✅ Customer Inquiries Management
- ✅ 5 Report Types with Print functionality
- ✅ User Management (Admin only)
- ✅ Activity Logging
- ✅ Fully local — no internet/CDN required

---

## SYSTEM: Bemak Real Estate Agency Management System
## Institution: Meru National Polytechnic
## Course: Information Technology Level 6
## Candidate: Mitchel Wanjiku Taiti | Reg: 1131
