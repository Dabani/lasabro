# Navigation

How the menu works in LASABRO 1.1: what administrators can change, what people see, and what a plugin author declares. For the code
of the web shell see [WEB-KIT.md](WEB-KIT.md); for declarations see [PLUGIN-DEVELOPMENT.md](PLUGIN-DEVELOPMENT.md).

The short version: plugins **declare** menu items; the system navigation is what the plugins declare. An organization can build
**profiles** on top of it (hide, rename, re-icon, move, add its own groups and links), give each role a profile, and pick a default.
Nothing an administrator does changes what the plugins declared, and **hiding an item never changes who may use a page**.

## Administrator guide

### Where
**Administration › System › Navigation Studio** (`/admin/navigation`).

| Permission | Lets you |
|---|---|
| `navigation.view` | Open the Studio, look at profiles, preview a role. |
| `navigation.manage` | Create, change and delete profiles and custom links, assign roles, set the default. |

Both are given to the `admin` role and to no other role. Without `navigation.manage` the Studio is read-only.

### The pieces
* **System navigation**: what the activated plugins declare. It is shown in the Studio as the first profile, read-only. To change it,
  duplicate it.
* **Profile**: a named set of changes on top of the system navigation. An organization can have up to 20. A profile may be *based on*
  another profile (one level only), and then starts from that profile's changes.
* **Roles**: each profile can be given to roles. A user gets, in this order: the profile of their highest-level role that has one (if
  two roles share the level, the one whose code sorts first); otherwise the organization's **default profile**; otherwise the system
  navigation.
* **Custom items**: groups, page links and external links the organization adds itself (up to 200). They are not part of any plugin.

A profile never edits the items plugins declare; it only records what differs. Because of that, an item a plugin adds later shows up
in the profiles without anyone doing anything.

### Changing a profile
Pick the profile at the top, then work in the **Structure** tab. Each row shows what the item is, and small badges for *Custom*,
*Hidden*, *Moved*, *Renamed* and the owning plugin.

| To | Do |
|---|---|
| Hide or show an item | The eye button on the row, or **Visible** in the details. |
| Rename it | Details › Label, one field per language (leave a language empty to keep the default text). |
| Change its icon | Details › Icon (search by name). |
| Move it | Drag the handle; or the row menu (Move up/down, Indent, Outdent); or the keyboard (below). |
| Put it under another group | Details › Parent. |
| Undo a change on one item | Row menu › Reset to default. |

**Rules of the tree.** Three levels at most. An item is either a *group* (it holds other items) or a *link* (it opens something);
a link has no children, and a group cannot sit on the third level. The Studio refuses a move that breaks a rule and says so.

**Saving.** Nothing is stored until you press **Save**. The page shows *Unsaved changes*, asks before you switch profile or discard,
and warns before you leave the page. Saving is all-or-nothing. If somebody else saved the same profile first, you are told and can
**Reload** (your changes are dropped) or **Keep editing**.

**Keyboard.** Arrow keys move through the rows; Right opens a group (and goes to its first item), Left closes it (or goes to the parent);
Home and End jump to the first and last row; Enter moves into the details. `Alt`+Up/Down moves the item among its siblings, `Alt`+Right
makes it a child of the group above, `Alt`+Left makes it a sibling of its parent.

### Custom items
**Add** offers a group, a page link and an external link. They are saved at once, not with the profile, so Add is unavailable while
the profile has unsaved changes.
* *Page link*: the address of a screen of this application, starting with `/`. A warning appears if the address is not a screen this
  application knows; it does not block saving.
* *External link*: an `https` address. The Studio shows the destination host and asks you to confirm that you trust it. External links
  open in a new tab.
* Either kind can require a permission, so only people who have it see the item.

### Roles and default
The **Roles & default** tab shows which profile each role would get, lets you choose the roles that use the selected profile, and sets
the organization default. A profile cannot be deleted while it is the default or another profile's base.

### Preview
**Preview** shows what a role would see with the *saved* profile (so it is disabled while there are unsaved changes). It is read-only.

### Going back to the old menu
The new layout (`rail`) is the default of both theme presets (in 1.1.0 it had to be switched on by setting `appearance.layout` to `rail`). To return an organization to the accordion sidebar, set the organization setting
`appearance.layout` to `sidebar`. No deployment is needed; the `sidebar` layout still reads `GET /api/v1/menu`. Set it to `rail` (or
empty, to use the preset) to switch back.

## User guide

* **Rail and panel (desktop).** The narrow strip at the left lists *Quick access* and your modules. Choosing a module shows its pages in
  the panel next to it; pages that are not in a module open directly. The panel can be hidden with the button at its top; the rail
  then has a button to show it again, and choosing a module opens the panel over the page until you pick something or press `Esc`.
