# Deploying Cozy Stay on Railway

## 1. Put the project on GitHub
Push the contents of this folder (the folder that contains `Dockerfile`) to a GitHub repository.
Railway can also deploy from the CLI (`railway up`) if you prefer not to use GitHub.

## 2. Create the Railway project
1. railway.com -> **New Project** -> **Deploy from GitHub repo** -> pick the repo. Railway detects the `Dockerfile` and `railway.json`.
2. In the same project: **+ New** -> **Database** -> **Add MySQL**.

## 3. Connect the web service to MySQL
Open the web service -> **Variables** -> **New Variable** -> add these as *reference variables*
(Railway offers `${{ MySQL.MYSQLHOST }}` style references; use your MySQL service's actual name):

| Variable | Value |
|---|---|
| `MYSQLHOST` | `${{MySQL.MYSQLHOST}}` |
| `MYSQLPORT` | `${{MySQL.MYSQLPORT}}` |
| `MYSQLUSER` | `${{MySQL.MYSQLUSER}}` |
| `MYSQLPASSWORD` | `${{MySQL.MYSQLPASSWORD}}` |
| `MYSQLDATABASE` | `${{MySQL.MYSQLDATABASE}}` |
| `ADMIN_PASSWORD` | your chosen admin password (8+ characters) |
| `FRONTDESK_PASSWORD` | your chosen front-desk password |
| `HOUSEKEEPING_PASSWORD` | your chosen housekeeping password |

If you leave the three `*_PASSWORD` variables out, random passwords are generated and printed once in the deploy logs.
They are only used the first time, when the users table is empty.

## 4. Public URL
Web service -> **Settings** -> **Networking** -> **Generate Domain**. Open `https://<your-domain>/login.php`.

## What happens at startup
`/opt/start.sh` listens on Railway's `$PORT`, then runs the installer, which creates any missing tables, the three accounts,
tax settings, room types and 18 sample rooms. It is safe to run on every deploy and never overwrites existing data.

## Notes
- `setup.php` is disabled on Railway (returns 404). `database.sql`, `config.php` and README files are blocked from the web by `.htaccess`.
- Time zone is Asia/Manila (set in `config.php` and on the DB connection).
- Sessions are stored in the container, so everyone is signed out after a redeploy. Run a single replica.
- Back up the database (Railway MySQL -> Backups, or `mysqldump`) before changing the schema.
- Local XAMPP still works: with no Railway variables set, `config.php` falls back to localhost / root / cozystay_db.
