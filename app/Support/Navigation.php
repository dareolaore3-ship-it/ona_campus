<?php

namespace App\Support;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Role-based navigation. Every entry points at a real, authorised route; an
 * entry whose route does not exist is dropped rather than shown as a dead link.
 */
class Navigation
{
    /** @return array<int, array{title: ?string, items: array<int, array{label: string, route: string, icon: string, active: string}>}> */
    public static function for(User $user): array
    {
        $slug = $user->role?->slug;
        $school = $user->university?->isSchool() ?? false;
        $teacher = $school ? 'Teachers' : 'Lecturers';

        $groups = match ($slug) {
            Role::SUPER_ADMIN => [
                [null, [['Overview', 'superadmin.dashboard', 'layout-dashboard']]],
                ['Platform', [
                    ['Institutions', 'superadmin.universities', 'building-2', 'superadmin.universities*'],
                    ['Users', 'superadmin.users', 'users', 'superadmin.users*'],
                    ['Enquiries', 'superadmin.enquiries', 'mail', 'superadmin.enquiries*'],
                ]],
                ['Governance', [
                    ['Reports', 'superadmin.reports', 'chart-column'],
                    ['Audit log', 'superadmin.activity-logs', 'scroll-text'],
                    ['System settings', 'superadmin.settings', 'settings'],
                ]],
            ],
            Role::UNIVERSITY_ADMIN => [
                [null, [['Overview', 'universityadmin.dashboard', 'layout-dashboard'], ['Notifications', 'notifications.index', 'bell', 'notifications.*']]],
                ['People', [
                    ['Students', 'universityadmin.students', 'graduation-cap', 'universityadmin.students*'],
                    [$teacher, 'universityadmin.lecturers', 'user-round', 'universityadmin.lecturers*'],
                    ['Applications & registry', 'registry.dashboard', 'user-plus', 'registry.*'],
                    ['Parent links', 'universityadmin.parent-connections', 'heart-handshake'],
                ]],
                ['Academics', [
                    ['Structure & sessions', 'universityadmin.academics', 'network', 'universityadmin.academics'],
                    ['Departments', 'universityadmin.departments', 'landmark'],
                    ['Courses', 'universityadmin.courses', 'book-open', 'universityadmin.courses*'],
                    ['Timetable', 'universityadmin.timetable', 'calendar-range'],
                    ['Attendance', 'universityadmin.attendance.report', 'clipboard-check', 'universityadmin.attendance*'],
                    ['Results review', 'universityadmin.results.review', 'badge-check', 'universityadmin.results*'],
                    ['Grading', 'universityadmin.grading', 'sliders-horizontal'],
                ]],
                ['Operations', [
                    ['Finance', 'finance.index', 'wallet', 'finance.*'],
                    ['Library', 'library.index', 'library', 'library.*'],
                    ['Accommodation', 'accommodation.index', 'bed-double', 'accommodation.*'],
                    ['Documents', 'documents.index', 'files', 'documents.*'],
                    ['Support desk', 'support.index', 'life-buoy', 'support.*'],
                ]],
                ['Communication', [
                    ['Announcements', 'universityadmin.announcements', 'megaphone'],
                    ['Events', 'universityadmin.events', 'calendar-days'],
                    ['Website content', 'content.index', 'newspaper', 'content.*'],
                    ['Public enquiries', 'universityadmin.enquiries', 'mail'],
                ]],
                ['Institution', [
                    ['Public profile', 'universityadmin.institution.edit', 'globe'],
                    ['Settings', 'universityadmin.academics.settings', 'settings'],
                    ['Audit log', 'universityadmin.audit-log', 'scroll-text'],
                ]],
            ],
            Role::REGISTRAR => [
                [null, [['Registry', 'registry.dashboard', 'layout-dashboard'], ['Notifications', 'notifications.index', 'bell', 'notifications.*']]],
                ['Records', [
                    ['Applications', 'registry.admissions', 'user-plus', 'registry.admissions*'],
                    ['Registration approvals', 'registry.registrations', 'list-checks'],
                    ['Documents', 'documents.index', 'files', 'documents.*'],
                    ['Support desk', 'support.index', 'life-buoy', 'support.*'],
                ]],
            ],
            Role::BURSAR => [
                [null, [['Finance overview', 'finance.index', 'layout-dashboard'], ['Notifications', 'notifications.index', 'bell', 'notifications.*']]],
                ['Fees', [
                    ['Fee setup', 'finance.setup', 'coins'],
                    ['Scholarships & discounts', 'finance.scholarships', 'award', 'finance.scholarships*'],
                    ['Support desk', 'support.index', 'life-buoy', 'support.*'],
                ]],
            ],
            Role::LECTURER => [
                [null, [['Overview', 'lecturer.dashboard', 'layout-dashboard'], ['Notifications', 'notifications.index', 'bell', 'notifications.*']]],
                ['Teaching', [
                    [$school ? 'My classes' : 'My courses', 'lecturer.courses', 'book-open', 'lecturer.courses*'],
                    ['Attendance registers', 'lecturer.registers', 'clipboard-check', 'lecturer.registers*'],
                    ['Timetable', 'lecturer.timetable', 'calendar-range'],
                    ['Calendar', 'calendar', 'calendar-days'],
                ]],
                ['Connect', [['Messages', 'lecturer.messages', 'message-square'], ['Community', 'community.index', 'users', 'community.*']]],
                ['Resources', [['Library', 'library.catalogue', 'library', 'library.*'], ['Documents', 'documents.index', 'files', 'documents.*'], ['Help & support', 'support.index', 'life-buoy', 'support.*']]],
            ],
            Role::STUDENT => [
                [null, [['Overview', 'student.dashboard', 'layout-dashboard'], ['Notifications', 'notifications.index', 'bell', 'notifications.*']]],
                ['Learning', [
                    [$school ? 'Subjects' : 'Courses & registration', 'student.courses', 'book-open'],
                    ['Coursework', 'student.coursework.index', 'clipboard-list', 'student.coursework*'],
                    ['Timetable', 'student.timetable', 'calendar-range'],
                    ['Attendance', 'student.attendance.summary', 'clipboard-check', 'student.attendance*'],
                    ['Results', 'student.results', 'award'],
                    ['Statement of result', 'student.transcript', 'file-text', 'student.transcript*'],
                    ['GPA analytics', 'student.gpa-analytics', 'trending-up'],
                    ['Calendar', 'calendar', 'calendar-days'],
                ]],
                ['Account', [
                    ['Fees & payments', 'student.fees', 'wallet', 'student.fees*'],
                    ['Parent access', 'student.parent-requests', 'heart-handshake'],
                    ['Accommodation', 'accommodation.mine', 'bed-double'],
                    ['Library', 'library.mine', 'library', 'library.*'],
                    ['Documents', 'documents.index', 'files', 'documents.*'],
                    ['Help & support', 'support.index', 'life-buoy', 'support.*'],
                    ['Community', 'community.index', 'users', 'community.*'],
                ]],
            ],
            Role::PARENT => [
                [null, [['Overview', 'parent.dashboard', 'layout-dashboard'], ['Notifications', 'notifications.index', 'bell', 'notifications.*']]],
                ['My children', [
                    ['Link a child', 'parent.connect-child', 'user-plus'],
                    ['Academic progress', 'parent.academic-progress', 'trending-up'],
                    ['Attendance', 'parent.attendance-reports', 'clipboard-check'],
                    ['Fees & payments', 'parent.fees', 'wallet', 'parent.fees*'],
                ]],
                ['Connect', [['Help & support', 'support.index', 'life-buoy', 'support.*'], ['Message a teacher', 'parent.teacher-communication', 'message-square'], ['Documents', 'documents.index', 'files', 'documents.*'], ['Community', 'parent.community', 'users']]],
            ],
            Role::HOD, Role::FACULTY_OFFICER, Role::DEPARTMENT_OFFICER => [
                [null, [['Overview', str_replace('-', '.', $slug) . '.dashboard', 'layout-dashboard']]],
                [$slug === Role::FACULTY_OFFICER ? 'Faculty' : 'Department', [
                    ['Students', str_replace('-', '.', $slug) . '.students', 'graduation-cap', str_replace('-', '.', $slug) . '.students*'],
                    [$teacher, str_replace('-', '.', $slug) . '.lecturers', 'user-round'],
                    ['Courses', str_replace('-', '.', $slug) . '.courses', 'book-open'],
                ]],
                ['Workflows', match ($slug) {
                    Role::HOD => [
                        ['Registration approvals', 'hod.registrations', 'list-checks', 'hod.registrations*'],
                        ['Results review', 'hod.results', 'notebook-pen', 'hod.results*'],
                        ['Low attendance', 'hod.attendance', 'clipboard-check', 'hod.attendance*'],
                    ],
                    Role::FACULTY_OFFICER => [
                        ['Results review', 'faculty.officer.results', 'notebook-pen', 'faculty.officer.results*'],
                        ['Faculty report', 'faculty.officer.reports', 'chart-column', 'faculty.officer.reports*'],
                        ['Timetable', 'faculty.officer.timetable', 'calendar-range'],
                    ],
                    default => [
                        ['Timetable', 'department.officer.timetable', 'calendar-range', 'department.officer.timetable*'],
                        ['Enquiries', 'department.officer.enquiries', 'inbox', 'department.officer.enquiries*'],
                    ],
                }],
            ],
            default => [[null, [['Overview', 'dashboard', 'layout-dashboard'], ['Community', 'community.index', 'users']]]],
        };

        if ($slug === Role::STUDENT && $user->student?->enrollment_status === 'graduated') {
            $groups[2][1][] = ['Alumni profile', 'alumni.profile', 'graduation-cap'];
        }
        if ($user->university_id && ! in_array($slug, [Role::SUPER_ADMIN], true)) {
            $groups[] = ['Campus', [['Events', 'events.index', 'calendar-check']]];
        }

        return collect($groups)->map(fn ($g) => [
            'title' => $g[0],
            'items' => collect($g[1])->filter(fn ($i) => Route::has($i[1]))->map(fn ($i) => [
                'label' => $i[0], 'route' => $i[1], 'icon' => $i[2], 'active' => $i[3] ?? $i[1],
            ])->values()->all(),
        ])->filter(fn ($g) => $g['items'])->values()->all();
    }
}
