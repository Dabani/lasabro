# Recruitment (Lasabro.Recruitment)

Workforce requisitions with approval, vacancies, applicants, interviews, offers with PDF letters, applicant selection and onboarding.

> **Dependency notice:** Lasabro.Recruitment requires **Lasabro.Core** `^1.0`, **Lasabro.Approvals** `^1.0`, **Lasabro.Hr** `^1.0`. It cannot be activated unless Lasabro.Core, Lasabro.Approvals, Lasabro.Hr are installed and active.

## Install

```
composer require lasabro/recruitment
php artisan migrate
php artisan lasabro:plugin:activate Lasabro.Recruitment
```

Upgrading an installation that already holds this module's data (it predates the plugin): `php artisan lasabro:plugin:activate Lasabro.Recruitment --adopt` records the seeders instead of running them again.

Deactivating hides the menu and unloads the routes; data are kept. `php artisan lasabro:plugin:uninstall Lasabro.Recruitment --purge` is the only command that deletes data.

## Layout

`src/` models, controllers, services, provider - `routes/` - `database/migrations` and `database/seeders` - `resources/lang` and declarations - `tests/`.

Author: Robert MAKUTA - dabani.rm@gmail.com - https://dabani.github.io
