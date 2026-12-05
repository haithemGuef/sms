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
                'icon' => 'bx-shield-quarter',
                'home' => 'super.home',
                'links' => [
                    self::link('Accounts', 'super.accounts', 'bx-user'),
                    self::link('Retention', 'retention', 'bx-archive'),
                    self::link('Go-live', 'super.gates', 'bx-flag'),
                ],
            ],
            'School Principal' => [
                'title' => 'School Principal',
                'icon' => 'bx-crown',
                'home' => 'principal.home',
                'links' => [
                    self::link('Approvals', 'principal.approvals', 'bx-check-shield'),
                    self::link('Announcements', 'principal.announcements', 'bx-megaphone'),
                    self::link('Reports', 'reports', 'bx-bar-chart-alt-2'),
                ],
            ],
            'Administrative Staff' => [
                'title' => 'Administrative Staff',
                'icon' => 'bx-buildings',
                'home' => 'admin.home',
                'links' => [
                    self::link('Students', 'admin.students', 'bx-group'),
                    self::link('Staff', 'admin.staff', 'bx-id-card'),
                    self::link('Structure', 'admin.structure', 'bx-sitemap'),
                    self::link('Enrollment', 'admin.enrollment', 'bx-transfer'),
                    self::link('Timetable', 'admin.timetable', 'bx-calendar'),
                    self::link('School entry', 'admin.entry', 'bx-log-in'),
                    self::link('Results', 'admin.results', 'bx-award'),
                    self::link('Announcements', 'admin.announcements', 'bx-megaphone'),
                    self::link('Reports', 'reports', 'bx-bar-chart-alt-2'),
                ],
            ],
            'Financial Staff' => [
                'title' => 'Financial Staff',
                'icon' => 'bx-wallet',
                'home' => 'finance.home',
                'links' => [
                    self::link('Finance and payroll', 'finance.payroll', 'bx-money'),
                    self::link('Reports', 'reports', 'bx-bar-chart-alt-2'),
                ],
            ],
            'Teacher' => [
                'title' => 'Teacher',
                'icon' => 'bx-book-open',
                'home' => 'teacher.home',
                'links' => [
                    self::link('Timetable', 'teacher.timetable', 'bx-calendar'),
                    self::link('Grades', 'teacher.grades', 'bx-edit'),
                    self::link('Attendance', 'teacher.attendance', 'bx-check-circle'),
                    self::link('Learning', 'teacher.learning', 'bx-laptop'),
                    self::link('Quizzes', 'teacher.quizzes', 'bx-help-circle', 'teacher.quiz*'),
                    self::link('Library', 'teacher.library', 'bx-library'),
                ],
            ],
            'Student' => [
                'title' => 'Student',
                'icon' => 'bx-user-circle',
                'home' => 'student.home',
                'links' => [
                    self::link('Timetable', 'student.timetable', 'bx-calendar'),
                    self::link('Results', 'student.results', 'bx-award'),
                    self::link('Attendance', 'student.attendance', 'bx-check-circle'),
                    self::link('Learning', 'student.learning', 'bx-laptop'),
                    self::link('Quizzes', 'student.quizzes', 'bx-help-circle', 'student.quiz*'),
                    self::link('Library', 'student.library', 'bx-library'),
                ],
            ],
            'Parent/Guardian' => [
                'title' => 'Parent / Guardian',
                'icon' => 'bx-home-heart',
                'home' => 'guardian.home',
                'links' => [
                    self::link('Family', 'guardian.family', 'bx-group'),
                    self::link('Notifications', 'guardian.notifications', 'bx-bell'),
                ],
            ],
            'Digital Library Manager' => [
                'title' => 'Digital Library',
                'icon' => 'bx-library',
                'home' => 'library.home',
                'links' => [
                    self::link('Resources', 'library.resources', 'bx-book'),
                ],
            ],
        ];

        return $account->roles
            ->map(fn ($role) => $catalog[$role->role_name] ?? null)
            ->filter()
            ->values()
            ->all();
    }

    private static function link(string $label, string $route, string $icon, ?string $active = null): array
    {
        return [
            'label' => $label,
            'route' => $route,
            'icon' => $icon,
            'active' => $active ?? $route,
        ];
    }
}
