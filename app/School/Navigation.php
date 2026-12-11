<?php

namespace App\School;

use App\Models\Account;
use App\Models\Role;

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
                    self::link('Announcements', 'principal.announcements', 'bxs-megaphone'),
                    self::link('Reports', 'reports', 'bx-bar-chart-alt-2'),
                ],
            ],
            'Administrative Staff' => [
                'title' => 'Administrative Staff',
                'icon' => 'bx-buildings',
                'home' => 'admin.home',
                'links' => [
                    self::link('Students', 'admin.students', 'bx-group'),
                    self::link('Structure', 'admin.structure', 'bx-sitemap', 'admin.structure*', [
                        ['label' => 'Academic years', 'route' => 'admin.structure.years', 'query' => []],
                        ['label' => 'Classes', 'route' => 'admin.structure.classes', 'query' => []],
                        ['label' => 'Subjects', 'route' => 'admin.structure.subjects', 'query' => []],
                        ['label' => 'Teaching assignments', 'route' => 'admin.structure.assignments', 'query' => []],
                    ]),
                    self::link('Enrollment', 'admin.enrollment', 'bx-transfer'),
                    self::link('Timetable', 'admin.timetable', 'bx-calendar'),
                    self::link('School entry', 'admin.entry', 'bx-log-in'),
                    self::link('Results', 'admin.results', 'bx-award'),
                    self::link('Announcements', 'admin.announcements', 'bxs-megaphone'),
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
                    self::link('Grades', 'teacher.grades', 'bx-edit', 'teacher.grades*'),
                    self::link('Attendance', 'teacher.attendance', 'bx-check-circle', 'teacher.attendance*'),
                    self::link('Learning', 'teacher.learning', 'bx-laptop', 'teacher.learning*'),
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

        if ($account->roles->contains(fn ($role) => $role->role_name === 'Super Administrator')) {
            foreach ($catalog['Super Administrator']['links'] as $index => $link) {
                if ($link['route'] === 'super.accounts') {
                    $catalog['Super Administrator']['links'][$index]['children'] = self::accountRoles();
                }
            }
        }

        return $account->roles
            ->map(fn ($role) => $catalog[$role->role_name] ?? null)
            ->filter()
            ->values()
            ->all();
    }

    private static function accountRoles(): array
    {
        $roles = Role::query()->orderBy('role_name')->get()->map(fn (Role $role) => [
            'label' => $role->role_name,
            'route' => 'super.accounts',
            'query' => ['role' => $role->role_id],
        ])->all();

        return array_merge([[
            'label' => 'All',
            'route' => 'super.accounts',
            'query' => [],
        ]], $roles);
    }

    private static function link(string $label, string $route, string $icon, ?string $active = null, array $children = []): array
    {
        return [
            'label' => $label,
            'route' => $route,
            'icon' => $icon,
            'active' => $active ?? $route,
            'children' => $children,
        ];
    }
}
