LOST & FOUND PROJECT - SETUP

1) Put the LostAndFound folder inside:
   C:\xampp\htdocs\
   (The folder name can be changed, but use the matching URL.)

2) Start Apache and MySQL from XAMPP.

3) Open phpMyAdmin:
   http://localhost/phpmyadmin

4) Select the SQL tab and import/run database.sql.
   IMPORTANT: This SQL assumes your existing users table has:
   id, name, email, password_hash.
   It creates the items and remember_tokens tables. It does not delete users.

5) Open php/config.php and confirm:
   database = lost_and_found
   username = root
   password = (your MySQL password, usually blank in a default XAMPP setup)

6) Open:
   http://localhost/LostAndFound/

FEATURES
- Real MySQL records for lost/found posts.
- Register/login with password_hash and password_verify.
- PHP sessions and optional 30-day remember-me token.
- Browse, search and filter items.
- View item details and contact poster by email.
- Create reports with optional image upload.
- Profile page to mark reports returned or delete own reports.
- CSRF checks on POST forms and prepared SQL statements.

IF YOU ALREADY HAVE remember_tokens:
Check that its columns are:
id, user_id, selector, token_hash, expires_at.
If the earlier table uses different column names, rename/migrate it or adjust functions.php.

GOOGLE LOGIN
Google sign-in is intentionally not represented as working yet. It needs a Google OAuth Client ID,
authorized JavaScript origin and redirect URI, plus server-side ID-token verification.
Do not put a Google client secret in frontend JavaScript.

SECURITY / DEPLOYMENT NOTES
- This is a student-project local implementation, not a fully audited production service.
- For public hosting, use HTTPS, a non-root MySQL user, strong database credentials,
  rate limiting, email verification, backups, and server-side image scanning/re-encoding.
- Configure PHP upload_max_filesize and post_max_size to at least 3M if uploads fail.
