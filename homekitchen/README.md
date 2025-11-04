# 🏠 HomeKitchen - Yangtze University Canteen Management System

**Version:** 1.0.0
**Platform:** macOS (Offline)
**Tech Stack:** PHP 8.4+ | MySQL | Bootstrap 5.3

---

## 📋 Overview

HomeKitchen is a complete offline canteen management system designed for Yangtze University. It manages student meal packages, daily menu planning, order tracking, and payment processing entirely on localhost.

### Key Features
- ✅ **Admin Panel**: Full CRUD for students, packages, menus, orders, and payments
- ✅ **Student Portal**: Widget ID login, menu viewing, and order placement
- ✅ **Menu System**: Daily brunch and dinner menus with automatic Sunday handling
- ✅ **Order Management**: Real-time order tracking and breakdown analytics
- ✅ **Payment Tracking**: Multiple payment methods with balance calculation
- ✅ **Reports**: Revenue analytics, top dishes, and outstanding balances
- ✅ **Offline**: Runs entirely on localhost without internet dependency

---

## 🚀 Quick Start

### Prerequisites
- macOS
- PHP 8.4+ installed
- MySQL installed and running
- Terminal access

### Step 1: Install PHP & MySQL (if not installed)

```bash
# Check PHP version
php -v

# Install PHP via Homebrew (if needed)
brew install php

# Install MySQL via Homebrew (if needed)
brew install mysql

# Start MySQL service
brew services start mysql
```

### Step 2: Clone/Copy Project

```bash
# Navigate to your working directory
cd ~/Desktop

# Copy the homekitchen folder to your desired location
# (Assume you already have the folder)
cd homekitchen
```

### Step 3: Setup Database

```bash
# Login to MySQL
mysql -u root -p
# (Press Enter if no password is set)

# Create database and import schema
source sql/setup.sql

# Exit MySQL
exit
```

**Alternative: Import via command line**
```bash
mysql -u root -p < sql/setup.sql
```

### Step 4: Configure Database Connection

