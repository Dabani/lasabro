# Starter kit: creating an edition

An **edition** is an application (API + web) that activates a chosen set of plugins under its own name and theme. `kit/starter` is the template; two tools use it and produce the same result.

| You are | Use | Depends on |
|---|---|---|
| inside a LASABRO checkout | `php artisan lasabro:edition:new "LASABRO Sports" --plugins=hr,leave` (run in `editions/enterprise/api`) | the checkout (Composer path repositories, npm workspaces `*`) |
| anywhere else | `npm create lasabro@latest my-sports -- --plugins hr,leave` | the published packages (`^1.0`) |

The edition name accepts letters, digits, spaces, dots and dashes (quotes typed around it are ignored); it is written into `.env`, PHP, TypeScript and HTML files, so quotes, apostrophes and other symbols inside it are refused with a message.

Options common to both: `--id`, `--plugins`, `--primary`, `--secondary`, `--no-skeleton`, `--force`, `--list` (the plugins and what each requires). `core` and `plugin-manager` are always included, and every plugin's requirements are added (`hr` brings `approvals`, `payroll` brings `attendance` and `hr`).

## What is created

```
<edition>/
  api/   Laravel skeleton (composer create-project laravel/laravel) + the edition's composer.json (framework + plugins),
         .env lines (LASABRO_*), config/edition.php, database/seeders/EditionSeeder.php
  web/   Vite + React shell copied from the Enterprise edition, package.json listing the plugins' screen packages
```

Then:

```bash
cd api && composer update && php artisan key:generate
php artisan migrate
php artisan lasabro:plugin:activate --all
php artisan db:seed --class=EditionSeeder      # first organization and administrator (password: LASABRO_ADMIN_PASSWORD, or generated and shown once)
cd ../web && npm install && npm run plugins:sync && npm run dev
```

## Keeping the starter true

`kit/starter/web` is not edited by hand except `src/App.tsx` and `src/plugins.generated.ts`: the other files are copies of `editions/enterprise/web`, made by `node kit/tools/build-starter.mjs`. CI runs it with `--check` and fails on drift, so after changing the Enterprise shell run the script and commit the result. `starter.json` carries the plugin catalogue read from each plugin's `composer.json`.

The PHP scaffolder (`kit/framework/src/Support/EditionScaffolder.php`) and the Node one (`kit/create-lasabro/src/scaffold.mjs`) implement the same rules and have the same test cases; change both together.

## Token rules

Files ending in `.stub` have `{{edition_name}}`, `{{edition_id}}`, `{{edition_domain}}`, `{{package_name}}`, `{{primary}}`, `{{secondary}}` and `{{year}}` replaced and lose the suffix. A file name starting with `_` gets a dot (`_gitignore`, `_env.example`). Other files are copied as they are.
