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
| HOD / faculty officer / department officer | Working | Scoped server-side to the officer's department (HOD, department officer) or faculty (faculty officer) inside their own institution: other institution → 404, outside scope → 403. HOD: approves/declines department course registrations before the registry (opt-in setting `registration_requires_hod_approval`), reviews department results (opt-in `results_require_hod_review`), allocates department lecturers to department courses, low-attendance list. Faculty officer: faculty results review (opt-in `results_require_faculty_review`), faculty report (page + CSV), read-only faculty timetable. Department officer: departmental timetable entries with clash checks, student record updates (level, programme and phone only), department course list (add, activate/deactivate), institution enquiries. Results chain: submitted → [HOD] → [faculty] → approved → published; each step is off unless the institution turns it on. |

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
| Lecturer quick results entry | Retired | The gradebook is the only entry path. `GET /lecturer/results` redirects to the course gradebook; the old store/publish endpoints return 410 and write nothing. On upgrade, quick-entry results are copied into CA/exam using the institution scale's split (CA + exam = the recorded total; grade, points, status and publication unchanged; component scores kept). Where a quick-entry row had no total, the upgrade derives one from the component average and rollback clears it again. |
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
| Payment history | Working | Reads the single invoice ledger (`invoices`/`fee_payments`), including payments imported from the old recorded-payments ledger. |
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
| Recorded fees | Working | Reads the invoice ledger; old recorded payments appear as imported legacy invoices. |
| Message a lecturer | Working | Only lecturers teaching the parent's linked children. |
| Academic report (on-screen, printable) and PDF download | Working | Fee section reads the invoice ledger. PDF download route checks the same verified-link authorisation. |
| "Email me this report" (parent report; student statement of result) | Working | Sends a real email with the PDF attached through Laravel's mailer to the signed-in parent's or student's own address. When mail is not configured (`MAIL_MAILER=log`/`array`, no `MAIL_HOST`, a remote host without credentials, or no sender address) or the transport fails, nothing breaks: the user gets a plain message and a PDF download link, the failure is logged, and the attempt is recorded in `report_deliveries` as `sent`, `failed` or `not_configured`. Only parents with an approved, verified link in the same institution can email a child's report; a student can only email their own. Delivery is synchronous (no queue). |

## Finance (bursar)

| Module | Status | Notes |
|---|---|---|
| Fee categories, fee structures, invoice generation, adjustments, cancellation | Working | |
| Payment verification with receipts, evidence download, CSV report | Working | A bursar cannot verify a payment they recorded themselves. |
| Scholarships | Working | |
| Recorded payments (institution admin) | Working | One ledger: "Record a payment" writes an invoice plus a verified invoice payment. The old `payments` table is renamed `legacy_payments` and kept read-only; the upgrade maps every row to an invoice and payment (or attaches it to an identical existing payment), keeping amounts, dates, references and the original row. The migration is idempotent and reversible (it refuses to roll back if new payments were recorded on imported invoices). |
| Online card/bank gateway | Missing | By design for now. |

## Community and communication

| Module | Status | Notes |
|---|---|---|
| Discussions (create, edit, remove, reply, mark answer, pinned, categories, search) | Working | Edit/remove and "mark as the answer" controls were added to the thread page in this pass. |
| Reactions | Working | Like / helpful / celebrate buttons on discussions and every reply; counts and the viewer's own state persist; one reaction per user per type is enforced by a unique index; other institutions' posts are not found. |
| Threaded replies to a reply | Working | Inline Reply form on any reply; threads show all descendants with "in reply to" context. |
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

1. **Enquiries are not department-scoped.** Department officers see the institution's enquiries,
   not only their department's (enquiries carry no department).
2. **Officer student-record edits are limited** to level, programme and phone; other fields stay
   with the institution admin/registrar.
3. **Officer approval steps are opt-in.** HOD and faculty review steps only apply when the
   institution turns on the matching setting; otherwise the existing admin/registrar path is used.
4. **Imported refunded legacy payments.** A legacy row marked `refunded` becomes an invoice for the
   original charge with the payment recorded as `refunded` (not counted as paid), so that invoice
   shows the full charge as outstanding; the original row (with its old balance) is kept in
   `legacy_payments` and the invoice's snapshot for the bursary to review.
5. **Report email is sent synchronously** (no queue worker needed); a slow SMTP server makes the
   click wait. Real delivery needs `MAIL_*` settings (see README).
6. **No payment gateway**, by design; payments are verified manually against bank records.
7. The default `DatabaseSeeder` is for local demonstrations only. Every demo seeder refuses to run
   when `APP_ENV=production`.

## Demo data

`php artisan migrate:fresh --seed` (outside the test environment) builds the fictional **Ona
Demonstration University** in Ado-Ekiti: five departments, a 5.0 grading scale, 20 courses,
25 students, six lecturers, a clash-free timetable, five weeks of class registers, last session's
published results, draft CA scores, invoices with verified and pending payments, notices, events
and discussions. Demo officer accounts are included: `hod@edusync.com` (HOD) and `department-officer@edusync.com`
(department officer) for the demo lecturer's department, and `faculty-officer@edusync.com` for the
Faculty of Science and Technology. All names, addresses and phone numbers are invented. Logins
(password `password`, non-production only) are listed in the README.
