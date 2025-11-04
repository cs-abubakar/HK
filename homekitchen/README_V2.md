# 🏠 HomeKitchen v2.0 - Canteen Management System

**Version:** 2.0.0 (Complete Rebuild)
**Status:** Core Infrastructure Complete - Dashboard Implementation Pending

---

## 🆕 What's New in v2

### Major Changes

1. **🔐 New Authentication System**
   - Removed Widget ID login
   - Added password-based authentication for students
   - Separate login URLs for admin and students
   - Proper password hashing with `password_verify()`
   - Fixed logout redirect issues

2. **📦 Fixed Package System**
   - Only 2 packages:
     - **One-Time Meal**: 280 RMB (1 meal/day)
     - **Two-Time Meal**: 500 RMB (2 meals/day)
   - No custom packages

3. **📅 Next-Day Ordering**
   - Orders placed today are for tomorrow
   - Meal restrictions based on package type
   - One-Time package: Choose brunch OR dinner
   - Two-Time package: Can order both

4. **⏰ Expiry Reminders**
   - 7-day warning system
   - Notifications table for alerts
   - Admin dashboard shows expiring packages
   - Student dashboard shows warning banner

5. **🍛 Pakistani Menu System**
   - Menu items stored individually per dish
   - Pakistani dishes: Biryani, Karahi, Nihari, etc.
   - Sunday rule: Brunch = Aloo Paratha only
   - Descriptions for each dish

---

## 🚀 Quick Start

### Step 1: Database Setup

```bash
# Import the new v2 schema
mysql -u root -p < sql/setup.sql
```

**⚠️ Warning:** This will DROP existing tables and create new schema!

### Step 2: Start Server

```bash
# From the homekitchen directory
php -S localhost:8000 router.php
```

### Step 3: Access the System

**Admin Login:**
- URL: `http://localhost:8000/admin/login.php`
- Username: `admin`
- Password: `admin123`

**Student Login:**
- URL: `http://localhost:8000/student/login.php`
- Sample Accounts:
  - Username: `ali` | Password: `student123`
  - Username: `fatima` | Password: `student123`
  - Username: `hassan` | Password: `student123`
  - Username: `ayesha` | Password: `student123`
  - Username: `usman` | Password: `student123`

---

## 📊 Database Changes

### New Schema

**Tables:**
1. `admins` - Admin accounts with hashed passwords
2. `students` - Student accounts (renamed from `users`)
3. `packages` - Fixed 2-package system
4. `menus` - Item-based menu structure
5. `orders` - Next-day order tracking
6. `payments` - Payment records
7. `notifications` - Expiry warnings

### Key Field Changes

**Students Table:**
- ✅ Added: `username`, `password` (hashed), `end_date`
- ✅ Added: `status` enum: `active`, `inactive`, `expired`
- ❌ Removed: `widget_id`, `student_id`, `contact_number`

**Menus Table:**
- ✅ Now stores individual items
- ✅ Fields: `date`, `meal_type`, `item_name`, `description`
- ❌ Removed: Combined `brunch_items` and `dinner_items` TEXT fields

**Orders Table:**
- ✅ Changed: `user_id` → `student_id`
- ✅ Added: `status` enum
- ❌ Removed: `menu_id`, `base` fields

---

## 📁 File Structure

```
homekitchen/
├── admin/                    # ✅ NEW - Admin interface
│   ├── login.php            # ✅ DONE
│   ├── logout.php           # ✅ DONE
│   ├── dashboard.php        # ⏳ TODO
│   ├── students.php         # ⏳ TODO
│   ├── menus.php            # ⏳ TODO
│   ├── orders.php           # ⏳ TODO
│   ├── payments.php         # ⏳ TODO
│   └── reports.php          # ⏳ TODO
├── student/                  # Student interface
│   ├── login.php            # ✅ DONE
│   ├── logout.php           # ✅ DONE
│   └── dashboard.php        # ⏳ TODO
├── config/                   # Configuration
│   ├── config.php           # ✅ OK
│   ├── database.php         # ✅ OK
│   └── session.php          # ✅ OK
├── includes/                 # Core functions
│   ├── auth.php             # ✅ UPDATED
│   ├── functions.php        # ⏳ TODO - Update table names
│   ├── header.php           # ⏳ TODO - Update logout links
│   └── footer.php           # ✅ OK
├── sql/
│   └── setup.sql            # ✅ UPDATED
├── index.php                # ✅ UPDATED - Redirects only
└── V2_MIGRATION_GUIDE.md    # ✅ Complete migration guide
```

---

## ✅ Completed Components

### Core Infrastructure
- [x] Database schema v2
- [x] Authentication system (password-based)
- [x] Separate login pages (admin/student)
- [x] Proper logout with session cleanup
- [x] Expiry calculation functions
- [x] Root index redirect

### Files Updated
- [x] `sql/setup.sql` - Complete v2 schema
- [x] `includes/auth.php` - Password verification, expiry functions
- [x] `admin/login.php` - New admin login page
- [x] `student/login.php` - New student login page
- [x] `admin/logout.php` - Fixed logout
- [x] `student/logout.php` - Fixed logout
- [x] `index.php` - Redirect only

---

## ⏳ Pending Implementation

### Critical Files (Need Rewrite)

1. **Admin Dashboard** (`admin/dashboard.php`)
   - Show expiring packages (within 7 days)
   - Display revenue stats
   - Quick actions panel

2. **Student Dashboard** (`student/dashboard.php`)
   - Expiry warning banner
   - Next-day menu display
   - Order placement interface (1 or 2 meals based on package)
   - Order history

