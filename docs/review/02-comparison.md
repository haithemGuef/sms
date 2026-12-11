# Changed flows

Only the flows that moved. Each row is the previous behavior, then the behavior now.

| Flow | Before | Now |
|---|---|---|
| School entry, student field | Plain list | Search by name inside the list |
| School entry, attendance | Entry saved only. Lesson attendance stayed unchanged | Entry also marks the student present on the lesson that matches that date and time. A published sheet is left unchanged |
| New timetable lesson | Lesson row only | One absent draft per actively enrolled student |
| Teacher attendance | Attendance could be edited as separate rows | One sheet per lesson. One Validate and publish. No edit after publish |
| Teacher grades | Grade list | List, then a sheet per assessment where that row is edited |
| Add a lesson or assignment | Saved without a library file. Publish was part of the form | Saved as a draft. Optional published resource on the same form. Publish is a row action |
| Learning lists | Lessons and assignments shared one table. Submissions sat on the list | Two tables. Submissions and feedback are on the assignment page |
| Link a resource | A resource already on the item could be offered again | The list omits it. Saving a duplicate is rejected. Only a published resource can be linked |
| Teacher library | Every resource was listed. Opening a file downloaded it | Published resources only. The file opens in a new browser tab |
| AI quiz | Choosing AI draft stored nothing | A successful call stores an unreviewed quiz and its questions. Approval is required before publish. A failed call stores nothing |
| Clock on screen | `10:00:00` and fractional seconds | `10:00` |
| Classes used for testing | Sample classes 2B and 2C, a few students | Same staff accounts, plus levels 1AM–4AM and classes 1AM1, 2AM1, 2AM2, 3AM1, 4AM1, with 22 students each |
