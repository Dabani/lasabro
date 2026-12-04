# Compliance (Lasabro.Compliance)

Legal and regulatory obligations calendar, backup register, training, audits with findings and management reports.

> **Dependency notice:** Lasabro.Compliance requires **Lasabro.Core** `^1.0`, **Lasabro.Files** `^1.0`. It cannot be activated unless Lasabro.Core, Lasabro.Files are installed and active.
>
> Optional: with **Lasabro.Reports** installed and active, this plugin adds its reports to the report hub; without it everything else keeps working.

## Install

```
composer require lasabro/compliance
php artisan migrate
php artisan lasabro:plugin:activate Lasabro.Compliance
```

Upgrading an installation that already holds this module's data (it predates the plugin): `php artisan lasabro:plugin:activate Lasabro.Compliance --adopt` records the seeders instead of running them again.

Deactivating hides the menu and unloads the routes; data are kept. `php artisan lasabro:plugin:uninstall Lasabro.Compliance --purge` is the only command that deletes data.

## Layout

`src/` models, controllers, services, provider - `routes/` - `database/migrations` and `database/seeders` - `resources/lang` and declarations - `tests/`.

Author: Robert MAKUTA - dabani.rm@gmail.com - https://dabani.github.io
