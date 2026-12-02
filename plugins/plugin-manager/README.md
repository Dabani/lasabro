# Plugin Manager (Lasabro.PluginManager)

Manage the plugins of a LASABRO installation from the application: see every plugin with its state, version and the **dependency notice**, activate it (with what it requires),
deactivate it (with what requires it), install and uninstall it, and read its history. Optionally add and remove plugin packages with composer and npm.

> **Dependency notice:** Lasabro.PluginManager requires **Lasabro.Core** `^1.0`. It cannot be activated unless Lasabro.Core is installed and active.

## Safety
* Permissions `plugins.view`, `plugins.manage`, `plugins.install`: granted to the administrator role only.
* The manager can never be switched off or removed from its own screen. Purging data needs the plugin id typed as confirmation.
* Every change is written to the audit log and to the plugin's history.
* **Package operations from the screen are off by default** (`LASABRO_PACKAGE_MANAGER=cli`): running composer from a web request is an attack surface. With `web` they run through
  an argument-array process (no shell), only for allow-listed vendors (`lasabro/*`, `@lasabro/*`) unless `LASABRO_PACKAGE_THIRD_PARTY=true`. `disabled` stops everything, the command line included.
  By default the screen shows the command to run on the server.

## API (prefix `api/v1`)
`GET plugins` - `GET plugins/{id}` - `POST plugins/{id}/install|activate|deactivate|uninstall` - `POST plugins/discover` -
`POST plugins/{id}/remove` and `POST plugins/packages/install|audit` (package operations).

## Command line (framework)
`lasabro:plugin:list|info|install|activate|deactivate|uninstall|discover|docs`, `lasabro:plugin:require <package> [--activate] [--adopt] [--web]`,
`lasabro:plugin:remove <id> [--purge] [--web]`, `lasabro:package:add|remove|list|audit composer|npm ...`.

Author: Robert MAKUTA - dabani.rm@gmail.com - https://dabani.github.io
