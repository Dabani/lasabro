# Clients (Lasabro.Clients)

External clients and their contacts and identities, kept apart from internal users, plus the client context other plugins use to scope data.

> **Dependency notice:** Lasabro.Clients requires **Lasabro.Core** `^1.0`. It cannot be activated unless Lasabro.Core are installed and active.

## Install

```
composer require lasabro/clients
php artisan migrate
php artisan lasabro:plugin:activate Lasabro.Clients
```

Upgrading an installation that already holds this module's data (it predates the plugin): `php artisan lasabro:plugin:activate Lasabro.Clients --adopt` records the seeders instead of running them again.

Deactivating hides the menu and unloads the routes; data are kept. `php artisan lasabro:plugin:uninstall Lasabro.Clients --purge` is the only command that deletes data.

## Layout

`src/` models, controllers, services, provider - `routes/` - `database/migrations` and `database/seeders` - `resources/lang` and declarations - `tests/`.

Author: Robert MAKUTA - dabani.rm@gmail.com - https://dabani.github.io
