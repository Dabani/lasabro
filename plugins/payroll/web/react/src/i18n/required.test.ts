import { describe, expect, it } from 'vitest';
import texts from './payroll';

/**
 * Keys the screens build at run time (statuses, kinds, actions, error codes) or that must never go missing. They are not found by
 * searching the code for the whole key, so this list is what keeps them from being lost in a future clean-up.
 */
const required = [
  "pay.action.adjust",
  "pay.action.approve_finance",
  "pay.action.approve_md",
  "pay.action.calculate",
  "pay.action.cancel",
  "pay.action.declare",
  "pay.action.exclude",
  "pay.action.exports",
  "pay.action.input",
  "pay.action.lock",
  "pay.action.pay",
  "pay.action.return",
  "pay.action.review",
  "pay.band_error.bad_bounds",
  "pay.band_error.bad_value",
  "pay.band_error.empty",
  "pay.band_error.first_not_zero",
  "pay.band_error.gap_or_overlap",
  "pay.band_error.last_not_open",
  "pay.band_error.open_band_not_last",
  "pay.exportkind.bank_transfer",
  "pay.exportkind.declaration",
  "pay.exportkind.journal",
  "pay.kind.deduction",
  "pay.kind.earning",
  "pay.kind.scheme_employee",
  "pay.kind.scheme_employer",
  "pay.layouttype.delimited",
  "pay.layouttype.fixed_width",
  "pay.runkind.adjustment",
  "pay.runkind.regular",
  "pay.severity.blocker",
  "pay.severity.info",
  "pay.severity.warning",
  "pay.slip.blocked",
  "pay.slip.calculated",
  "pay.slip.excluded",
  "pay.stagelog.calculated",
  "pay.stagelog.declared",
  "pay.stagelog.finance",
  "pay.stagelog.locked",
  "pay.stagelog.md",
  "pay.stagelog.paid",
  "pay.stagelog.reviewed",
  "pay.status.approved",
  "pay.status.calculated",
  "pay.status.cancelled",
  "pay.status.declared",
  "pay.status.draft",
  "pay.status.locked",
  "pay.status.paid",
  "pay.status.reviewed",
  "pay.verification.unverified",
  "pay.verification.verified"
];

describe('payroll translations', () => {
  it('define every key the screens need, in English', () => {
    for (const k of required) expect(texts.en[k], k).toBeTruthy();
  });
});
