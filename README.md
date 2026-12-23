# Hybrid Currency Exchange and Precious Metals Management System in Kurdistan

A web system for exchange offices in the Kurdistan Region. It replaces paper ledgers: clients send trade requests online, the office confirms the real bazaar price, and every balance and step is recorded.

Bachelor's graduation project, Software Engineering, Koya University.

## What it does

- **Clients** see their balances and transactions, send requests to buy or sell dollars, gold, and silver, and accept or reject the price of the office.
- **Employees** send the bazaar price, chat with clients, complete trades, record walk-in trades, and add balances.
- **The Office Owner** can also manage staff and read the audit log.
- Reference prices come from two free internet services and are for display only.
- The website is in English and Central Kurdish. Gold is counted in mithqal (5 g).

Built with Laravel 13 (Blade), Tailwind CSS, Alpine.js, and MySQL.

## What you need

- PHP 8.3 or newer with the extensions `bcmath`, `intl`, `mbstring`, and `pdo_mysql`
- Composer
- Node.js 22 or newer
- MySQL 8 (on Windows, [Laragon](https://laragon.org) has PHP and MySQL together)

## Install on your computer

1. Start MySQL. In Laragon, press **Start All**.
2. Create an empty database with the name `hybrid_exchange`.
3. Get the project and its packages:

   ```
   git clone https://github.com/alantahseen1/hybrid-exchange-system.git
   cd hybrid-exchange-system
   composer install
   npm install
   ```

4. Create the settings file and its key:

   ```
   php -r "copy('.env.example', '.env');"
   php artisan key:generate
   ```

5. Open `.env` and check `DB_USERNAME` and `DB_PASSWORD`. For live gold and silver prices, write your key from realmarketapi.com in `REALMARKET_API_KEY`. Never share or commit this file.
6. Create the tables and build the design files:

   ```
   php artisan migrate --seed
   npm run build
   ```

7. Start the website:

   ```
   php artisan serve
   ```

Open http://127.0.0.1:8000. Test accounts, all with the password `password`:

| Person | Login page | Email |
|---|---|---|
| Office Owner | /login | owner@example.com |
| Employee | /login | employee@example.com |
| Client | /client/login | client@example.com |

While you change the design or JavaScript, keep `npm run dev` open in a second terminal.

## Automatic prices

This command fetches the prices once:

```
php artisan prices:fetch
```

To fetch them automatically, the Laravel scheduler must be running. On your computer, keep this open in its own terminal:

```
php artisan schedule:work
```

Prices are fetched every 15 minutes from Monday to Friday, and every 6 hours on weekends. If a fetch fails, the website shows the last saved price with its time, and the reason is in `storage/logs/laravel.log`.

## Demo for a presentation

```
php artisan demo
```

This opens http://localhost:8010 with two weeks of example trades. It uses its own database, `hybrid_exchange_demo`, so your real data is not touched. The accounts are the same three as above. To start again with fresh data:

```
php artisan demo --reset
```

## Tests

Create an empty database with the name `hybrid_exchange_test` once. Then run:

```
php artisan test
```

The tests empty that database. They refuse to run on a database whose name does not end in `_test`, and they never call the real price services.

## Put it on a real server

1. Follow the install steps, with these differences:
   - Install only what the website needs: `composer install --no-dev --optimize-autoloader`
   - Create the tables without test accounts: `php artisan migrate --force`
2. Change these lines in `.env`:

   ```
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://your-address
   LOG_LEVEL=warning
   SESSION_SECURE_COOKIE=true
   ```

   Use a MySQL user with a strong password, not `root`. `SESSION_SECURE_COOKIE=true` needs HTTPS, otherwise nobody can log in.
3. Create the first account. The command asks for the name, email, and password:

   ```
   php artisan owner:create
   ```

4. Point the web server to the folder `public`, never to the project folder. Use HTTPS.
5. Save the settings for speed. Repeat this after every change of `.env` or of the code:

   ```
   php artisan optimize
   ```

6. Run the scheduler every minute.
   - Linux (cron): `* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1`
   - Windows (Task Scheduler): run `php artisan schedule:run` in the project folder every minute.
7. Back up the MySQL database every day.

To update the website later:

```
php artisan down
git pull
composer install --no-dev --optimize-autoloader
npm install
npm run build
php artisan migrate --force
php artisan optimize
php artisan up
```

## More documents

- [Indexes and price services, explained with code](docs/indexing-and-api-report.md)
- [Moving work from the server to the browser](docs/server-to-browser-report.md)
- [The dollar rate](docs/dollar-rate-report.md)
