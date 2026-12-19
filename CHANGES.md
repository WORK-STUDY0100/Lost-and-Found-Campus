# What was changed (read this before the oral exam)

## Requirements fixed
| Requirement | Before | Now |
|---|---|---|
| External CSS only, no inline styles | 44 `style="..."` + inline `<script>` + `onclick=` | 0 inline styles, scripts, or handlers; everything is in `css/` and `js/` |
| CSS split | one 1400-line `style.css` | 12 topic files (see README) |
| CSS animations | only `transition` | `@keyframes` in `css/animations.css` (fade-in, pop-in, shake, float, slide) + reduced-motion support |
| Responsive | menu just wrapped | hamburger menu on phones, tablet/phone rules in `responsive.css` |
| JS validation with messages next to fields | `alert()` boxes only on register | `js/validation.js`: message under every wrong field on all forms |
| 2+ dynamic DOM features | password hints, panels | + live search, hamburger menu, image preview, character counters, avatar/theme preview, animated charts, closable flash messages |
| Filter by category **or status** (project idea 3) | no status filter | `items.php` has type, category and status filters |
| SQL bonus (2+ tables, CRUD, exported .sql) | `database.sql` did not match the code (missing columns) | complete `database.sql` (5 tables, foreign keys, indexes, demo data) |
| Charts | Chart.js from a CDN (needs internet) | own HTML/CSS/JS charts (works offline) |

## Bugs and edge cases fixed
1. `database.sql`: added `CREATE DATABASE`/`USE`, the missing `users` columns (`is_verified`, `otp_*`, `avatar`, `theme`), `otp_attempts`, and 2 ready demo accounts.
2. `details.php`, `edit-item.php`, `report.php`: a title/location over 150 chars or a reason over 255 chars caused a fatal error (HTTP 500). Now a normal error message; descriptions/messages have limits too.
3. `php/functions.php` -> `dropDeletedUserSession()`: if the admin deletes a user who is logged in, that user is logged out immediately instead of crashing with a 500 on the next POST.
4. OTP (`verify.php`, `profile.php`, `forgot_password.php`, `register.php`): max 5 wrong tries per code, `hash_equals()` for comparing, code stored as a hash, 60-second limit between emails, `?email=` removed from `verify.php`, names cleaned from line breaks (email/SMTP injection).
5. `admin.php`: deleting a user also deletes their photos and avatar files; admin accounts cannot be deleted.
6. Dashboard donut counted returned items twice (lost + found + returned > total). Fixed.
7. One password rule everywhere (8+ chars, letters + numbers) in PHP and JS. Before: 6 chars in some pages, 8 + uppercase in others.
8. Changing/resetting a password logs out all "remember me" devices.
9. Real Gmail App Password and database password were inside `mailer.php` / `config.php`. Removed: they now live in `php/config.local.php` (ignored by git). Demo mode shows the code on screen when no SMTP is set.
10. Raw PHP errors are never shown to visitors (friendly page + error log).
11. Upload code was duplicated in 3 pages: now one function `saveUploadedImage()`; old photo is deleted only after the database update worked.
12. "Resend code" error message was lost because of an immediate redirect. Fixed. Abuse-report duplicates blocked.
