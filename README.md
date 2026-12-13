# Gold Reel Share Assistant

A private Laravel 12 dashboard for preparing captions and tracking manual Facebook Reel shares. It uses Blade, Bootstrap 5.3, and MySQL. Dates shown in the dashboard use Asia/Phnom_Penh (ICT, UTC+7).

## Laragon on Windows

1. Select PHP 8.3 or newer in Laragon and start MySQL. Run the commands below from the project directory in a PowerShell terminal with Laragon’s PHP and Composer on its PATH. The PHP CLI and web server should both have PDO MySQL and the [Laravel PHP extensions](https://laravel.com/docs/12.x/deployment#server-requirements) enabled.
2. Create a database using Laragon’s database manager or MySQL client.

   ~~~sql
   CREATE DATABASE gold_reel_share CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ~~~

3. Install dependencies and prepare the environment. Set the MySQL credentials and port in .env before migrating. The example expects a local MySQL server on 127.0.0.1:3306, database gold_reel_share, and Laragon’s root user. Use the credentials for your own installation.

   ~~~powershell
   Copy-Item .env.example .env
   composer install
   php artisan key:generate
   php artisan migrate
   php artisan admin:set you@example.com
   php artisan serve --host=localhost --port=8000
   ~~~

4. Open [http://localhost:8000](http://localhost:8000) and sign in. If you prefer a Laragon Apache virtual host, set its DocumentRoot to this project’s public directory and update APP_URL to the matching URL. Use localhost or HTTPS for the browser’s Clipboard API.

Bootstrap is served from the app. There is no Node.js build step.

## Administrator account

The admin:set command prompts for a password twice with hidden input. Use at least 12 characters and at most 72 bytes. Run the same command again to change the single account’s email or password. There are no registration or web password-reset routes.

## cPanel shared hosting

1. In **MultiPHP Manager**, select PHP 8.3 or newer for the domain. Confirm that cPanel Terminal or SSH uses a compatible PHP CLI and that PDO MySQL and Laravel’s extensions are available. Have Composer available through the host. [MultiPHP Manager documentation](https://docs.cpanel.net/cpanel/software/multiphp-manager-for-cpanel/)
2. Create a database and database user in **MySQL Database Wizard** or **Database Wizard**. Grant the user privileges on that database, and use the full database and username shown in cPanel, including any account prefix.
3. Upload the project into a private directory such as /home/CPANEL_USER/gold-reel-share-assistant. Include dotfiles such as public/.htaccess and the existing storage directories. Set a dedicated domain or subdomain’s document root to the project’s public directory. If the provider restricts document roots, use the fallback below. [cPanel domain management](https://docs.cpanel.net/cpanel/domains/domains/)
4. Create .env from .env.example in the private project directory. Configure the actual database credentials and HTTPS app URL, for example:

   ~~~dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://reels.example.com
   SESSION_SECURE_COOKIE=true

   DB_CONNECTION=mysql
   DB_HOST=localhost
   DB_PORT=3306
   DB_DATABASE=CPANEL_USER_gold_reel_share
   DB_USERNAME=CPANEL_USER_reel_admin
   DB_PASSWORD="replace-with-the-database-password"
   ~~~

5. From the private project directory, deploy and set up the admin. Generate APP_KEY once on the initial deployment and keep it across updates. If Composer is unavailable on the host, build the production vendor directory on a PHP-compatible machine with composer install --no-dev --optimize-autoloader and upload it. Run the Artisan commands through the host’s terminal or SSH.

   ~~~sh
   composer install --no-dev --optimize-autoloader
   php artisan key:generate
   php artisan migrate --force
   php artisan admin:set you@example.com
   php artisan optimize
   ~~~

6. Ensure storage and bootstrap/cache are writable by PHP. Enable an SSL certificate and HTTPS redirection for the domain. Open /login over HTTPS and confirm you can sign in and sign out. For later releases, back up the database, install the locked dependencies, run php artisan migrate --force, and run php artisan optimize. Preserve .env and the application storage directory. [Laravel deployment documentation](https://laravel.com/docs/12.x/deployment)

### Fixed document root

Keep the Laravel project outside the fixed document root. Copy only the contents of its public directory, including .htaccess, into the document root assigned to this app. In the copied index.php, change the paths to storage/framework/maintenance.php, vendor/autoload.php, and bootstrap/app.php to their absolute locations under the private project directory. After requiring bootstrap/app.php, add $app->usePublicPath(__DIR__); before $app->handleRequest(...). Sync the public files on subsequent deployments and preserve the adjusted index.php. This keeps .env, vendor, and application code outside the web root.

## Daily use

1. In **Groups**, add your Facebook group URLs and any notes about rules or approval. Active groups are preselected on the dashboard. You can uncheck any group or opt into an inactive group.
2. After publishing your Facebook Reel, paste its URL into **Dashboard**, add a title and Khmer caption, and create the checklist.
3. Click **Share Next** to copy the caption and Reel link and open the first group marked **To Share** in a new tab. Paste and post in Facebook. To pick a specific group, use that row’s **Copy Caption + Reel Link** and **Open Group** buttons. **Open Original Reel** opens the Reel in a separate tab for Facebook’s Share menu when available.
4. Return to the checklist, choose **To Share**, **Pending Approval**, **Shared**, or **Skipped**, optionally paste the resulting Facebook post link, and click **Save**. The timestamp changes when the status changes. **Share Next** advances once you save a different status for the current group.
5. Use **History** to review a Reel’s group statuses or reopen its checklist. To add groups to an existing checklist, submit the same Reel URL with the additional groups selected. The original title, caption, and statuses are kept. Use the same link format for a Reel when possible. Facebook short-share links use opaque tokens, so the app can match repeated use of a token but cannot link it to a direct Reel URL without following the redirect.

## Tests

Run php artisan test with the CLI PDO SQLite extension enabled. The suite uses an in-memory database by default and covers the single-admin login, protected routes, checklist uniqueness, manual status transitions, optional post links, and Phnom Penh timestamps.
