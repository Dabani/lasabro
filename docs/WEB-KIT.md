# LASABRO web kit

Two npm packages and one API document make the frontend modular and replaceable.

| Piece | What it is |
|---|---|
| `GET /api/v1/kit/manifest` | Language-neutral JSON: `{ authenticated, edition, plugins[], theme }`. Any frontend (React, Vue, Angular, Flutter) reads it. The plugin list is sent to signed-in users only |
| `@lasabro/kit` (`kit/web-core`) | Plain TypeScript, no UI framework: plugin registry, manifest parser, theme tokens, permission helper, registry generator |
| `@lasabro/kit-react` (`kit/web-react`) | React + Mantine adapter: `KitProvider`, `Slot`, `useKit`, `useWidgetComponent`, `buildMantineTheme` |

## What a web plugin contributes
```ts
import { definePlugin } from '@lasabro/kit';
import { lazy } from 'react';

export default definePlugin({
  id: 'Lasabro.Hr',                       // must match the API plugin; mounted only while it is ACTIVE
  routes: [
    { path: '/hr/employees', permission: 'employee.view', component: lazy(() => import('./pages/EmployeesPage')) },
  ],
  slots: {                                 // partials: components dropped into named extension points
    'header.right': [{ id: 'hr-clock', order: 20, permission: 'hr.attendance.clock', component: ClockButton }],
  },
  widgets: { hr_headcount: HeadcountWidget },   // dashboard widget code (declared by the server) => component
});
```
Built-in slots: `header.left`, `header.right`, `sidebar.top`, `sidebar.bottom`, `page.header`, `page.footer`, `dashboard.widgets`,
`profile.tabs`, `login.aside`. Plugins may define their own (`hr.employee.tabs`). A contribution that throws renders nothing and is logged;
it never takes the shell down.

The package.json of a web plugin declares it, so the host can find it:
```json
{ "name": "@lasabro/hr-react", "lasabro": { "plugin": "Lasabro.Hr", "frontend": "react" } }
```
`npm run plugins:sync` (the `lasabro-web-sync` command; Node 22.18 or newer) lists the installed web plugins and writes
`src/plugins.generated.ts` with static imports (what Vite needs to split code). A deactivated plugin is not mounted and its lazy chunks are never downloaded.
Two plugins claiming the same route path, widget code or slot id stop the app with a message naming both.

## Theme and layout
Tokens: `primary`, `secondary`, `fontFamily`, `radius`, `layout`, `navbarWidth`, `headerHeight`.
Presets: **`lasabro`** (default, logo green `#177306`, accent `#731706`) and **`cops-classic`** (the previous blue/green, byte-identical ramps).
The server chooses the preset and may override tokens, in this order of precedence:
1. organization settings `appearance.preset`, `appearance.primary`, `appearance.secondary`, `appearance.font_family`, `appearance.radius`,
   `appearance.layout`, `appearance.navbar_width`, `appearance.header_height` (empty or 0 = use the preset);
2. the env default `LASABRO_THEME_PRESET` of the API;
3. the built-in default (`lasabro`).
The client validates every value again (colours are `#rrggbb`, widths are clamped, font names cannot contain CSS syntax).
`cssVariables()` exposes the same tokens as `--lasabro-*` custom properties for non-Mantine shells.

Layouts are registered by id in `src/layouts/index.ts` (`sidebar` and `rail`); the token `layout` selects one. A well-formed id nobody registered falls back to `sidebar`; a malformed value is ignored and the preset's layout (`rail`) is used. See [NAVIGATION.md](NAVIGATION.md).

