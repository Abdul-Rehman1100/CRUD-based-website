# Student Records Management System

Bootstrap 5, jQuery DataTables, and a PHP/PDO API for managing student records.
`index.html` is a public, read-only directory. `admin.html` is the admin login,
and `dashboard.html` is the protected CRUD dashboard.

## Run locally with XAMPP

1. Keep the project in `C:\xampp\htdocs\CRUD-based-website`.
2. Start Apache and MySQL in the XAMPP Control Panel.
3. Ensure the `crud-based-website` database contains the `students` table.
   The existing local database can be used as-is.
4. Open `http://localhost/CRUD-based-website/` to view the read-only directory.
5. To sign in, open `http://localhost/CRUD-based-website/admin.html` and use
   the local credentials stored in `auth-config.local.php`. Successful login
   opens the protected `dashboard.html`.

Local credentials and a signing secret are in the Git-ignored
`auth-config.local.php`. Do not add that file to Git. The local API defaults to
XAMPP MySQL at `127.0.0.1:3307`, database `crud-based-website`, user `root`, and
an empty password. Override these using `DB_HOST`, `DB_PORT`, `DB_NAME`,
`DB_USER`, and `DB_PASS` if your setup differs.

## Deploy on Vercel using the community PHP runtime

This project is configured for `vercel-php@0.9.0`. The PHP functions are in
`api/`, and `vercel.json` maps them to the community runtime. Vercel serves
`index.html` as the public directory and `admin.html` as the admin login.

1. Push the project to GitHub and import the repository in Vercel. Keep the
   project root set to this repository's root.
2. Create or select a remote MySQL database that accepts connections from
   Vercel Functions. The MySQL server running in XAMPP on your computer is not
   reachable from Vercel.
3. Create the `students` table in that hosted database. If the provider has
   already selected a database for you, run the `CREATE TABLE` statement from
   `database.sql` in that database; omit the `CREATE DATABASE` and `USE` lines
   if the provider does not allow them.
4. In Vercel project **Settings → Environment Variables**, set:
   - `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` for MySQL.
   - `ADMIN_USER` and `ADMIN_PASS` for the administrator login.
   - `APP_AUTH_SECRET` to a new random value of at least 32 characters.
   - `DB_SSL_CA` if the database provider requires a CA certificate file.
5. Redeploy after adding the variables. Open the Vercel site to view the public
   directory, then open `/admin.html` to sign in. Successful login opens the
   protected dashboard.

Never commit database credentials or `auth-config.local.php`; never put admin
credentials in frontend JavaScript. `.env` files, the local auth config, and
Vercel's local project folder are ignored by Git.

## Authentication

The dashboard login is enforced by signed, expiring HttpOnly cookies and CSRF
checks on write operations. The public directory and API read endpoint expose
all student fields, but create, update, and delete requests require admin
authentication. The local configuration uses the credentials above; Vercel
reads credentials from its Environment Variables.

The public directory displays student names, email addresses, phone numbers,
and dates of birth. Only publish records you have permission to make public.

## Runtime status

`vercel-php` is a community-maintained runtime, not an official Vercel runtime.
Its repository was archived on October 29, 2026, so this Method 1 setup is
best-effort and may stop building if Vercel changes custom runtime support.
Vercel's current PHP deployment guidance recommends its container runtime for
new projects.

## Features

- Ten student data fields in a public, read-only responsive table.
- DataTables search, sorting, and pagination.
- Admin-only inline create, edit, and delete with server-side validation.
- PDO prepared statements for database queries and writes.
- Bootstrap, jQuery, icons, and DataTables loaded from CDNs; no separate
  `styles.css` file.
