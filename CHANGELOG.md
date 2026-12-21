# Changelog

All notable changes to LASABRO. Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versions follow [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added
- Fix Menu Parity Test

### Added
- Navigation Studio (Core, `/admin/navigation`, permission `navigation.view`; changes need `navigation.manage`): organize the menu per role. A profile selector, a keyboard- and mouse-operable tree (move, indent, outdent, hide, rename, change icon, reset), custom groups and links, roles and the organization default, and a preview of what a role sees. Adds `@dnd-kit/core` 6.3.1 and `@dnd-kit/sortable` 10.0.0, loaded only with the Studio screen. A migration (`2026_12_20_000004`) adds its entry to the Administration menu of existing installations.
- Web shell: the `rail` layout (module rail, panel, drawer on small screens, skip link), a command palette (`Ctrl`/`Cmd` + `K`), breadcrumbs, favorites and recent pages. Choose it with the organization setting `appearance.layout = rail`; the accordion sidebar stays the default. The Plugin Manager now refreshes the menu after a plugin is switched on or off.

### Added
- Web: pure navigation helpers in `@lasabro/kit` (active trail, labels, search, quick access) and a `NavigationProvider` with optimistic favorites in `@lasabro/ui/navigation`. Icon registry gains 40 icons and `ICON_NAMES`. Not used by any screen yet.

### Added
- Personal navigation API: `PUT /api/v1/me/navigation/preferences`, `PUT /api/v1/me/navigation/favorites`, `POST` and `DELETE /api/v1/me/navigation/recents`.

### Added
- Navigation administration API under `/api/v1/navigation`: profiles, the editable tree, bulk save of overrides, role assignment, the organization default, preview, and custom items. Needs `navigation.view` or `navigation.manage`. Changes are audited.

### Added
- Plugin declaration `resources/navigation.php`: a plugin creates and owns its menu items.

### Added
- `GET /api/v1/navigation`: the signed-in person's navigation tree, profile, favorites, recent pages and preferences.

### Changed
- `GET /api/v1/menu` keeps its shape and is now built by the navigation resolver: equal sort orders follow creation order, a navigation profile is honoured where one applies, and external links are left out.

## [1.0.2] - 2026-12-17

### Fixed
- LASABRO Edition name Fix.

## [1.0.1] - 2026-12-17

### Fixed
- create-lasabro: Windows quoting and composer folder; Windows CI job.
- CI: Windows job installs PHP with fileinfo
- API: update Symfony and Guzzle for new security advisories
- Framework: Patch dot env

## [1.0.0] - 2026-12-15
First stable release: the startup kit, 22 plugins and the Enterprise edition.

### Added
- **Startup kit**: `lasabro/framework` (plugin discovery, dependency resolution, activation, migrations, seeders, resource declarations, package manager) and the web kit (`@lasabro/kit`, `@lasabro/kit-react`, `@lasabro/ui`).
- **22 plugins**, each a Composer package with an optional React screen package: core, plugin-manager, approvals, rules, files, hr, attendance, leave, payroll, recruitment, projects, time-tracking, trips, procurement, billing, clients, meetings, portal, reports, service-desk, archive, compliance.
- **Plugin Manager**: install, remove and audit packages from the screen. In `web` mode these run as queued jobs with a streamed log, one at a time, rate-limited.
- **Four languages** (English, French, Kinyarwanda, Swahili) loaded per plugin and per language.
- **Starter kit**: `php artisan lasabro:edition:new` and `npm create lasabro` create a new edition (API + web) with the plugins you choose and their requirements.
- **Contracts** (`kit/contracts`): JSON Schemas for the plugin manifest and the theme tokens, and the OpenAPI description of `GET /api/v1/kit/manifest`; checked in CI.
- **Release pipeline**: split every Composer package into a read-only repository, publish the npm packages in dependency order, GitHub release from this file.

### Fixed
- Dashboard "Latest activity" no longer shows raw audit codes such as `profile.updated`: they are described in the language of the person (`activityLabel`, `activity.*` texts). `node kit/tools/audit-actions.mjs` lists any code that still lacks words.

### Changed
- Repository clean-up: patch notes of earlier bundles removed from the root, the Enterprise API README rewritten, history comments scheduled for removal with `kit/tools/clean_history_comments.py`.
