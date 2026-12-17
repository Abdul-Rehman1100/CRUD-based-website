# Student Records Management System

A CRUD website built with **Bootstrap 5**, **jQuery DataTables**, **PHP** and **Neon PostgreSQL**, hosted on **Vercel**.

| Page | Who | What it does |
|------|-----|--------------|
| `index.html` | Everyone | Public preview – read-only table of all student records (search, sort, pagination). |
| `login.html` | Admin | Login page. |
| `dashboard.html` | Admin only | Add, edit and delete rows inline in the table (full CRUD). |

The student table has **10 fields** (Student ID, Full Name, Email, Phone, Date of Birth, Gender, Department, Semester, GPA, Enrollment Status) plus an optional **Student Photo** upload.

## Admin Panel Login

Open `/login.html` and sign in with:

- **Username:** `admin`
- **Password:** `youadmin`

## Project structure

```
CRUD-based-website/
├── index.html        Public preview (read-only)
├── login.html        Admin login
├── dashboard.html    Admin CRUD dashboard
├── api/
│   ├── students.php  GET (public) / POST / PUT / DELETE (admin)
│   ├── login.php     POST – checks ADMIN_USER / ADMIN_PASS, sets signed cookie
│   ├── logout.php    POST – clears cookie
│   └── session.php   GET – is the admin signed in? returns CSRF token
├── lib/
│   ├── helpers.php   env vars, JSON responses
│   ├── auth.php      signed-cookie login + CSRF protection
│   └── db.php        PDO connection to Neon (pdo_pgsql) + auto-creates table
├── database.sql      Neon/PostgreSQL schema + sample data
├── vercel.json       Runs api/*.php with the vercel-php runtime
└── .env.example      Environment variables template
```

No `styles.css` – all styling uses Bootstrap / DataTables from CDNs plus a small `<style>` block per page.

## Environment variables

| Name | Example | Notes |
|------|---------|-------|
| `DATABASE_URL` | `postgresql://...neon.tech/neondb?sslmode=require` | Added automatically when Neon is connected in Vercel. |
| `ADMIN_USER` | `admin` | Dashboard username. |
| `ADMIN_PASS` | a strong password | Dashboard password. |
| `APP_AUTH_SECRET` | 32+ random characters | Signs the login cookie. |

---

## Deploy on Vercel + Neon (step by step)

### 1. Push the code to GitHub
```bash
git add -A
git commit -m "PHP + Neon version"
git push origin main
```

### 2. Import the project in Vercel
1. Go to <https://vercel.com> → sign in with GitHub.
2. **Add New… → Project** → select the `CRUD-based-website` repository → **Import**.
3. **Framework Preset:** `Other`. **Root Directory:** `./`. Leave Build/Output settings empty.
4. Click **Deploy** (the first deploy may show a database error – that is expected until Neon is connected).

### 3. Create and connect the Neon database
1. In the Vercel project, open the **Storage** tab → **Create Database** (or **Connect Database**).
2. Choose **Neon** (Serverless Postgres) → **Continue**.
3. Pick a region close to your Vercel functions (e.g. `US East / Washington D.C.` = `iad1`), plan **Free**, give it a name → **Create**.
4. On the connect screen, keep all environments (**Production, Preview, Development**) checked and **Connect**.
5. Check **Settings → Environment Variables**: you should now see `DATABASE_URL` (plus other `PG*`/`POSTGRES_*` variables).

### 4. Create the table (and sample data)
1. In the Vercel **Storage** tab click your Neon database → **Open in Neon Console**.
2. Go to **SQL Editor**, paste the contents of `database.sql`, click **Run**.
   *(Optional – the API also creates the `students` table automatically on first request, but this adds 5 sample rows.)*

### 5. Add the admin login variables
**Settings → Environment Variables → Add** (for Production, Preview and Development):

- `ADMIN_USER` = your admin username
- `ADMIN_PASS` = your admin password
- `APP_AUTH_SECRET` = long random string. Generate one in PowerShell:
  ```powershell
  -join ((48..57)+(65..90)+(97..122) | Get-Random -Count 48 | % {[char]$_})
  ```

### 6. Redeploy
**Deployments** tab → **⋯** on the latest deployment → **Redeploy** (environment variables only apply to new deployments).

### 7. Test
- `https://<your-project>.vercel.app/` → public preview shows the records.
- `https://<your-project>.vercel.app/login.html` → sign in → dashboard.
- Add a row, edit it, delete it → refresh the public page to see changes.

### Troubleshooting
| Message | Fix |
|---------|-----|
| *Database is not configured…* | Neon isn't connected / `DATABASE_URL` missing → step 3, then redeploy. |
| *Admin login is not configured…* | Add `ADMIN_USER`, `ADMIN_PASS`, `APP_AUTH_SECRET` (32+ chars) → redeploy. |
| *Could not connect to the Neon database* | Wrong `DATABASE_URL`, or the Neon project was deleted/suspended. |
| Build error mentioning `vercel-php` | Settings → General → **Node.js Version**: select `22.x` and redeploy. |
| Functions logs | Vercel project → **Logs** tab shows PHP `error_log` output. |

---

## Run locally (optional, XAMPP)

1. Copy the folder to `C:\xampp\htdocs\CRUD-based-website`.
2. In `C:\xampp\php\php.ini` enable `extension=pdo_pgsql` (remove the `;`) and restart Apache.
3. Copy `.env.example` to `.env` and fill in your Neon `DATABASE_URL` (Neon Console → **Connect**) and admin values.
4. Open `http://localhost/CRUD-based-website/`.

Or without Apache: `php -S localhost:8000` in the project folder, then open `http://localhost:8000/`.

## Security notes
- Write operations (POST/PUT/DELETE) require a valid signed, HttpOnly, SameSite=Strict cookie **and** a CSRF token.
- All SQL uses PDO prepared statements; all output is HTML-escaped.
- Credentials live only in environment variables – never in the frontend or in Git.
- `vercel-php` is a community runtime (Vercel has no official PHP runtime); it bundles `pdo_pgsql` used to reach Neon.
