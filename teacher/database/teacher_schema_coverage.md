# Teacher Schema Coverage Report

## Pages Audited
| Page | Covered | Missing/Unresolved |
|---|---|---|
| `assignments.html` | YES | Reuses Principal Schema |
| `attendance-history.html` | YES | Reuses School Schema |
| `certificates.html` | YES | Reuses Principal Schema |
| `class-attendance.html` | YES | Reuses School Schema |
| `create-assignment.html`| YES | Reuses Principal Schema |
| `exam-schedule.html` | YES | Reuses School Schema |
| `exams.html` | YES | Reuses Principal Schema |
| `leave-application.html`| YES | Modeled in `teacher_schema.staff_leaves` |
| `marks-entry.html` | YES | Reuses School Schema |
| `my-profile.html` | YES | Reuses School Schema |
| `my-students.html` | YES | Reuses School Schema |
| `my-subjects.html` | YES | Reuses School Schema |
| `notices.html` | YES | Reuses School Schema |
| `notifications.html` | YES | Modeled in `teacher_schema.communication_logs` |
| `parent-communication.html`| YES | Reuses School Schema |
| `question-papers.html` | YES | Modeled in `teacher_schema.study_materials` |
| `report-cards.html` | YES | Reuses School Schema |
| `results.html` | YES | Reuses School Schema |
| `timetable.html` | YES | Reuses Principal Schema |
| `worksheets.html` | YES | Modeled in `teacher_schema.study_materials` |

## Unresolved Items & Exclusions
1. **Financial Data Exclusion**: None of the Accountant fee/ledger tables were exposed here. If a teacher views a student's "Fee Status" (as mocked in `my-students.html`), the backend must join to `school_schema.fee_invoices` securely in a read-only manner.
2. **Interactive Worksheet Formats**: `worksheets.html` mocks a live interactive quiz (q1, q2 radio buttons). Persistent storage for multiple-choice quiz questions and answers is extremely deep and was abstracted into the `study_materials` table (as a file/document reference) to avoid over-engineering an LMS quiz engine unless explicitly requested.
