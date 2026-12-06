import type { ComponentType } from 'react';
import { definePlugin } from '@lasabro/kit';
import { page } from '@lasabro/ui/lib/lazyPage';

/** Screens of Procurement, each fetched on first visit. */
const pg = page;
const SuppliersPage = pg(() => import('./pages/SuppliersPage'), 'SuppliersPage');
const SupplierDetailPage = pg(() => import('./pages/SupplierDetailPage'), 'SupplierDetailPage');
const PurchaseRequisitionsPage = pg(() => import('./pages/PurchaseRequisitionsPage'), 'PurchaseRequisitionsPage');
const PurchaseRequisitionDetailPage = pg(() => import('./pages/PurchaseRequisitionDetailPage'), 'PurchaseRequisitionDetailPage');
const PurchaseOrdersPage = pg(() => import('./pages/PurchaseOrdersPage'), 'PurchaseOrdersPage');
const PurchaseOrderDetailPage = pg(() => import('./pages/PurchaseOrderDetailPage'), 'PurchaseOrderDetailPage');
const RfqsPage = pg(() => import('./pages/RfqsPage'), 'RfqsPage');
const RfqDetailPage = pg(() => import('./pages/RfqDetailPage'), 'RfqDetailPage');
const SupplierInvoicesPage = pg(() => import('./pages/SupplierInvoicesPage'), 'SupplierInvoicesPage');
const SupplierInvoiceDetailPage = pg(() => import('./pages/SupplierInvoiceDetailPage'), 'SupplierInvoiceDetailPage');

// eslint-disable-next-line @typescript-eslint/no-explicit-any
export default definePlugin<ComponentType<any>>({
  id: 'Lasabro.Procurement',
  title: "Procurement",
  routes: [
    { path: '/suppliers', component: SuppliersPage, permission: 'procurement.view' },
    { path: '/suppliers/:id', component: SupplierDetailPage, permission: 'procurement.view' },
    { path: '/requisitions', component: PurchaseRequisitionsPage, permission: 'procurement.requisition.create' },
    { path: '/requisitions/:id', component: PurchaseRequisitionDetailPage, permission: 'procurement.requisition.create' },
    { path: '/purchase-orders', component: PurchaseOrdersPage, permission: 'procurement.receive' },
    { path: '/purchase-orders/:id', component: PurchaseOrderDetailPage, permission: 'procurement.receive' },
    { path: '/rfqs', component: RfqsPage, permission: 'procurement.manage' },
    { path: '/rfqs/:id', component: RfqDetailPage, permission: 'procurement.manage' },
    { path: '/supplier-invoices', component: SupplierInvoicesPage, permission: ['procurement.invoice', 'procurement.invoice.approve', 'procurement.invoice.pay'] },
    { path: '/supplier-invoices/:id', component: SupplierInvoiceDetailPage, permission: ['procurement.invoice', 'procurement.invoice.approve', 'procurement.invoice.pay'] },
  ],
});
