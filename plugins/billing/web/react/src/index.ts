import type { ComponentType } from 'react';
import { definePlugin } from '@lasabro/kit';
import { page } from '@lasabro/ui/lib/lazyPage';

/** Screens of Billing, each fetched on first visit. */
const pg = page;
const InvoicesPage = pg(() => import('./pages/InvoicesPage'), 'InvoicesPage');
const InvoiceDetailPage = pg(() => import('./pages/InvoiceDetailPage'), 'InvoiceDetailPage');
const TaxRatesPage = pg(() => import('./pages/TaxRatesPage'), 'TaxRatesPage');
const ProjectBillingPanel = pg(() => import('./components/ProjectBillingPanel'), 'ProjectBillingPanel');

// eslint-disable-next-line @typescript-eslint/no-explicit-any
export default definePlugin<ComponentType<any>>({
  id: 'Lasabro.Billing',
  title: "Billing",
  slots: { 'project.detail.billing': [{ id: 'billing.project-panel', component: ProjectBillingPanel }] },
  routes: [
    { path: '/invoices', component: InvoicesPage, permission: 'billing.view' },
    { path: '/invoices/:id', component: InvoiceDetailPage, permission: 'billing.view' },
    { path: '/admin/tax-rates', component: TaxRatesPage, permission: 'billing.configure' },
  ],
});
