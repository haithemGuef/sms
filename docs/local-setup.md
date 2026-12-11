# Local setup

Install the School Management System on a machine that has PHP 8.3 or newer, Composer, MySQL 8.4, and Node.js.

The application uses MySQL. Laravel's example environment file still shows SQLite; replace that block before migrating.

## 1. Install dependencies

From the project directory:

```powershell
composer install
npm install
```

## 2. Configure the environment

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Set these database values in `.env`:

```
APP_NAME="School Management System"
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sms_srs
DB_USERNAME=root
DB_PASSWORD=
```

On Laragon the MySQL root account has an empty password. Use the local MySQL account if this machine has a password.

Leave these school switches off until the school records the real decision:

```
SMS_FINGERPRINT_AUTHORIZED=false
SMS_OFFICIAL_COEFFICIENTS=false
SMS_OFFICIAL_PAYROLL=false
SMS_OFFICIAL_RETENTION=false
SMS_AI_PROVIDER=
SMS_AI_API_KEY=
SMS_AI_MODEL=gpt-4o-mini
SMS_AI_URL=https://api.openai.com/v1/chat/completions
```

## 3. Create the database and load it

```sql
CREATE DATABASE sms_srs CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
```

```powershell
php artisan migrate --seed
npm run build
```

`migrate` creates the tables, checks, triggers, and views. `--seed` loads the sample school. Sample money, coefficients, and retention periods are not school policy.

## 4. Start the application

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Open http://127.0.0.1:8000

Sign-in emails and passwords are in [login-credentials.md](login-credentials.md). Sami A. is pending and Rania M. is disabled, so those accounts cannot sign in until a super administrator activates them.

## 5. Scheduled jobs

The retention job runs daily and the backup runs hourly once the scheduler is running:

```powershell
php artisan schedule:work
```

Run them once by hand:

```powershell
php artisan sms:retain
php artisan sms:backup
```

`sms:retain` does nothing while retention periods are samples, while a rule is still a draft, or while a category is on legal hold.

`sms:backup` writes a SQL file under `storage/app/backups`. It skips any fingerprint-image or biometric-template column. This database does not store those. Restore a file with the MySQL client:

```powershell
Get-Content storage\app\backups\sms-YYYYMMDDHHMMSS.sql | mysql -u root sms_srs
```

## 6. Go-live gates that stay open

The Super Administrator page **Go-live gates** keeps these unmet until the school records them:

- A load test of 2,000 active sessions has not been run.
- Availability of 99.5% during school hours, a one-hour recovery point, and a four-hour recovery time are targets, not measured results. The hourly backup is the recovery-point path.
- Live fingerprint capture stays off until legal authorization, privacy safeguards, and consent are recorded, and the adapter clearance is true.
- Coefficient, payroll, and retention calculations stay labeled as samples until the school loads its own tables.
- External quiz generation stays disconnected until `SMS_AI_PROVIDER` and `SMS_AI_API_KEY` are set. The call uses an OpenAI-compatible chat API. Change `SMS_AI_URL` and `SMS_AI_MODEL` when the service is not OpenAI. A failed call stores nothing. Manual quiz creation still works.
