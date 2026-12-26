# Authorization in LASABRO

Three layers, each with one job. A plugin uses all three and never reinvents them.

| Layer | Question it answers | Where it lives | How it is written |
|---|---|---|---|
| **Permission** | May this role do this *kind* of thing in this organization? | `resources/permissions.php` of the plugin (`[code, group, name]`); roles hold them | route middleware `perm:case.view_all`; in code `$context->can('case.view_all')`, `$user->can('case.view_all')`, `@can('case.view_all')` |
| **Data boundary** | Which *records* may it see? | an Eloquent query scope or global scope in the plugin's model or service | `FileAccess::scopeVisible($query)`, the department and client scopes, a case visible to its requester, assignee or `case.view_all` |
| **Object rule** (optional) | May it do this to *this* record, when the answer is not just "it is in my scope"? | a Laravel policy in the plugin's `src/Policies`, registered in the provider | `$this->authorize('approve', $request)`, `$user->can('approve', $request)` |

## The decision, and why there is no "policy per model"
The blueprint asked for a policy for every protected model. The code was examined before doing it: every list and every lookup by id already goes through a query that applies the data boundary, so a record the caller may not see answers **404 before any policy could run**. Adding a policy class per model would either sit unused or require rewriting the controllers of sixteen plugins, turning 404 into 403 (which tells an attacker the record exists) and adding a second place where the same rule must be kept in step. That is more risk and no more safety.

So the rule is:
1. **Permissions and data boundaries are mandatory** for every model a plugin exposes.
2. **A policy is added only for an object rule that a query cannot express.** Typical examples: "the author may edit a draft, nobody else may", "a decision is final once taken", "the requester cannot approve their own request" (the approval engine already enforces the last one; a plugin with a similar rule writes a policy).
3. A policy never repeats what the scope or the permission already say. It adds the extra condition and nothing else.

## The permission bridge
Core registers `Gate::before` (`Lasabro\Core\Support\PermissionGate`). An ability that contains a dot is a permission code and is answered from the organization context of the signed-in member; any other ability (`view`, `update`, `approve`) is passed to the policies. It denies when no organization is resolved or when the context belongs to another user. Therefore in a policy you can write:

```php
public function approve(User $user, ExpenseClaim $claim): bool
{
    return $user->can('expense.approve')            // permission, answered by the bridge
        && $claim->requester_id !== $user->id;      // the object rule
}
```

## Navigation permissions, and hiding is not authorization
Since 1.1 two permissions, both in the `organization` group and granted to the `admin` role only, control the menu editor
([NAVIGATION.md](NAVIGATION.md)):

| Code | Allows |
|---|---|
| `navigation.view` | Open Navigation Studio, list and read profiles, preview a role. |
| `navigation.manage` | Create, change and delete profiles and custom links, assign roles to profiles, set the default profile. |

Every `/api/v1/navigation/*` management route carries its own `perm:` middleware; reading one's own navigation (`GET /navigation`) and
one's favorites and recent pages needs only a signed-in member.

**A menu item that is hidden, renamed, moved or missing from someone's menu grants and removes nothing.** The menu is a convenience.
Access is decided by the layers above: the route's `perm:` middleware on the API and `RequirePermission` on the web route, then the
data boundary. A person who knows the address of a hidden page is still refused without the permission, and still allowed with it.
A custom link may name a permission, which only decides whether the *link is shown*.

## Adding a policy to a plugin
1. `src/Policies/ExpenseClaimPolicy.php`, methods named after the action (`view`, `update`, `delete`, or a verb such as `approve`). Take the permission check first.
2. Register it in the plugin provider:
   ```php
   protected array $policies = [ExpenseClaim::class => ExpenseClaimPolicy::class];
   ```
   The framework registers it with the Gate when the provider boots.
3. Call it where the action happens: `$this->authorize('approve', $claim);` after the record was loaded through the scoped query.
4. Test every rule, allowed and refused, in the plugin's `tests/Feature` (a policy with an untested branch is a leak waiting to happen).

## What not to do
* Do not call `Gate::allows()` instead of the `perm:` middleware on a route: keep the middleware, it is what the route list and the audit read.
* Do not load a record without its scope and then rely on a policy to hide it.
* Do not invent a permission code to express an object rule; the permission says what the *role* may do, the policy says what may be done to *this record*.
