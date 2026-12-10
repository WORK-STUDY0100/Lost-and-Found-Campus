# 🎓 Campus Lost & Found Platform

<p align="center">
  <strong>A Secure Campus-Based Lost & Found Management System</strong>
  <br/>
  Built for <strong>Benha University – Faculty of Engineering at Shoubra</strong>
  <br/><br/>
  <a href="https://campus-lost-found.infinityfreeapp.com/">🌐 Live Demo</a>
  &nbsp; • &nbsp;
  <a href="https://github.com/WORK-STUDY0100/Lost-and-Found-Campus">💻 GitHub Repository</a>
</p>

---

## 📌 Overview

**Campus Lost & Found** is a full-stack web application designed to simplify the process of reporting, discovering, and recovering lost belongings within the university campus.

The platform provides students with a centralized environment to publish lost and found reports, communicate securely with other students, track item recovery, and manage their personal accounts.

It also features an administrative moderation system and an interactive analytics dashboard, transforming a traditional lost-and-found process into an organized, secure, and data-driven digital experience.

**The main goal:** Help students find their lost belongings faster while making campus recovery more accessible, transparent, and reliable.

---

## ✨ Key Features

### 🔐 1. Secure Authentication & Account Verification

- **Strict Gmail Registration:** Restricts account registration to valid `@gmail.com` email addresses.
- **Email OTP Verification:** Sends a 6-digit One-Time Password through the **Brevo Transactional Email HTTP API** to verify new accounts.
- **Password Strength Validation:** Interactive, real-time password strength feedback during registration.
- **Forgot Password Recovery:** Secure email-based OTP verification for account recovery.
- **OTP-Protected Password Changes:** Requires email verification before changing account credentials.
- **Secure Password Storage:** Uses PHP's `password_hash()` and `password_verify()` functions.
- **Persistent Login:** Implements secure 30-day Remember Me functionality using selector/validator tokens and HTTP cookies.
- **Session Security:** Uses hardened PHP sessions to protect authenticated user accounts.

### 🌙 2. Personalized Dark & Light Themes

- **Obsidian & Neon Sky:** A modern dark interface with elegant neon-blue accents.
- **Classic Light Mode:** A clean alternative for users who prefer a brighter interface.
- **Per-User Theme Persistence:** Saves each user's theme preference in the MySQL database through the `theme` column.
- **Cross-Device Consistency:** Restores the saved theme when the user logs in from another device.
- **Zero-Flash Theme Initialization:** Applies the saved theme before displaying the main interface.

### 📊 3. Interactive Campus Analytics Dashboard

An analytics dashboard powered by **Chart.js**, providing insights into campus lost-and-found activity.

Features include:

- **Total Reports:** Displays the total number of submitted lost and found reports.
- **Lost vs. Found:** Visualizes the distribution between lost and found items.
- **Recovery Rate:** Calculates the percentage of reported items successfully returned.
- **Category Distribution:** Displays reports grouped by item categories.
- **Dynamic Statistics:** Generates dashboard visualizations from the stored database records.

### 📦 4. Lost & Found Management (Full CRUD)

A complete reporting and item management system.

- **Create Reports:** Publish new lost or found item reports.
- **Edit Reports:** Update previously submitted item information.
- **Delete Reports:** Remove unwanted reports.
- **Recovery Tracking:** Mark recovered items as `Returned` without deleting their report history or existing message threads.
- **Image Uploads:** Supports `JPG`, `PNG`, and `WEBP` images up to `2 MB`.
- **Smart Ownership Indicator:** Displays a `Me` badge on the logged-in user's own item cards.
- **Advanced Search:** Search reports using keywords.
- **Filtering System:** Filter items by report type (`Lost` / `Found`) and category.
- **Status Indicators:** Clearly distinguishes between `Active` and `Returned` reports.

### 💬 5. Privacy-First Internal Messaging

A built-in communication system that allows students to contact one another regarding specific lost and found reports.

