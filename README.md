# 🍽️ Restaurant Management System
### Assignment - ឆ្នាំទី២ ឆមាស២ | PHP + MySQL + HTML + CSS

---

## 📁 រចនាសម្ព័ន្ធ Folder

```
restaurant_system/
├── index.php              ← Dashboard (ទំព័រដើម)
├── login.php              ← ទំព័រ Login
├── logout.php             ← Logout
├── css/
│   └── style.css          ← CSS ទាំងអស់
├── js/
│   └── main.js            ← JavaScript
├── includes/
│   ├── config.php         ← Database Connection
│   ├── auth.php           ← Login/Session Functions
│   ├── header.php         ← Header + Sidebar
│   └── footer.php         ← Footer
├── pages/
│   ├── tables.php         ← គ្រប់គ្រងតុ
│   ├── orders.php         ← ការបញ្ជាទិញ
│   ├── menu.php           ← ម៉ឺនុយ
│   ├── reports.php        ← របាយការណ៍
│   └── users.php          ← គ្រប់គ្រង User (Admin)
└── sql/
    └── restaurant_db.sql  ← Database Schema + Sample Data
```

---

## ⚙️ របៀបដំណើរការ

### ជំហានទី 1: Setup Database
1. បើ **phpMyAdmin** ឬ MySQL client
2. Import file: `sql/restaurant_db.sql`
3. Database ឈ្មោះ: `restaurant_db` ត្រូវបង្កើតដោយស្វ័យប្រវត្តិ

### ជំហានទី 2: Config Database
បើ file `includes/config.php` ហើយកែ:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');     // ← ប្តូរ username របស់អ្នក
define('DB_PASS', '');         // ← ប្តូរ password (បើមាន)
define('DB_NAME', 'restaurant_db');
```

### ជំហានទី 3: Copy to Server
- Copy folder `restaurant_system/` ទៅ `htdocs/` (XAMPP) ឬ `www/` (WAMP)

### ជំហានទី 4: ចូលប្រើ
- Browser: `http://localhost/restaurant_system/`
- **Username:** `admin`
- **Password:** `admin123`

---

## ✨ Features (លក្ខណៈពិសេស)

| Module | មុខងារ |
|--------|--------|
| 🔐 Login | ការផ្ទៀងផ្ទាត់ Session |
| 📊 Dashboard | Stats ថ្ងៃនេះ, Order ថ្មីៗ |
| 🪑 Tables | CRUD តុ, ផ្លាស់ប្តូរស្ថានភាព, Map View |
| 📋 Orders | បង្កើត Order, ជ្រើស​ម្ហូប, ផ្លាស់ប្តូរ Status |
| 🍜 Menu | CRUD ម្ហូប + Categories |
| 📈 Reports | Chart ចំណូល, ម្ហូបលក់ដាច់, Filter ថ្ងៃ |
| 👥 Users | Admin គ្រប់គ្រង Account |

---

## 🗄️ Database Tables

- `users` - គណនីអ្នកប្រើប្រាស់
- `categories` - ប្រភេទម្ហូប
- `menu_items` - ម្ហូប
- `restaurant_tables` - តុ
- `orders` - ការបញ្ជាទិញ
- `order_items` - ម្ហូបក្នុង Order

---

## 🔑 SQL Concepts ប្រើក្នុង Project

- **CREATE TABLE** with constraints
- **FOREIGN KEY** relationships
- **JOIN** (INNER, LEFT)
- **INSERT, UPDATE, DELETE**
- **SELECT** with WHERE, GROUP BY, ORDER BY
- **Aggregate functions**: COUNT, SUM, AVG, COALESCE
- **ENUM** data type
- **GENERATED column** (subtotal)

---

## 👨‍💻 PHP Concepts ប្រើ

- **Session** management (login/logout)
- **Prepared Statements** (ការពារ SQL Injection)
- **include/require** (code reuse)
- **POST/GET** form handling
- **htmlspecialchars** (XSS protection)
- **password_hash / password_verify**

---

*Made for Assignment - Year 2, Semester 2*
