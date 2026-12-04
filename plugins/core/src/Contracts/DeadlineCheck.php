<?php

namespace Lasabro\Core\Contracts;

/** A plugin that raises its own deadline alerts when `ops:check-deadlines` runs. */
interface DeadlineCheck
{
    /** Send the alerts that are due (each one only once) and return how many were sent. */
    public function run(): int;
}
