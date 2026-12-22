<?php

/**
 * Navigation of Lasabro.Approvals: the menu rows this plugin owns, written when the plugin is activated.
 * Each row is [code, parent code|null, icon, route|null, permission|null, sort order]; the label is the translation key menu.<code>.
 * A row with a route is a link, a row without one is a group. See docs/PLUGIN-DEVELOPMENT.md, section Navigation items.
 */
return [
    ['approvals',            null,           'IconChecklist', '/approvals',            'approval.view',      12],
    ['admin.approval_flows', 'admin.system', 'IconRoute',     '/admin/approval-flows', 'approval.configure', 4],
];
