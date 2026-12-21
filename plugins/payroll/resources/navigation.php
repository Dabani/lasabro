<?php

/**
 * Navigation of Lasabro.Payroll: the menu rows this plugin owns, written when the plugin is activated.
 * Each row is [code, parent code|null, icon, route|null, permission|null, sort order]; the label is the translation key menu.<code>.
 * A row with a route is a link, a row without one is a group. See docs/PLUGIN-DEVELOPMENT.md, section Navigation items.
 */
return [
    ['people.payroll_setup', 'people', 'IconCoins',    '/payroll/setup', 'hr.payroll.view', 19],
    ['people.payroll_runs',  'people', 'IconCoins',    '/payroll/runs',  'hr.payroll.view', 20],
    ['people.my_payslips',   'people', 'IconReceipt2', '/payroll/me',    'hr.payslip.own',  21],
];
