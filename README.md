# Grab&Go – Mini Grocery Management System

A web-based point-of-sale and inventory system for a small grocery store. Admins, employees and cashiers each log in to their own dashboard with only the tools their role needs. Every action is recorded in an activity log.

Built with PHP, MySQL and Bootstrap as the final project for **ICS2609** at the University of Santo Tomas.

<!-- Add screenshots to a screenshots/ folder, then remove this comment -->
![Admin dashboard](screenshots/dashboard.png)
![Inventory](screenshots/inventory.png)

## Features

**Accounts and security**
- Login by username or email, with role-based redirects and page protection
- New accounts must be activated with a 6-digit **OTP sent by email** (PHPMailer + Gmail SMTP)
- The admin creates accounts and the login details are emailed to the new user automatically
- Users can edit their own profile and upload a profile photo

**Role-based dashboards**

| Role | Can access |
|---|---|
| Admin | Dashboard, Users, Activity Logs, Inventory, Transactions, Sales |
| Employee | Dashboard, Inventory, Transactions, Sales |
| Cashier | Dashboard, Transactions, Sales |

**Store operations**
- **Dashboard:** today's, weekly and monthly sales, a 7-day sales trend chart, an inventory status chart, and low-stock alerts (Chart.js)
- **Inventory:** add, edit and delete products with auto-generated product codes (`P-41`)
- **Sales and transactions:** record a sale and stock is deducted automatically. Overselling is blocked. Editing a sale adjusts the stock up or down to match, and deleting one returns its items to stock. Each sale runs inside a **database transaction**, so a failure part-way never leaves stock and sales out of sync.
- **Archiving:** deleting a product that has sales history archives it instead, so past sales and reports stay intact.
- **No duplicate sales:** forms redirect after saving (Post/Redirect/Get) and carry a one-time token, so refreshing, pressing Back or double-clicking can't record a sale twice.
- **Activity logs:** every login, logout, create, edit and delete is recorded with the user and time
- **Search and sort** on every table

## Security

- **Prepared statements** for every query that uses user input, which prevents SQL injection
- Passwords hashed with **bcrypt** (`password_hash` / `password_verify`). Older MD5 passwords are upgraded automatically the next time the user logs in.
- Role checks on every page, so users can't open another role's pages by typing the URL
- Profile photo uploads accept real images only (JPG, PNG, GIF, WEBP, under 2 MB) and are saved under random file names, so uploaded scripts can't run
- Output escaped with `htmlspecialchars()` to prevent cross-site scripting (XSS)
- Every form is validated on the server too (whole-number quantities, no future dates, known payment methods, no negative prices or stock), so tampered requests are refused
- Admins can't delete their own account, and the last admin can't be deleted or demoted
- OTP codes come from a cryptographically secure generator and only work for the account that just logged in
- Database and email passwords live in `config.php`, which is kept out of the repository

## Tech Stack

- **Backend:** PHP 8 (mysqli), PHPMailer
- **Database:** MySQL / MariaDB
- **Frontend:** HTML, CSS, JavaScript, Bootstrap 5, Chart.js, SweetAlert2, Font Awesome

## Database

| Table | Purpose |
|---|---|
| `users` | Accounts, roles, profile photo, activation status and OTP |
| `products` | Product catalog, product code, price, stock and an `is_archived` flag |
| `transactions` | Each product sold and its quantity |
| `sales` | Payment method and total for each transaction (deleted with it via `ON DELETE CASCADE`) |
| `logs` | Activity history (kept when a user is deleted via `ON DELETE SET NULL`) |

## Running it locally

1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**.
2. Put this folder in `C:\xampp\htdocs\`.
3. Install PHPMailer by running `composer install` in the project folder. If you don't have [Composer](https://getcomposer.org/), copy the `vendor` folder from a PHPMailer download.
4. In phpMyAdmin (`http://localhost/phpmyadmin`), open the **Import** tab and import `database.sql`.
5. Copy `config.example.php` to `config.php`, and fill in your MySQL password if you have one.
6. Open `http://localhost/<folder-name>/` for the landing page, or go straight to `login.php`.

**Demo accounts** (password `demo1234`): `admin`, `employee`, `cashier`

The demo sales are dated relative to the day you import them, so the dashboard always has the last 7 days of data. To refresh a demo later, import `reset_demo_data.sql`. **It deletes everything in that database**, so never run it on real data.

**Upgrading an older copy?** Run `migrations/001_add_product_archive.sql` once on your existing database.

**Optional: sending emails.** OTP and account emails need a Gmail account with 2-Step Verification and an [App Password](https://myaccount.google.com/apppasswords). Put them in `config.php`. The demo accounts are already activated, so you can try everything without email.

## Project Structure

```
admin/       pages for the Admin role (a_*.php)
employee/    pages for the Employee role (e_*.php)
cashier/     pages for the Cashier role (c_*.php)
css/         page styles
login.php, otpVerification.php, logout.php, profileEdit.php
helpers.php              shared logic: sales/stock updates, activity log, email, uploads
databaseConnection.php   DB connection and the db_query() prepared-statement helper
config.example.php       settings template (copy to config.php)
database.sql             database structure and demo data (first-time setup)
index.html               landing page (project overview and demo logins)
reset_demo_data.sql      wipes a demo database and reloads fresh demo data
migrations/              one-off changes for databases created before an update
formGuard.js             stops double submits on save forms
```

## Team

- Your Name – [GitHub](https://github.com/yourusername) · [LinkedIn](https://linkedin.com/in/yourprofile)
- Teammate names
