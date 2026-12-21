# Core (Lasabro.Core)

Organizations and tenancy, users, invitations, roles and permissions, departments and locations, lookups, settings, audit log, notifications, menu, dashboard, health and the kit manifest: what every LASABRO edition needs.

> **Dependency notice:** Lasabro.Core requires nothing. It cannot be activated unless no other plugin are installed and active.

## Install

```
composer require lasabro/core
php artisan migrate
php artisan lasabro:plugin:activate Lasabro.Core
```

Upgrading an installation that already holds this module's data (it predates the plugin): `php artisan lasabro:plugin:activate Lasabro.Core --adopt` records the seeders instead of running them again.

Deactivating hides the menu and unloads the routes; data are kept. `php artisan lasabro:plugin:uninstall Lasabro.Core --purge` is the only command that deletes data.

## Navigation Studio

`@lasabro/core-react` ships Navigation Studio at `/admin/navigation` (`src/pages/NavigationStudioPage.tsx`, helpers in `src/navigation-studio/`). It edits navigation profiles through the `/api/v1/navigation` endpoints: moving, hiding, renaming and re-iconing items per profile, custom groups and links, role assignment, the organization default, and a preview by role. The tree rules (three levels, a node is a group or a link) live in `treeOps.ts` and are the same for keyboard, menu and drag-and-drop; the server stays the authority. Hiding an item never changes what a role may do.

## Layout

`src/` models, controllers, services, provider - `routes/` - `database/migrations` and `database/seeders` - `resources/lang` and declarations - `tests/`.

Author: Robert MAKUTA - dabani.rm@gmail.com - https://dabani.github.io
