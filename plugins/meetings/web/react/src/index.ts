import type { ComponentType } from 'react';
import { definePlugin } from '@lasabro/kit';
import { page } from '@lasabro/ui/lib/lazyPage';

/** Screens of Meetings and events, each fetched on first visit. */
const pg = page;
const MeetingsPage = pg(() => import('./pages/MeetingsPage'), 'MeetingsPage');
const EventsPage = pg(() => import('./pages/EventsPage'), 'EventsPage');
const EventDetailPage = pg(() => import('./pages/EventDetailPage'), 'EventDetailPage');
const MeetingRoomsPage = pg(() => import('./pages/MeetingRoomsPage'), 'MeetingRoomsPage');
const MeetingDetailPage = pg(() => import('./pages/MeetingDetailPage'), 'MeetingDetailPage');
const MeetingCheckinPage = pg(() => import('./pages/MeetingCheckinPage'), 'MeetingCheckinPage');
const MinutesPage = pg(() => import('./pages/MinutesPage'), 'MinutesPage');
const FollowUpsPage = pg(() => import('./pages/FollowUpsPage'), 'FollowUpsPage');
const MinutesDetailPage = pg(() => import('./pages/MinutesDetailPage'), 'MinutesDetailPage');

// eslint-disable-next-line @typescript-eslint/no-explicit-any
export default definePlugin<ComponentType<any>>({
  id: 'Lasabro.Meetings',
  title: "Meetings and events",
  routes: [
    { path: '/meetings', component: MeetingsPage, permission: 'meeting.view' },
    { path: '/events', component: EventsPage, permission: 'event.view' },
    { path: '/events/:id', component: EventDetailPage, permission: 'event.view' },
    { path: '/meetings/rooms', component: MeetingRoomsPage, permission: 'meeting.room.manage' },
    { path: '/meetings/:id', component: MeetingDetailPage, permission: 'meeting.view' },
    { path: '/meeting-checkin/:token', component: MeetingCheckinPage, permission: 'meeting.view' },
    { path: '/minutes', component: MinutesPage, permission: 'meeting.view' },
    { path: '/follow-ups', component: FollowUpsPage, permission: 'meeting.view' },
    { path: '/minutes/:id', component: MinutesDetailPage, permission: 'meeting.view' },
  ],
});
