<?php

namespace Tests\Feature\Platform;

use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\GradingScale;
use App\Models\Result;
use App\Services\Academic\AcademicCalendar;
use App\Services\Academic\GpaCalculator;
use App\Services\Academic\GradingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsAcademicRecords;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

class AcademicStructureAndGradingTest extends TestCase
{
    use BuildsAcademicRecords, BuildsInstitutions, RefreshDatabase;

    public function test_admin_creates_a_session_with_terms_and_sets_the_current_term(): void
    {
        $a = $this->makeInstitution('AAA');
        $this->actingAs($a['admin'])->post(route('universityadmin.academics.sessions.store'), ['name' => '2030/2031', 'code' => '2030-2031', 'terms' => 2])->assertSessionHas('success');
        $session = AcademicSession::withoutGlobalScopes()->firstOrFail();
        $this->assertSame(2, $session->terms()->count());
        $term = $session->terms()->first();

        $this->post(route('universityadmin.academics.terms.current', $term))->assertSessionHas('success');
        $this->post(route('universityadmin.academics.terms.registration', $term))->assertSessionHas('success');
        $calendar = app(AcademicCalendar::class);
        $this->assertSame('2030-2031', $calendar->currentAcademicYear($a['institution']->id));
        $this->assertSame('1', $calendar->currentSemester($a['institution']->id));
        $this->assertTrue($calendar->registrationOpen($a['institution']->id));
        $this->get(route('universityadmin.academics'))->assertOk()->assertSee('2030/2031');
    }

    public function test_making_a_term_current_twice_keeps_it_current(): void
    {
        $a = $this->makeInstitution('AAA');
        $session = AcademicSession::create(['university_id' => $a['institution']->id, 'name' => 'S', 'code' => '2030-2031']);
        $term = AcademicTerm::create(['university_id' => $a['institution']->id, 'academic_session_id' => $session->id, 'name' => 'First', 'sequence' => 1]);
        app(AcademicCalendar::class)->makeCurrent($term->load('session'));
        app(AcademicCalendar::class)->makeCurrent($term);
        $this->assertTrue($term->fresh()->is_current);
        $this->assertTrue($session->fresh()->is_current);
    }

