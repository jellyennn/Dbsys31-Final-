# Crop Rotation & Fertilizer Record Management System

PHP 8 + MySQL/MariaDB. No IoT or sensors: everything is entered by hand and suggestions come only from stored history and rules.

## Setup (local, XAMPP/WAMP)
1. Copy this folder to `htdocs/crop_planner`.
2. Import `database.sql` in phpMyAdmin (creates `users_db` with tables and starter crops/rules).
3. Open `http://localhost/crop_planner/` and **register first: the first account becomes admin**.

## Sign-in files
- `index.php` is the login/register page (styled by `style.css`, toggled by `script.js`).
- `login_register.php` is the handler both forms post to: validates input, creates accounts (first account = admin), logs in, and limits repeated failed logins (5 per 5 minutes).
- `auth.php` re-checks the account on every page, so deleting a user logs them out and role changes take effect immediately.

## Upgrading an existing database
If you already imported the old `database.sql`, import `upgrade.sql` once (adds seasons, crop type, contact number; existing season labels become Season records).

## Putting it online
1. Get PHP 8+ and MySQL hosting (shared hosting with cPanel, or a VPS) and upload the files.
2. Create a database + a dedicated DB user (not root). Import `database.sql` (remove the `CREATE DATABASE`/`USE` lines if your host gives you a fixed database name).
3. Set `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME` as environment variables, or edit the fallbacks in `config.php`.
4. Turn on HTTPS (free certificate via Let's Encrypt / your host). Session cookies become `Secure` automatically.
5. Register the first account yourself right away so nobody else becomes admin.

## Roles
- **admin**: everything, plus the Users page (change roles, delete users).
- **manager**: add/edit/delete fields, crop history, fertilizer records, crops and rules.
- **farmer / other**: read-only, including the Rotation Planner.
Self-registration can never create an admin. Note the register form lets people pick **manager**, which can add/edit/delete records. If the site is public, remove that option from `index.php` and `login_register.php` and promote managers from the Users page instead.

## Pages
| Page | Purpose |
|---|---|
| dashboard.php | Totals, latest records |
| profile.php | My profile: name, email, contact number, change password |
| fields.php | Field records (search, edit) |
| history.php | What was planted each season |
| fertilizer.php | Fertilizer applications |
| crops.php | Crops (name, type, plant family) and plant families |
| seasons.php | Season names and planting periods |
| reports.php | Printable / CSV reports: history, fertilizer, fields, recommendations |
| rules.php | Rotation rules (add, turn on/off, delete) |
| recommend.php | Suggested next crops with reasons, plus blocked crops with reasons |
| users.php | User roles (admin only) |

## How suggestions work
For the chosen field the newest season is season 1 (records sharing a season label count as one season).
- **Same-family gap**: a family cannot return within N seasons (a family-specific rule overrides the general one).
- **Avoid after**: family A is blocked if family B was grown last season.
- **Prefer after**: family A is ranked higher and marked recommended if family B was grown last season.
Every suggestion lists the rule's reason text. Edit rules on the Rules page to match your local practice.

## Security notes
Prepared statements everywhere, hashed passwords, CSRF tokens on every form, session ID regenerated at login, output escaped.
Old `admin_page.php` and `user_page.php` redirect stubs were removed.
