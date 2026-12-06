# JVL Star Cable TV — Website + Products & Services Admin

Laravel 12 · Inertia.js 2 · Vue 3 · Tailwind CSS 4

**Public website** (separate pages: `/` Home · `/plans` · `/branches` · `/support` · `/contact`)
- Plans grouped into service tabs: Home, Commercial (CPLAN), Business (BPLAN), DIA, Cable TV
- "Plans start at" box, which shows the cheapest live plan
- "Get this plan" inquiry form, which saves customer leads to the database

**Admin** (`/login` → `/admin`)
- **Products & plans**: add, edit, hide/show and delete plans, and filter them by service
- **Services**: add, edit, hide/show and delete service tabs. A service that still has plans can't be deleted.
- **Branches**: add each branch with its own phone, address and coverage areas, and tick which services and plans it offers. Prices are the same at every branch.
- **Promos**: upload flyers and banners (for example from your Facebook posts) to show on the home page. Each promo can show at all branches or at one branch, and can link to the Facebook post.
- **Inquiries**: see website leads by branch and set each one's status (new → contacted → scheduled → installed → closed)

Visitors pick their branch at the top of the website. Plans, phone, address and coverage then switch to that branch, and the site remembers the choice. Each branch also has a shareable link, `/?branch=<slug>`.

The database comes pre-loaded with the plans and prices from the JVL Star flyers.

---

## Requirements

- PHP 8.2+ with extensions: pdo_sqlite (or pdo_mysql), mbstring, openssl, tokenizer, xml, ctype, fileinfo
- Composer 2
- Node.js 20+ and npm

## Run it locally

```bash
composer install
cp .env.example .env              # Windows: copy .env.example .env
php artisan key:generate
php artisan migrate --seed        # answer "yes" to create the SQLite database
php artisan storage:link          # makes uploaded promo images viewable
npm install
npm run build                     # or `npm run dev` while editing
php artisan serve
```

Open http://localhost:8000. For the admin, go to http://localhost:8000/login.

**Admin account:** the seeder creates it from `ADMIN_EMAIL` / `ADMIN_PASSWORD` in `.env`.
If `ADMIN_PASSWORD` is empty, it generates a random password and prints it once in the terminal, so copy it then.

## Going live (MySQL)

1. Create a MySQL database and user. Then edit `.env` on the server:
   ```
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://your-domain.com
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=jvlstar
   DB_USERNAME=...
   DB_PASSWORD=...
   ADMIN_EMAIL=you@yourcompany.com
   ADMIN_PASSWORD=a-strong-password
   ```
2. On the server, run:
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan key:generate        # first deploy only
   php artisan migrate --seed --force
   php artisan storage:link        # once, so uploaded promo images show
   npm ci && npm run build         # or build locally and upload public/build
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
3. Point the domain's **document root to the `public/` folder**. Never point it to the project root.
4. Make `storage/` and `bootstrap/cache/` writable by the web server.
5. Use HTTPS.

Running the seeder again is safe. It skips the admin account if it already exists, and it skips the plan catalog if any services exist, so it never overwrites prices you've edited.

## Business details

Phone, address and Facebook link come from `.env`:
`SITE_PHONE`, `SITE_ADDRESS`, `SITE_FACEBOOK`. Run `php artisan config:clear` after you change them.

## Where things are

| What | File |
|---|---|
| Routes | `routes/web.php` |
| Public page data | `app/Http/Controllers/HomeController.php` |
| Admin controllers | `app/Http/Controllers/Admin/` |
| Models | `app/Models/Service.php`, `Plan.php`, `Inquiry.php` |
| Tables | `database/migrations/` |
| Flyer prices (seed data) | `database/seeders/CatalogSeeder.php` |
| Website page | `resources/js/Pages/Home.vue` |
| Admin pages | `resources/js/Pages/Admin/` |
| Brand colors & fonts | `resources/css/app.css` (`@theme`) |
| **All styles (source)** | `resources/css/app.css` |
| **All scripts (source)** | `resources/js/` |
| **Built CSS / JS / fonts** | `public/assets/` (`css/`, `js/`, `fonts/`), created by `npm run build` |

## Ideas for later

- Staff roles: a `role` column on users, for example Admin edits prices and Staff only handles inquiries
- An email or SMS alert to sales when a new inquiry arrives
- A coverage-area checker (barangay list)
- Online bill payment and a customer portal

## Front-end rules

- There's no inline CSS on the website: no `style=""` attributes and no `<style>` tags. All styling lives in `resources/css/app.css` and the Tailwind classes in the Vue templates.
- Fonts are self-hosted (no Google Fonts), so every CSS, JS and font file is served from `public/assets/`.
- The one exception is the inquiry **email** template (`resources/views/mail/`). Email apps such as Gmail and Outlook can't load stylesheet files, so its styles have to stay inline.
