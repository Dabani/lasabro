# Billing (Lasabro.Billing)

Invoices from approved time and fixed fees, payments, credit notes, tax rates, PDF documents and overdue reminders.

> **Dependency notice:** Lasabro.Billing requires **Lasabro.Core** `^1.0`, **Lasabro.Approvals** `^1.0`, **Lasabro.Clients** `^1.0`, **Lasabro.Rules** `^1.0`, **Lasabro.Projects** `^1.0`, **Lasabro.TimeTracking** `^1.0`, **Lasabro.Hr** `^1.0`. It cannot be activated unless Lasabro.Core, Lasabro.Approvals, Lasabro.Clients, Lasabro.Rules, Lasabro.Projects, Lasabro.TimeTracking, Lasabro.Hr are installed and active.

## Install

```
composer require lasabro/billing
php artisan migrate
php artisan lasabro:plugin:activate Lasabro.Billing
```

Upgrading an installation that already holds this module's data (it predates the plugin): `php artisan lasabro:plugin:activate Lasabro.Billing --adopt` records the seeders instead of running them again.

Deactivating hides the menu and unloads the routes; data are kept. `php artisan lasabro:plugin:uninstall Lasabro.Billing --purge` is the only command that deletes data.

## Layout

`src/` models, controllers, services, provider - `routes/` - `database/migrations` and `database/seeders` - `resources/lang` and declarations - `tests/`.

Author: Robert MAKUTA - dabani.rm@gmail.com - https://dabani.github.io
