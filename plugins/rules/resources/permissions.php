<?php

/**
 * Permissions of Lasabro.Rules: [code, permission group (a `permission_group` lookup), name].
 * The core creates them when the plugin is activated and on a fresh install; roles are granted them in the plugin's seeders.
 */
return [
    ['rules.view', 'rules', 'View rules and legal parameters'],
    ['rules.configure', 'rules', 'Draft rules, run impact checks, submit for approval'],
    ['rules.approve', 'rules', 'Approve rule activation (must not be the author)'],
    ['rules.signoff', 'rules', 'Sign off legal profiles and statutory parameters'],
];
