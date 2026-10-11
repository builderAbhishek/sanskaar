# Student Schema Coverage Report

## Pages Audited
| Page | Covered | Missing/Unresolved |
|---|---|---|
| `assignments.html` | YES | Writes to `principal_schema.assignment_submissions`. |
| `attendance.html` | YES | Modeled in `student_schema.student_leaves`. |
| `certificates.html` | YES | Modeled in `student_schema.certificate_requests`. |
| `exams.html` | YES | Reuses `school_schema.exams`. |
| `fee-receipts.html` | YES | Reuses `school_schema.fee_receipts`. |
| `fees.html` | YES | Reuses `school_schema.fee_invoices`. |
| `homework.html` | YES | Handled via `assignment_submissions`. |
| `index.html` (Dash) | YES | Aggregates data from multiple schemas. |
| `results.html` | YES | Reuses `school_schema.exam_marks` & `grading_scales`. |
| `timetable.html` | YES | Reuses `principal_schema.timetable_routines`. |

## Unresolved Items & Exclusions
1. **Online Payment Gateway Processing**: The UI mocks eSewa/Khalti integrations for fee payments. The schema does not store payment gateway secrets, tokens, or plaintext credit card info. Successful callbacks should trigger a write to `school_schema.fee_receipts` via a secure backend webhook, which is outside the scope of raw relational database modeling.
2. **Direct Record Modification**: Explicitly excluded. Students cannot directly UPDATE rows in `students`, `fee_invoices`, or `exam_marks`. They can only issue *Requests* (Leaves, Profiles, Certificates) or *Submissions* (Assignments).
