import type { ComponentType } from 'react';
import { definePlugin } from '@lasabro/kit';
import { page } from '@lasabro/ui/lib/lazyPage';

/** Screens of Time tracking, each fetched on first visit. */
const pg = page;
const TimePage = pg(() => import('./pages/TimePage'), 'TimePage');
const RateCardsPage = pg(() => import('./pages/RateCardsPage'), 'RateCardsPage');
const TimerWidget = pg(() => import('./components/TimerWidget'), 'TimerWidget');

// eslint-disable-next-line @typescript-eslint/no-explicit-any
export default definePlugin<ComponentType<any>>({
  id: 'Lasabro.TimeTracking',
  title: "Time tracking",
  slots: { 'header.tools': [{ id: 'time-tracking.timer', component: TimerWidget }] },
  routes: [
    { path: '/time', component: TimePage, permission: 'time.track' },
    { path: '/admin/rate-cards', component: RateCardsPage, permission: 'rates.view' },
  ],
});