Edit `config/config.php` if your MySQL credentials differ:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'homekitchen');
define('DB_USER', 'root');        // Change if different
define('DB_PASS', '');            // Change if you have a password
```

### Step 5: Start PHP Server

```bash
# From the homekitchen directory
php -S localhost:8000 router.php
```

You should see:
```
[Tue Nov 04 10:30:00 2025] PHP 8.4.0 Development Server (http://localhost:8000) started
```

### Step 6: Access the System

Open your browser and go to:
```
http://localhost:8000
```

---

## 🔐 Default Login Credentials

### Admin Login
```
Username: admin
Password: admin123
```

### Student Login (Sample Widget IDs)
```
WID001 - Zhang Wei
WID002 - Li Ming
WID003 - Wang Fang
WID004 - Liu Yang
WID005 - Chen Xia
```

---

## 📁 Project Structure

```
homekitchen/
├── config/
│   ├── config.php          # Main configuration
│   ├── database.php        # Database connection
│   └── session.php         # Session management
├── includes/
│   ├── functions.php       # Helper functions
│   ├── auth.php           # Authentication functions
│   ├── header.php         # Admin header template
│   └── footer.php         # Admin footer template
├── dashboard/             # Admin panel
│   ├── index.php          # Dashboard overview
│   ├── students.php       # Student management
│   ├── packages.php       # Package management
│   ├── menus.php          # Menu management
│   ├── orders.php         # Order management
│   ├── payments.php       # Payment management
│   ├── reports.php        # Reports & analytics
│   └── logout.php         # Logout
├── student/              # Student portal
│   ├── dashboard.php      # Student dashboard
│   └── logout.php         # Logout
├── assets/
│   ├── css/              # Custom styles
│   └── js/               # Custom scripts
├── uploads/              # File uploads (auto-created)
├── sql/
│   └── setup.sql          # Database schema
├── router.php            # PHP server router
├── index.php             # Login page
└── README.md             # This file
```

---

## 💻 Usage Guide

### For Administrators

1. **Login**: Use admin/admin123 to access the admin panel
2. **Dashboard**: View real-time statistics and today's orders
3. **Students**: Add/edit/delete students with Widget IDs
4. **Packages**: Create meal packages (monthly, weekly, etc.)
5. **Menus**: Set daily brunch and dinner menus
6. **Orders**: View order breakdowns and analytics
7. **Payments**: Record student payments and track balances
8. **Reports**: Analyze revenue, top dishes, and outstanding balances

### For Students

1. **Login**: Use your Widget ID (e.g., WID001)
2. **View Profile**: See your package, balance, and meal count
3. **Today's Menu**: View brunch and dinner options
4. **Place Order**: Select dish and base (rice/roti) for each meal
5. **Order History**: Track your recent orders

---

## 🔧 System Rules

### Menu System
- Menus are stored per day (date-based)
- **Sunday Rule**: Brunch automatically becomes "Aloo Paratha only"
- Admin can set today's and tomorrow's menus
- Students see only today's menu

### Order System
- **One order per meal per day** (Brunch OR Dinner)
- Must select: Dish + Base (Rice or Roti)
- Cannot order same meal twice on the same day
- Orders tracked in real-time on admin dashboard

### Payment System
- Supports: Cash, WeChat, Alipay, Bank Transfer
- Auto-calculates: Total Paid, Outstanding Balance
- Updates user statistics on every payment

### Student Management
- Each student has unique: Student ID, Widget ID
- Widget ID used for student login
- Package assignment determines meal entitlements
- No passport field (security/privacy)

---

## 📊 Database Schema

### Tables
1. **admins**: Admin user accounts
2. **users**: Student records
3. **packages**: Meal package definitions
4. **menus**: Daily brunch and dinner menus
5. **orders**: Student meal orders
6. **payments**: Payment transactions

### Key Relationships
- `users.package_id` → `packages.id`
- `orders.user_id` → `users.id`
- `orders.menu_id` → `menus.id`
- `payments.user_id` → `users.id`

---

## 🛠️ Troubleshooting

### MySQL Connection Error
```
Error: Database Connection Failed
```
**Solution:**
1. Ensure MySQL is running: `brew services list`
2. Check credentials in `config/config.php`
3. Verify database exists: `mysql -u root -p -e "SHOW DATABASES;"`

### Port 8000 Already in Use
```
Error: Failed to bind to 0.0.0.0:8000
```
**Solution:**
```bash
# Use a different port
php -S localhost:8080 router.php
# Then access: http://localhost:8080
```

### Database Not Found
```
Error: Unknown database 'homekitchen'
```
**Solution:**
```bash
# Re-import the SQL file
mysql -u root -p < sql/setup.sql
```

### Session Issues
```
Warning: session_start(): Failed to read session data
```
**Solution:**
```bash
# Clear sessions folder
rm -rf sessions/*
# Restart PHP server
```

---

## 🔄 Development Notes

### Adding New Students
```sql
INSERT INTO users (full_name, student_id, contact_number, wechat_id, widget_id, package_id, start_date)
VALUES ('New Student', 'STU2025006', '13800138006', 'newstudent_wx', 'WID006', 1, CURDATE());
```

### Adding New Menu
```sql
INSERT INTO menus (date, brunch_items, dinner_items)
VALUES ('2025-11-05', 'Dish1, Dish2, Dish3', 'Dish4, Dish5, Dish6');
```

### Reset Admin Password
```sql
UPDATE admins SET password = 'newpassword' WHERE username = 'admin';
```

---

## 📈 Features Roadmap

- ✅ Core CRUD operations
- ✅ Order management
- ✅ Payment tracking
- ✅ Reports & analytics
- ⏳ Email notifications
- ⏳ QR code integration
- ⏳ Mobile app

---

## 🔒 Security Notes

⚠️ **IMPORTANT**: This system uses **plain text passwords** for simplicity as it runs offline on localhost.

**For production use**, implement:
- Password hashing (bcrypt/argon2)
- CSRF protection
- Input validation
- SQL injection prevention (PDO handles this)
- HTTPS/SSL
- Session security headers

---

## 🆘 Support

### Common Issues

**Q: Can't login as student?**
A: Ensure you're using the correct Widget ID (case-sensitive, e.g., WID001)

**Q: Menu not showing?**
A: Admin must add today's menu first via Dashboard → Menus

**Q: Orders not appearing?**
A: Check that menu exists for the date and student has active status

**Q: Balance not updating?**
A: Add payment via Dashboard → Payments, system auto-calculates

---

## 📝 License

This project is developed for Yangtze University Canteen Management.
© 2025 HomeKitchen System

---

## 🚀 Quick Commands Reference

```bash
# Start server
php -S localhost:8000 router.php

# Import database
mysql -u root -p < sql/setup.sql

# Check MySQL status
brew services list

# Restart MySQL
brew services restart mysql

# Check PHP version
php -v

# View error logs
tail -f /usr/local/var/log/mysql/error.log
```

---

## ✅ System Ready Checklist

- [ ] PHP 8.4+ installed
- [ ] MySQL installed and running
- [ ] Database 'homekitchen' created
- [ ] SQL schema imported
- [ ] PHP server started on port 8000
- [ ] Can access http://localhost:8000
- [ ] Admin login works (admin/admin123)
- [ ] Student login works (WID001)
- [ ] Can view dashboard
- [ ] Can place orders

---

**System Status:**
```
🟢 Server: http://localhost:8000
🟢 Database: homekitchen (MySQL)
🟢 Admin: admin / admin123
🟢 Students: WID001 - WID005
```

**Enjoy using HomeKitchen! 🍱**
