import type { ComponentType } from 'react';
import { definePlugin } from '@lasabro/kit';
import { page } from '@lasabro/ui/lib/lazyPage';

/** Screens of Projects, each fetched on first visit. */
const pg = page;
const ProjectsPage = pg(() => import('./pages/ProjectsPage'), 'ProjectsPage');
const ProjectDetailPage = pg(() => import('./pages/ProjectDetailPage'), 'ProjectDetailPage');

// eslint-disable-next-line @typescript-eslint/no-explicit-any
export default definePlugin<ComponentType<any>>({
  id: 'Lasabro.Projects',
  title: "Projects",
  routes: [
    { path: '/projects', component: ProjectsPage, permission: 'project.view' },
    { path: '/projects/:id', component: ProjectDetailPage, permission: 'project.view' },
  ],
});
