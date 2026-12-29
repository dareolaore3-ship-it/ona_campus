<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Comment;
use App\Models\Course;
use App\Models\Department;
use App\Models\Discussion;
use App\Models\Enrollment;
use App\Models\Event;
use App\Models\GradingScale;
use App\Models\Lecturer;
use App\Models\ParentChildLink;
use App\Models\ParentModel;
use App\Models\Programme;
use App\Models\Result;
use App\Models\Role;
use App\Models\Student;
use App\Models\Timetable;
use App\Models\University;
use App\Models\User;
use App\Models\Venue;
use App\Services\AcademicPerformanceService;
use App\Services\Academic\AcademicCalendar;
use App\Services\Academic\GradingService;
use App\Services\Finance\BillingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Day-to-day activity for the synthetic "Ona Demonstration University" so every
 * portal has something real to show after `php artisan migrate:fresh --seed`:
 * a 5.0 grading scale, first- and second-semester courses per department, more
 * students, registrations, a clash-free weekly timetable, five weeks of class
 * registers, last session's published results, this term's draft scores,
 * invoices with verified and pending payments, announcements, events and
 * community discussions.
 *
 * Every name, address, phone number and record is invented. The seeder is
 * deterministic (no random numbers), safe to re-run, and refuses production.
 * DatabaseSeeder skips it in the automated test environment so tests keep
 * control of their own fixtures.
 */
class DemoCampusSeeder extends Seeder
{
    use Concerns\RefusesProduction;

    private const STATUSES = [[78, 'present'], [87, 'late'], [96, 'absent'], [100, 'excused']];

    public function run(): void
    {
        $this->refuseInProduction();

        $institution = University::where('code', 'DEMO-UNI')->first();
        if (! $institution) {
            return;
        }

        DB::transaction(function () use ($institution) {
            $year = AcademicCalendar::legacyAcademicYear();
            [$y1] = explode('-', $year);
            $previousYear = ((int) $y1 - 1) . '-' . (int) $y1;

            $scale = GradingScale::withoutGlobalScopes()->where('university_id', $institution->id)->first()
                ?? GradingScale::createFromPreset($institution->id, 'five_point');
            app(GradingService::class)->forget();

            $departments = Department::withoutGlobalScopes()->where('university_id', $institution->id)->get()->keyBy('code');
            $lecturers = Lecturer::withoutGlobalScopes()->with('user')->where('university_id', $institution->id)->get();
            $lecturerFor = fn (Department $d) => $lecturers->firstWhere('department_id', $d->id) ?? $lecturers->first();

            $this->moreStudents($institution, $departments);
            $students = Student::withoutGlobalScopes()->with('user')->where('university_id', $institution->id)->orderBy('student_id')->get();
            $programmes = Programme::withoutGlobalScopes()->where('university_id', $institution->id)->get()->keyBy('department_id');
            foreach ($students as $student) {
                if (! $student->programme_id && ($programme = $programmes->get($student->department_id))) {
                    $student->update(['programme_id' => $programme->id]);
                }
            }

            [$current, $past] = $this->courses($institution, $departments, $lecturerFor, $year, $previousYear);
            $venues = Venue::withoutGlobalScopes()->where('university_id', $institution->id)->orderBy('id')->get();
            $this->timetable($current, $venues, $year);
            $registrations = $this->register($students, $current, $year);
            $this->registers($institution, $current, $registrations, $year);
            $this->pastResults($students, $past, $scale, $previousYear);
            $this->draftScores($current, $registrations, $scale, $year);

            $performance = app(AcademicPerformanceService::class);
            foreach ($students as $student) {
                $cgpa = $performance->analyze($student)['cgpa'];
                $student->update(['cgpa' => $cgpa, 'total_credits' => (int) Result::where('student_id', $student->id)->where('status', 'published')->where('grade_points', '>', 0)->sum('credit_hours')]);
            }

            $this->fees($institution, $students, $year);
            $this->parents($institution, $students);
            $this->communication($institution, $students);
        });
    }

