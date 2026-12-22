<?php

/**
 * Navigation of Lasabro.Billing: the menu rows this plugin owns, written when the plugin is activated.
 * Each row is [code, parent code|null, icon, route|null, permission|null, sort order]; the label is the translation key menu.<code>.
 * A row with a route is a link, a row without one is a group. See docs/PLUGIN-DEVELOPMENT.md, section Navigation items.
 */
return [
    ['invoices',        null,           'IconFileInvoice', '/invoices',        'billing.view',      14],
    ['admin.tax_rates', 'admin.system', 'IconPercentage',  '/admin/tax-rates', 'billing.configure', 6],
];
