# Human resources (Lasabro.Hr)

Employee master data, positions and grades, employment history with approved changes and effective dates, performance reviews, career paths and HR reminders.

> **Dependency notice:** Lasabro.Hr requires **Lasabro.Core** `^1.0`, **Lasabro.Approvals** `^1.0`. It cannot be activated unless Lasabro.Core, Lasabro.Approvals are installed and active.

## Install

```
composer require lasabro/hr
php artisan migrate
php artisan lasabro:plugin:activate Lasabro.Hr
```

Upgrading an installation that already holds this module's data (it predates the plugin): `php artisan lasabro:plugin:activate Lasabro.Hr --adopt` records the seeders instead of running them again.

Deactivating hides the menu and unloads the routes; data are kept. `php artisan lasabro:plugin:uninstall Lasabro.Hr --purge` is the only command that deletes data.

## Layout

`src/` models, controllers, services, provider - `routes/` - `database/migrations` and `database/seeders` - `resources/lang` and declarations - `tests/`.

Author: Robert MAKUTA - dabani.rm@gmail.com - https://dabani.github.io
