<?php

/**
 * Navigation of Lasabro.Procurement: the menu rows this plugin owns, written when the plugin is activated.
 * Each row is [code, parent code|null, icon, route|null, permission|null, sort order]; the label is the translation key menu.<code>.
 * A row with a route is a link, a row without one is a group. See docs/PLUGIN-DEVELOPMENT.md, section Navigation items.
 *
 * The five children have distinct sort orders in the order their rows were created (requisitions, suppliers, orders, invoices, rfqs); procurement.rfqs moves from 2 to 5. This is the only intended fingerprint difference.
 */
return [
    ['procurement',              null,          'IconShoppingCart',  null,                 'procurement.view',               16],
    ['procurement.requisitions', 'procurement', 'IconClipboardList', '/requisitions',      'procurement.requisition.create', 1],
    ['procurement.suppliers',    'procurement', 'IconBuildingStore', '/suppliers',         'procurement.view',               2],
    ['procurement.orders',       'procurement', 'IconTruckDelivery', '/purchase-orders',   'procurement.receive',            3],
    ['procurement.invoices',     'procurement', 'IconFileInvoice',   '/supplier-invoices', 'procurement.invoice',            4],
    ['procurement.rfqs',         'procurement', 'IconScale',         '/rfqs',              'procurement.manage',             5],
];