    private function moreStudents(University $institution, $departments): void
    {
        $role = Role::where('slug', Role::STUDENT)->first();
        $people = [
            ['Adaeze', 'Nwachukwu', 'female'], ['Babajide', 'Olatunji', 'male'], ['Rukayat', 'Lawal', 'female'], ['Somtochukwu', 'Ibe', 'male'],
            ['Damilola', 'Akinola', 'female'], ['Yusuf', 'Garba', 'male'], ['Ebunoluwa', 'Ojo', 'female'], ['Kelechi', 'Uzor', 'male'],
            ['Mariam', 'Sani', 'female'], ['Opeyemi', 'Afolabi', 'male'], ['Chidinma', 'Agu', 'female'], ['Femi', 'Oyelaran', 'male'],
            ['Hauwa', 'Danjuma', 'female'], ['Gbenga', 'Adesina', 'male'],
        ];
        $codes = $departments->keys()->values();
        foreach ($people as $i => [$first, $last, $gender]) {
            $email = strtolower($first . '.' . $last) . '@edusync.com';
            $user = User::firstOrCreate(['email' => $email], [
                'role_id' => $role->id, 'university_id' => $institution->id, 'name' => "{$first} {$last}",
                'password' => Hash::make('password'), 'gender' => $gender, 'is_active' => true, 'email_verified_at' => now(),
                'phone' => sprintf('+234 800 000 %04d', 200 + $i),
                'address' => sprintf('%d %s, %s', 3 + $i * 4, ['Adebayo Street', 'Ijigbo Road', 'Okesa Close', 'Fajuyi Avenue', 'Basiri Layout', 'Housing Estate Road', 'Atikankan Lane'][$i % 7], $i % 3 ? 'Ado-Ekiti, Ekiti State' : 'Ikeja, Lagos State'),
            ]);
            $dept = $departments[$codes[$i % $codes->count()]];
            Student::firstOrCreate(['user_id' => $user->id], [
                'university_id' => $institution->id, 'department_id' => $dept->id,
                'student_id' => sprintf('STU-2024-%03d', 12 + $i),
                'year' => (string) ($i % 2 + 1), 'semester' => '1', 'enrollment_status' => 'active',
                'enrollment_date' => now()->subMonths($i % 2 ? 14 : 2),
            ]);
        }
        // Keep the original demo accounts on the first semester of the current term.
        Student::withoutGlobalScopes()->where('university_id', $institution->id)->update(['semester' => '1']);
    }

    /** @return array{0: \Illuminate\Support\Collection, 1: \Illuminate\Support\Collection} */
    private function courses(University $institution, $departments, callable $lecturerFor, string $year, string $previousYear): array
    {
        // [code, title, department, level, units]
        $first = [
            ['GST 101', 'Use of English I', 'CSC', 1, 2], ['CSC 101', 'Introduction to Computer Science', 'CSC', 1, 3], ['CSC 103', 'Introduction to Programming', 'CSC', 1, 3],
            ['CSC 201', 'Data Structures', 'CSC', 2, 3], ['CSC 203', 'Discrete Structures', 'CSC', 2, 3], ['CSC 205', 'Operating Systems I', 'CSC', 2, 3],
            ['MTH 101', 'Elementary Mathematics I', 'MTH', 1, 3], ['MTH 201', 'Linear Algebra I', 'MTH', 2, 3],
            ['PHY 101', 'General Physics I', 'PHY', 1, 3], ['PHY 201', 'Electromagnetism', 'PHY', 2, 3],
            ['ACC 101', 'Principles of Accounting I', 'ACC', 1, 3], ['ACC 201', 'Cost Accounting', 'ACC', 2, 3],
            ['EEE 101', 'Workshop Practice', 'EEE', 1, 2], ['EEE 201', 'Circuit Theory I', 'EEE', 2, 3],
        ];
        $second = [
            ['GST 102', 'Nigerian Peoples and Culture', 'CSC', 1, 2], ['CSC 102', 'Introduction to Problem Solving', 'CSC', 1, 3], ['MTH 102', 'Elementary Mathematics II', 'MTH', 1, 3],
            ['PHY 102', 'General Physics II', 'PHY', 1, 3], ['ACC 102', 'Principles of Accounting II', 'ACC', 1, 3], ['EEE 102', 'Engineering Drawing', 'EEE', 1, 2],
        ];
        $make = function (array $row, string $semester, string $session, string $status) use ($institution, $departments, $lecturerFor) {
            [$code, $name, $dept, $level, $units] = $row;
            $department = $departments[$dept];
            $lecturer = $lecturerFor($department);

            return Course::withoutGlobalScopes()->updateOrCreate(
                ['university_id' => $institution->id, 'code' => $code],
                ['department_id' => $department->id, 'lecturer_id' => $lecturer?->id, 'name' => $name, 'credits' => $units, 'year' => (string) $level,
                    'semester' => $semester, 'academic_year' => $session, 'type' => $code === 'EEE 101' ? 'practical' : 'core', 'hours_per_week' => $units,
                    'max_students' => 120, 'status' => $status, 'description' => "Synthetic course for demonstration: {$name}."]
            );
        };
        $current = collect($first)->map(fn ($r) => $make($r, '1', $year, 'active'));
        // Last session's courses: level-1 first semester (re-used rows above) plus second-semester courses.
        $past = collect($second)->map(fn ($r) => $make($r, '2', $previousYear, 'completed'));

        return [$current, $past];
    }

