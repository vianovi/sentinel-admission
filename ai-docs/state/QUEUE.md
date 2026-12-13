# Production Audit Queue

Task 00 may reorder this queue after a real dependency map.

| Order | Slice | Task | Status | Dependencies | Classification |
|---:|---|---|---|---|---|
| 0 | Foundation/discovery | task-00 | complete | none | PASS |
| 1 | Shared runtime/public | task-01 | blocked | task-00 | BLOCKED — B-001 |
| 2 | Auth/registration | task-02 | queued | task-01 | pending |
| 3 | Candidate lifecycle/profile | task-03 | queued | task-02 | pending |
| 4 | Documents/storage | task-04 | queued | task-03 | pending |
| 5 | Payment/Midtrans | task-05 | queued | task-03 | pending |
| 6 | Selection exam | task-06 | queued | task-03 | pending |
| 7 | Staff operations | task-07 | queued | task-03,04,05,06 | pending |
| 8 | Admin operations | task-08 | queued | task-00 | pending |
| 9 | Reporting/export | task-09 | queued | task-03,05,06,07 | pending |
| 10 | Infrastructure/deployment | task-10 | queued | task-00,01 | pending |
| 11 | Integration regression | task-11 | queued | all required slices | pending |

Statuses:

`queued`, `mapping`, `auditing`, `fixing`, `verifying`, `classified`, `promoted`, `blocked`, `complete`.

## Discovery notes

- Strategy A is required because `develop` is an integrated 569-file delta over ancestor `main`.
- Task 04 must review dormant `sentinel.*` upload-security bypass hooks; all layers are active in the current configuration.
- Task 10 owns the confirmed absence of a self-contained CI/deployment/runtime artifact and the all-proxy trust boundary.
- Task 11 must repeat advisories, full tests/build/routes, and test MariaDB-compatible migration/rollback behavior without production data.

## Scheduled verification reminder — MariaDB concurrency

- Status: `queued / scheduling pending`. Plan this as a cross-cutting verification matrix during branch integration and Task 11 regression, not as a single exam-only test or evidence of a current failure.
- Use an isolated MariaDB database with synthetic fixtures, matching production database-engine behavior; never run race tests against participant or production data.
- Inventory stateful flows before testing, then cover representative simultaneous operations across public/internal exam (join/start, answer/submit, close/auto-submit, token issuance, remedial, practical assessment edits), admission/document gates, payment/webhook idempotency, and staff/admin status transitions where locking or uniqueness matters.
- For each applicable flow, check competing requests, retries, idempotency, authorization, unique constraints, final persisted state, and relevant side effects; record commands, outcomes, and any untested cases. Revisit the matrix whenever newly integrated branches introduce another stateful workflow.
- The owner reports the current exam branch was used successfully for 31 real participants with stable requests; this reminder is for controlled race-condition coverage, not a reason to relabel that operational result as failed.
