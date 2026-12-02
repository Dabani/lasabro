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
| `web` | the screen may run composer/npm too (argument arrays, no shell, allow-listed vendors, time limit, audit-logged). Use only with a deployment pipeline that justifies it |
| `disabled` | nothing runs, the command line included |
| `LASABRO_WEB_PATH` | folder of the web application for npm operations (`../web` in the monorepo) |
| `LASABRO_PACKAGE_THIRD_PARTY` | `true` accepts packages outside `lasabro/*` and `@lasabro/*` (off by default) |
| `LASABRO_COMPOSER_BIN`, `LASABRO_NPM_BIN` | paths of the binaries when they are not on the PATH of the web server user |

Running composer from a web request needs a writable `vendor/` and `composer.json`, a long PHP time limit and a user with network access: usually a sign it should be a deployment step instead.

## Existing installation
After `composer update` and `php artisan migrate`:
```
php artisan db:seed --class="Lasabro\PluginManager\Database\Seeders\PluginManagerSeeder"      # permissions, menu entry, administrator grants
php artisan lasabro:plugin:activate Lasabro.PluginManager --adopt
```
## Translations
Screen texts live in `src/i18n/features/plugins.ts` (a feature file: the loader now reads `src/i18n/features/*.ts` next to the numbered bundles, and a test checks that all four languages have the same keys and placeholders). Kinyarwanda and Swahili texts need native review.
