# Plugin Manager and package manager

## From the command line
```
php artisan lasabro:plugin:list                       # every plugin: state, version, tier, requirements
php artisan lasabro:plugin:info Lasabro.Payroll       # details and the dependency notice
php artisan lasabro:plugin:activate Lasabro.Payroll --with-dependencies [--adopt]
php artisan lasabro:plugin:deactivate Lasabro.Hr --cascade

php artisan lasabro:plugin:require lasabro/hr --activate [--web]      # composer require + migrate + discover (+ activate, + npm package and registry)
php artisan lasabro:plugin:remove Lasabro.Hr [--purge] [--web]         # deactivate + uninstall + composer remove (data kept unless --purge)

php artisan lasabro:package:add composer lasabro/hr:^1.0               # composer or npm, allow-listed vendors only
php artisan lasabro:package:add npm @lasabro/hr-react
php artisan lasabro:package:remove composer lasabro/hr
php artisan lasabro:package:list composer|npm
php artisan lasabro:package:audit composer|npm
```
Follow-up steps of `plugin:require` run in fresh PHP processes, because the process that ran composer has not loaded the new package.

## From the screen (`/admin/plugins`)
Permissions `plugins.view` (see), `plugins.manage` (install, activate, deactivate, uninstall), `plugins.install` (package operations). Only the administrator role gets them.
The list shows each plugin's state and every requirement with its status (ok, inactive, missing, wrong version); a blocked action is disabled and its reason is shown.
Activation offers "with dependencies", deactivation offers "with dependents"; deleting data requires typing the plugin id. The Plugin Manager itself can never be switched off here.

## Configuration (`config/lasabro.php`, `.env`)
| Setting | Meaning |
|---|---|
| `LASABRO_PACKAGE_MANAGER` = `cli` (default) | package operations only on the command line; the screen shows the command to run on the server |
| `web` | the screen may run composer/npm too (argument arrays, no shell, allow-listed vendors, time limit, audit-logged), **as a queued job** (see below). Use only with a deployment pipeline that justifies it |
| `disabled` | nothing runs, the command line included |
| `LASABRO_WEB_PATH` | folder of the web application for npm operations (`../web` in the monorepo) |
| `LASABRO_PACKAGE_THIRD_PARTY` | `true` accepts packages outside `lasabro/*` and `@lasabro/*` (off by default) |
| `LASABRO_COMPOSER_BIN`, `LASABRO_NPM_BIN` | paths of the binaries when they are not on the PATH of the web server user |

Running composer from the screen needs a writable `vendor/` and `composer.json`, a user with network access and a long time limit: usually a sign it should be a deployment step instead.

### Package operations from the screen (web mode)
Installing or removing a package takes minutes, so it never runs inside the web request:
1. `POST /plugins/packages/install` and `POST /plugins/{id}/remove` check the permission `plugins.install`, the vendor allow-list and the confirmation, record an **operation** (`lasabro_plugin_operations`), write the audit entry (`plugin.package_requested`, `plugin.package_removal_requested`, with the person and the operation) and answer **202** with the operation.
2. A **queue worker** runs it (`php artisan queue:work`; the default `QUEUE_CONNECTION=database` needs one). Each step is written to the operation's log as it begins and ends (`▶ composer require ...`, `✔ ...`, `✘ ...` with the output of a failed step). With `QUEUE_CONNECTION=sync` it runs at once inside the request: fine for a test, not for production.
3. The screen opens a drawer that polls `GET /plugins/operations/{id}?after=N` once a second and shows only the new lines; `GET /plugins/operations` lists the last 20.
4. **One operation at a time**: starting a second one answers 409. An operation that has not finished after two hours is closed as failed (the worker died) and no longer blocks. Starting operations is limited to **6 requests a minute per person**.
5. If nothing starts within a few seconds the drawer tells you that a queue worker must be running.
The command line (`lasabro:plugin:require` / `remove`) is unchanged and runs in the foreground.

## Existing installation
After `composer update` and `php artisan migrate`:
```
php artisan db:seed --class="Lasabro\PluginManager\Database\Seeders\PluginManagerSeeder"      # permissions, menu entry, administrator grants
php artisan lasabro:plugin:activate Lasabro.PluginManager --adopt
```
## Translations
Screen texts live in `src/i18n/features/plugins.ts` (a feature file: the loader now reads `src/i18n/features/*.ts` next to the numbered bundles, and a test checks that all four languages have the same keys and placeholders). Kinyarwanda and Swahili texts need native review.