- **Messages Received:** Dedicated inbox for incoming messages.
- **Messages Sent:** Separate view for previously sent messages.
- **Item-Linked Conversations:** Messages are associated with their relevant item reports.
- **Contextual Information:** Displays item titles, report types, and current status badges.
- **Email Privacy:** Keeps users' personal email addresses hidden from public views.

### 👤 6. User Profiles & Account Customization

- **Custom Profile Pictures:** Upload a personal avatar.
- **Built-in Avatar Gallery:** Choose from 20 predefined SVG avatars.
- **Profile Management:** Update personal account information.
- **Theme Settings:** Change between Dark Mode and Light Mode.
- **Secure Password Updates:** Protect password changes through OTP verification.

### 🛡️ 7. Admin Dashboard & Moderation

A dedicated administrative interface for maintaining platform integrity.

- **Role-Based Access Control:** Separates regular `user` accounts from `admin` accounts.
- **Abuse Report Management:** Review reports submitted by users.
- **Report Status Tracking:** Organizes moderation reports into `Pending` and `Resolved` states.
- **Content Moderation:** Allows administrators to moderate inappropriate posts.
- **User Management:** Provides administrative control over platform users.

### 🔒 8. Security & Data Protection

Security is integrated throughout the application's backend and database operations.

| Security Mechanism | Implementation |
|---|---|
| SQL Injection Prevention | PDO Prepared Statements |
| CSRF Protection | CSRF Tokens + `hash_equals()` |
| XSS Prevention | `htmlspecialchars()` Output Escaping |
| Password Security | `password_hash()` / `password_verify()` |
| Session Protection | Hardened PHP Sessions |
| Persistent Login | Hashed Remember Me Tokens |
| Email Verification | 6-Digit OTP Authentication |
| File Upload Security | MIME Type and File Size Validation |
| Access Control | User/Admin Role-Based Authorization |

---

## 🛠️ Technology Stack

The application is built using a lightweight full-stack architecture without relying on frontend frameworks.

| Layer | Technologies |
|---|---|
| Frontend | HTML5, CSS3, Vanilla JavaScript |
| UI & Styling | CSS Flexbox, Grid, Responsive Design, CSS Variables |
| Data Visualization | Chart.js |
| Backend | PHP 8.x |
| Database Access | PDO |
| Database | MySQL / MariaDB |
| Authentication | PHP Sessions, OTP, Password Hashing |
| Email Delivery | Brevo Transactional Email HTTP API |
| Hosting | InfinityFree |
| Version Control | Git & GitHub |

---

## 🗄️ Database Architecture

The application uses a relational MySQL database consisting of **5 interconnected tables**, with primary keys, foreign keys, and cascading deletion rules to maintain referential integrity.

### Database Schema

| Table | Description |
|---|---|
| `users` | Stores user accounts, names, emails, hashed passwords, roles, avatars, verification information, OTP data, and persistent theme preferences. |
| `items` | Stores lost and found reports, descriptions, categories, locations, image paths, ownership, and recovery status. |
| `messages` | Stores internal conversations linked to specific item reports, including sender and receiver references. |
| `reports` | Tracks user-submitted abuse reports, their reasons, and administrative moderation status. |
| `remember_tokens` | Stores persistent login selectors and hashed validators with expiration timestamps. |

### Database Relationships

- **Users → Items:** One user can publish multiple item reports.
- **Users → Messages:** Users can send and receive multiple messages.
- **Items → Messages:** Each item can have multiple associated messages.
- **Users → Reports:** Users can submit multiple abuse reports.
- **Items → Reports:** An item can receive multiple abuse reports.
- **Users → Remember Tokens:** Each user can have multiple persistent login tokens.

**Referential Integrity:** Foreign key constraints with `ON DELETE CASCADE` automatically remove dependent records when their referenced parent records are deleted.

The complete database definition is available in [`database.sql`](database.sql).

---

## 📸 Screenshots

The following section is reserved for actual application screenshots.

