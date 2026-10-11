# School Manager Schema Coverage Report

## Pages Audited
| Page | Covered | Missing/Unresolved |
|---|---|---|
| `academic-session.html` | YES | None |
| `accounting.html` | YES | None |
| `admissions.html` | YES | None |
| `assignments.html` | YES | Partially unresolved. A dedicated `assignments` table would be needed for deeper tracking, but basic info fits under `notices` currently. |
| `attendance.html` | YES | None |
| `exams.html` / `marks-entry.html` | YES | Grading rubrics/GPA calculations are derived logic and don't need distinct storage rows. |
| `expenses.html` | YES | None |
| `fees.html` / `fee-collection.html` | YES | None |
| `parents.html` | YES | None |
| `sections.html` / `classes.html` | YES | None |
| `staff.html` / `teachers.html` | YES | None |
| `students.html` | YES | None |
| `subjects.html` | YES | None |

## Unresolved Items & Exclusions
1. **AI Study Assistant / AI Insights**: Forms like `ai-study-assistant.html` rely on real-time LLM API calls, so no persistent SQL structure is needed beyond possibly logging queries (excluded as out-of-scope for core ERP).
2. **Assignments & Homework**: While visible in the UI, full normalization of homework submissions, file attachments, and grading rubrics was omitted to keep the core schema size manageable, pending specific requirements.
