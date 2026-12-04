<?php

return [
    // approval subject type code => handler class (implements Lasabro\Approvals\Services\ApprovalOutcomeHandler).
    // Each plugin registers its own line from its service provider (see ProjectsServiceProvider); nothing is listed here.
    'approval_handlers' => [],

    // permission codes every newly created role receives on top of the chosen ones; plugins add theirs (see MeetingsServiceProvider).
    'role_baseline_permissions' => [],

    // approval subject type code => permission an approver must also hold (segregation of roles, registered the same way).
    'approval_permissions' => [],
];
