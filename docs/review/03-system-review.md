# System review

Reviewed against the running application at `http://sms.test` and the code in this repository. Screenshots are in `docs/interfaces`.

## What the system is

SMS is a Laravel application with a MySQL database. Rules that must not be broken live in the database: one current year, one active class per student per year, no overlapping lessons for a teacher or a class, attendance identity cannot change, a student can attempt only a published quiz, an AI quiz cannot be published until it is approved, and a library resource cannot be published until both checks exist. The screens read and write through those rules. A rejected write comes back as a message on the form. Nothing is half-saved when the database rejects the row.

People move through one workspace per role. The menu is the role. A person with two roles, such as Amina S., switches workspace.

## What was exercised

The teacher workspace was used as Nadia K. after the later changes:

- The timetable lists 1AM1, 2AM1, 2AM2, 3AM1, and 4AM1, with times such as `2026-10-05 08:00`.
- Learning shows lessons and assignments in two tables. Deadlines read `2026-10-30 18:00`.
- An assignment page lists submissions. Feedback is bound to that submission.
- A published library title opens the PDF in a new tab. The library page stays open. The teacher list shows only rows marked Available.
- An AI draft with an empty key stops with “The AI provider is not connected” and stores nothing. With a key and no credits it stops with “The AI provider has no credits left” and stores nothing.
- School entry search finds a student by name. An entry for a student who is enrolled that day marks the matching lesson present.

The volume seed loaded 5 classes, 110 students, 60 lessons, 990 attendance rows, 330 grades, and 10 quizzes. Staff sign-in was left as it was.

## Structure

| Area | Where it lives |
|---|---|
| Pages and tables | `SchoolController`, `pages/show.blade.php`, `data-table` |
| Writes | `RegistrarController`, `TeachingController`, `LearningController`, `FinanceController`, `AccountController` |
| Menus | `App\School\Navigation` |
| Forms | `App\School\Forms` |
| AI quiz call | `App\School\AiQuiz` |
| Clock format | `Helpers::moment`, applied to every table cell |
| Extra school | `SchoolVolumeSeeder` |

Row actions appear only when the row carries the matching id. A publish action is present while a draft exists. A link action is present while a published resource is still free for that item. That keeps those actions off the page header.

## Flows that match the current requirements

**School entry.** Search, save, then present on the open lesson. Finalized attendance is not overwritten. A student with no active enrollment that day keeps the entry and gets the “no lesson matches” message.

**Attendance.** New lessons start as absent drafts. The teacher publishes the sheet once. Late and present obey the arrival rules in the database.

**Learning.** Draft first, publish second. Resources attach on create or from the row. Submissions are not mixed into the lesson table.

**Quizzes.** Manual and AI share the same question shape: prompt, option A, option B, one correct. AI output stays unreviewed until a person approves it. Students never see a draft.

**Library.** Teachers and students are limited to `published`. The file response is inline, with the original extension, and the link uses a new tab.

**Time.** Stored values can still carry seconds. The screen cuts them to minutes. Date-only values, such as an enrollment start, stay dates.

## Data used to test

| Item | Value |
|---|---|
| Year of the AM classes | 2026-2027, historical. The current year is 2027-2028 |
| Levels | 1AM, 2AM, 3AM, 4AM |
| Classes | 1AM1, 2AM1, 2AM2, 3AM1, 4AM1 |
| Students | S-201 through S-310, 22 per class |
| Teachers | Nadia K. Mathematics, Yacine H. Science, Amina S. Arabic, on every AM class |
| Lessons | Four weeks, three subjects, five class slots, no overlap |
| Attendance | Finalized for the October lessons. Most present, some late, some absent |
| Grades | One assessment per class and subject. Mathematics is released |
| Quizzes | One published numbers quiz and one unreviewed AI review per AM class |
| Guardians | `parent.1am1@example.test` and the matching address for each class, password `Parent-2026`, linked to the first four students |
| Student password | `Student-2026` on `s201@example.test` through `s310@example.test` |

Sample classes 2B and 2C, and the original staff passwords in `docs/login-credentials.md`, are still there.

## Limits that are still true

- The AI call is real, and it stops when the OpenAI account has no credits. Manual quizzes still save.
- Seed library files for “Fractions guide” and “Science reader” are not files on disk, so those titles return a missing-file page. “MY BOOK” is a real PDF and opens.
- Go-live gates are still open: load test, measured uptime, fingerprint clearance, and official coefficient tables.
- Sami A. is the administrative account in the seed and is marked pending there. The other staff accounts are active.
- Showing `10:00` does not change the stored clock. Reports and exports that print the raw database value can still include seconds.
- The volume seed does not replace the sample school. Both appear in administrative lists. The AM classes are in 2026-2027, and that year is historical. The current year is 2027-2028, so those classes no longer count as the live year.

## Interfaces

| File | Screen |
|---|---|
| `sign-in.png` | Sign in |
| `account-recovery.png` | Account recovery |
| `super-home.png` | Super administrator home |
| `super-accounts.png` | Accounts |
| `super-retention.png` | Retention |
| `super-go-live.png` | Go-live gates |
| `principal-home.png` | Principal home |
| `principal-approvals.png` | Approvals |
| `announcements.png` | Announcements |
| `reports.png` | Reports |
| `admin-home.png` | Administrative home |
| `admin-students.png` | Students |
| `admin-years.png` | Academic years |
| `admin-classes.png` | Classes |
| `admin-subjects.png` | Subjects |
| `admin-assignments.png` | Teaching assignments |
| `admin-enrollment.png` | Enrollment |
| `admin-timetable.png` | Administrative timetable |
| `admin-school-entry.png` | School entry |
| `admin-results.png` | Results |
| `admin-announcements.png` | Administrative announcements |
| `finance-home.png` | Financial home |
| `finance-payroll.png` | Finance and payroll |
| `teacher-home.png` | Teacher home |
| `teacher-timetable.png` | Teacher timetable |
| `teacher-grades.png` | Grades |
| `teacher-grade-sheet.png` | One assessment |
| `teacher-attendance.png` | Attendance lessons |
| `teacher-attendance-sheet.png` | One lesson sheet |
| `teacher-learning.png` | Lessons and assignments |
| `teacher-assignment.png` | Submissions |
| `teacher-quizzes.png` | Quizzes |
| `teacher-quiz.png` | One quiz |
| `teacher-library.png` | Teacher library |
| `student-home.png` | Student home |
| `student-timetable.png` | Student timetable |
| `student-results.png` | Released results |
| `student-attendance.png` | Student attendance |
| `student-learning.png` | Student learning |
| `student-quizzes.png` | Student quizzes |
| `student-quiz.png` | One student quiz |
| `student-library.png` | Student library |
| `guardian-home.png` | Guardian home |
| `guardian-family.png` | Family portal |
| `guardian-notifications.png` | Notifications |
| `library-home.png` | Library manager home |
| `library-resources.png` | Library resources |