Add your screenshots to `assets/screenshots/` and use the following image references:

| Dashboard | Lost & Found Listings |
|---|---|
| `dashboard.png` | `items.png` |

| Messaging System | User Profile |
|---|---|
| `messages.png` | `profile.png` |

| Admin Dashboard | Authentication |
|---|---|
| `admin.png` | `authentication.png` |

Example Markdown:

```markdown
![Analytics Dashboard](assets/screenshots/dashboard.png)
```

---

## 🚀 Local Installation & Setup

Follow these steps to run the application locally using **XAMPP**.

### Prerequisites

Make sure you have the following installed:

- [XAMPP](https://www.apachefriends.org/)
- [Git](https://git-scm.com/)
- A modern web browser.

### 1. Clone the Repository

Open your terminal and navigate to the XAMPP `htdocs` directory:

```bash
cd C:\xampp\htdocs
```

Clone the repository:

```bash
git clone https://github.com/WORK-STUDY0100/Lost-and-Found-Campus.git
```

### 2. Start the Local Server

1. Open the XAMPP Control Panel.
2. Start **Apache**.
3. Start **MySQL**.

### 3. Create the Database

1. Open phpMyAdmin:

   http://localhost/phpmyadmin

2. Create a new database named:

   `lost_and_found`

3. Select the following database collation:

   `utf8mb4_unicode_ci`

4. Open the newly created database.
5. Navigate to the **Import** tab.
6. Select the project's `database.sql` file.
7. Click **Import** to create all five tables and their relationships.

### 4. Configure Database Credentials

Locate:

`php/config.example.php`

Create a copy named:

`php/config.php`

Configure your local MySQL connection settings:

- Host
- Database name
- Username
- Password

Use the credentials configured in your local XAMPP environment.

### 5. Configure Email Delivery

Locate:

`php/mailer.example.php`

Create a copy named:

`php/mailer.php`

Configure your Brevo credentials:

- Brevo API Key
- Verified Sender Email Address

**Important:** Keep your API key and other sensitive credentials private. Never commit real configuration files or API keys to a public GitHub repository.

### 6. Run the Application

Open your browser and navigate to:

http://localhost/Lost-and-Found-Campus/

The application should now be accessible through your local XAMPP server.

---

## 🔑 External Services & Configuration

The application relies on the following external service:

| Service | Purpose |
|---|---|
| Brevo API | Transactional email delivery for OTP verification and account recovery |
| InfinityFree | Public web hosting |
| Chart.js | Interactive analytics visualizations |

**Note:** Email-based features require valid Brevo API credentials and a properly configured sender address.

---

## 🌐 Live Deployment

The project is deployed and accessible online:

**Live Application:**  
https://campus-lost-found.infinityfreeapp.com/

**Source Code:**  
https://github.com/WORK-STUDY0100/Lost-and-Found-Campus

---

## 🔮 Future Improvements

Potential enhancements for future development include:

- Real-time messaging using WebSockets or another push-based communication mechanism.
- Browser push notifications for incoming messages and important account events.
- Advanced item-matching recommendations based on descriptions and categories.
- Campus location visualization using interactive maps.
- More detailed recovery analytics and administrative reporting.
- Improved accessibility and multilingual interface support.

---

## 🤝 Contributing

Contributions, suggestions, and bug reports are welcome.

If you would like to contribute:

1. Fork the repository.
2. Create a new feature branch.
3. Implement your changes.
4. Test your changes locally.
5. Submit a Pull Request with a clear description.

For major changes, consider opening an issue first to discuss the proposed improvements.

---

## 👨‍💻 Project Information

**Project:** Campus Lost & Found Platform  
**Institution:** Benha University  
**Faculty:** Faculty of Engineering at Shoubra  
**Category:** Full-Stack Web Development  
**Academic Project:** University Web Programming Project

---

<p align="center">
  <strong>Lost something? Found something? Let's bring it back.</strong>
  <br/>
  <em>Find • Return • Connect</em>
</p>