# HomeKitchen Installation Guide

## Quick Installation (5 minutes)

### Step 1: Verify Requirements

```bash
# Check PHP version (must be 8.0+)
php -v

# Check MySQL
mysql --version

# Start MySQL if not running
brew services start mysql
```

### Step 2: Import Database

```bash
# Login to MySQL
mysql -u root -p

# Run these commands in MySQL:
CREATE DATABASE IF NOT EXISTS homekitchen CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE homekitchen;
source sql/setup.sql;
exit;
```

**OR use command line:**
```bash
mysql -u root -p < sql/setup.sql
```

### Step 3: Configure (Optional)

Only if your MySQL credentials are different:

Edit `config/config.php`:
```php
define('DB_USER', 'root');     // Your MySQL username
define('DB_PASS', '');          // Your MySQL password
```

### Step 4: Start Server

```bash
cd homekitchen
php -S localhost:8000 router.php
```

### Step 5: Access System

**Browser:** http://localhost:8000

**Admin Login:**
- Username: `admin`
- Password: `admin123`

**Student Login:**
- Widget ID: `WID001` (or WID002, WID003, WID004, WID005)

---

## Verification

After installation, verify:

1. ✅ Admin can login
2. ✅ Can view dashboard with statistics
3. ✅ Can add a new student
4. ✅ Can create today's menu
5. ✅ Student can login with Widget ID
6. ✅ Student can place an order

---

## Troubleshooting

### Database Connection Failed

**Error:** `Database Connection Failed`

**Fix:**
```bash
# Check MySQL is running
brew services list | grep mysql

# If not running, start it
brew services start mysql

# Test connection
mysql -u root -p -e "SHOW DATABASES;"
```

### Port Already in Use

**Error:** `Failed to bind to 0.0.0.0:8000`

**Fix:**
```bash
# Use different port
php -S localhost:8080 router.php

# Then access: http://localhost:8080
```

### Import SQL Failed

**Error:** `Unknown database 'homekitchen'`

**Fix:**
```bash
# Create database first
mysql -u root -p -e "CREATE DATABASE homekitchen;"

# Then import
mysql -u root -p homekitchen < sql/setup.sql
```

---

## First Time Setup Checklist

After installation:

### Admin Tasks:
1. Login to admin panel
2. Review existing packages
3. Add today's menu (Dashboard → Menus → Add Menu)
4. Review sample students
5. Add your own students if needed

### Student Test:
1. Go to login page
2. Click "Student Login" tab
3. Enter: `WID001`
4. View dashboard
5. Try placing an order (if today's menu exists)

---

## Default Data Included

### Sample Students:
- Zhang Wei (WID001)
- Li Ming (WID002)
- Wang Fang (WID003)
- Liu Yang (WID004)
- Chen Xia (WID005)

### Sample Packages:
- Monthly Package - 2 Meals (¥600)
- Monthly Package - 1 Meal (¥350)
- Weekly Package (¥150)
- 15-Day Package (¥300)

### Sample Menus:
- Today's menu (auto-created)
- Tomorrow's menu (auto-created)

---

## Next Steps

After successful installation:

1. **Customize Packages**: Edit or add packages based on your needs
2. **Add Real Students**: Import your actual student data
3. **Set Menus**: Add menus for the upcoming days
4. **Process Payments**: Record initial payments
5. **Train Users**: Show admin and students how to use the system

---

## Support

If you encounter issues:

1. Check the main README.md
2. Review error messages in browser
3. Check MySQL error log: `/usr/local/var/log/mysql/error.log`
4. Ensure all requirements are met

---

**Installation Complete! 🎉**

Access your system at: http://localhost:8000