* `sidebar`: the accordion sidebar fed by `GET /api/v1/menu`. It was the default until 1.0 and is the documented rollback: set the organization setting `appearance.layout` to `sidebar`.
* `rail` (the default of both presets): a 72 px strip of module icons plus a panel listing the selected module's destinations, fed by `GET /api/v1/navigation`. Below the `md` breakpoint both give way to a drawer. The panel can be collapsed per user; when collapsed, choosing a module opens it as an overlay. Select it with the organization setting `appearance.layout = rail`; set it back to `sidebar` to roll back.
* Both layouts share `ShellHeader` (`src/components/ShellHeader.tsx`). The `rail` layout renders the slot `sidebar.top` above the rail (it was declared but never rendered by `sidebar`) and `sidebar.bottom` at the bottom of the docked panel (not of the overlay).
* The `rail` layout also mounts a command palette (`Ctrl`/`Cmd` + `K` from anywhere, or the header search button; it searches only the pages of the user's own resolved navigation), breadcrumbs above the page, and records each page visited in the user's recent list. After a plugin is activated or deactivated the Plugin Manager refreshes both `['navigation']` and `['menu']` (`invalidateNavigation` from `@lasabro/ui/navigation`).
* The components live in `@lasabro/ui/navigation` (`NavigationProvider`, `NavRail`, `NavPanel`, `NavDrawer`, `QuickAccess`, `CommandPalette`, `NavBreadcrumbs`), the pure logic in `@lasabro/kit` (`navigation.ts`). Shell texts are the `nav.*` keys of `src/i18n/features/app.ts`.

## One web package per plugin, one shared UI package
The screens of every plugin live in the plugin, next to its PHP:

```
plugins/hr/
├─ src/ ...                      the PHP plugin
└─ web/react/                    @lasabro/hr-react
   ├─ package.json               "lasabro": { "plugin": "Lasabro.Hr", "frontend": "react" }
   └─ src/
      ├─ index.ts                definePlugin({ id, routes, slots, widgets }) with lazy pages
      ├─ pages/  components/  lib/   the screens and what only they use (their tests sit beside them)
kit/ui/                          @lasabro/ui: what several plugins share
   └─ src/api/client, auth/AuthContext, lib/*, components/* (PageHeader, DataList, StatusBadge, ...), types
editions/enterprise/web/         the shell: layouts, sidebar, login, portal, translations, and the list of web plugins it uses
```
Rules the packages follow, checked by `kit/tools/check-web.py`:
* a web plugin imports `@lasabro/ui/...`, `@lasabro/kit` and `@lasabro/kit-react`, its own files, and libraries; **never the edition (`@/...`) and never another plugin's web package**;
* a screen that needs something from another plugin gets it through a **slot** (for example the billing tab of a project is the slot `project.detail.billing`, filled by `@lasabro/billing-react`), never by importing it;
* the shell (layout, sidebar) fills the same way: the timer is contributed to `header.tools`, the support chat to `shell.floating`.

**A plugin's screens appear only when the server reports the plugin active** (`GET /api/v1/kit/manifest`). On an existing installation, check `php artisan lasabro:plugin:list` and run `php artisan lasabro:plugin:activate --all --adopt` once (it records the state and seeds nothing). With no active plugin the application shows a notice with that command instead of an empty screen.

Adding a plugin's screens to an edition: `npm install @lasabro/<plugin>-react` (or add it to the edition's `package.json`), then `npm run plugins:sync`. Making a plugin's screens: create `web/react` as above and give the plugin's `composer.json` `"frontends": { "react": "@lasabro/<plugin>-react" }`.

## Translations travel with the plugin
Texts are flat keys (`leave.status.approved`) in four languages. Each web package keeps its own in `src/i18n/<name>.ts`:

```ts
type D = Record<string, string>;
const en: D = { 'leave.title': 'Leave' };
const fr: D = { 'leave.title': 'Congés' };
const rw: D = { 'leave.title': '…' };   // rw / sw: have native speakers review them
const sw: D = { 'leave.title': '…' };
export default { en, fr, rw, sw };
```
and lists the file in its `package.json` (`"lasabro": { "plugin": "...", "frontend": "react", "i18n": ["./i18n/leave"] }`, with `"./i18n/*": "./src/i18n/*.ts"` in `exports`). `npm run plugins:sync` writes the loaders into `plugins.generated.ts`; each language is its own chunk and is fetched only when somebody uses it. Texts several plugins need go in `@lasabro/ui` (`kit/ui/src/i18n/common.ts`); the edition keeps only its own shell texts (`src/i18n/en.ts` ... and `features/app.ts`).

`src/i18n/translations.test.ts` checks every translation file: no empty text, the same `{{placeholders}}` in every language, no key English lacks, and no missing translation except those recorded in `src/i18n/known-gaps.json` (159 texts per language that were never translated: delete a line there once the text is translated). Texts the screens build at run time (`t(`leave.status.${s}`)`) are listed in the package's `src/i18n/required.test.ts`, because searching the code for the whole key cannot find them.

## For an existing COPS installation
Set `LASABRO_THEME_PRESET=cops-classic` in the API `.env` to keep the previous colours. Nothing else changes visually: all slots are empty until a plugin fills them.
