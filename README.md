# Student Records Management System

This project uses the existing `crud-based-website` MySQL database and its
`students` table. The interface is an inline CRUD table; student records are
loaded and saved through the PHP JSON API.

## Requirements

- XAMPP with Apache, PHP (PDO MySQL enabled), and MySQL/MariaDB
- An internet connection for the Bootstrap, jQuery, Bootstrap Icons, and
  DataTables CDN files

No separate CSS/JavaScript packages need to be downloaded or installed.

## Run with XAMPP

1. Keep this folder in `C:\xampp\htdocs\CRUD-based-website`.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Confirm the `crud-based-website` database has the `students` table. Your
   existing database already has this table, so do not import the SQL again
   unless creating a fresh database. `database.sql` uses `IF NOT EXISTS` and
   does not add or replace records.
4. Open `http://localhost/CRUD-based-website/`.

The API defaults to XAMPP MySQL at `127.0.0.1:3307`, database
`crud-based-website`, user `root`, and an empty password. If your local MySQL
settings differ, set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS`
in the Apache environment before it starts.

## GitHub Pages

GitHub Pages can publish the static `index.html`, but it cannot execute
`api.php` or connect to MySQL. CRUD requests therefore will not save from the
`github.io` URL. Use the XAMPP URL above, or host the PHP API and MySQL database
on a server that supports them and configure the frontend to use that API.

## Features

- Lists all 10 student fields from MySQL in a searchable, sortable,
  paginated DataTable.
- Adds, edits, and deletes records inline without reloading the page.
- Uses PDO prepared statements, server-side validation, and JSON errors.
- Responsive Bootstrap 5 layout; styling and libraries are included via CDN,
  with no `styles.css` file.
