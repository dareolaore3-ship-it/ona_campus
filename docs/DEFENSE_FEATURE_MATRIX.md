# Intelligent Parent Community and University Management System

> **Superseded.** This matrix describes an earlier state of the code. The current, module-by-module status is in [`FEATURE_INVENTORY.md`](FEATURE_INVENTORY.md).

## Scope

This matrix records the current implementation status after the runtime role audit and deep functional audit. “Tested” means covered by the existing feature tests, runtime role audit, or functional workflow audit; it does not imply exhaustive production-scale testing.

## 1. Fully Implemented and Tested

| Feature | Who can use it | What it does | Current route/module | Automated coverage |
|---|---|---|---|---|
| Authentication and logout | All eight roles; guests for registration/login | Registers supported users, authenticates, logs out, resets passwords, verifies email, and updates profiles | `routes/auth.php`, `routes/web.php`, `app/Http/Controllers/Auth/` | Yes: authentication, registration, password, email verification, profile, and runtime role tests |
| Role-based dashboard routing | All eight roles | Sends each role to its correct dashboard and blocks other role dashboards | `/dashboard`, `User::dashboardRouteName()`, `RoleMiddleware` | Yes: `RoleDashboardRedirectTest`, `RuntimeRoleAuditTest` |
| Super Admin university management | Super Admin | Creates, updates, lists, and soft-deletes universities | `superadmin.universities.*`, `SuperAdminController` | Yes: functional workflow audit |
| Super Admin settings | Super Admin | Stores system settings | `superadmin.settings.*`, `Setting` model | Yes: functional workflow audit |
| University Admin department creation | University Admin | Creates university departments | `universityadmin.departments.store`, `UniversityAdminController` | Yes: functional workflow audit |
| University Admin announcements | University Admin | Creates announcements and sends audience notifications | `universityadmin.announcements.*` | Yes: functional workflow audit |
| Student course enrollment | Student | Enrolls in eligible active courses and updates credits | `student.courses.enroll` | Yes: functional workflow audit |
| Student course dropping | Student | Drops the student’s own enrollment and adjusts credits | `student.enrollments.drop` | Yes: functional workflow audit |
| Lecturer attendance | Lecturer | Creates or updates attendance for enrolled students in assigned courses | `lecturer.attendance.*` | Yes: functional workflow audit |
| Lecturer results | Lecturer | Creates, updates, calculates, and publishes results for assigned courses | `lecturer.results.*`, `Result` model | Yes: functional workflow audit |
| Messaging | Parent, Student, Lecturer, and permitted university users | Sends direct messages with recipient and university authorization checks | Parent/lecturer message routes, `Message` model | Yes: functional workflow audit |
| Community posts and comments | All authenticated roles | Creates discussions, comments, views posts, and applies ownership authorization | `community.*`, `CommunityController` | Yes: functional workflow audit |
| AI insight empty-data handling and authorization | Super Admin, University Admin, Parent, Student | Shows insight dashboards/predictions and restricts generation/details by role | `ai-insights.*`, `AiInsightController` | Yes: functional workflow audit |

## 2. Implemented but Not Deeply Tested

| Feature | Who can use it | What it does | Current route/module | Automated coverage |
|---|---|---|---|---|
| Super Admin user status management | Super Admin | Activates or deactivates users | `superadmin.users.toggle-status` | Route/dashboard coverage only; no dedicated mutation test |
| Super Admin reports and activity logs | Super Admin | Displays system registrations, university statistics, and activity history | `superadmin.reports`, `superadmin.activity-logs` | Runtime navigation coverage; no data-rich assertions |
| University Admin student and lecturer management | University Admin | Creates and lists student and lecturer profiles | `universityadmin.students.*`, `universityadmin.lecturers.*` | Navigation coverage; creation mutation not deeply tested |
| University Admin course management | University Admin | Creates courses and assigns lecturers | `universityadmin.courses.*`, `universityadmin.courses.assign-lecturer` | Navigation coverage; allocation mutation not deeply tested |
| University Admin attendance, payments, communications | University Admin | Reviews attendance, payment records, and parent communications | `universityadmin.attendance`, `universityadmin.payments`, `universityadmin.communications` | Page rendering coverage; no complete data/report assertions |
| Student attendance, results, timetable, payments, GPA analytics | Student | Views academic and financial records | `student.attendance`, `student.results`, `student.timetable`, `student.payments`, `student.gpa-analytics` | Navigation/runtime coverage; limited populated-data assertions |
| Parent attendance, fees, academic progress, notifications | Parent | Reviews linked student records and notifications | `parent.attendance-reports`, `parent.fee-tracking`, `parent.academic-progress`, `parent.notifications` | Navigation/runtime coverage; limited populated-data assertions |
| Parent community and profile workflows | Parent | Participates in community and updates parent profile | `parent.community`, `parent.profile.*` | Partial runtime coverage; no dedicated mutation test |
| Lecturer course/student views and performance pages | Lecturer | Views assigned courses, enrolled students, and student performance | `lecturer.courses.*`, `lecturer.students.performance` | Navigation/runtime coverage; limited populated-data assertions |
| Lecturer message inbox | Lecturer | Views sent and received direct messages | `lecturer.messages` | Messaging mutation tested; inbox-specific assertions limited |
| Community reactions and solution marking | All authenticated users; discussion owner for solutions | Toggles reactions and marks a discussion comment as the solution | `community.reactions.toggle`, `community.comments.solution` | No dedicated automated workflow test |
| AI insight generation and actioning | Super Admin and University Admin for generation; authorized insight owners for actioning | Generates insight records and marks authorized insights as actioned | `ai-insights.generate`, `ai-insights.actioned` | Authorization/empty-data coverage only; generation/actioning not deeply tested |
| API notification actions | Authenticated users | Returns unread notification count and marks notifications read | `api.notifications.*` | No dedicated automated API test |

