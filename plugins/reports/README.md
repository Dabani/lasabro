# Reports (Lasabro.Reports)

Report hub: catalogue, period filters, charts, CSV and XLSX export and audit of every view. Other plugins contribute reports through the ReportProvider contract.

> **Dependency notice:** Lasabro.Reports requires **Lasabro.Core** `^1.0`. It cannot be activated unless Lasabro.Core are installed and active.

## Works better with

- **Lasabro.ServiceDesk**: adds the service desk and asset reports
- **Lasabro.Archive**: adds the archive report
- **Lasabro.Compliance**: adds the compliance and training reports

## Install

```
composer require lasabro/reports
php artisan migrate
php artisan lasabro:plugin:activate Lasabro.Reports
```

Upgrading an installation that already holds this module's data (it predates the plugin): `php artisan lasabro:plugin:activate Lasabro.Reports --adopt` records the seeders instead of running them again.

Deactivating hides the menu and unloads the routes; data are kept. `php artisan lasabro:plugin:uninstall Lasabro.Reports --purge` is the only command that deletes data.

## Layout

`src/` models, controllers, services, provider - `routes/` - `database/migrations` and `database/seeders` - `resources/lang` and declarations - `tests/`.

Author: Robert MAKUTA - dabani.rm@gmail.com - https://dabani.github.io
