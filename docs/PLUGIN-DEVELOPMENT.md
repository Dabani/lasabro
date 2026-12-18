# Writing a LASABRO plugin

A plugin is a Composer package of type `lasabro-plugin` with a manifest in `extra.lasabro`. Nomenclature: **`Lasabro.PluginName`**
(display id and manifest id), `lasabro/plugin-name` (Composer), `Lasabro\PluginName` (PHP namespace), `@lasabro/plugin-name-react` (npm).

## Folder
```
plugins/hr/
├─ composer.json
├─ src/HrServiceProvider.php
├─ routes/api.php            authenticated, tenant-scoped (middleware from config/lasabro.php)
├─ routes/public.php         open; declare throttling inside
├─ database/migrations/
├─ resources/lang/<locale>/  merged into the application's translation groups (keys do not change)
├─ resources/permissions.php navigation.php menu.php widgets.php lookups.php     declarations, one file per declared type
├─ tests/
└─ docs/
```

## composer.json
```json
{
  "name": "lasabro/hr",
  "type": "lasabro-plugin",
  "license": "MIT",
  "require": { "php": "^8.3", "lasabro/framework": "^1.0" },
  "autoload": { "psr-4": { "Lasabro\\Hr\\": "src/" } },
  "extra": { "lasabro": {
    "id": "Lasabro.Hr",
    "title": "Human Resources",
    "tier": "domain",
    "provider": "Lasabro\\Hr\\HrServiceProvider",
    "requires": { "Lasabro.Core": "^1.0", "Lasabro.Approvals": "^1.0" },
    "suggests": { "Lasabro.Leave": "leave balances in attendance" },
    "frontends": { "react": "@lasabro/hr-react" },
    "declares": ["permissions", "menu"]
  } }
}
```
* `requires` is hard: the plugin cannot be activated, and the dependency cannot be deactivated, while this is not satisfied.
  The engine states it in plain words (`Lasabro.Hr requires Lasabro.Core ^1.0 and Lasabro.Approvals ^1.0`). Put the same sentence in your README
  (or run `lasabro:plugin:docs --write`).
* `suggests` is soft. Integrate through a contract (an interface in your plugin with a null default implementation) so the plugin works alone and
  gains features when the other one is active.
* Development checkouts (`dev-main`) satisfy every constraint.

## Provider
```php
namespace Lasabro\Hr;

use Lasabro\Framework\PluginServiceProvider;

class HrServiceProvider extends PluginServiceProvider
{
    protected array $policies = [Employee::class => EmployeePolicy::class];

    protected function registerPlugin(): void { /* bind services and contracts */ }
    protected function bootPlugin(): void { /* schedule tasks, observers, listeners */ }
}
```
Migrations, routes, translations and policies that exist are loaded automatically. When to write a policy, and when a permission and a query scope are enough, is in [AUTHORIZATION.md](AUTHORIZATION.md).

## Rules a plugin follows
1. Own your controllers, models, services, policies, migrations, permissions, translations and tests.
2. Never reference another plugin's classes unless it is listed in `requires`; otherwise go through a contract.
3. Tables keep `organization_id` and the tenant scope; no ENUM or JSON columns; lookups instead.
4. Permission codes are stable forever: renaming one breaks every role that has it.
5. Deactivation hides, it never deletes. Only `lasabro:plugin:uninstall --purge` removes data.

## Navigation items (`resources/navigation.php`)
A plugin declares its menu items as positional lists and adds `"navigation"` to `extra.lasabro.declares`:

```php
<?php

// [code, parent code|null, icon, route|null, permission|null, sort order, description key (optional)]
return [
    ['people',               null,     'IconUsersGroup', null,             null,            40],
    ['people.employees',     'people', 'IconUsers',      '/hr/employees',  'employee.view', 1],
    ['people.my_employment', 'people', 'IconUser',       '/me/employment', 'hr.self.view',  5],
];
```

* A row with a route is a link; a row without one is a group. The label is the web translation key `menu.<code>`.
* The menu has at most three levels, and a link has no children.
* A parent is a code from the same file, or one that already exists.
* Activation stops with a message naming the entry when the file is wrong. An unknown permission is an error.
* Order matters in `declares`: put `navigation` after `permissions`, and after whatever creates a parent it refers to.
* Activating again updates the rows. A row made by a seeder is taken over; a row of another plugin is refused.
* Do not list the same code in `menu.php` and `navigation.php`. When a plugin moves to `navigation.php`, remove its
  `menu.php` and the menu part of its seeders in the same change, then run `php artisan lasabro:plugin:activate <Plugin.Id>`
  on existing installations.
