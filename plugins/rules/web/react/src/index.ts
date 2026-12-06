import type { ComponentType } from 'react';
import { definePlugin } from '@lasabro/kit';
import { page } from '@lasabro/ui/lib/lazyPage';

/** Screens of Rules and legal parameters, each fetched on first visit. */
const pg = page;
const RulesPage = pg(() => import('./pages/RulesPage'), 'RulesPage');

// eslint-disable-next-line @typescript-eslint/no-explicit-any
export default definePlugin<ComponentType<any>>({
  id: 'Lasabro.Rules',
  title: "Rules and legal parameters",
  routes: [
    { path: '/admin/rules', component: RulesPage, permission: 'rules.view' },
  ],
});
