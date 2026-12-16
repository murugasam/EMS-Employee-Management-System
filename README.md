# EMS Employee Management System

A PHP and MySQL employee management portal with employee profiles, leave workflows, administrator tools, and an optional EMS AI assistant.

## What changed

- Refreshed the landing page, employee login, registration, administrator login, employee dashboard, and HR dashboard.
- Kept the existing EMS logo and the current employee and administrator routes.
- Added a role-aware EMS AI assistant. It can explain portal workflows and suggest an authorized page. It cannot read employee records or change EMS data.
- Added explicit consent before each assistant request. The checked message and recent chat context are sent to OpenAI; EMS does not save chat history. Do not include employee details, payroll, passwords, or confidential HR information.
- Passwords are now stored as hashes. Existing plain-text accounts can sign in once and are upgraded automatically after the password migration below.
- Removed the old sample employee, leave, and administrator rows from the current SQL import so it no longer seeds personal data or known demo credentials.
- Removed the personal sample profile photo from the current snapshot. The EMS logo itself is unchanged.

## Run locally

1. Open `employee_akpoly/` in VS Code.
2. Use PHP 8.1 or later with `PDO_MySQL`, `MySQLi`, and `cURL`, plus MySQL or MariaDB. XAMPP includes the pieces most local setups need.
3. Copy `employee_akpoly/.env.example` to `employee_akpoly/.env`, then set the database name, user, and password for your machine.
4. Create a database named `employee_akpoly` and import `employee_akpoly/employee_akpoly.sql` using phpMyAdmin or the MySQL command line.
5. Create the first administrator directly in MySQL. First generate a password hash with your local PHP CLI:

   ```powershell
   php -r "echo password_hash('replace-this-with-a-strong-password', PASSWORD_DEFAULT), PHP_EOL;"
   ```

   Insert the returned hash into the `users.password` field. Example shape:

   ```sql
   INSERT INTO users (username, password, phone, fullname, photo)
   VALUES ('admin', '<paste-the-generated-hash>', '', 'EMS Administrator', 'uploadImage/Profile/User.png');
   ```

   There is no public first-administrator setup page. This avoids exposing a route that grants administrator access to whoever reaches an empty database first.

6. If you are upgrading an existing database, back it up and run `employee_akpoly/database/migrations/20261216_password_hashes.sql` before using the new login and registration pages.
7. Put the repository under your local Apache web root (for example, `htdocs/EMS-Employee-Management-System`) and open `employee_akpoly/` through `http://localhost/EMS-Employee-Management-System/employee_akpoly/`.

The repository contains PHP and MySQL, so GitHub Pages cannot run the application by itself. GitHub contains the source; a PHP-capable host is needed to serve the app.

## Configure the AI assistant

1. Create an API key in your OpenAI Platform account.
2. Put it in `employee_akpoly/.env` as `OPENAI_API_KEY=...`. Keep this file local; `.gitignore` excludes it.
3. Restart PHP/Apache so the application reloads the environment settings. The default model is `gpt-6.2-sol`; `OPENAI_MODEL` can change it.
4. Each chat message requires the signed-in user to confirm that the message and recent context may be sent to OpenAI. The server also limits each session to 20 assistant requests per hour.

The assistant only receives role information, the chat text the user approved, and the fixed EMS navigation tools. The tools can suggest a page but do not submit leave, approve requests, or read or update employee records. The integration uses the [OpenAI Responses API](https://platform.openai.com/docs/quickstart?api-mode=responses). OpenAI API usage may incur charges; check [current pricing](https://platform.openai.com/pricing). Review your provider account’s privacy and usage settings before enabling the key for a live workforce.

## Existing data

The original dump included personal sample records and plain-text passwords, and the repository contained a personal profile photo. Those are removed from the current source snapshot. If you have a separate database created from the old dump, update its sample or reused passwords and apply the migration before publishing it elsewhere. Earlier Git commits may still contain the old dump and photo; the current snapshot does not rewrite repository history.


## GitHub Pages preview

The static design preview is in `docs/`. Configure this repository in Settings → Pages to publish from branch `main`, folder `/docs`. GitHub Pages only serves static files, so it cannot run the PHP sign-in, registration, employee records, leave workflows, or AI assistant. The preview links can open your separately hosted PHP app after you configure `docs/portal-config.js` with its HTTPS base URL. Until then, the links open a setup guide.

## Publish the PHP application

GitHub Pages and the PHP application are two separate deployments. To enable sign-in and live EMS data:

1. Choose a host that supports PHP 8.1 or newer, MySQL or MariaDB, HTTPS, and PHP extensions `PDO_MySQL`, `MySQLi`, and `cURL`.
2. Create a database and database user in the host control panel. Import `employee_akpoly/employee_akpoly.sql`. Back up an existing database and apply `employee_akpoly/database/migrations/20261216_password_hashes.sql` before upgrading it.
3. Upload the contents of `employee_akpoly/` to the PHP host. Open the app through HTTPS. For example, if it is in a subfolder, the app URL may end in `/employee_akpoly/`.
4. Set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` in the host's private environment settings. If you must use a `.env` file, keep it outside the public web folder and set `EMS_ENV_FILE` to that file's full path. Never commit production values.
5. Create the first administrator using the secure instructions under [Run locally](#run-locally). The app has no open first-admin setup page.
6. Open and verify the employee login, HR login, database-backed pages, and HTTPS on the PHP host.
7. In `docs/portal-config.js`, set `window.EMS_PORTAL_BASE_URL` to the PHP app's HTTPS base URL, including the final slash. Commit that change. GitHub Pages sign-in and account buttons will then open the PHP app. The links navigate to the app; they do not copy HR data into GitHub Pages.
8. To enable the assistant, add `OPENAI_API_KEY` as a private server environment setting. Never place it in `docs/portal-config.js` or other browser files. Keep per-message consent enabled.

See the [step-by-step PHP hosting guide](docs/php-hosting.html) on the Pages site. If your hosting provider offers different PHP/database settings, follow its secure environment-variable instructions.
