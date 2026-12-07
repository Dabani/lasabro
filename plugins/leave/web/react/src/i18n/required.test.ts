import { describe, expect, it } from 'vitest';
import texts from './leave';

/**
 * Keys the screens build at run time (statuses, kinds, actions, error codes) or that must never go missing. They are not found by
 * searching the code for the whole key, so this list is what keeps them from being lost in a future clean-up.
 */
const required = [
  "leave.bound.ceiling",
  "leave.bound.floor",
  "leave.flag.accrues",
  "leave.flag.allow_half_days",
  "leave.flag.allow_retroactive",
  "leave.flag.ignores_blackout",
  "leave.flag.is_active",
  "leave.flag.is_paid",
  "leave.flag.is_requestable",
  "leave.flag.requires_document",
  "leave.flag.uses_balance",
  "leave.policykey.allow_negative_balance",
  "leave.policykey.carry_over_expiry_months",
  "leave.policykey.carry_over_max_days",
  "leave.policykey.entitlement_cap_days",
  "leave.policykey.entitlement_days",
  "leave.policykey.full_time_weekly_hours",
  "leave.policykey.max_days_per_request",
  "leave.policykey.max_days_per_year",
  "leave.policykey.max_simultaneous_absences",
  "leave.policykey.min_annual_block_days",
  "leave.policykey.min_days_per_request",
  "leave.policykey.min_service_months_to_take",
  "leave.policykey.notice_days",
  "leave.policykey.requires_document_after_days",
  "leave.policykey.service_increment_days",
  "leave.policykey.service_increment_years",
  "leave.source_kind.company",
  "leave.source_kind.none",
  "leave.source_kind.statutory",
  "leave.status.approved",
  "leave.status.cancelled",
  "leave.status.pending_approval",
  "leave.status.rejected",
  "leave.verification.unverified",
  "leave.verification.verified",
  "leave.violation.above_ceiling",
  "leave.violation.below_floor"
];

describe('leave translations', () => {
  it('define every key the screens need, in English', () => {
    for (const k of required) expect(texts.en[k], k).toBeTruthy();
  });
});