3. **Admin Students** (`admin/students.php`)
   - Add/Edit students
   - Set passwords
   - Assign packages with start/end dates
   - View student statistics

4. **Admin Menus** (`admin/menus.php`)
   - Add/edit menu items per date
   - Separate brunch and dinner sections
   - Sunday Aloo Paratha enforcement

5. **Admin Orders** (`admin/orders.php`)
   - View tomorrow's orders
   - Separate brunch/dinner tabs
   - Count per dish (e.g., "25 want Biryani")

6. **Helper Functions** (`includes/functions.php`)
   - Update all `users` references to `students`
   - Add next-day ordering logic
   - Add meal allowance checking
   - Add Sunday menu logic

7. **Header Template** (`includes/header.php`)
   - Update logout link from `/dashboard/logout.php` to `/admin/logout.php`

---

## 🔧 Implementation Guide

### Next-Day Ordering Logic

```php
// Check if student can order this meal
function canOrderMeal($studentId, $mealType) {
    $tomorrow = date('Y-m-d', strtotime('+1 day'));
    $student = getCurrentStudent();

    // Count today's orders for tomorrow
    $ordersCount = db()->fetchOne(
        "SELECT COUNT(*) as count FROM orders
         WHERE student_id = ? AND order_date = ?",
        [$studentId, $tomorrow]
    )['count'];

    return $ordersCount < $student['meals_per_day'];
}
```

### Sunday Menu Override

```php
// Get brunch menu (check Sunday rule)
function getBrunchMenu($date) {
    if (date('w', strtotime($date)) == 0) {
        // Sunday - only Aloo Paratha
        return [['item_name' => 'Aloo Paratha', 'description' => 'Sunday Special']];
    }

    return db()->fetchAll(
        "SELECT * FROM menus WHERE date = ? AND meal_type = 'brunch'",
        [$date]
    );
}
```

### Expiry Warning Display

```php
$daysLeft = getDaysUntilExpiry(Session::getStudentId());
if ($daysLeft !== null && $daysLeft >= 0 && $daysLeft <= 7): ?>
    <div class="alert alert-warning">
        <strong>Package Expiring Soon!</strong>
        Your package will expire in <?php echo $daysLeft; ?> days.
        Please contact admin for renewal.
    </div>
<?php endif; ?>
```

---

## 🧪 Testing Checklist

### Authentication
- [ ] Admin can login with admin/admin123
- [ ] Student can login with username/password
- [ ] Logout redirects to correct login page
- [ ] Session properly cleared on logout
- [ ] Wrong password rejected

### Ordering
- [ ] One-Time meal users limited to 1 order
- [ ] Two-Time meal users can order both meals
- [ ] Orders are for tomorrow, not today
- [ ] Cannot order same meal twice

### Menu
- [ ] Sunday brunch shows only Aloo Paratha
- [ ] Pakistani dishes display correctly
- [ ] Menu items have descriptions

### Expiry
- [ ] Warning shows when 7 days or less
- [ ] Admin sees list of expiring packages
- [ ] Notifications created automatically

---

## 📝 Migration from v1

**⚠️ Breaking Changes:**
- Widget ID login removed
- Table `users` renamed to `students`
- Menu structure completely changed
- Orders are next-day, not same-day
- Packages fixed to 2 types

**Migration Steps:**
1. Backup v1 database
2. Export student list with WeChat IDs
3. Import v2 schema (`sql/setup.sql`)
4. Manually recreate students with passwords
5. Update all dashboard PHP files
6. Test thoroughly

---

## 🆘 Troubleshooting

### Login Issues
**Problem:** Cannot login with old Widget ID
**Solution:** Widget ID removed. Use username/password.

### Database Errors
**Problem:** Table 'users' doesn't exist
**Solution:** Reimport `sql/setup.sql`. Table renamed to `students`.

### Redirect Loops
**Problem:** Login redirects back to login
**Solution:** Clear browser cookies and sessions.

---

## 📖 Documentation

- **V2_MIGRATION_GUIDE.md** - Complete technical migration guide
- **README_V2.md** - This file
- **sql/setup.sql** - Database schema with comments

---

## 🎯 Project Status

**Phase 1: Core Infrastructure** ✅ COMPLETE
- Database schema
- Authentication system
- Login/logout pages

**Phase 2: Dashboard Implementation** ⏳ IN PROGRESS
- Admin dashboard
- Student dashboard
- CRUD operations

**Phase 3: Testing & Deployment** ⏳ PENDING
- Full system testing
- Bug fixes
- Documentation

---

## 👥 Sample Accounts

### Admin
```
URL: /admin/login.php
Username: admin
Password: admin123
```

### Students
All students have password: `student123`
```
ali      - Two-Time Meal Package
fatima   - One-Time Meal Package
hassan   - Two-Time Meal Package
ayesha   - One-Time Meal Package
usman    - Two-Time Meal Package (expiring soon)
```

---

## 🔗 URLs

### Admin
- Login: `/admin/login.php`
- Dashboard: `/admin/dashboard.php`
- Students: `/admin/students.php`
- Menus: `/admin/menus.php`
- Orders: `/admin/orders.php`
- Payments: `/admin/payments.php`
- Reports: `/admin/reports.php`
- Logout: `/admin/logout.php`

### Student
- Login: `/student/login.php`
- Dashboard: `/student/dashboard.php`
- Logout: `/student/logout.php`

---

## 📜 License

HomeKitchen v2.0 - Yangtze University Canteen Management System
© 2025 - Offline System for macOS

---

**Note:** This is a partial rebuild. Core authentication and database infrastructure is complete. Dashboard implementations need to be updated to match the new v2 architecture. See `V2_MIGRATION_GUIDE.md` for detailed instructions.
