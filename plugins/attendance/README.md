# Attendance (Lasabro.Attendance)

Clocking from web, kiosk and imports, shifts and schedules, holidays, corrections with approval, day validation and the daily absence close; exposes the leave lookup contract.

> **Dependency notice:** Lasabro.Attendance requires **Lasabro.Core** `^1.0`, **Lasabro.Approvals** `^1.0`, **Lasabro.Hr** `^1.0`. It cannot be activated unless Lasabro.Core, Lasabro.Approvals, Lasabro.Hr are installed and active.

## Install

```
composer require lasabro/attendance
php artisan migrate
php artisan lasabro:plugin:activate Lasabro.Attendance
```

Upgrading an installation that already holds this module's data (it predates the plugin): `php artisan lasabro:plugin:activate Lasabro.Attendance --adopt` records the seeders instead of running them again.

Deactivating hides the menu and unloads the routes; data are kept. `php artisan lasabro:plugin:uninstall Lasabro.Attendance --purge` is the only command that deletes data.

## Layout

`src/` models, controllers, services, provider - `routes/` - `database/migrations` and `database/seeders` - `resources/lang` and declarations - `tests/`.

Author: Robert MAKUTA - dabani.rm@gmail.com - https://dabani.github.io
