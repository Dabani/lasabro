<?php

use Lasabro\Meetings\Database\Seeders\MeetingsSeeder;
use Lasabro\Meetings\Database\Seeders\MeetingsAttendanceSeeder;
use Lasabro\Meetings\Database\Seeders\MeetingsMinutesSeeder;
use Lasabro\Meetings\Database\Seeders\MeetingsFollowUpSeeder;
use Lasabro\Meetings\Database\Seeders\EventsSeeder;
use Lasabro\Meetings\Database\Seeders\EventsExpensesSeeder;
use Lasabro\Meetings\Database\Seeders\MeetingsOnlineSeeder;
use Lasabro\Meetings\Database\Seeders\MeetingsCollabSeeder;
use Lasabro\Meetings\Database\Seeders\MeetingBaselineAccessSeeder;

/** Seeders run once, in this order, when the plugin is first activated (skipped with --adopt). */
return [MeetingsSeeder::class, MeetingsAttendanceSeeder::class, MeetingsMinutesSeeder::class, MeetingsFollowUpSeeder::class, EventsSeeder::class, EventsExpensesSeeder::class, MeetingsOnlineSeeder::class, MeetingsCollabSeeder::class, MeetingBaselineAccessSeeder::class];
