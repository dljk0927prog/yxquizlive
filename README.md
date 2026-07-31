# Online Quiz (Online_Quiz)

An online quiz game built with HTML, CSS, and PHP. Create rooms, share QR codes, and play multiplayer quizzes.

## Features

- User registration and login
- Room creation and management
- QR code sharing
- Questions with 2–10 dynamic options
- Live participant list
- Real-time scoring and leaderboard
- Multilingual UI (English default, Chinese available)

## Requirements

- PHP 7.0+
- MySQL 5.7+
- Apache (XAMPP recommended)

## Installation

### 1. Database

1. Open phpMyAdmin (`http://localhost/phpmyadmin`)
2. Import `database.sql`

Or:

```bash
mysql -u root -p < database.sql
```

### 2. Config

Edit `config.php` if needed:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'yxquizlive');
```

> Note: The database name remains `yxquizlive` for compatibility. The project folder is `Online_Quiz`.

### 3. Deploy

Place files under XAMPP `htdocs`:

```
C:\xampp\htdocs\Online_Quiz\
```

### 4. Start services

Start Apache and MySQL in XAMPP Control Panel.

### 5. Open the app

```
http://localhost/Online_Quiz/
```

### Default admin account

- Username: `admin`
- Password: `admin123`

If needed, run once: `http://localhost/Online_Quiz/setup_admin.php` then delete that file.

## Language

Default language is **English**. Switch with the EN / 中文 links in the navbar (saved in session and cookie).

## File structure

```
Online_Quiz/
├── config.php
├── database.sql
├── style.css
├── index.php
├── register.php
├── login.php
├── logout.php
├── create_room.php
├── room.php
├── join.php
├── quiz.php
├── lang/
│   ├── i18n.php
│   ├── en.php
│   └── zh.php
├── api/
└── README.md
```

## Security notes

1. Change default passwords in production
2. Prefer HTTPS
3. Passwords use `password_hash()`
4. Outputs are escaped against XSS
5. Queries use prepared statements
