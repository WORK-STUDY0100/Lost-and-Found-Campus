# 🎓 Campus Lost & Found Platform

A full-stack web application built for **Benha University (Faculty of Engineering at Shoubra)** to help students report lost belongings, share found items, track campus recovery analytics, and securely reconnect with item owners.

🌐 **Live Demo:** [https://campus-lost-found.infinityfreeapp.com/](https://campus-lost-found.infinityfreeapp.com/)

---

## ✨ Key Features

- **Strict Gmail & OTP Authentication:**
  - Enforces `@gmail.com` registration with real-time interactive password strength validation.
  - Sends a **6-digit OTP verification code** via **Brevo HTTP API** (bypassing shared-hosting SMTP restrictions) for account activation, password changes, and **Forgot Password** recovery.
  - Supports secure `password_hash()` encryption, hardened PHP Sessions, and 30-day `Remember Me` cookies.
- **Persistent Per-User Dark Mode:**
  - Sleek **Obsidian & Neon Sky** dark theme alongside the classic **Light Mode**, switchable directly from **Edit Profile** and saved per user in the MySQL database (`theme` column) for zero-flash cross-device persistence.
- **Live Campus Analytics Dashboard:**
  - Interactive data visualizations powered by **Chart.js** displaying real-time statistics: Total Reports, Lost vs. Found breakdown, Recovery Rate percentage, and Category distribution.
- **Lost & Found Management (Full CRUD):**
  - Publish, edit, and delete lost or found reports with image uploads (`JPG`, `PNG`, `WEBP` up to `2 MB`).
  - Mark items as **Returned** once recovered without losing report history or message threads.
  - Smart **`Me` badge** on item cards so logged-in users can instantly spot their own active posts, plus search and filtering by keyword, type (`Lost` / `Found`), and category.
- **Privacy-First Internal Messaging (Inbox & Sent):**
  - Built-in messaging system with separate **Messages Received** and **Messages Sent** views, tagged with item titles, types, and live status badges (`Active` / `Returned`) without exposing personal emails publicly.
- **User Profile & Customization:**
  - Custom profile photo upload or selection from **20 built-in SVG avatars**.
  - Account settings panel with OTP-protected password updates.
- **Admin Dashboard & Moderation:**
  - Role-based access control (`user` vs. `admin`).
  - Review user-submitted abuse reports (`Pending` / `Resolved`) and moderate posts or users.
- **Security Hardening:**
  - **PDO Prepared Statements** across all database queries to prevent SQL Injection.
  - **CSRF Token verification** (`hash_equals`) on all `POST` requests.
  - Output escaping (`htmlspecialchars`) to prevent XSS attacks and strict MIME/size validation on file uploads.

---

## 🛠️ Tech Stack

- **Frontend:** HTML5, CSS3 (Flexbox, Grid, Responsive Design, Dark/Light Theme Variables, Custom SVG Brand Icon), Vanilla JavaScript, Chart.js
- **Backend:** PHP 8.x (PDO, Sessions, Brevo Transactional Email API)
- **Database:** MySQL / MariaDB (5 relational tables with Foreign Keys & Cascade rules)
- **Hosting & Version Control:** InfinityFree (Live Hosting) & GitHub

---

## 🗄️ Database Schema

The database consists of 5 relational tables (`database.sql`):
1. **`users`**: Stores user profiles, roles (`user`/`admin`), avatars, persistent UI theme (`light`/`dark`), hashed passwords, and OTP verification codes.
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

Copy php/mailer.example.php to php/mailer.php and add your Brevo API key and sender email for OTP delivery.

Run the Project:

Open http://localhost/Lost-and-Found-Campus/ in your browser.