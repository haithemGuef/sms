# Discussion record

This is the work requested in this conversation and what was delivered. Staff accounts were left in place throughout.

## Earlier build, already in the application

Before the later requests, the application already had the role workspaces:

- Super administrator: accounts, roles, retention, go-live gates.
- Principal: payroll and correction approvals, announcements, reports.
- Administrative staff: students, years, classes, subjects, teaching assignments, enrollment and transfer, timetable, results verification and release, announcements, reports.
- Teacher grades: a list, then a sheet for one assessment, with edit on the row.
- Teacher attendance: a lesson list, a sheet of attendances, an absent draft for each enrolled student when a lesson is created, one Validate and publish for the sheet, and no edit after publish.
- Administrative staff can publish announcements.

## School entry search

Request: in the school-entry add window, search inside the student list by name.

The student field is a searchable list. Labels stay `student number · name`, so typing a name filters the list. Other selects on that form stay plain lists. Checked by typing a student name and selecting the remaining row.

## School entry and presence

Request: a student recorded by school entry must be present on the lesson with the same date and time.

Saving an entry now looks up the active enrollment for that day and the earliest lesson that day which has not ended. The attendance row becomes present. If the entry is after the lesson start, arrival is left empty so the database rule on present arrivals still passes. A sheet that is already published is not changed. The page text says a school entry marks the student present for the lesson at that date and time.

Checked with an entry at 15:50 against a 16:00 lesson for a student enrolled that day. A student whose enrollment did not cover that day kept the entry and did not change a lesson.

## Learning

Request: when adding a lesson or an assignment, allow a resource. Add Publish for drafts. Move submissions onto a show page. Split lessons and assignments into two tables. Do not link a resource that is already linked.

Lessons and assignments are two tables. New items save as drafts. Each add form has an optional published resource. Publish is on the draft row and does not ask for the item again. The assignment page lists submissions and the feedback form is filled from that row. The link list for a row leaves out resources already on that item, and the server rejects a duplicate. An assignment resource table was added for the assignment side.

Checked as Nadia K.: both tables, the draft publish window, the submission page, and a lesson that no longer offers a resource already linked to it.

## AI quizzes

Request: why an AI draft could not be created, how to configure it, where a provider comes from, then add it.

The project had a switch and no call. Choosing AI draft always stopped, and nothing was stored. The call is now an OpenAI-compatible chat completion. Settings are `SMS_AI_PROVIDER`, `SMS_AI_API_KEY`, `SMS_AI_MODEL`, and `SMS_AI_URL`. A successful response saves an unreviewed quiz with four questions, each with options A and B. Publish still waits for approval. A missing key, a rejected key, no credits, or a bad response stores nothing.

The key on this machine is accepted. The provider answered that the account has no credits, so a quiz was not created. The screen now says to add credits and try again. Manual quizzes still save.

## Library

Request: library items must open in the browser from the teacher library, the same way as the manager library.

Titles open in a new tab. The file is sent inline, with its extension, so a PDF is shown in the browser. Checked with MY BOOK: the library page stayed open and the PDF viewer showed the page.

Request: in the library the teacher must see just the available resources.

The teacher list is limited to published resources. The three rows on the page were all Available.

## A larger school for testing

Request: keep the same accounts for every staff type, and add another seeder with consistent names, classes, levels, attendance, and quizzes. At least 100 students in 4 or 5 classes.

`SchoolVolumeSeeder` adds that school on top of the existing staff. It does not replace their passwords.

The first pass used names 1A, 2A, 3A, 4A, and 1S. The follow-up asked for this instead:

- Levels: 1AM, 2AM, 3AM, 4AM
- Classes: 1AM1, 2AM1, 2AM2, 3AM1, 4AM1

Those names are what the database and the timetable show now. Each class has 22 students. Nadia K. teaches Mathematics in all five, Yacine H. teaches Science, and Amina S. teaches Arabic. October lessons have finalized attendance. Each class has a released mathematics grade, a published numbers quiz, and an unreviewed AI review.

## Clock format

Request: show `10:00`, not `10:00:00`, everywhere.

Table cells and inbox times are formatted to hours and minutes. The timetable now reads `2026-10-05 08:00`. Assignment deadlines read `2026-10-30 18:00`. A date that has no time is left as a date.

## This review

Request: four markdown files in `docs/review`, and PNG screenshots of the interfaces in `docs/interfaces`.

| File | Contents |
|---|---|
| `docs/review/01-new-srs.md` | Requirements as the system behaves now |
| `docs/review/02-comparison.md` | Short table of the flows that changed |
| `docs/review/03-system-review.md` | Review of the running system, the test data, and the remaining limits |
| `docs/review/04-discussion.md` | This record |
| `docs/interfaces/` | One PNG per screen |