## 3. Intentionally Not Implemented

| Feature | Who can use it | What it would do | Current route/module | Automated coverage |
|---|---|---|---|---|
| HOD academic management workflows | HOD | Manage department courses, lecturers, attendance, and results | Only `hod.dashboard`; `OfficerDashboardController` | Dashboard runtime coverage only; workflow is intentionally absent |
| Faculty Officer faculty management workflows | Faculty Officer | Manage faculty-level students, courses, records, and reports | Only `faculty-officer/dashboard`; `OfficerDashboardController` | Dashboard runtime coverage only; workflow is intentionally absent |
| Department Officer department management workflows | Department Officer | Manage department-level students, courses, attendance, and records | Only `department-officer/dashboard`; `OfficerDashboardController` | Dashboard runtime coverage only; workflow is intentionally absent |
| Lecturer announcement creation | Lecturer | Create announcements from lecturer context | No lecturer announcement route/module | Not applicable |
| Dedicated faculty domain model and screens | University Admin, HOD, Faculty Officer | Represent faculties separately from departments | No faculty migration/model/routes/views | Not applicable |

## 4. Future Enhancement

| Feature | Who can use it | What it would add | Current route/module | Automated coverage |
|---|---|---|---|---|
| Complete HOD, Faculty Officer, and Department Officer modules | HOD, Faculty Officer, Department Officer | Role-specific CRUD, approvals, reports, and scoped authorization | Future modules beyond `OfficerDashboardController` | None currently |
| Faculty hierarchy and faculty-level authorization | Super Admin, University Admin, HOD, Faculty Officer | Faculty entities, faculty ownership, and faculty-scoped records | Future `Faculty` module | None currently |
| Exhaustive POST/PUT/PATCH/DELETE regression suite | All applicable roles | Covers every validation branch, denial path, redirect, flash message, and database mutation | Existing controllers and routes | Partial coverage only |
| Advanced community moderation | University Admin, moderators, discussion owners | Reporting, moderation queues, locking, and richer solution/reaction management | Existing `community.*` foundation | None currently |
| Production AI provider integration | Super Admin, University Admin, authorized academic users | Replace rule-based predictions with configurable provider-backed insight generation | Existing `AiInsight` module | None currently |
| Broader notification and messaging controls | All applicable roles | Message inbox actions, archive/search, delivery preferences, and richer notification management | Existing `Message` and `Notification` models | Partial coverage only |

## Role Summary

| Role | Current implemented scope | Current status |
|---|---|---|
| Super Admin | System dashboard, universities, users, settings, reports, activity logs, AI administration | Core flows implemented and selected mutations tested |
| University Admin | University dashboard, students, lecturers, departments, courses, attendance, payments, announcements, communications | Core flows implemented; selected mutations tested |
| Parent | Dashboard, linked students, attendance, fees, academic progress, notifications, messaging, community, profile | Core flows implemented; selected messaging flow tested |
| Student | Dashboard, course enrollment/drop, attendance, results, timetable, payments, GPA analytics, notifications, community, profile | Core enrollment/academic flows tested |
| Lecturer | Dashboard, assigned courses, students, attendance, results, performance, messaging | Core attendance/results/messaging flows tested |
| HOD | Shared officer dashboard | Role shell implemented; domain workflows intentionally absent |
| Faculty Officer | Shared officer dashboard | Role shell implemented; domain workflows intentionally absent |
| Department Officer | Shared officer dashboard | Role shell implemented; domain workflows intentionally absent |
