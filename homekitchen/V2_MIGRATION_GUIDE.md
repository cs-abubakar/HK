# HomeKitchen v2 Migration Guide

## 🔄 Critical Changes from v1 to v2

### 1. Authentication System Changes

**REMOVED:**
- Widget ID login system
- `widget_id` field from users table
- Combined login page

**ADDED:**
- Password-based authentication for students
- Separate login URLs:
  - Admin: `/admin/login.php`
  - Student: `/student/login.php`
- Password hashing with `password_verify()`
- Proper session destruction on logout

**New Student Fields:**
- `username` - Login username
- `password` - Hashed password
- `end_date` - Package expiry date
- Status: `active`, `inactive`, `expired`

### 2. Database Schema Changes

**Table Name Changes:**
- `users` → `students`
- `admins.full_name` → `admins.name`

**New Tables:**
- `notifications` - For expiry warnings

**Package Changes:**
- Only 2 fixed packages:
  - One-Time Meal: 280 RMB (1 meal/day)
  - Two-Time Meal: 500 RMB (2 meals/day)

**Menu Structure:**
- Old: Single row per date with `brunch_items` and `dinner_items` TEXT fields
- New: Multiple rows per date, one per menu item with:
  - `item_name`
  - `description`
  - `meal_type` (brunch/dinner)

**Order Changes:**
- `user_id` → `student_id`
- Removed `menu_id` and `base` fields
- Orders are for NEXT DAY (not same day)

### 3. File Structure Changes

```
OLD:                    NEW:
/index.php             /index.php (redirects only)
                       /admin/login.php
                       /admin/dashboard.php
                       /admin/logout.php
/student/              /student/login.php
                       /student/dashboard.php
                       /student/logout.php
/dashboard/            /admin/ (renamed)
```

### 4. Functions to Update

In `includes/auth.php`:
- `adminLogin()` - Now uses `password_verify()`
- `studentLogin()` - Takes username/password, no Widget ID
- `adminLogout()` / `studentLogout()` - Proper session cleanup
- `getCurrentStudent()` - Updated table name to `students`
- NEW: `getDaysUntilExpiry()`
- NEW: `hasExpiringPackage()`

In `includes/functions.php`:
- Remove: `isValidWidgetId()`, `generateWidgetId()`
- Update: All references from `users` to `students`
- ADD: Next-day ordering logic
- ADD: Expiry reminder functions
- ADD: Sunday Aloo Paratha logic

### 5. Features to Implement

#### A. Next-Day Ordering System
- Orders placed TODAY are for TOMORROW
- One-Time Meal package: Can order EITHER brunch OR dinner
- Two-Time Meal package: Can order BOTH brunch AND dinner
- Order restriction based on `meals_per_day` from package

#### B. Package Expiry System
- Calculate days remaining: `end_date - current_date`
- Show warning if <= 7 days remaining
- Admin dashboard: List of students with expiring packages
- Student dashboard: Alert banner if package expiring soon
- Auto-create notifications in `notifications` table

#### C. Menu Management
- Admin can add/edit/delete menu items per date
- Sunday rule: Brunch must show "Aloo Paratha" only
- Pakistani dishes: Biryani, Karahi, Nihari, Haleem, etc.
- Menu items have descriptions

#### D. Admin Dashboard Updates
- Show count of expiring packages (within 7 days)
- Separate views for Brunch Orders and Dinner Orders
- Display counts per dish (e.g., "25 want Chicken Biryani")
- Revenue calculation from `total_paid` field

#### E. Student Dashboard Updates
- Show expiry warning banner if package expires within 7 days
- Display package details (start_date, end_date, meals_per_day)
- Order interface for NEXT DAY only
- View previous orders

### 6. URLs to Update

**Admin:**
- Login: `/admin/login.php`
- Dashboard: `/admin/dashboard.php`
- Students: `/admin/students.php`
- Packages: `/admin/packages.php` (read-only, 2 fixed)
- Menus: `/admin/menus.php`
- Orders: `/admin/orders.php`
- Payments: `/admin/payments.php`
- Reports: `/admin/reports.php`
- Logout: `/admin/logout.php`

**Student:**
- Login: `/student/login.php`
- Dashboard: `/student/dashboard.php`
- Logout: `/student/logout.php`

### 7. Required Code Updates

**Every PHP file that uses authentication:**
```php
// OLD
requireAdminLogin(); // redirects to /index.php

// NEW
requireAdminLogin(); // redirects to /admin/login.php
```

**Every reference to users table:**
```php
// OLD
SELECT * FROM users WHERE...

// NEW
SELECT * FROM students WHERE...
```

**Every reference to Widget ID:**
```php
// REMOVE ALL - No longer used
```

