# Approvals (Lasabro.Approvals)

Approval engine: flows with ordered steps, requests, decisions that are never edited, delegations, escalation and outcome handlers other plugins register.

> **Dependency notice:** Lasabro.Approvals requires **Lasabro.Core** `^1.0`. It cannot be activated unless Lasabro.Core are installed and active.

## Install

```
composer require lasabro/approvals
php artisan migrate
php artisan lasabro:plugin:activate Lasabro.Approvals
```

Upgrading an installation that already holds this module's data (it predates the plugin): `php artisan lasabro:plugin:activate Lasabro.Approvals --adopt` records the seeders instead of running them again.

Deactivating hides the menu and unloads the routes; data are kept. `php artisan lasabro:plugin:uninstall Lasabro.Approvals --purge` is the only command that deletes data.

## Layout

`src/` models, controllers, services, provider - `routes/` - `database/migrations` and `database/seeders` - `resources/lang` and declarations - `tests/`.

Author: Robert MAKUTA - dabani.rm@gmail.com - https://dabani.github.io
