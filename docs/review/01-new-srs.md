# SMS software requirements (current)

This is the requirement set the school system follows after the changes made in this project. Screenshots of the screens are in `docs/interfaces`.

## 1. Product

SMS is a school information system for one school. One academic year is current. At the time of this review the current year is 2027-2028. The AM classes and their lessons sit in 2026-2027, which is historical. Staff, teachers, students, and guardians sign in with a role. The interface is English and Arabic. Dates and times shown to people use `YYYY-MM-DD HH:MM`. Seconds are not shown.

## 2. Accounts and roles

| Role | What the person can do |
|---|---|
| Super Administrator | Create accounts, set status, assign and remove roles, edit retention rules, read go-live gates |
| School Principal | Approve payroll and financial corrections, publish announcements, open reports |
| Administrative Staff | Students, guardians, years, classes, subjects, teaching assignments, enrollment, timetable, school entry, result release, announcements, reports |
| Financial Staff | Budget, revenue, expense, fees, payments, payroll preparation, salary payment, reports |
| Teacher | Own timetable, grades, attendance, lessons, assignments, quizzes, published library |
| Student | Own timetable, released results, own attendance, published learning, published quizzes, published library |
| Parent/Guardian | Linked children only: daily summary, finalized attendance, released results, published timetable, announcements, alerts |
| Digital Library Manager | Upload drafts, record ministry and rights checks, publish a resource |

An account that is pending or disabled cannot sign in. A person can hold more than one role. Amina S. is both a teacher and a guardian. Removing a role or changing status is limited to the super administrator.

## 3. Academic structure

A year is planned, current, or historical. Only one year is current. A historical year stays historical.

A class belongs to one year. Its name is unique inside that year. Levels in use for the current school are:

| Level | Classes |
|---|---|
| 1AM | 1AM1 |
| 2AM | 2AM1, 2AM2 |
| 3AM | 3AM1 |
| 4AM | 4AM1 |

The older sample classes 1B, 2B, and 2C remain, with level Middle. Primary, Middle, and Secondary stay available when a class is created. A class that already has students or teachers keeps its year. A class with enrollments or teaching assignments cannot be removed.

Subjects are shared by the school. A teaching assignment is one active teacher, one subject, one class, and one year. The same teacher cannot be booked twice at the same time. The same class cannot have two lessons at the same time.

## 4. Students and enrollment

Each student has one number, one account, and one profile. A student has at most one active class in a year. Enrollment status is active, transferred, withdrawn, or completed. A closed enrollment has an end date. Transfer closes the current row and opens the new class.

A guardian link is verified before it is active. Revoking the link hides the child from that guardian.

The current year also holds 110 seeded students, 22 in each AM class, so lists, attendance, grades, and quizzes can be exercised. Staff accounts are the original ones.

## 5. Timetable

A lesson has a start, an end, a teaching assignment, and a published flag. Draft lessons are hidden from students and guardians. Creating a lesson writes one absent draft attendance row for each student with an active enrollment in that class on that day.

Publishing a timetable lesson is an administrative action. Times are stored with seconds and shown as hours and minutes.

## 6. School entry and attendance

School entry records a manual time for a student. The student field can be searched by name. The same entry marks the student present on the lesson that matches that date and time:

- The student must have an active enrollment covering that day.
- The lesson is the earliest lesson that day for that class which has not ended yet.
- An entry at or before the start stores that time as the arrival. An entry after the start stores present with no arrival, so the present-after-start rule still holds.
- A finalized attendance row is left as it is.
- If no lesson matches, the entry is still saved and the message says so.

Teacher attendance is one sheet per lesson. The teacher opens the lesson, sees every student, and validates the whole sheet once. After the sheet is published, the teacher cannot edit it. Late requires an arrival strictly after the lesson start. Present arrival is empty or at or before the start. A finalized row records who validated it and when.

Students see their own attendance. Guardians see finalized attendance for linked children. The daily summary counts finalized lessons and marks a partial day when a published lesson is still open.

## 7. Grades and results

A teacher creates an assessment on an assigned class: exam, test, or continuous. Grades are recorded on the assessment page, one row per student, on a scale of 0 to 20. The teacher opens the assessment to edit a grade.

Administrative staff verify a result set and then release it. Students and guardians see a grade only after release. Subject coefficients and assessment weights exist per level. Sample coefficients are not school policy until the go-live gate says the official tables are loaded.

## 8. Learning

Lessons and assignments are separate lists.

Adding a lesson or an assignment saves it as a draft. An optional published library resource can be attached at the same time. A draft row has Publish. Publishing a lesson lets students open it. Publishing an assignment lets them open it and submit homework.

Link offers only published resources that are not already linked to that lesson or assignment. A duplicate link is rejected. A resource that is not published cannot be linked.

Submissions are on the assignment page, ordered by student name. Feedback is entered on that row. The student name comes from the row.

## 9. Quizzes

A quiz belongs to a teaching assignment. Origin is manual or AI draft.

A manual quiz is saved as a draft with no questions. The teacher adds questions. Each question has two options, A and B, and one correct answer.

An AI draft calls an OpenAI-compatible chat API. The school sets the provider name, API key, model, and URL. A successful call stores an unreviewed quiz and its questions. A missing provider, a rejected key, a provider with no credits, a busy provider, or a bad response stores nothing. An AI quiz is published only after a teacher approves it. A published quiz needs at least one question. Students attempt a published quiz only, and only with an active enrollment on the attempt date. The score stays hidden until the teacher releases it.

## 10. Library

The library manager uploads a draft, records a ministry check and a distribution-rights check, and publishes when both have passed. Publication does not need the principal.

Teachers and students see published resources only. The title opens the file in a new browser tab. PDF files are shown in the browser. The manager can open every resource the same way, including drafts.

## 11. Family, announcements, and alerts

An announcement is drafted and then published to an audience. Principals and administrative staff can publish.

An absence alert requires a finalized absence. A lateness alert requires a finalized lateness. Guardians read alerts for linked children. Reading an alert marks it read. Superseded alerts stay out of the current list.

## 12. Finance, reports, retention, and go-live

Finance records a budget, revenue, expenses, fees, and payments. A payment uses a configured fee. A correction and a payroll run wait for the principal. A salary payment needs a prior approval.

Reports can be exported by roles that have the export permission.

Retention rules are samples until the school sets them. A legal hold blocks deletion. The daily retention job does nothing while periods are samples, a rule is still a draft, or a category is on hold.

Go-live stays open until the school records a load test, measured availability, legal clearance for fingerprint capture, official coefficients and payroll, and a connected AI provider. The rest of the system stays usable while those gates are open. Fingerprint capture stays off until clearance is true.

## 13. Shown time

Every table and inbox time is shown as `YYYY-MM-DD HH:MM`, for example `2026-10-05 10:00`. A date with no time stays a date.
