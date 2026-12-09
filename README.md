# 🔍 Campus Lost & Found Platform

A full-stack web application designed to help university students report lost belongings, share found items, and securely reconnect with their owners.

🌐 **Live Demo:** [https://campus-lost-found.infinityfreeapp.com/](https://campus-lost-found.infinityfreeapp.com/)

---

## ✨ Key Features

- **Strict Gmail & OTP Authentication:**
  - Enforces `@gmail.com` registration with real-time interactive password strength hints.
  - Sends a **6-digit OTP verification code** via Gmail SMTP (`SSL/465`) to prevent fake accounts.
  - Supports secure `password_hash()` encryption, PHP Sessions, and 30-day `Remember Me` cookies.
- **Lost & Found Management (Full CRUD):**
  - Publish, edit, and delete lost or found reports with image uploads (`JPG`, `PNG`, `WEBP` up to `1.5 MB`).
  - Mark items as **Returned** once recovered.
  - Advanced search and filtering by keyword, item type (`Lost` / `Found`), and category.
- **Privacy-First Internal Messaging:**
  - Built-in messaging system allowing users to contact item owners without exposing personal email addresses publicly.
- **User Profile & Customization:**
  - Custom profile photo upload or selection from **20 built-in SVG avatars**.
  - Account settings panel with OTP-protected password reset.
- **Admin Dashboard & Moderation:**
  - Role-based access control (`user` vs. `admin`).
  - Live platform statistics (Total Users, Lost Items, Found Items, Returned Items).
  - Review user-submitted abuse reports and moderate inappropriate posts or users.
- **Security Hardening:**
  - **PDO Prepared Statements** across all queries to prevent SQL Injection.
  - **CSRF Token verification** (`hash_equals`) on all `POST` forms.
  - Output escaping (`htmlspecialchars`) to mitigate XSS attacks and MIME/size validation on uploads.

---

## 🛠️ Tech Stack

- **Frontend:** HTML5, CSS3 (Flexbox, Grid, Responsive Design, Custom SVG Icons), Vanilla JavaScript
- **Backend:** PHP 8.x (PDO, Sessions, Custom Socket SMTP Mailer)
- **Database:** MySQL / MariaDB (5 relational tables with Foreign Keys & Cascade rules)
- **Hosting & Version Control:** InfinityFree (Live Hosting) & GitHub

---

## 🗄️ Database Schema

The database consists of 5 relational tables (`database.sql`):
1. **`users`**: Stores user profiles, roles (`user`/`admin`), avatars, hashed passwords, and OTP verification codes.
2. **`items`**: Stores lost/found reports, categories, locations, image paths, and status (`active`/`returned`).
3. **`messages`**: Stores internal messages linked to specific items between senders and receivers.
4. **`reports`**: Tracks user-submitted abuse reports for admin review.
5. **`remember_tokens`**: Stores hashed selector/validator pairs for persistent 30-day login sessions.

---

## 🚀 Local Installation (XAMPP)

1. **Clone the repository** into your local server directory:
   ```bash
   cd C:\xampp\htdocs
   git clone [https://github.com/WORK-STUDY0100/Lost-and-Found-Campus.git](https://github.com/WORK-STUDY0100/Lost-and-Found-Campus.git)

   Start Apache & MySQL from the XAMPP Control Panel.

Create the Database:

Open http://localhost/phpmyadmin

Create a new database named lost_and_found (utf8mb4_unicode_ci).

Import the database.sql file into the database.

Configure Environment Files:

Copy php/config.example.php to php/config.php and set your MySQL credentials (host, dbname, user, pass).

Copy php/mailer.example.php to php/mailer.php and add your Gmail address and Google App Password for OTP emails.

Run the Project:

Open http://localhost/Lost-and-Found-Campus/ in your browser.