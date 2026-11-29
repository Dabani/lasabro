<?php

/**
 * Routes of this plugin. The framework mounts this file inside the authenticated, organization-scoped group
 * (prefix and middleware come from config/lasabro.php), exactly where the application's routes/api.php used to include them.
 */
require __DIR__ . '/meetings.php';
require __DIR__ . '/meetings-public.php';
require __DIR__ . '/meetings-attendance.php';
require __DIR__ . '/meetings-minutes.php';
require __DIR__ . '/meetings-followups.php';
require __DIR__ . '/meetings-collab.php';
require __DIR__ . '/meetings-collab-public.php';
require __DIR__ . '/meetings-online.php';
require __DIR__ . '/meetings-online-public.php';
require __DIR__ . '/events.php';
require __DIR__ . '/events-public.php';
require __DIR__ . '/events-expenses.php';