    private function timetable($courses, $venues, string $year): void
    {
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
        $times = [['08:00', '10:00'], ['10:00', '12:00'], ['12:00', '14:00'], ['14:00', '16:00']];
        foreach ($courses->values() as $i => $course) {
            // One unique slot per course across the grid, so no lecturer, venue or level ever clashes.
            $day = $days[$i % 5];
            [$start, $end] = $times[intdiv($i, 5) % 4];
            $venue = $venues->isNotEmpty() ? $venues[$i % $venues->count()] : null;
            Timetable::updateOrCreate(
                ['course_id' => $course->id, 'academic_year' => $year, 'entry_type' => 'class'],
                ['lecturer_id' => $course->lecturer_id, 'department_id' => $course->department_id, 'year' => $course->year, 'semester' => '1',
                    'day' => $day, 'start_time' => $start, 'end_time' => $end, 'venue' => $venue?->name ?? 'Lecture Theatre 1', 'venue_id' => $venue?->id]
            );
        }
    }

    /** @return \Illuminate\Support\Collection<int, \Illuminate\Support\Collection> course id => students */
    private function register($students, $courses, string $year)
    {
        $byCode = $courses->keyBy('code');
        $map = collect();
        foreach ($students as $student) {
            $dept = $student->department_id;
            $level = (string) $student->year;
            $taken = $courses->filter(fn ($c) => (int) $c->department_id === (int) $dept && (string) $c->year === $level);
            if ($level === '1') {
                $taken = $taken->merge([$byCode['GST 101'], $byCode['MTH 101']]);
            } elseif ($level === '2' && in_array($student->department?->code, ['EEE', 'PHY'], true)) {
                $taken = $taken->push($byCode['MTH 201']);
            }
            foreach ($taken->unique('id') as $course) {
                Enrollment::updateOrCreate(
                    ['student_id' => $student->id, 'course_id' => $course->id, 'semester' => '1', 'academic_year' => $year],
                    ['lecturer_id' => $course->lecturer_id, 'status' => 'enrolled', 'enrollment_date' => now()->subWeeks(6)->toDateString(), 'approved_at' => now()->subWeeks(6)]
                );
                $map[$course->id] = ($map[$course->id] ?? collect())->push($student);
            }
        }

        return $map;
    }