* **Small screens.** The menu button opens a drawer with the same content: first the modules, then the pages of the one you picked.
* **Search.** `Ctrl`+`K` (`Cmd`+`K` on a Mac), or the search button in the top bar, opens the palette. Type a few letters of a page or
  of its section; arrows move, `Enter` opens, `Ctrl`/`Cmd`+`Enter` opens in a new tab, `Esc` closes. The palette only knows the pages
  you can already reach.
* **Favorites.** The star next to a page pins it (up to 12). They appear under *Quick access* and can be reordered there.
* **Recent pages.** The pages you opened last (8 are shown; *Clear* empties the list).
* **Breadcrumbs** above the page show where it sits in the menu.
* Whether the panel is hidden, your favorites and your recent pages are remembered for you, in each organization you belong to.
* A *Skip to main content* link is the first thing keyboard users reach.

## Developer guide

### Declaring items: `resources/navigation.php`
A plugin returns positional rows and lists `"navigation"` in `extra.lasabro.declares` (after `permissions`, and after whatever creates
a parent it uses):

```php
// [code, parent code|null, icon, route|null, permission|null, sort order, description key (optional)]
return [
    ['people',           null,     'IconUsersGroup', null,            null,            40],
    ['people.employees', 'people', 'IconUsers',      '/hr/employees', 'employee.view', 1],
];
```
The label is the web translation key `menu.<code>`. The full rules (levels, parents, ownership, what activation checks) are in
[PLUGIN-DEVELOPMENT.md](PLUGIN-DEVELOPMENT.md#navigation-items-resourcesnavigationphp). The older `menu` declaration still works and the two
can coexist, but a code must not be in both. Siblings with equal `sort_order` are ordered by creation time, then id.

### The API
Everything is under `/api/v1`. Reads need only a signed-in user; the Studio endpoints need the permissions above.

| Endpoint | Purpose |
|---|---|
| `GET /navigation` | The resolved navigation of the current user: profile, tree, favorites, recent pages, preferences. `Cache-Control: no-store, private`. |
| `PUT /me/navigation/favorites` · `PUT /me/navigation/preferences` · `POST` and `DELETE /me/navigation/recents` | Per-user state. |
| `GET /navigation/profiles` · `GET …/profiles/{id}/tree` · `GET …/profiles/{id}/preview?role_id=` | `navigation.view`. `{id}` is a profile id or the literal `system`. |
| `POST/PATCH/DELETE /navigation/profiles[/{id}]` · `PUT …/profiles/{id}/items` · `PUT …/profiles/{id}/roles` · `PUT /navigation/default-profile` | `navigation.manage`. Saving items takes the profile `version` and answers `409 navigation.version_conflict` if it is stale. |
| `POST/PATCH/DELETE /navigation/custom-items[/{id}]` | `navigation.manage`. |
| `GET /menu` | The 1.0 menu, kept for the `sidebar` layout. |

Errors use the API's usual envelope; navigation ones carry codes such as `navigation.version_conflict`, `navigation.profile_in_use`
and `navigation.custom_limit`.

**`GET /menu` in 1.1 differs from 1.0 in three intended ways:** items that open an external address are left out (old clients cannot
open them); items with equal `sort_order` are ordered by creation time and then id; and if the organization has a profile for the user,
the menu follows it. With no profiles and no custom items its structure is the same as in 1.0.

### Hiding is not authorization
A hidden item is only not shown. Every API route and every web route keeps its own permission check, so someone who knows a hidden
page's address is still refused without the permission, and still allowed with it. Do not use navigation to protect anything.

### The web shell
Layouts are registered by id in the edition's `src/layouts/index.ts` and chosen by the theme token `layout`; both presets use `rail`
by default, and `sidebar` stays registered. The components are in `@lasabro/ui/navigation` and the pure logic in `@lasabro/kit`. See
[WEB-KIT.md](WEB-KIT.md).

### Upgrading
After updating packages and running database migrations, synchronize navigation declarations for plugins that are already active:
```
php artisan migrate
php artisan lasabro:navigation:sync
```

The synchronization command processes active plugins in dependency order, adopts existing menu rows where appropriate, and reconciles plugin-owned navigation declarations without rerunning plugin seeders or changing plugin activation states.

The navigation migrations add tables, columns, permissions and the Navigation Studio menu entry; they do not drop existing menu data.

A new installation does not need this additional synchronization step: its menu rows are written when plugins are activated, or by db:seed (CoreNavigationSeeder, followed by NavigationDeclarationSeeder after all permissions exist).
