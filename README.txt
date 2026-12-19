CAMPUS LOST & FOUND  -  Web Programming Course Project
=======================================================

HOW TO RUN (XAMPP)
1) Copy this folder to  C:\xampp\htdocs\LostAndFound   and start Apache + MySQL.
2) Open http://localhost/phpmyadmin -> tab "SQL" -> paste/import  database.sql
   (it creates the database lost_and_found, 5 tables and demo data).
3) Open http://localhost/LostAndFound/

DEMO ACCOUNTS (already verified - no email needed)
   Admin   : admin@gmail.com   /  Admin1234
   Student : student@gmail.com /  Student1234

EMAIL CODES (OTP)
   Registering, "forgot password" and "change password" use a 6-digit code.
   * Without Gmail settings the site runs in DEMO MODE: the code is shown in a
     yellow box on the page, so you can test everything without sending email.
   * To send real emails: copy php/config.local.example.php to php/config.local.php
     and fill $smtpUser / $smtpPass (Gmail "App Password"). Demo mode turns off by itself.
   Rules: a code lives 10 minutes, allows 5 wrong tries, and a new one can be requested every 60 seconds.

DIFFERENT DATABASE SETTINGS (hosting, password ...)
   Do not edit php/config.php. Create php/config.local.php (see the example file).
   Old database created by an older database.sql?  Run database_upgrade.sql once.

FOLDERS
   css/     12 small files:  base, layout, components, forms, home, items, auth, profile,
            dashboard, animations, dark-theme, responsive   (all linked in php/header.php)
   js/      main.js (menu, confirm, flash)  validation.js (all form validation)
            items.js (live search)  profile.js  dashboard.js (charts)
   php/     config, functions (helpers), header, footer, mailer, avatars
   images/  logo, uploads/ (item photos), avatars/ (profile photos)
   *.php    the pages: index, items, details, report, edit-item, login, register, verify,
            forgot_password, profile, dashboard, admin, logout

FEATURES
   Browse / search / filter (type, category, status) - live search without reload
   Report lost/found items with photo, edit, mark as returned, delete
   Message the owner, report abusive posts, admin panel (items, users, reports)
   Register with Gmail code, login, remember me, logout, forgot/change password
   Profile: name, 20 avatars or own photo, light/dark theme saved in the account
   Public statistics dashboard with charts (no external library)
   Security: PDO prepared statements, CSRF token on every POST form, htmlspecialchars on all output,
   password_hash, upload checks, OTP attempt limit
