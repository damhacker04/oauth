# ABC Blog Platform (Laravel 11)

Implementasi assignment platform blog dengan fitur:

- Auth email/password (Laravel Breeze).
- OAuth Google (Laravel Socialite).
- 2FA opsional:
  - TOTP (Laravel Fortify).
  - SMS OTP (Twilio, dengan fallback log saat credential belum diisi).
- Manajemen blog:
  - CRUD post.
  - Kategori dan tag.
  - Komentar dengan moderasi admin.
  - Pencarian posting.
- SEO:
  - Meta tags + OpenGraph + canonical (SEOTools).
  - Structured data JSON-LD.
  - Sitemap XML terjadwal harian (spatie/laravel-sitemap).
  - `robots.txt`.
- Fitur tambahan:
  - Social share buttons.
  - Email subscription + verifikasi + unsubscribe signed URL.

## Requirements

- PHP 8.2+
- Composer
- Node.js + npm
- MySQL 8 (disarankan untuk fulltext search)

## Setup

1. Install dependency:

```bash
composer install
npm install
```

2. Siapkan environment:

```bash
cp .env.example .env
php artisan key:generate
```

3. Edit `.env`:

- Database (`DB_*`)
- OAuth Google:
  - `GOOGLE_CLIENT_ID`
  - `GOOGLE_CLIENT_SECRET`
  - `GOOGLE_REDIRECT_URI`
- Twilio (opsional untuk SMS real):
  - `TWILIO_SID`
  - `TWILIO_AUTH_TOKEN`
  - `TWILIO_FROM`
- Admin seeder:
  - `ADMIN_NAME`
  - `ADMIN_EMAIL`
  - `ADMIN_PASSWORD`

4. Migrasi dan seeding:

```bash
php artisan migrate --seed
```

5. Build asset frontend:

```bash
npm run build
```

6. Jalankan app:

```bash
php artisan serve
```

Opsional untuk queue worker (email notification):

```bash
php artisan queue:work
```

## Endpoint Utama

- Public:
  - `GET /`
  - `GET /blog`
  - `GET /blog/{slug}`
  - `GET /categories/{slug}`
  - `GET /tags/{slug}`
  - `GET /search?q=...`
  - `POST /subscribe`
  - `GET /subscribe/verify/{token}`
  - `GET /subscribe/unsubscribe/{email}` (signed)
  - `GET /sitemap.xml`
  - `GET /robots.txt`
- Auth:
  - `GET /login`, `POST /login`, `POST /logout`
  - `GET /register`, `POST /register`
  - `GET /auth/google/redirect`, `GET /auth/google/callback`
  - `GET /login/2fa-challenge`, `POST /login/2fa-challenge`
- Security:
  - `GET /settings/security`
  - `POST /settings/2fa/totp/enable`
  - `DELETE /settings/2fa/totp/disable`
  - `POST /settings/2fa/sms/send-code`
  - `POST /settings/2fa/sms/verify-phone`
  - `POST /settings/2fa/sms/enable`
  - `DELETE /settings/2fa/sms/disable`
- Blog Management:
  - `Route::resource('/posts', PostController::class)`
  - `POST /posts/{post}/comments`
- Admin:
  - `GET /admin/comments`
  - `PATCH /admin/comments/{comment}/approve`
  - `PATCH /admin/comments/{comment}/reject`
  - `DELETE /admin/comments/{comment}`

## Testing

```bash
php artisan test
```

## Sitemap Schedule

Command:

```bash
php artisan seo:generate-sitemap
```

Scheduled daily via `routes/console.php`.