    private function registers(University $institution, $courses, $registrations, string $year): void
    {
        $dayIndex = ['Monday' => 1, 'Tuesday' => 2, 'Wednesday' => 3, 'Thursday' => 4, 'Friday' => 5];
        foreach ($courses as $course) {
            $slot = Timetable::where('course_id', $course->id)->where('academic_year', $year)->first();
            $roster = $registrations[$course->id] ?? collect();
            if (! $slot || $roster->isEmpty() || ! $course->lecturer_id) {
                continue;
            }
            for ($week = 5; $week >= 1; $week--) {
                $date = Carbon::today()->subWeeks($week)->startOfWeek()->addDays($dayIndex[$slot->day] - 1);
                if ($date->isFuture()) {
                    continue;
                }
                $startsAt = substr((string) $slot->start_time, 0, 5);
                $session = AttendanceSession::withoutGlobalScopes()->where('course_id', $course->id)->whereDate('date', $date->toDateString())->where('starts_at', $startsAt)->first()
                    ?? AttendanceSession::withoutGlobalScopes()->create(['course_id' => $course->id, 'date' => $date->toDateString(), 'starts_at' => $startsAt,
                        'university_id' => $institution->id, 'lecturer_id' => $course->lecturer_id, 'topic' => 'Week ' . (6 - $week), 'semester' => '1', 'academic_year' => $year, 'closed_at' => $date->copy()->setTime(18, 0)]);
                foreach ($roster as $student) {
                    $roll = crc32($student->student_id . '|' . $course->code . '|' . $date->toDateString()) % 100;
                    // One student on the roster is often absent, so low-attendance alerts have something to show.
                    if ($student->student_id === 'STU-2024-005') {
                        $roll = ($roll + 60) % 100;
                    }
                    $status = collect(self::STATUSES)->first(fn ($s) => $roll < $s[0])[1];
                    $record = Attendance::where('student_id', $student->id)->where('course_id', $course->id)->whereDate('date', $date->toDateString())->first()
                        ?? new Attendance(['student_id' => $student->id, 'course_id' => $course->id, 'date' => $date->toDateString()]);
                    $record->fill(
                        ['lecturer_id' => $course->lecturer_id, 'status' => $status, 'marked_by' => 'lecturer', 'marked_at' => $date->copy()->setTime(10, 0), 'attendance_session_id' => $session->id,
                            'remarks' => $status === 'excused' ? 'Medical note seen' : null]
                    )->save();
                }
            }
        }
    }

    private function pastResults($students, $pastSecond, GradingScale $scale, string $previousYear): void
    {
        $firstSemester = Course::withoutGlobalScopes()->where('year', '1')->where('semester', '1')->where('status', 'active')
            ->whereIn('university_id', $students->pluck('university_id')->unique())->get();
        foreach ($students->where('year', '2') as $student) {
            $sets = [
                '1' => $firstSemester->filter(fn ($c) => (int) $c->department_id === (int) $student->department_id || in_array($c->code, ['GST 101', 'MTH 101'], true)),
                '2' => $pastSecond->filter(fn ($c) => (int) $c->department_id === (int) $student->department_id || in_array($c->code, ['GST 102', 'MTH 102'], true)),
            ];
            foreach ($sets as $semester => $courses) {
                foreach ($courses as $course) {
                    $seed = crc32($student->student_id . $course->code);
                    $ca = 12 + $seed % 19;            // 12–30
                    $exam = 25 + intdiv($seed, 7) % 46; // 25–70
                    $this->result($student, $course, $scale, $previousYear, $semester, $ca, $exam, 'published', now()->subMonths($semester === '1' ? 8 : 3));
                }
            }
        }
    }

    private function draftScores($courses, $registrations, GradingScale $scale, string $year): void
    {
        // Continuous assessment entered so far this term for two courses (drafts students cannot see).
        foreach ($courses->whereIn('code', ['CSC 201', 'CSC 101']) as $course) {
            foreach (($registrations[$course->id] ?? collect())->take(6) as $student) {
                $this->result($student, $course, $scale, $year, '1', 10 + crc32($student->student_id) % 20, null, 'draft', null);
            }
        }
    }

