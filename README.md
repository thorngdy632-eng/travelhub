# TravelHub Cambodia: module 1 (foundation and fuel prices)

Needs PHP 8.4, Composer, Node.js and MySQL.

```bash
composer create-project laravel/laravel:^12.0 travelhub
cd travelhub
composer require laravel/breeze --dev
php artisan breeze:install blade
```

1. Copy the `app`, `database`, `resources` and `routes` folders from this package into the project (replace `DatabaseSeeder.php`).
2. Add to the end of `routes/web.php`: `require __DIR__.'/travelhub.php';`
3. For email verification, make `App\Models\User` implement `Illuminate\Contracts\Auth\MustVerifyEmail`.
4. Create a MySQL database named `travelhub` and set the `DB_*` values in `.env`.
5. Run:

```bash
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

Open `/fuel` after signing in as admin `admin@gmail.com` (password `admin@123`) or traveler `traveler@travelhub.test` (password `password`).

## Next modules
2. Google 2FA with QR code
3. Attractions, hotels, emergency contacts, favorites, search, user management
4. Weather and currency
5. Dashboard
6. Localization (km, en, zh, fr) and Khmer formatting
7. Real-time chat with Reverb
