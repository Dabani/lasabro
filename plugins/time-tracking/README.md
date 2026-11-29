# Time tracking (Lasabro.TimeTracking)

Timers and manual time entries, weekly timesheets with approval, rate cards and time reports.

> **Dependency notice:** Lasabro.TimeTracking requires **Lasabro.Core** `^1.0`, **Lasabro.Approvals** `^1.0`, **Lasabro.Hr** `^1.0`, **Lasabro.Projects** `^1.0`. It cannot be activated unless Lasabro.Core, Lasabro.Approvals, Lasabro.Hr, Lasabro.Projects are installed and active.

## Install

```
composer require lasabro/time-tracking
php artisan migrate
php artisan lasabro:plugin:activate Lasabro.TimeTracking
```

Upgrading an installation that already holds this module's data (it predates the plugin): `php artisan lasabro:plugin:activate Lasabro.TimeTracking --adopt` records the seeders instead of running them again.

Deactivating hides the menu and unloads the routes; data are kept. `php artisan lasabro:plugin:uninstall Lasabro.TimeTracking --purge` is the only command that deletes data.

## Layout

`src/` models, controllers, services, provider - `routes/` - `database/migrations` and `database/seeders` - `resources/lang` and declarations - `tests/`.

Author: Robert MAKUTA - dabani.rm@gmail.com - https://dabani.github.io
