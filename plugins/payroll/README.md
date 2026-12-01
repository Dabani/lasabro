# Payroll (Lasabro.Payroll)

Pay schemes and components, tax brackets, payroll runs with locks and approval, payslips with self-service, bank, declaration and journal exports.

> **Dependency notice:** Lasabro.Payroll requires **Lasabro.Core** `^1.0`, **Lasabro.Attendance** `^1.0`, **Lasabro.Hr** `^1.0`. It cannot be activated unless Lasabro.Core, Lasabro.Attendance, Lasabro.Hr are installed and active.

## Install

```
composer require lasabro/payroll
php artisan migrate
php artisan lasabro:plugin:activate Lasabro.Payroll
```

Upgrading an installation that already holds this module's data (it predates the plugin): `php artisan lasabro:plugin:activate Lasabro.Payroll --adopt` records the seeders instead of running them again.

Deactivating hides the menu and unloads the routes; data are kept. `php artisan lasabro:plugin:uninstall Lasabro.Payroll --purge` is the only command that deletes data.

## Layout

`src/` models, controllers, services, provider - `routes/` - `database/migrations` and `database/seeders` - `resources/lang` and declarations - `tests/`.

Author: Robert MAKUTA - dabani.rm@gmail.com - https://dabani.github.io