    private function result(Student $student, Course $course, GradingScale $scale, string $year, string $semester, float $ca, ?float $exam, string $status, ?Carbon $publishedAt): void
    {
        $total = $exam === null ? null : $ca + $exam;
        $band = $total === null ? null : $scale->gradeFor($total);
        Result::updateOrCreate(
            ['student_id' => $student->id, 'course_id' => $course->id, 'semester' => $semester, 'academic_year' => $year],
            ['lecturer_id' => $course->lecturer_id, 'ca_score' => $ca, 'exam_score' => $exam, 'assignment_score' => $ca, 'final_score' => $exam, 'total_score' => $total,
                'grade' => $band['grade'] ?? null, 'grade_points' => $band['points'] ?? null, 'grading_scale_id' => $scale->id, 'credit_hours' => (int) $course->credits,
                'status' => $status, 'approval_stage' => $status === 'published' ? 'published' : 'draft', 'published_at' => $publishedAt, 'submitted_at' => $publishedAt]
        );
    }

    private function fees(University $institution, $students, string $year): void
    {
        $bursar = User::where('email', 'bursar@edusync.com')->first() ?? User::where('email', 'university@edusync.com')->first();
        $admin = User::where('email', 'university@edusync.com')->first();
        $billing = app(BillingService::class);
        foreach ($students->values() as $i => $student) {
            $invoice = $billing->invoiceStudent($student, $year, '1', $admin);
            if (! $invoice || $invoice->payments()->exists()) {
                continue;
            }
            $plan = match ($i % 4) {
                0 => [$invoice->balance(), true],
                1 => [75000.0, true],
                2 => [50000.0, false],
                default => null,
            };
            if (! $plan) {
                continue;
            }
            [$amount, $verify] = $plan;
            $payment = $billing->submitPayment($invoice, [
                'amount' => min($amount, $invoice->balance()), 'method' => $i % 3 ? 'bank_transfer' : 'pos',
                'reference' => sprintf('DEMO-TRF-%04d', 100 + $i), 'paid_on' => now()->subDays(10 + $i)->toDateString(),
            ], $student->user);
            if ($verify) {
                $billing->verify($payment, $bursar, true);
            }
        }

        // A few fees taken at the bursary counter (teller), recorded straight onto the invoice ledger.
        $ledger = app(\App\Services\Finance\FeeLedger::class);
        foreach ($students->where('year', '2')->take(3)->values() as $i => $student) {
            $reference = sprintf('PAY-DEMO-%06d', $i + 1);
            if ($ledger->referenceTaken($student->university_id, $reference)) {
                continue;
            }
            $ledger->recordManual($student, [
                'reference_number' => $reference, 'type' => 'hostel', 'amount' => 45000, 'paid_amount' => $i === 2 ? 20000 : 45000,
                'semester' => '1', 'academic_year' => $year, 'paid_date' => now()->subDays(20)->toDateString(), 'payment_method' => 'Bank teller', 'description' => 'Hostel accommodation (synthetic)',
            ], $bursar ?? $admin);
        }
    }

    private function parents(University $institution, $students): void
    {
        $role = Role::where('slug', Role::PARENT)->first();
        $user = User::firstOrCreate(['email' => 'parent2@edusync.com'], [
            'role_id' => $role->id, 'university_id' => $institution->id, 'name' => 'Mrs. Ngozi Okonkwo', 'password' => Hash::make('password'),
            'phone' => '+234 800 000 0007', 'is_active' => true, 'email_verified_at' => now(), 'address' => '15 Okigwe Road, Owerri, Imo State',
        ]);
        $parent = ParentModel::firstOrCreate(['user_id' => $user->id], ['parent_id' => 'PAR-2024-002', 'occupation' => 'Trader', 'relationship' => 'mother', 'emergency_contact' => '+234 800 000 0008']);
        if ($child = $students->firstWhere('student_id', 'STU-2024-002')) {
            ParentChildLink::updateOrCreate(['parent_id' => $parent->id, 'student_id' => $child->id], ['status' => 'approved', 'relationship' => 'mother', 'requested_at' => now()->subMonths(2), 'approved_at' => now()->subMonths(2), 'verified_at' => now()->subMonths(2)]);
        }
        // A pending request so the student-side approval screen has something to act on.
        if ($child = $students->firstWhere('student_id', 'STU-2024-001')) {
            ParentChildLink::firstOrCreate(['parent_id' => $parent->id, 'student_id' => $child->id], ['status' => 'pending', 'relationship' => 'guardian', 'requested_at' => now()->subDay()]);
        }
    }

