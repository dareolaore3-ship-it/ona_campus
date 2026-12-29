# Ona Campus — feature inventory

Honest status of every module on branch `feat/ona-campus-complete-platform`. It supersedes
`DEFENSE_FEATURE_MATRIX.md`, which describes an earlier state of the code.

**Status key**

| Status | Meaning |
|---|---|
| Working | Implemented end to end, reachable from the navigation, covered by automated tests. |
| Partial | Works, but with a stated gap (missing UI for part of it, a parallel older path, or demo-only behaviour). |
| UI-only | Screen exists but the action behind it is simulated or not wired. |
| Missing | Not built. |
| Broken | Known not to work. (None known at the time of writing; see "Known issues".) |

Automated coverage: the PHPUnit suite (feature, acceptance and unit tests) runs on SQLite and on
MySQL/MariaDB. `tests/Feature/Demo/DemoCampusSmokeTest.php` seeds the full demo and opens every
page without route parameters as each demo role, failing on any server error.

## Platform and tenancy

| Module | Status | Notes |
|---|---|---|
| Multi-institution tenancy | Working | Every institution-owned model carries `university_id`; a global scope isolates records per signed-in user's institution; isolation tests cover cross-institution access. |
| Super admin: institutions, setup checklist, grading presets, per-institution settings | Working | Create/edit/delete institutions, choose a 5.0 / 4.0 / percentage grading preset, set currency, timezone and policies. |
| Super admin: users, activity log, reports, platform settings | Working | Users can be filtered and (de)activated (not one's own account). Reports show per-institution sizes and new accounts per month (server-rendered bars; the old chart helper never existed). |
| Platform enquiries (product contact form) | Working | Listed with status workflow; replies happen by email outside the app. |
| Roles and dashboards | Working | Super admin, institution admin, registrar, bursar, lecturer, student, parent, HOD, faculty officer, department officer, community user; each lands on its own dashboard. |
| HOD / faculty officer / department officer | Partial | Dashboard plus read-only students, lecturers and courses in their scope. No approvals or editing of their own. |

## Institution administration

| Module | Status | Notes |
|---|---|---|
| Institution settings (identity, contact, parent-access policy, public website switch) | Working | Changes are audit-logged. Currency and timezone are set by the platform team. |
| Academic structure: faculties, departments, programmes, sessions, terms, current term, registration window, calendar | Working | |
| Students (list, filters, create, profile, status, promotion, programme assignment) | Working | |
| Lecturers (list, create) and course allocation | Working | |
| Courses (create, edit, archive, allocate lecturer) | Working | |
| Timetable (weekly classes and exams, venues, clash detection) | Working | Clashes are checked per lecturer, venue and level within one institution. |
| Announcements (audience, priority, drafts, expiry, optional public) | Working | Publishing notifies the audience. |
| Events (audience, public flag, drafts/cancelled) | Working | |
| Attendance overview (by date, course, status) | Working | Date/course/status filters were added in this pass. |
| Parent contacts and parent link requests | Working | Messaging all parents is done through an announcement to Parents. |
| Audit log | Working | Read-only. |
| Insights ("AI insights") | Partial | Rule-based signals (CGPA and attendance thresholds) and a simple GPA trend. Not a trained model; labelled as such in the UI. |

## Registry and admissions

| Module | Status | Notes |
|---|---|---|
| Online application (public), tracking by reference, admission letter PDF | Working | |
| Application review workflow (submitted → under review → admitted/rejected → enrolled) | Working | Enrolment creates the student account. |
| Course registration approvals | Working | Only when the institution requires approval; otherwise registration is immediate. |

## Teaching and results

| Module | Status | Notes |
|---|---|---|
| Lecturer class registers (open session, mark, correct with audit trail) | Working | |
| Lecturer quick attendance (one form per class and date) | Working | Older, simpler path kept alongside registers. |
| Gradebook (CA + exam on the institution's scale, submit for approval) | Working | |
| Lecturer quick results entry (component scores out of 100, publish/submit selected) | Partial | Older path kept for compatibility; it averages four components instead of using the CA/exam split of the grading scale. The gradebook is the recommended path. A bug that posted the wrong session/semester was fixed in this pass. |
| Result review and publication by the institution, correction requests | Working | |
| Coursework: materials, assignments, submissions, grading | Working | |
| Lecturer messages (conversations, reply, compose to own students and their parents) | Working | Compose/reply UI added in this pass; recipients are limited server-side. |
| Student performance (lecturer view, own courses only) | Working | |

## Student portal

| Module | Status | Notes |
|---|---|---|
| Course registration and dropping | Working | Credit limit per term enforced. |
| Timetable (week view) | Working | |
| Attendance (records and per-course summary with threshold warnings) | Working | |
| Results, GPA trend, transcript (HTML and PDF) | Working | Only published results are shown. GPA bars scale to the institution's maximum grade point. |
| Fees: invoices, submit proof of payment, receipts PDF | Working | No card gateway: students pay by bank transfer/POS and the bursary verifies. |
| Payment history (bursary-recorded payments) | Partial | Shows the older "recorded payments" ledger; invoices live on the Fees page. See "Known issues". |
| Parent access approvals (accept, reject, withdraw) | Working | |
| Notifications and preferences | Working | Email delivery only when a real mailer is configured and the user opted in. |
| Hostel, library, documents, support tickets | Working | Campus modules with their own tests. |

## Parent portal

| Module | Status | Notes |
|---|---|---|
| Connect a child (student number + student approval) | Working | |
| Child overview (CGPA, attendance, published results, fees) | Working | Fees now read the current invoices in the institution's currency (previously a legacy ledger with a hard-coded ₦). |
| Attendance, academic progress, timetable | Working | |
| Fees: invoices and pay | Working | Same bank-transfer + verification flow as students. |
| Recorded fees (legacy ledger) | Partial | Same caveat as the student payment history. |
| Message a lecturer | Working | Only lecturers teaching the parent's linked children. |
| Academic report (on-screen, printable) and PDF | Working | |
| "Email me this report" | UI-only | Deliberately a demonstration: it audit-logs the request and says no email was sent. |

## Finance (bursar)

| Module | Status | Notes |
|---|---|---|
| Fee categories, fee structures, invoice generation, adjustments, cancellation | Working | |
| Payment verification with receipts, evidence download, CSV report | Working | A bursar cannot verify a payment they recorded themselves. |
| Scholarships | Working | |
| Recorded payments (institution admin) | Partial | Older ledger (`payments` table) running beside invoices (`invoices`/`fee_payments`). Both work, but totals are not merged. |
| Online card/bank gateway | Missing | By design for now. |

## Community and communication

| Module | Status | Notes |
|---|---|---|
| Discussions (create, edit, remove, reply, mark answer, pinned, categories, search) | Working | Edit/remove and "mark as the answer" controls were added to the thread page in this pass. |
| Reactions | Partial | Backend route exists; no reaction buttons in the UI. |
| Threaded replies to a reply | Partial | Stored and displayed; no "reply to this reply" control. |
| Public institution website (home, programmes, admissions, news, events, gallery, contact, alumni) | Working | Data-driven per institution; no invented staff or people. |
| Website content management (posts, gallery) | Working | |
| Alumni profile | Working | |
| Gmail sending integration | Partial | Optional; off unless configured with Google OAuth credentials. |

## Account and privacy

| Module | Status | Notes |
|---|---|---|
| Login, registration (student/parent self-registration, lecturer application), password reset, email verification | Working | |
| Profile, password change, data export, account deletion | Working | |

## Known issues and limits

1. **Two fee ledgers.** Invoices (`invoices`, `fee_payments`) are the current billing system. The older
   `payments` ledger is still used by "Recorded payments", the student payment history, parent
   "Recorded fees" and the fee section of the parent academic report. Merging them is the next
   finance task.
2. **Two results-entry paths.** The gradebook is correct for the institution's scale; the quick
   results page averages components and should be retired once institutions move to the gradebook.
3. **Officer roles are read-only.**
4. **No payment gateway**, by design; payments are verified manually against bank records.
5. The default `DatabaseSeeder` is for local demonstrations only. Every demo seeder refuses to run
   when `APP_ENV=production`.

## Demo data

`php artisan migrate:fresh --seed` (outside the test environment) builds the fictional **Ona
Demonstration University** in Ado-Ekiti: five departments, a 5.0 grading scale, 20 courses,
25 students, six lecturers, a clash-free timetable, five weeks of class registers, last session's
published results, draft CA scores, invoices with verified and pending payments, notices, events
and discussions. All names, addresses and phone numbers are invented. Logins are listed in the README.
