# Student Records Management System

Bootstrap 5, jQuery DataTables, and a PHP/PDO API for managing student records.
The API uses the `students` table defined in `database.sql`.

## Run locally with XAMPP

1. Keep the project in `C:\xampp\htdocs\CRUD-based-website`.
2. Start Apache and MySQL in the XAMPP Control Panel.
3. Ensure the `crud-based-website` database contains the `students` table.
   The existing local database can be used as-is.
4. Open `http://localhost/CRUD-based-website/`.

The local API defaults to XAMPP MySQL at `127.0.0.1:3307`, database
`crud-based-website`, user `root`, and an empty password. Override these using
`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` if your setup differs.

## Deploy on Vercel using the community PHP runtime

This project is configured for the `vercel-php@0.9.0` community runtime.
The serverless API entrypoint is `api/index.php`, and `vercel.json` maps PHP
files in `api/` to that runtime. The frontend calls `/api/index.php`.

1. Push the project to GitHub and import the repository in Vercel. Keep the
   project root set to this repository's root.
2. Create or select a **remote MySQL database** that accepts connections from
   Vercel Functions. The MySQL server running in XAMPP on your computer is not
   reachable from Vercel.
3. Create the `students` table in that hosted database. If the provider has
   already selected a database for you, run the `CREATE TABLE` statement from
   `database.sql` in that database; omit the `CREATE DATABASE` and `USE` lines
   if the provider does not allow them.
4. In Vercel project **Settings → Environment Variables**, set:
   - `DB_HOST`: hosted MySQL hostname (not `localhost`)
   - `DB_PORT`: hosted MySQL port, usually `3306`
   - `DB_NAME`: hosted database name
   - `DB_USER`: database username
   - `DB_PASS`: database password
   - `DB_SSL_CA`: optional CA certificate path if required by the provider
5. Redeploy after adding the variables. Open the Vercel site and verify
   `/api/index.php` returns JSON before testing table changes.

Do not commit database credentials or put them in frontend JavaScript.
`.env` files and Vercel's local project folder are ignored by Git.

## Runtime status

`vercel-php` is a community-maintained runtime, not an official Vercel runtime.
Its repository was archived on October 29, 2026, so this Method 1 setup is
best-effort and may stop building if Vercel changes custom runtime support.
Vercel's current PHP deployment guidance recommends its container runtime for
new projects.

## Data and access warning

The CRUD API currently has no login or access control. Anyone who can reach a
public deployment can read, add, edit, or delete its student records. Use only
dummy data online until authentication and authorization have been added.

## Features

- Ten student data fields in one responsive table.
- DataTables search, sorting, and pagination.
- Inline create, edit, and delete with server-side validation.
- PDO prepared statements for all database writes and lookups.
- Bootstrap, jQuery, icons, and DataTables loaded from CDNs; no separate
  `styles.css` file.
