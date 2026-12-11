<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\LearningController;
use App\Http\Controllers\RegistrarController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SchoolController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\TeachingController;
use Illuminate\Support\Facades\Route;

Route::get('/locale/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['en', 'ar'], true), 404);
    session(['locale' => $locale]);

    return redirect()->back(fallback: route('sign-in'));
})->name('locale');

Route::get('/', [SessionController::class, 'create'])->name('sign-in');
Route::post('/sign-in', [SessionController::class, 'store'])->name('sign-in.store');
Route::get('/account-recovery', [SessionController::class, 'recover'])->name('recover');
Route::post('/account-recovery', [SessionController::class, 'sendRecovery'])->name('recover.store');

Route::middleware('sms.auth')->group(function () {
    Route::post('/sign-out', [SessionController::class, 'destroy'])->name('sign-out');
    Route::get('/home', [SchoolController::class, 'home'])->name('home');
    Route::post('/notifications/read', [SchoolController::class, 'readNotice'])->name('notifications.read');
    Route::post('/notifications/read-all', [SchoolController::class, 'readAllNotices'])->name('notifications.read-all');
    Route::get('/resources/{resource}/file', [LearningController::class, 'open'])->name('library.open');
    Route::middleware('sms.role:Teacher,Student')->group(function () {
        Route::get('/submissions/{submission}/file', [LearningController::class, 'openSubmission'])->name('submission.open');
    });

    Route::middleware('sms.role:Super Administrator')->group(function () {
        Route::get('/super-administrator', [SchoolController::class, 'superAdministrator'])->name('super.home');
        Route::get('/super-administrator/accounts', [SchoolController::class, 'accounts'])->name('super.accounts');
        Route::get('/super-administrator/go-live', [SchoolController::class, 'gates'])->name('super.gates');
        Route::get('/retention', [SchoolController::class, 'retention'])->name('retention');
        Route::post('/retention', [AccountController::class, 'saveRetention'])->name('retention.store');
        Route::middleware('sms.permit:iam.account.manage')->group(function () {
            Route::post('/super-administrator/accounts', [AccountController::class, 'store'])->name('super.accounts.store');
            Route::post('/super-administrator/accounts/status', [AccountController::class, 'status'])->name('super.accounts.status');
        });
        Route::middleware('sms.permit:iam.role.assign')->group(function () {
            Route::post('/super-administrator/accounts/assign', [AccountController::class, 'assignRole'])->name('super.accounts.assign');
            Route::post('/super-administrator/accounts/remove', [AccountController::class, 'removeRole'])->name('super.accounts.remove');
        });
    });

    Route::middleware('sms.role:School Principal')->group(function () {
        Route::get('/principal', [SchoolController::class, 'principal'])->name('principal.home');
        Route::get('/principal/approvals', [SchoolController::class, 'approvals'])->name('principal.approvals');
        Route::middleware('sms.permit:payroll.approve')->group(function () {
            Route::post('/principal/corrections', [FinanceController::class, 'decideCorrection'])->name('principal.corrections');
            Route::post('/principal/payroll', [FinanceController::class, 'decidePayroll'])->name('principal.payroll');
        });
    });

    Route::middleware('sms.role:School Principal,Administrative Staff')->group(function () {
        Route::get('/announcements', [SchoolController::class, 'announcements'])->name('principal.announcements');
        Route::get('/administrative/announcements', [SchoolController::class, 'announcements'])->name('admin.announcements');
        Route::post('/announcements', [FinanceController::class, 'storeAnnouncement'])->name('announcements.store');
        Route::post('/announcements/publish', [FinanceController::class, 'publishAnnouncement'])->name('announcements.publish');
    });

    Route::middleware('sms.role:Administrative Staff')->group(function () {
        Route::get('/administrative', [SchoolController::class, 'administrative'])->name('admin.home');
        Route::get('/administrative/students', [SchoolController::class, 'students'])->name('admin.students');
        Route::get('/administrative/structure', [SchoolController::class, 'structure'])->name('admin.structure');
        Route::get('/administrative/structure/years', [SchoolController::class, 'years'])->name('admin.structure.years');
        Route::get('/administrative/structure/classes', [SchoolController::class, 'classes'])->name('admin.structure.classes');
        Route::get('/administrative/structure/subjects', [SchoolController::class, 'subjects'])->name('admin.structure.subjects');
        Route::get('/administrative/structure/assignments', [SchoolController::class, 'assignments'])->name('admin.structure.assignments');
        Route::get('/administrative/enrollment', [SchoolController::class, 'enrollment'])->name('admin.enrollment');
        Route::get('/administrative/timetable', [SchoolController::class, 'timetable'])->name('admin.timetable');
        Route::get('/administrative/timetable/download', [SchoolController::class, 'timetablePdf'])->name('admin.timetable.pdf');
        Route::get('/administrative/school-entry', [SchoolController::class, 'schoolEntry'])->name('admin.entry');
        Route::get('/administrative/results', [SchoolController::class, 'results'])->name('admin.results');

        Route::middleware('sms.permit:enrollment.manage')->group(function () {
            Route::post('/administrative/students', [RegistrarController::class, 'storeStudent'])->name('admin.students.store');
            Route::post('/administrative/guardians', [RegistrarController::class, 'linkGuardian'])->name('admin.guardians.link');
            Route::post('/administrative/guardians/revoke', [RegistrarController::class, 'revokeGuardian'])->name('admin.guardians.revoke');
            Route::post('/administrative/years', [RegistrarController::class, 'storeYear'])->name('admin.years.store');
            Route::post('/administrative/years/update', [RegistrarController::class, 'updateYear'])->name('admin.years.update');
            Route::post('/administrative/years/remove', [RegistrarController::class, 'removeYear'])->name('admin.years.remove');
            Route::post('/administrative/classes', [RegistrarController::class, 'storeClass'])->name('admin.classes.store');
            Route::post('/administrative/classes/update', [RegistrarController::class, 'updateClass'])->name('admin.classes.update');
            Route::post('/administrative/classes/remove', [RegistrarController::class, 'removeClass'])->name('admin.classes.remove');
            Route::post('/administrative/subjects', [RegistrarController::class, 'storeSubject'])->name('admin.subjects.store');
            Route::post('/administrative/subjects/update', [RegistrarController::class, 'updateSubject'])->name('admin.subjects.update');
            Route::post('/administrative/subjects/remove', [RegistrarController::class, 'removeSubject'])->name('admin.subjects.remove');
            Route::post('/administrative/assignments', [RegistrarController::class, 'storeAssignment'])->name('admin.assignments.store');
            Route::post('/administrative/assignments/update', [RegistrarController::class, 'updateAssignment'])->name('admin.assignments.update');
            Route::post('/administrative/assignments/remove', [RegistrarController::class, 'removeAssignment'])->name('admin.assignments.remove');
            Route::post('/administrative/enrollment', [RegistrarController::class, 'storeEnrollment'])->name('admin.enrollment.store');
            Route::post('/administrative/enrollment/transfer', [RegistrarController::class, 'transfer'])->name('admin.enrollment.transfer');
            Route::post('/administrative/school-entry', [RegistrarController::class, 'schoolEntry'])->name('admin.entry.store');
        });
        Route::middleware('sms.permit:timetable.publish')->group(function () {
            Route::post('/administrative/timetable', [TeachingController::class, 'storeLesson'])->name('admin.timetable.store');
            Route::post('/administrative/timetable/update', [TeachingController::class, 'updateLesson'])->name('admin.timetable.update');
            Route::post('/administrative/timetable/publish', [TeachingController::class, 'publishLesson'])->name('admin.timetable.publish');
        });
        Route::middleware('sms.permit:grade.release')->group(function () {
            Route::post('/administrative/results/verify', [TeachingController::class, 'verifyResults'])->name('admin.results.verify');
            Route::post('/administrative/results/release', [TeachingController::class, 'releaseResults'])->name('admin.results.release');
        });
    });

    Route::middleware('sms.role:Financial Staff')->group(function () {
        Route::get('/financial', [SchoolController::class, 'financial'])->name('finance.home');
        Route::get('/financial/payroll', [SchoolController::class, 'payroll'])->name('finance.payroll');
        Route::middleware('sms.permit:finance.record')->group(function () {
            Route::post('/financial/budget', [FinanceController::class, 'storeBudget'])->name('finance.budget');
            Route::post('/financial/revenue', [FinanceController::class, 'storeRevenue'])->name('finance.revenue');
            Route::post('/financial/expense', [FinanceController::class, 'storeExpense'])->name('finance.expense');
            Route::post('/financial/fees', [FinanceController::class, 'storeFee'])->name('finance.fees');
            Route::post('/financial/payments', [FinanceController::class, 'storePayment'])->name('finance.payments');
            Route::post('/financial/corrections', [FinanceController::class, 'requestCorrection'])->name('finance.corrections');
            Route::post('/financial/salary', [FinanceController::class, 'storeSalaryPayment'])->name('finance.salary');
        });
        Route::post('/financial/payroll', [FinanceController::class, 'storePayroll'])->middleware('sms.permit:payroll.prepare')->name('finance.payroll.store');
    });

    Route::middleware('sms.role:School Principal,Administrative Staff,Financial Staff')->group(function () {
        Route::get('/reports', [ReportController::class, 'show'])->name('reports');
        Route::get('/reports/export', [ReportController::class, 'export'])->middleware('sms.permit:report.export')->name('reports.export');
    });

    Route::middleware('sms.role:Teacher')->group(function () {
        Route::get('/teacher', [SchoolController::class, 'teacher'])->name('teacher.home');
        Route::get('/teacher/timetable', [SchoolController::class, 'teacherTimetable'])->name('teacher.timetable');
        Route::get('/teacher/timetable/download', [SchoolController::class, 'teacherTimetablePdf'])->name('teacher.timetable.pdf');
        Route::get('/teacher/grades', [SchoolController::class, 'teacherGrades'])->name('teacher.grades');
        Route::get('/teacher/grades/{assessment}', [SchoolController::class, 'teacherAssessment'])->name('teacher.grades.show');
        Route::get('/teacher/attendance', [SchoolController::class, 'teacherAttendance'])->name('teacher.attendance');
        Route::get('/teacher/attendance/{lesson}', [SchoolController::class, 'teacherLessonAttendance'])->name('teacher.attendance.show');
        Route::get('/teacher/learning', [SchoolController::class, 'teacherLearning'])->name('teacher.learning');
        Route::get('/teacher/learning/assignments/{assignment}', [SchoolController::class, 'teacherAssignment'])->name('teacher.learning.show');
        Route::get('/teacher/quizzes', [SchoolController::class, 'teacherQuizzes'])->name('teacher.quizzes');
        Route::get('/teacher/quizzes/{quiz}', [SchoolController::class, 'teacherQuiz'])->name('teacher.quiz');
        Route::get('/teacher/library', [SchoolController::class, 'teacherLibrary'])->name('teacher.library');

        Route::middleware('sms.permit:grade.record')->group(function () {
            Route::post('/teacher/assessments', [TeachingController::class, 'storeAssessment'])->name('teacher.assessments.store');
            Route::post('/teacher/grades', [TeachingController::class, 'storeGrade'])->name('teacher.grades.store');
        });
        Route::middleware('sms.permit:attendance.record')->group(function () {
            Route::post('/teacher/attendance', [TeachingController::class, 'saveAttendance'])->name('teacher.attendance.store');
            Route::post('/teacher/attendance/validate', [TeachingController::class, 'validateAttendance'])->name('teacher.attendance.validate');
            Route::post('/teacher/attendance/correct', [TeachingController::class, 'correctAttendance'])->name('teacher.attendance.correct');
            Route::post('/teacher/attendance/apply', [TeachingController::class, 'applyCorrection'])->name('teacher.attendance.apply');
        });
        Route::post('/teacher/lessons', [LearningController::class, 'storeLessonContent'])->name('teacher.lessons.store');
        Route::post('/teacher/lessons/link', [LearningController::class, 'linkResource'])->name('teacher.lessons.link');
        Route::post('/teacher/lessons/publish', [LearningController::class, 'publishLesson'])->name('teacher.lessons.publish');
        Route::post('/teacher/assignments', [LearningController::class, 'storeAssignment'])->name('teacher.assignments.store');
        Route::post('/teacher/assignments/link', [LearningController::class, 'linkAssignmentResource'])->name('teacher.assignments.link');
        Route::post('/teacher/assignments/publish', [LearningController::class, 'publishAssignment'])->name('teacher.assignments.publish');
        Route::post('/teacher/feedback', [LearningController::class, 'saveFeedback'])->name('teacher.feedback');
        Route::post('/teacher/quizzes', [LearningController::class, 'storeQuiz'])->name('teacher.quizzes.store');
        Route::post('/teacher/quizzes/{quiz}/questions', [LearningController::class, 'addQuestion'])->name('teacher.quiz.question');
        Route::post('/teacher/quizzes/{quiz}/edit', [LearningController::class, 'editQuestion'])->name('teacher.quiz.edit');
        Route::post('/teacher/quizzes/{quiz}/decide', [LearningController::class, 'decideQuiz'])->name('teacher.quiz.decide');
        Route::post('/teacher/quizzes/{quiz}/publish', [LearningController::class, 'publishQuiz'])->name('teacher.quiz.publish');
        Route::post('/teacher/quizzes/{quiz}/release', [LearningController::class, 'releaseQuizResult'])->name('teacher.quiz.release');
    });

    Route::middleware('sms.role:Student')->group(function () {
        Route::get('/student', [SchoolController::class, 'student'])->name('student.home');
        Route::get('/student/timetable', [SchoolController::class, 'studentTimetable'])->name('student.timetable');
        Route::get('/student/timetable/download', [SchoolController::class, 'studentTimetablePdf'])->name('student.timetable.pdf');
        Route::get('/student/results', [SchoolController::class, 'studentResults'])->name('student.results');
        Route::get('/student/results/report', [SchoolController::class, 'studentReport'])->name('student.results.pdf');
        Route::get('/student/attendance', [SchoolController::class, 'studentAttendance'])->name('student.attendance');
        Route::get('/student/learning', [SchoolController::class, 'studentLearning'])->name('student.learning');
        Route::get('/student/learning/activities', [SchoolController::class, 'studentActivities'])->name('student.learning.activities');
        Route::get('/student/quizzes', [SchoolController::class, 'studentQuizzes'])->name('student.quizzes');
        Route::get('/student/quizzes/{quiz}', [SchoolController::class, 'studentQuiz'])->name('student.quiz');
        Route::get('/student/library', [SchoolController::class, 'studentLibrary'])->name('student.library');
        Route::post('/student/submissions', [LearningController::class, 'submitWork'])->name('student.submissions.store');
        Route::post('/student/quizzes/{quiz}', [LearningController::class, 'attempt'])->name('student.quiz.attempt');
    });

    Route::middleware('sms.role:Parent/Guardian')->group(function () {
        Route::get('/guardian', [SchoolController::class, 'guardian'])->name('guardian.home');
        Route::get('/guardian/family', [SchoolController::class, 'family'])->name('guardian.family');
        Route::get('/guardian/timetable/download', [SchoolController::class, 'guardianTimetablePdf'])->name('guardian.timetable.pdf');
        Route::get('/guardian/notifications', [SchoolController::class, 'notifications'])->name('guardian.notifications');
    });

    Route::middleware('sms.role:Digital Library Manager')->group(function () {
        Route::get('/library', [SchoolController::class, 'libraryManager'])->name('library.home');
        Route::get('/library/resources', [SchoolController::class, 'libraryResources'])->name('library.resources');
        Route::post('/library/categories', [LearningController::class, 'storeCategory'])->name('library.categories');
        Route::post('/library/resources', [LearningController::class, 'storeResource'])->name('library.resources.store');
        Route::post('/library/ministry', [LearningController::class, 'storeMinistryCheck'])->name('library.ministry');
        Route::post('/library/rights', [LearningController::class, 'storeRightsCheck'])->name('library.rights');
        Route::post('/library/publish', [LearningController::class, 'publishResource'])->middleware('sms.permit:library.publish')->name('library.publish');
    });
});
