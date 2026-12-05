<?php

use App\Http\Controllers\SchoolController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SessionController::class, 'create'])->name('sign-in');
Route::post('/sign-in', [SessionController::class, 'store'])->name('sign-in.store');
Route::get('/account-recovery', [SessionController::class, 'recover'])->name('recover');
Route::post('/account-recovery', [SessionController::class, 'sendRecovery'])->name('recover.store');

Route::middleware('sms.auth')->group(function () {
    Route::post('/sign-out', [SessionController::class, 'destroy'])->name('sign-out');
    Route::get('/home', [SchoolController::class, 'home'])->name('home');

    Route::middleware('sms.role:Super Administrator')->group(function () {
        Route::get('/super-administrator', [SchoolController::class, 'superAdministrator'])->name('super.home');
        Route::get('/super-administrator/accounts', [SchoolController::class, 'accounts'])->name('super.accounts');
        Route::get('/retention', [SchoolController::class, 'retention'])->name('retention');
    });

    Route::middleware('sms.role:School Principal')->group(function () {
        Route::get('/principal', [SchoolController::class, 'principal'])->name('principal.home');
        Route::get('/principal/approvals', [SchoolController::class, 'approvals'])->name('principal.approvals');
        Route::get('/principal/announcements', [SchoolController::class, 'announcements'])->name('principal.announcements');
    });

    Route::middleware('sms.role:Administrative Staff')->group(function () {
        Route::get('/administrative', [SchoolController::class, 'administrative'])->name('admin.home');
        Route::get('/administrative/students', [SchoolController::class, 'students'])->name('admin.students');
        Route::get('/administrative/staff', [SchoolController::class, 'staff'])->name('admin.staff');
        Route::get('/administrative/structure', [SchoolController::class, 'structure'])->name('admin.structure');
        Route::get('/administrative/enrollment', [SchoolController::class, 'enrollment'])->name('admin.enrollment');
        Route::get('/administrative/timetable', [SchoolController::class, 'timetable'])->name('admin.timetable');
        Route::get('/administrative/school-entry', [SchoolController::class, 'schoolEntry'])->name('admin.entry');
        Route::get('/administrative/results', [SchoolController::class, 'results'])->name('admin.results');
    });

    Route::middleware('sms.role:Financial Staff')->group(function () {
        Route::get('/financial', [SchoolController::class, 'financial'])->name('finance.home');
        Route::get('/financial/payroll', [SchoolController::class, 'payroll'])->name('finance.payroll');
    });

    Route::middleware('sms.role:School Principal,Administrative Staff,Financial Staff')->group(function () {
        Route::get('/reports', [SchoolController::class, 'reports'])->name('reports');
    });

    Route::middleware('sms.role:Teacher')->group(function () {
        Route::get('/teacher', [SchoolController::class, 'teacher'])->name('teacher.home');
        Route::get('/teacher/timetable', [SchoolController::class, 'teacherTimetable'])->name('teacher.timetable');
        Route::get('/teacher/grades', [SchoolController::class, 'teacherGrades'])->name('teacher.grades');
        Route::get('/teacher/attendance', [SchoolController::class, 'teacherAttendance'])->name('teacher.attendance');
        Route::get('/teacher/learning', [SchoolController::class, 'teacherLearning'])->name('teacher.learning');
        Route::get('/teacher/quizzes', [SchoolController::class, 'teacherQuizzes'])->name('teacher.quizzes');
        Route::get('/teacher/quizzes/{quiz}', [SchoolController::class, 'teacherQuiz'])->name('teacher.quiz');
        Route::get('/teacher/library', [SchoolController::class, 'teacherLibrary'])->name('teacher.library');
    });

    Route::middleware('sms.role:Student')->group(function () {
        Route::get('/student', [SchoolController::class, 'student'])->name('student.home');
        Route::get('/student/timetable', [SchoolController::class, 'studentTimetable'])->name('student.timetable');
        Route::get('/student/results', [SchoolController::class, 'studentResults'])->name('student.results');
        Route::get('/student/attendance', [SchoolController::class, 'studentAttendance'])->name('student.attendance');
        Route::get('/student/learning', [SchoolController::class, 'studentLearning'])->name('student.learning');
        Route::get('/student/quizzes', [SchoolController::class, 'studentQuizzes'])->name('student.quizzes');
        Route::get('/student/quizzes/{quiz}', [SchoolController::class, 'studentQuiz'])->name('student.quiz');
        Route::get('/student/library', [SchoolController::class, 'studentLibrary'])->name('student.library');
    });

    Route::middleware('sms.role:Parent/Guardian')->group(function () {
        Route::get('/guardian', [SchoolController::class, 'guardian'])->name('guardian.home');
        Route::get('/guardian/family', [SchoolController::class, 'family'])->name('guardian.family');
        Route::get('/guardian/notifications', [SchoolController::class, 'notifications'])->name('guardian.notifications');
    });

    Route::middleware('sms.role:Digital Library Manager')->group(function () {
        Route::get('/library', [SchoolController::class, 'libraryManager'])->name('library.home');
        Route::get('/library/resources', [SchoolController::class, 'libraryResources'])->name('library.resources');
    });
});