**Logout links:**
```php
// OLD
<a href="logout.php">Logout</a>

// NEW (Admin)
<a href="/admin/logout.php">Logout</a>

// NEW (Student)
<a href="/student/logout.php">Logout</a>
```

### 8. Sample Code Snippets

#### Password Reset (Admin Function)
```php
function resetStudentPassword($studentId, $newPassword) {
    $db = db();
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    $db->update("UPDATE students SET password = ? WHERE id = ?",
                [$hashedPassword, $studentId]);
}
```

#### Check Meal Allowance
```php
function canOrderMeal($studentId, $mealType, $orderDate) {
    $db = db();
    $student = getCurrentStudent();

    // Check how many meals already ordered for this date
    $orderedCount = $db->fetchOne(
        "SELECT COUNT(*) as count FROM orders
         WHERE student_id = ? AND order_date = ?",
        [$studentId, $orderDate]
    )['count'];

    // Check package meals per day
    return $orderedCount < $student['meals_per_day'];
}
```

#### Get Next Day Menu
```php
function getNextDayMenu() {
    $db = db();
    $tomorrow = date('Y-m-d', strtotime('+1 day'));

    // Check if Sunday
    if (date('w', strtotime($tomorrow)) == 0) {
        // Override brunch with Aloo Paratha
        $brunch = [['item_name' => 'Aloo Paratha', 'description' => 'Sunday Special']];
    } else {
        $brunch = $db->fetchAll(
            "SELECT * FROM menus WHERE date = ? AND meal_type = 'brunch'",
            [$tomorrow]
        );
    }

    $dinner = $db->fetchAll(
        "SELECT * FROM menus WHERE date = ? AND meal_type = 'dinner'",
        [$tomorrow]
    );

    return ['brunch' => $brunch, 'dinner' => $dinner];
}
```

#### Expiry Reminder Banner
```php
$daysLeft = getDaysUntilExpiry(Session::getStudentId());
if ($daysLeft !== null && $daysLeft >= 0 && $daysLeft <= 7): ?>
    <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle"></i>
        Your package will expire in <?php echo $daysLeft; ?> days!
        Please contact admin for renewal.
    </div>
<?php endif; ?>
```

### 9. Testing Checklist

- [ ] Admin can login with admin/admin123
- [ ] Student can login with ali/student123
- [ ] Logout redirects to correct login page
- [ ] Session properly destroyed on logout
- [ ] Password verification works
- [ ] Next-day ordering enforced
- [ ] Meal limit enforced (1 or 2 based on package)
- [ ] Sunday shows Aloo Paratha for brunch
- [ ] Expiry warning appears when <= 7 days
- [ ] Admin can see expiring packages list
- [ ] Orders show correct counts per dish

### 10. Files That Need Full Rewrite

Priority order:
1. ✅ `sql/setup.sql` - DONE
2. ✅ `includes/auth.php` - DONE
3. ✅ `admin/login.php` - DONE
4. ✅ `student/login.php` - DONE
5. ✅ `admin/logout.php` - DONE
6. ✅ `student/logout.php` - DONE
7. ✅ `index.php` - DONE
8. `admin/dashboard.php` - Update with expiry list
9. `admin/students.php` - Add password reset, remove Widget ID
10. `admin/menus.php` - Rewrite for new menu structure
11. `admin/orders.php` - Update for next-day logic
12. `student/dashboard.php` - Complete rewrite for v2 logic
13. `includes/functions.php` - Update table names and add new functions
14. `includes/header.php` - Update logout link
15. All other admin CRUD files

### 11. Quick Migration Steps

1. **Backup current database**
2. **Import new schema**: `mysql -u root -p < sql/setup.sql`
3. **Update auth.php** ✅
4. **Create new login pages** ✅
5. **Update logout files** ✅
6. **Update all admin dashboard files** (use this guide)
7. **Rewrite student dashboard** (use code snippets above)
8. **Test thoroughly**

### 12. Breaking Changes

⚠️ **These will break existing functionality:**

- Widget ID login removed - students MUST have username/password
- Table name changed from `users` to `students`
- Menu structure completely different
- Orders are now for next day, not same day
- Package structure fixed to 2 types only

### 13. Backward Compatibility

**NONE** - This is a complete rebuild. v1 code will not work with v2 database.

---

## 📝 Summary

HomeKitchen v2 is a **complete structural overhaul**, not an upgrade. The authentication system, database schema, ordering logic, and file structure have all changed fundamentally. Migration requires rewriting most PHP files to match the new architecture.

**Estimated time for full migration:** 4-6 hours

**Key principle:** Remove all demo code, implement real business logic with proper validation and user flow control.
