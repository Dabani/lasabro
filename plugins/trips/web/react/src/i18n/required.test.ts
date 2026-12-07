import { describe, expect, it } from 'vitest';
import texts from './trips';

/**
 * Keys the screens build at run time (statuses, kinds, actions, error codes) or that must never go missing. They are not found by
 * searching the code for the whole key, so this list is what keeps them from being lost in a future clean-up.
 */
const required = [
  "trips.advance.paid",
  "trips.advance.requested",
  "trips.advance.retired",
  "trips.direction.employee_owes",
  "trips.direction.even",
  "trips.direction.pay_employee",
  "trips.expense.accepted",
  "trips.expense.draft",
  "trips.expense.rejected",
  "trips.expense.submitted",
  "trips.status.approved",
  "trips.status.cancelled",
  "trips.status.pending_approval",
  "trips.status.rejected",
  "trips.status.report_submitted",
  "trips.status.settled"
];

describe('trips translations', () => {
  it('define every key the screens need, in English', () => {
    for (const k of required) expect(texts.en[k], k).toBeTruthy();
  });
});
