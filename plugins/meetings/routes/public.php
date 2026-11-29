<?php

/**
 * Open routes of the meetings plugin (guest RSVP, online meeting and chat/polls for external guests, public event pages).
 * Mounted outside the staff-authenticated group; declare throttling inside each file.
 */
require __DIR__ . '/meetings-public.php';
require __DIR__ . '/meetings-online-public.php';
require __DIR__ . '/meetings-collab-public.php';
require __DIR__ . '/events-public.php';
