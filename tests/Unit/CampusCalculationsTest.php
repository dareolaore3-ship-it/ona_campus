<?php

namespace Tests\Unit;

use App\Models\GradingScale;
use App\Models\Hostel;
use App\Models\HostelRoom;
use App\Models\RoomAllocation;
use App\Models\Scholarship;
use App\Models\University;
use App\Services\Academic\AttendanceService;
use App\Services\Academic\GpaCalculator;
use App\Services\Academic\GradingService;
use App\Services\Campus\LibraryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

/** Pure calculations behind grades, GPA, attendance, library fines, scholarships and hostel capacity. */
class CampusCalculationsTest extends TestCase
{
    use BuildsInstitutions, RefreshDatabase;

    private function institution(): University
    {
        return University::create(['name' => 'Unit Test Institution', 'code' => 'UTI', 'status' => 'active']);
    }

    public function test_five_point_scale_boundaries(): void
    {
        $scale = GradingScale::createFromPreset($this->institution()->id, 'five_point');
        $cases = [100 => ['A', 5.0], 70 => ['A', 5.0], 69.99 => ['B', 4.0], 60 => ['B', 4.0], 59.5 => ['C', 3.0], 50 => ['C', 3.0], 49 => ['D', 2.0], 45 => ['D', 2.0], 44.99 => ['E', 1.0], 40 => ['E', 1.0], 39.99 => ['F', 0.0], 0 => ['F', 0.0]];
        foreach ($cases as $score => [$grade, $points]) {
            $band = $scale->gradeFor((float) $score);
            $this->assertSame($grade, $band['grade'], "score {$score}");
            $this->assertSame($points, $band['points'], "score {$score}");
        }
    }

    public function test_four_point_scale_boundaries(): void
    {
        $scale = GradingScale::createFromPreset($this->institution()->id, 'four_point');
        $cases = [75 => ['A', 4.0], 74.99 => ['AB', 3.5], 70 => ['AB', 3.5], 65 => ['B', 3.25], 60 => ['BC', 3.0], 55 => ['C', 2.75], 50 => ['CD', 2.5], 45 => ['D', 2.25], 40 => ['E', 2.0], 39 => ['F', 0.0]];
        foreach ($cases as $score => [$grade, $points]) {
            $band = $scale->gradeFor((float) $score);
            $this->assertSame($grade, $band['grade'], "score {$score}");
            $this->assertSame($points, $band['points'], "score {$score}");
        }
        $this->assertEquals(2.0, $scale->pass_point);
    }

    public function test_ca_and_exam_totals_are_bounded_by_the_scale(): void
    {
        $scale = GradingScale::createFromPreset($this->institution()->id, 'five_point'); // 30 + 70
        $grading = app(GradingService::class);
        $this->assertSame(73.5, $grading->total($scale, 25.5, 48));
        $this->assertSame(48.0, $grading->total($scale, null, 48));
        $this->assertNull($grading->total($scale, null, null));
        $this->expectException(ValidationException::class);
        $grading->total($scale, 31, 50);
    }

    public function test_gpa_is_credit_weighted_and_classified_against_the_scale_maximum(): void
    {
        $calc = new GpaCalculator();
        $r = fn (float $points, int $units) => (object) ['grade_points' => $points, 'credit_hours' => $units];
        // (5*3 + 4*2 + 0*1) / 6 = 23/6 = 3.83
        $this->assertSame(3.83, $calc->gpa(collect([$r(5, 3), $r(4, 2), $r(0, 1)])));
        $this->assertNull($calc->gpa(collect()));
        $this->assertNull($calc->gpa(collect([$r(5, 0)])));
        $this->assertSame('First class', $calc->classification(4.6, 5));
        $this->assertSame('Second class (upper)', $calc->classification(3.83, 5));
        $this->assertSame('Second class (lower)', $calc->classification(2.6, 5));
        $this->assertSame('First class', $calc->classification(3.6, 4));
        $this->assertSame('Not yet classified', $calc->classification(null, 5));
    }

    public function test_attendance_percentage_excludes_excused_and_honours_the_late_rule(): void
    {
        $this->assertSame(66.7, AttendanceService::tally(['present' => 1, 'late' => 1, 'absent' => 1, 'excused' => 5])['percentage']);
        $this->assertSame(33.3, AttendanceService::tally(['present' => 1, 'late' => 1, 'absent' => 1], false)['percentage']);
        $this->assertNull(AttendanceService::tally(['excused' => 3])['percentage']);
        $this->assertSame(100.0, AttendanceService::tally(['present' => 4])['percentage']);
        $this->assertSame(8, AttendanceService::tally(['present' => 1, 'late' => 1, 'absent' => 1, 'excused' => 5])['total']);
    }

    public function test_library_fine_counts_whole_overdue_days_only(): void
    {
        $due = Carbon::parse('2026-03-10');
        $this->assertSame(0.0, LibraryService::fine($due, Carbon::parse('2026-03-09'), 50));
        $this->assertSame(0.0, LibraryService::fine($due, Carbon::parse('2026-03-10 18:00'), 50));
        $this->assertSame(50.0, LibraryService::fine($due, Carbon::parse('2026-03-11 08:00'), 50));
        $this->assertSame(1050.0, LibraryService::fine($due, Carbon::parse('2026-03-31'), 50));
        $this->assertSame(0.0, LibraryService::fine($due, Carbon::parse('2026-04-30'), 0));
    }

    public function test_scholarship_amount_is_capped_at_the_base(): void
    {
        $percent = new Scholarship(['value_type' => 'percent', 'value' => 25]);
        $this->assertSame(50000.0, $percent->amountFor(200000));
        $full = new Scholarship(['value_type' => 'percent', 'value' => 150]);
        $this->assertSame(1000.0, $full->amountFor(1000));
        $fixed = new Scholarship(['value_type' => 'fixed', 'value' => 80000]);
        $this->assertSame(50000.0, $fixed->amountFor(50000));
        $this->assertSame(80000.0, $fixed->amountFor(90000));
        $this->assertSame(0.0, $fixed->amountFor(0));
    }

    public function test_hostel_room_occupancy_counts_only_current_allocations_for_the_session(): void
    {
        $a = $this->makeInstitution('HHH');
        $hostel = Hostel::withoutGlobalScopes()->create(['university_id' => $a['institution']->id, 'name' => 'Block A', 'gender' => 'mixed']);
        $room = HostelRoom::create(['hostel_id' => $hostel->id, 'number' => '101', 'capacity' => 2, 'is_available' => true]);
        $base = ['hostel_room_id' => $room->id, 'student_id' => $a['student']->id, 'allocated_by' => $a['admin']->id];
        RoomAllocation::withoutGlobalScopes()->create($base + ['university_id' => $a['institution']->id, 'academic_year' => '2030-2031']);
        RoomAllocation::withoutGlobalScopes()->create($base + ['university_id' => $a['institution']->id, 'academic_year' => '2031-2032', 'vacated_at' => now()]);
        RoomAllocation::withoutGlobalScopes()->create($base + ['university_id' => $a['institution']->id, 'academic_year' => '2031-2032']);
        $this->assertSame(1, $room->occupants('2030-2031'));
        $this->assertSame(1, $room->occupants('2031-2032'), 'A vacated bed is free again.');
        $this->assertSame(0, $room->occupants('2032-2033'));
    }
}
