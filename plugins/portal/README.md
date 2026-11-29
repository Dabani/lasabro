# Client portal (Lasabro.Portal)

Separate sign-in for external clients with two-factor authentication, and the screens through which they follow projects, files and invoices.

> **Dependency notice:** Lasabro.Portal requires **Lasabro.Core** `^1.0`, **Lasabro.Clients** `^1.0`, **Lasabro.Files** `^1.0`, **Lasabro.Billing** `^1.0`, **Lasabro.Projects** `^1.0`, **Lasabro.Hr** `^1.0`. It cannot be activated unless Lasabro.Core, Lasabro.Clients, Lasabro.Files, Lasabro.Billing, Lasabro.Projects, Lasabro.Hr are installed and active.

## Install

```
composer require lasabro/portal
php artisan migrate
php artisan lasabro:plugin:activate Lasabro.Portal
```

Upgrading an installation that already holds this module's data (it predates the plugin): `php artisan lasabro:plugin:activate Lasabro.Portal --adopt` records the seeders instead of running them again.

Deactivating hides the menu and unloads the routes; data are kept. `php artisan lasabro:plugin:uninstall Lasabro.Portal --purge` is the only command that deletes data.

## Layout

`src/` models, controllers, services, provider - `routes/` - `database/migrations` and `database/seeders` - `resources/lang` and declarations - `tests/`.

Author: Robert MAKUTA - dabani.rm@gmail.com - https://dabani.github.io
