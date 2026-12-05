<?php

namespace App\School;

use App\Models\Account;

class Navigation
{
    public static function sections(Account $account): array
    {
        $catalog = [
            'Super Administrator' => [
                'title' => 'Super Administrator',
                'home' => 'super.home',
                'links' => [
                    self::link('Accounts', 'super.accounts'),
                    self::link('Retention', 'retention'),
                    self::link('Go-live', 'super.gates'),
                ],
            ],
            'School Principal' => [
                'title' => 'School Principal',
                'home' => 'principal.home',
                'links' => [
                    self::link('Approvals', 'principal.approvals'),
                    self::link('Announcements', 'principal.announcements'),
                    self::link('Reports', 'reports'),
                ],
            ],
            'Administrative Staff' => [
                'title' => 'Administrative Staff',
                'home' => 'admin.home',
                'links' => [
                    self::link('Students', 'admin.students'),
                    self::link('Staff', 'admin.staff'),
                    self::link('Structure', 'admin.structure'),
                    self::link('Enrollment', 'admin.enrollment'),
                    self::link('Timetable', 'admin.timetable'),
                    self::link('School entry', 'admin.entry'),
                    self::link('Results', 'admin.results'),
                    self::link('Announcements', 'admin.announcements'),
                    self::link('Reports', 'reports'),
                ],
            ],
            'Financial Staff' => [
                'title' => 'Financial Staff',
                'home' => 'finance.home',
                'links' => [
                    self::link('Finance and payroll', 'finance.payroll'),
                    self::link('Reports', 'reports'),
                ],
            ],
            'Teacher' => [
                'title' => 'Teacher',
                'home' => 'teacher.home',
                'links' => [
                    self::link('Timetable', 'teacher.timetable'),
                    self::link('Grades', 'teacher.grades'),
                    self::link('Attendance', 'teacher.attendance'),
                    self::link('Learning', 'teacher.learning'),
                    self::link('Quizzes', 'teacher.quizzes', 'teacher.quiz*'),
                    self::link('Library', 'teacher.library'),
                ],
            ],
            'Student' => [
                'title' => 'Student',
                'home' => 'student.home',
                'links' => [
                    self::link('Timetable', 'student.timetable'),
                    self::link('Results', 'student.results'),
                    self::link('Attendance', 'student.attendance'),
                    self::link('Learning', 'student.learning'),
                    self::link('Quizzes', 'student.quizzes', 'student.quiz*'),
                    self::link('Library', 'student.library'),
                ],
            ],
            'Parent/Guardian' => [
                'title' => 'Parent / Guardian',
                'home' => 'guardian.home',
                'links' => [
                    self::link('Family', 'guardian.family'),
                    self::link('Notifications', 'guardian.notifications'),
                ],
            ],
            'Digital Library Manager' => [
                'title' => 'Digital Library',
                'home' => 'library.home',
                'links' => [
                    self::link('Resources', 'library.resources'),
                ],
            ],
        ];

        return $account->roles
            ->map(fn ($role) => $catalog[$role->role_name] ?? null)
            ->filter()
            ->values()
            ->all();
    }

    private static function link(string $label, string $route, ?string $active = null): array
    {
        return [
            'label' => $label,
            'route' => $route,
            'active' => $active ?? $route,
        ];
    }
}
