# Meetings and events (Lasabro.Meetings)

Meetings with rooms, agendas, invitations, attendance, minutes, follow-ups, online sessions with chat and polls, and events with registration and expenses.

> **Dependency notice:** Lasabro.Meetings requires **Lasabro.Core** `^1.0`, **Lasabro.Approvals** `^1.0`, **Lasabro.Files** `^1.0`, **Lasabro.Hr** `^1.0`, **Lasabro.Projects** `^1.0`, **Lasabro.Compliance** `^1.0`, **Lasabro.Attendance** `^1.0`. It cannot be activated unless Lasabro.Core, Lasabro.Approvals, Lasabro.Files, Lasabro.Hr, Lasabro.Projects, Lasabro.Compliance, Lasabro.Attendance are installed and active.

## Install

```
composer require lasabro/meetings
php artisan migrate
php artisan lasabro:plugin:activate Lasabro.Meetings
```

Upgrading an installation that already holds this module's data (it predates the plugin): `php artisan lasabro:plugin:activate Lasabro.Meetings --adopt` records the seeders instead of running them again.

Deactivating hides the menu and unloads the routes; data are kept. `php artisan lasabro:plugin:uninstall Lasabro.Meetings --purge` is the only command that deletes data.

## Layout

`src/` models, controllers, services, provider - `routes/` - `database/migrations` and `database/seeders` - `resources/lang` and declarations - `tests/`.

Author: Robert MAKUTA - dabani.rm@gmail.com - https://dabani.github.io
