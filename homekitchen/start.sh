#!/bin/bash

# HomeKitchen Startup Script
# This script helps you start the HomeKitchen system quickly

echo "🏠 HomeKitchen - Yangtze University Canteen Management System"
echo "=============================================================="
echo ""

# Check if PHP is installed
if ! command -v php &> /dev/null; then
    echo "❌ Error: PHP is not installed"
    echo "   Install with: brew install php"
    exit 1
fi

# Check PHP version
PHP_VERSION=$(php -r 'echo PHP_VERSION;')
echo "✅ PHP Version: $PHP_VERSION"

# Check if MySQL is running
if ! pgrep -x "mysqld" > /dev/null; then
    echo "⚠️  MySQL is not running"
    echo "   Starting MySQL..."
    brew services start mysql
    sleep 2
fi

# Check if database exists
DB_EXISTS=$(mysql -u root -e "SHOW DATABASES LIKE 'homekitchen';" 2>/dev/null | grep homekitchen)

if [ -z "$DB_EXISTS" ]; then
    echo "⚠️  Database 'homekitchen' not found"
    echo "   Please import the database first:"
    echo "   mysql -u root -p < sql/setup.sql"
    echo ""
    read -p "Do you want to import now? (y/n) " -n 1 -r
    echo ""
    if [[ $REPLY =~ ^[Yy]$ ]]; then
        mysql -u root -p < sql/setup.sql
        echo "✅ Database imported successfully"
    else
        exit 1
    fi
else
    echo "✅ Database 'homekitchen' found"
fi

# Check if port 8000 is available
if lsof -Pi :8000 -sTCP:LISTEN -t >/dev/null 2>&1; then
    echo "⚠️  Port 8000 is already in use"
    echo "   Using port 8080 instead..."
    PORT=8080
else
    PORT=8000
fi

echo ""
echo "🚀 Starting HomeKitchen Server..."
echo "   URL: http://localhost:$PORT"
echo ""
echo "📝 Login Credentials:"
echo "   Admin: admin / admin123"
echo "   Student: WID001 (or WID002, WID003, WID004, WID005)"
echo ""
echo "⏹  Press Ctrl+C to stop the server"
echo ""
echo "=============================================================="
echo ""

# Start PHP server
php -S localhost:$PORT router.php