    public function test_session_code_must_be_consecutive_years_and_unique_per_institution(): void
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');
        $this->actingAs($a['admin'])->post(route('universityadmin.academics.sessions.store'), ['name' => 'Bad', 'code' => '2030-2035', 'terms' => 2])->assertSessionHasErrors('code');
        $this->post(route('universityadmin.academics.sessions.store'), ['name' => 'OK', 'code' => '2030-2031', 'terms' => 2])->assertSessionHas('success');
        $this->post(route('universityadmin.academics.sessions.store'), ['name' => 'Dup', 'code' => '2030-2031', 'terms' => 2])->assertSessionHasErrors('code');
        // The same code is fine for a different institution.
        $this->actingAs($b['admin'])->post(route('universityadmin.academics.sessions.store'), ['name' => 'OK', 'code' => '2030-2031', 'terms' => 3])->assertSessionHas('success');
    }

    public function test_admin_cannot_touch_another_institutions_term(): void
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');
        $session = AcademicSession::create(['university_id' => $b['institution']->id, 'name' => 'B', 'code' => '2030-2031']);
        $term = AcademicTerm::create(['university_id' => $b['institution']->id, 'academic_session_id' => $session->id, 'name' => 'First', 'sequence' => 1]);

        $this->actingAs($a['admin'])->post(route('universityadmin.academics.terms.current', $term))->assertNotFound();
        $this->assertFalse($term->fresh()->is_current);
    }

    public function test_faculty_and_programme_creation_is_scoped(): void
    {
        $a = $this->makeInstitution('AAA');
        $b = $this->makeInstitution('BBB');
        $this->actingAs($a['admin'])->post(route('universityadmin.academics.faculties.store'), ['name' => 'Faculty of Science'])->assertSessionHas('success');
        $this->post(route('universityadmin.academics.programmes.store'), ['name' => 'Computer Science', 'code' => 'CSC', 'department_id' => $b['department']->id, 'duration_years' => 4])->assertSessionHasErrors('department_id');
        $this->post(route('universityadmin.academics.programmes.store'), ['name' => 'Computer Science', 'code' => 'CSC', 'department_id' => $a['department']->id, 'duration_years' => 4, 'admissions_open' => 1])->assertSessionHas('success');
        $this->assertDatabaseHas('programmes', ['university_id' => $a['institution']->id, 'code' => 'CSC', 'admissions_open' => true]);
    }

    public function test_grading_preset_is_editable_and_band_gaps_are_rejected(): void
    {
        $a = $this->makeInstitution('AAA');
        $this->actingAs($a['admin'])->post(route('universityadmin.grading.store'), ['preset' => 'five_point'])->assertSessionHas('success');
        $scale = GradingScale::withoutGlobalScopes()->firstOrFail();
        $this->assertTrue($scale->is_default);

        $bands = [
            ['grade' => 'A', 'min_score' => 70, 'max_score' => 100, 'points' => 5],
            ['grade' => 'F', 'min_score' => 0, 'max_score' => 50, 'points' => 0], // leaves 50.01-69.99 uncovered
        ];
        $payload = ['name' => 'Custom', 'max_point' => 5, 'pass_point' => 1, 'ca_max' => 40, 'exam_max' => 60, 'bands' => $bands];
        $this->put(route('universityadmin.grading.update', $scale), $payload)->assertSessionHasErrors('bands');

        $payload['bands'][1]['max_score'] = 69.99;
        $this->put(route('universityadmin.grading.update', $scale), $payload)->assertSessionHas('success');
        $this->assertSame(2, $scale->bands()->count());

        $payload['ca_max'] = 50; // 50 + 60 != 100
        $this->put(route('universityadmin.grading.update', $scale), $payload)->assertSessionHasErrors('ca_max');
    }

    public function test_results_use_the_institution_scale_and_fall_back_to_legacy_bands(): void
    {
        $a = $this->makeInstitution('AAA');
        $legacy = new Result(['course_id' => $a['course']->id, 'total_score' => 72]);
        $legacy->calculateGrade();
        $this->assertSame('A', $legacy->grade);
        $this->assertEquals(4.0, $legacy->grade_points, 'Without a configured scale the legacy 4-point bands apply.');

        $this->fivePointScale($a['institution']);
        $graded = new Result(['course_id' => $a['course']->id, 'total_score' => 72]);
        $graded->calculateGrade();
        $this->assertSame('A', $graded->grade);
        $this->assertEquals(5.0, $graded->grade_points);
        $graded->total_score = 46;
        $graded->calculateGrade();
        $this->assertSame('D', $graded->grade);
        $this->assertEquals(2.0, $graded->grade_points);
    }

    public function test_gpa_and_cgpa_are_credit_weighted_across_terms(): void
    {
        $a = $this->makeInstitution('AAA');
        $this->fivePointScale($a['institution']);
        $c2 = $this->extraCourse($a, 'C2', ['credits' => 2]);
        $c3 = $this->extraCourse($a, 'C3', ['credits' => 4, 'semester' => '2']);
        $this->publishedResult($a['student'], $a['course'], 5, 'A', '2030-2031', '1', 3); // 15
        $this->publishedResult($a['student'], $c2, 3, 'C', '2030-2031', '1', 2);           // 6  => GPA 21/5 = 4.2
        $this->publishedResult($a['student'], $c3, 2, 'D', '2030-2031', '2', 4);           // 8  => GPA 2.0, CGPA 29/9 = 3.22
        Result::create(['student_id' => $a['student']->id, 'course_id' => $c3->id, 'semester' => '1', 'academic_year' => '2031-2032', 'grade_points' => 0, 'credit_hours' => 4, 'status' => 'draft']);

        $terms = app(GpaCalculator::class)->termSummaries($a['student']);
        $this->assertCount(2, $terms, 'Draft results never count.');
        $this->assertSame(4.2, $terms[0]['gpa']);
        $this->assertSame(2.0, $terms[1]['gpa']);
        $this->assertSame(3.22, $terms[1]['cgpa']);
        $this->assertSame(3.22, app(GpaCalculator::class)->cgpa($a['student']));
        $this->assertSame('Second class (upper)', app(GpaCalculator::class)->classification(3.6, 5));

        $this->actingAs($a['student']->user)->get(route('student.transcript'))->assertOk()->assertSee('3.22')->assertSee('4.20');
        $this->get(route('student.transcript.pdf'))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_band_validator_detects_overlaps_and_duplicates(): void
    {
        $problems = app(GradingService::class)->bandProblems([
            ['grade' => 'A', 'min_score' => 60, 'max_score' => 100, 'points' => 5],
            ['grade' => 'A', 'min_score' => 0, 'max_score' => 65, 'points' => 0],
        ], 5);
        $this->assertNotEmpty($problems);
        $this->assertTrue(collect($problems)->contains(fn ($p) => str_contains($p, 'overlaps')));
        $this->assertTrue(collect($problems)->contains(fn ($p) => str_contains($p, 'twice')));
    }
}
