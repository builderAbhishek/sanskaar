# Principal Schema Coverage Report

## Pages Audited
| Page | Covered | Missing/Unresolved |
|---|---|---|
| `academic-session.html` | YES | Reuses `school_schema.academic_sessions` |
| `admissions.html` | YES | Reuses `school_schema.students` |
| `assignments.html` | YES | Modeled in `principal_schema.assignments` |
| `attendance.html` | YES | Reuses `school_schema.student_attendance` |
| `certificates.html` | YES | Modeled in `principal_schema.certificates` |
| `exam-schedule.html` | YES | Reuses `school_schema.exams` |
| `exams.html` | YES | Grading scales modeled in `principal_schema.grading_scales` |
| `marks-entry.html` | YES | Reuses `school_schema.exam_marks` |
| `notices.html` | YES | Reuses `school_schema.notices` |
| `parent-communication.html`| YES | Reuses `school_schema.parents` |
| `report-card.html` | YES | Reuses `school_schema.exam_marks` + `principal_schema.result_publications` |
| `results.html` | YES | Same as above |
| `school-profile.html` | YES | Reuses `admin_schema.schools` |
| `sections.html` | YES | Reuses `school_schema.sections` |
| `staff-attendance.html`| YES | Modeled in `principal_schema.staff_attendance` |
| `students.html` | YES | Reuses `school_schema.students` |
| `subjects.html` | YES | Reuses `school_schema.subjects` |
| `teachers.html` | YES | Reuses `school_schema.staff` |
| `timetable.html` | YES | Modeled in `principal_schema.timetable_routines` |

## Unresolved Items & Exclusions
1. **Financial Operations**: Explicitly excluded. Any financial indicators on the Principal dashboard must be derived from Accountant/School Manager tables.
2. **AI Modules**: `ai-study-assistant.html`, `ai-question-paper.html`, and `ai-worksheet.html` are excluded as they rely on API state rather than relational ERP tables.
