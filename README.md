# CityMaxx Backend — Laravel 11 API

REST API and CMS backend. JWT auth, MySQL, role-based access, clean layered architecture.

## Requirements

- PHP 8.2+
- MySQL 8.0+ (or MariaDB 10.5+)
- Composer 2

## Local setup

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate

# Set your DB credentials in .env, then:
php artisan migrate --seed        # or import ../database/citymaxx_lab.sql
php artisan jwt:secret            # generates JWT_SECRET in .env
php artisan storage:link         # exposes uploaded images at /storage
php artisan serve                # http://localhost:8000
```

Two ways to get the schema + data:
- **`php artisan migrate --seed`** — runs migrations, then seeders that port every piece of frontend content into the DB.
- **Import `../database/citymaxx_lab.sql`** — identical result in one file, no PHP needed. If you use this, skip `migrate --seed`.

## Layered architecture

```
Http/Controllers/Api/          Public controllers (read-only, cached)
Http/Controllers/Api/Admin/    Admin controllers (JWT-protected)
  └── BaseCrudController        index/show/store/update/destroy/restore
                               /toggle/reorder — inherited by every resource
Http/Resources/                Response shaping (maps DB → frontend's exact JSON shape)
Http/Middleware/               JwtAuthenticate, EnsureRole, SecurityHeaders
Services/                      MediaService, DashboardService, CacheService
Models/                        Eloquent models + relationships + scopes
Traits/                        HasSortOrder, Activatable, LogsActivity, ApiResponse
```

Every content resource is a ~40-line controller declaring *what* it manages; `BaseCrudController` owns *how* (search, filter, sort, paginate, soft-delete, reorder). Adding a new managed content type is trivial.

## API surface

### Public (`/api/v1/*`) — no auth, cached, rate-limited
| Method | Endpoint | Purpose |
|--------|----------|---------|
| GET | `/site` | Settings, menus, socials, hours (one boot call) |
| GET | `/pages/{page}` | All sections for home\|about\|service\|contact |
| GET | `/tests` | Lab tests (`?category=`, `?search=`, `?popular=1`) |
| GET | `/categories` | Categories with nested tests |
| GET | `/specialties`, `/gallery`, `/partners`, `/faqs`, `/coupons` | Content |
| POST | `/bookings` | Submit a booking request |
| POST | `/newsletter` | Subscribe |

### Admin (`/api/admin/*`) — JWT required
- `auth/login`, `auth/logout`, `auth/me`, `auth/refresh`, `auth/profile`, `auth/password`
- `dashboard`, `activity`
- `bookings` (list, detail, status, notes, bulk, export CSV, delete/restore)
- `media` (upload, replace, delete, usage check)
- `sections` + `section-items` (page content)
- CRUD for `tests`, `categories`, `specialties`, `gallery`, `partners`, `faqs`, `coupons`
- `working-hours`, `menu-items`, `social-links`, `subscribers`
- `settings` (admin+), `users` (super_admin only)

Every endpoint returns the same envelope: `{ success, message, data, meta? }`.

## Roles

| Role | Can do |
|------|--------|
| `super_admin` | Everything, including user management |
| `admin` | All content + settings + destructive deletes |
| `editor` | Edit content; no deletes, settings, or users |

## Production deploy (cPanel / shared hosting)

1. Upload the `backend/` folder **above** `public_html` (e.g. `/home/user/citymaxx-api`).
2. Point your subdomain's document root (e.g. `api.yourdomain.com`) at `backend/public`.
3. `composer install --no-dev --optimize-autoloader`
4. Set up `.env` (production values, `APP_DEBUG=false`, real DB, `CORS_ALLOWED_ORIGINS`).
5. `php artisan key:generate && php artisan jwt:secret`
6. Import `../database/citymaxx_lab.sql` via phpMyAdmin.
7. `php artisan storage:link` (or manually symlink `public/storage` → `storage/app/public`).
8. `php artisan config:cache route:cache`
9. Ensure `storage/` and `bootstrap/cache/` are writable (755).

The included `public/.htaccess` already handles the `Authorization` header pass-through that cPanel otherwise strips (which would silently break JWT).

## Config knobs (`.env`)

```
CORS_ALLOWED_ORIGINS   Comma-separated public site origins (no trailing slash)
JWT_TTL                Access token lifetime, minutes (default 60)
JWT_REFRESH_TTL        Refresh window, minutes (default 20160 = 14 days)
ADMIN_EMAIL/PASSWORD   Seeded super-admin (change before seeding in prod)
```
