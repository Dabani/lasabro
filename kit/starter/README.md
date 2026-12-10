# LASABRO starter

The template of a new edition: a Laravel API (the skeleton comes from `composer create-project laravel/laravel`, this folder adds the LASABRO parts) and a React web shell.

| Path | Becomes |
|---|---|
| `api/_env.edition` | lines appended to the API's `.env.example` and `.env` |
| `api/config/edition.php.stub`, `api/database/seeders/*.stub` | the edition's first organization and administrator |
| `web/**` | the web application (`*.stub` files and `package.base.json` get the edition's name, colours and plugins) |
| `starter.json` | token list, default plugins and the plugin catalogue (generated) |

Files ending in `.stub` have `{{tokens}}` replaced and lose the suffix; `_gitignore` and `_env*` lose the underscore-prefix dot rule (`_x` becomes `.x`). Everything under `web/` that is not a stub is copied from `editions/enterprise/web` by `kit/tools/build-starter.mjs`: never edit those copies, edit the Enterprise file and rebuild (CI fails on drift). Use it with `php artisan lasabro:edition:new` (inside this monorepo) or `npm create lasabro` (anywhere); see docs/STARTER-KIT.md.
