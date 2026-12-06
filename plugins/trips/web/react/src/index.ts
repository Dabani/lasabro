import type { ComponentType } from 'react';
import { definePlugin } from '@lasabro/kit';
import { page } from '@lasabro/ui/lib/lazyPage';

/** Screens of Business trips, each fetched on first visit. */
const pg = page;
const TripsPage = pg(() => import('./pages/TripsPage'), 'TripsPage');
const TripsFinancePage = pg(() => import('./pages/TripsFinancePage'), 'TripsFinancePage');
const TripRatesPage = pg(() => import('./pages/TripRatesPage'), 'TripRatesPage');
const TripAuthorizationPage = pg(() => import('./pages/TripAuthorizationPage'), 'TripAuthorizationPage');
const TripDetailPage = pg(() => import('./pages/TripDetailPage'), 'TripDetailPage');

// eslint-disable-next-line @typescript-eslint/no-explicit-any
export default definePlugin<ComponentType<any>>({
  id: 'Lasabro.Trips',
  title: "Business trips",
  routes: [
    { path: '/trips', component: TripsPage, permission: ['hr.trip.request', 'hr.trip.view', 'hr.trip.finance'] },
    { path: '/trips/finance', component: TripsFinancePage, permission: 'hr.trip.finance' },
    { path: '/trips/rates', component: TripRatesPage, permission: ['hr.trip.configure', 'hr.trip.finance'] },
    { path: '/trips/:id/authorization', component: TripAuthorizationPage, permission: ['hr.trip.request', 'hr.trip.view', 'hr.trip.finance'] },
    { path: '/trips/:id', component: TripDetailPage, permission: ['hr.trip.request', 'hr.trip.view', 'hr.trip.finance'] },
  ],
});