    private function communication(University $institution, $students): void
    {
        $admin = User::where('email', 'university@edusync.com')->first();
        $notices = [
            ['First semester examinations timetable', 'The first semester examination timetable will be published three weeks before examinations begin. Check your registered courses now; late registration closes with the add/drop window.', 'academic', 'students', 'high', false],
            ['Fees reminder for the session', 'Invoices for the current session are on the Fees page. Pay into the institution account shown there and upload your teller or transfer receipt so the bursary can verify it.', 'administrative', 'all', 'normal', false],
            ['Inter-faculty games week', 'Sports week starts after mid-semester break. Faculty representatives should submit team lists to the Student Affairs office.', 'event', 'all', 'normal', true],
            ['Parents and guardians forum', 'The management invites parents and guardians to a virtual forum on student welfare. A link will be shared by email to registered parents.', 'general', 'parents', 'normal', false],
        ];
        foreach ($notices as $i => [$title, $content, $type, $audience, $priority, $public]) {
            Announcement::withoutGlobalScopes()->firstOrCreate(['university_id' => $institution->id, 'title' => $title], [
                'user_id' => $admin->id, 'content' => $content, 'type' => $type, 'target_audience' => $audience, 'priority' => $priority,
                'status' => 'published', 'publish_at' => now()->subDays(12 - $i * 3), 'is_public' => $public,
            ]);
        }
        $events = [
            ['Matriculation ceremony', 'New students take the matriculation oath. Academic gowns are collected from the Student Affairs office.', 'Main Exam Hall', 18, 'all', true],
            ['Career and internship fair', 'Meet employers offering SIWES placements and graduate roles.', 'Lecture Theatre 1', 30, 'students', true],
            ['Senate meeting', 'Ratification of last session results.', 'Senate Chamber', 9, 'staff', false],
        ];
        foreach ($events as [$title, $description, $venue, $days, $audience, $public]) {
            Event::withoutGlobalScopes()->firstOrCreate(['university_id' => $institution->id, 'title' => $title], [
                'created_by' => $admin->id, 'description' => $description, 'venue' => $venue, 'starts_at' => now()->addDays($days)->setTime(10, 0),
                'ends_at' => now()->addDays($days)->setTime(13, 0), 'audience' => array_key_exists($audience, Event::AUDIENCES) ? $audience : 'all', 'is_public' => $public, 'status' => 'published',
            ]);
        }
        $threads = [
            ['STU-2024-001', 'Past questions for CSC 201?', 'Does anyone have a study group for Data Structures? I would like to practise linked lists and stacks before the test.', 'academic', ['CSC 201', 'study-group']],
            ['STU-2024-012', 'Hostel water supply in Block C', 'Water has been off in Block C since Tuesday. Has anyone reported it to the hall warden?', 'help', ['hostel']],
            ['STU-2024-003', 'SIWES placement tips', 'For those who did SIWES last year: how early did you start applying, and which companies replied?', 'career', ['siwes', 'internship']],
        ];
        foreach ($threads as $i => [$sid, $title, $content, $category, $tags]) {
            $author = $students->firstWhere('student_id', $sid)?->user;
            if (! $author) {
                continue;
            }
            $discussion = Discussion::firstOrCreate(['university_id' => $institution->id, 'title' => $title], [
                'user_id' => $author->id, 'content' => $content, 'category' => $category, 'tags' => $tags, 'status' => 'active', 'views' => 14 + $i * 9,
            ]);
            if ($discussion->wasRecentlyCreated) {
                $replier = $students[($i + 4) % $students->count()]->user;
                Comment::create(['discussion_id' => $discussion->id, 'user_id' => $replier->id, 'content' => ['Yes, we meet on Thursdays after the 2pm class in the library.', 'It was reported yesterday; maintenance said it should be fixed by Friday.', 'Start at least two months early and ask your HOD for a letter.'][$i]]);
                $discussion->update(['replies_count' => 1, 'last_reply_at' => now()]);
            }
        }
    }
}
