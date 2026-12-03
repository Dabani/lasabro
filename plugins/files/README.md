# Controlled files (Lasabro.Files)

Controlled file library: classification levels, versions, links, comments, legal hold, formal deletion requests, malware scanning.

> **Dependency notice:** Lasabro.Files requires **Lasabro.Core** `^1.0`. It cannot be activated unless Lasabro.Core are installed and active.

## Install

```
composer require lasabro/files
php artisan migrate
php artisan lasabro:plugin:activate Lasabro.Files
```

Upgrading an installation that already holds this module's data (it predates the plugin): `php artisan lasabro:plugin:activate Lasabro.Files --adopt` records the seeders instead of running them again.

Deactivating hides the menu and unloads the routes; data are kept. `php artisan lasabro:plugin:uninstall Lasabro.Files --purge` is the only command that deletes data.

## Layout

`src/` models, controllers, services, provider - `routes/` - `database/migrations` and `database/seeders` - `resources/lang` and declarations - `tests/`.

Author: Robert MAKUTA - dabani.rm@gmail.com - https://dabani.github.io
