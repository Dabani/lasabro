# Service desk and IT operations (Lasabro.ServiceDesk)

Support cases with SLA, comments and the support chat with its bot; IT assets, equipment movements with approval, the access register, and security incidents with SLA timers.

> **Dependency notice:** Lasabro.ServiceDesk requires **Lasabro.Core** `^1.0`, **Lasabro.Files** `^1.0`. It cannot be activated unless Lasabro.Core, Lasabro.Files are installed and active.
>
> Optional: with **Lasabro.Reports** installed and active, this plugin adds its reports to the report hub; without it everything else keeps working.

## Install

```
composer require lasabro/service-desk
php artisan migrate
php artisan lasabro:plugin:activate Lasabro.ServiceDesk
```

Upgrading an installation that already holds this module's data (it predates the plugin): `php artisan lasabro:plugin:activate Lasabro.ServiceDesk --adopt` records the seeders instead of running them again.

Deactivating hides the menu and unloads the routes; data are kept. `php artisan lasabro:plugin:uninstall Lasabro.ServiceDesk --purge` is the only command that deletes data.

## Layout

`src/` models, controllers, services, provider - `routes/` - `database/migrations` and `database/seeders` - `resources/lang` and declarations - `tests/`.

Author: Robert MAKUTA - dabani.rm@gmail.com - https://dabani.github.io
