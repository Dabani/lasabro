# LASABRO Enterprise: API

The Laravel API of the Enterprise edition. It is a thin application: everything it does comes from the plugins in `../../../plugins` and the framework in `../../../kit/framework`, which Composer links from this checkout.

```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed       # demo organization and users (see database/seeders)
php artisan serve
php artisan test                 # every plugin's tests run here
php artisan queue:work           # needed for Plugin Manager operations when LASABRO_PACKAGE_MANAGER=web
```

Useful commands: `php artisan lasabro:plugin:list`, `lasabro:plugin:activate <id>|--all`, `lasabro:plugin:docs`, `lasabro:edition:new "My Edition" --plugins=hr`.

The web application is in `../web`. Architecture and plugin development: [`/docs`](../../../docs). Licence: MIT.
