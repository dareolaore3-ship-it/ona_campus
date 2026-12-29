<?php

namespace Tests\Feature;

use App\Models\Result;
use App\Services\Academic\GpaCalculator;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\BuildsAcademicRecords;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

/** Upgrade path for results written by the retired quick-entry page (DDL: own schema, see FeeLedgerConsolidationTest). */
class QuickEntryResultsUpgradeTest extends TestCase
{
    use BuildsAcademicRecords, BuildsInstitutions;

    private object $migration;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate:fresh');
        $this->migration = require database_path('migrations/2026_12_31_000002_move_quick_entry_results_into_gradebook.php');
        $this->migration->down();
    }

    protected function tearDown(): void
    {
        RefreshDatabaseState::$migrated = false;
        parent::tearDown();
    }

    private function seedOldResults(): array
    {
        $a = $this->makeInstitution('AAA');
        $this->fivePointScale($a['institution']); // CA 30 + exam 70
        $this->enrol($a['student'], $a['course']);
        $second = $this->extraCourse($a, 'C-AAA-2');
        $third = $this->extraCourse($a, 'C-AAA-3');
        $base = ['student_id' => $a['student']->id, 'semester' => '1', 'academic_year' => $this->year(), 'lecturer_id' => $a['lecturer']->id, 'credit_hours' => 3];
        // Written by the quick page: four components averaged to 75, published.
        $quick = Result::create($base + ['course_id' => $a['course']->id, 'assignment_score' => 80, 'midterm_score' => 70, 'final_score' => 90, 'practical_score' => 60,
            'total_score' => 75, 'grade' => 'A', 'grade_points' => 5, 'status' => 'published', 'approval_stage' => 'published', 'published_at' => now()]);
        // Quick-page draft with no stored total.
        $draft = Result::create($base + ['course_id' => $second->id, 'assignment_score' => 50, 'final_score' => 40, 'status' => 'draft', 'approval_stage' => 'draft']);
        // Already a gradebook record: must not be touched.
        $gradebook = Result::create($base + ['course_id' => $third->id, 'ca_score' => 20, 'exam_score' => 41, 'total_score' => 61, 'grade' => 'B', 'grade_points' => 4,
            'status' => 'published', 'approval_stage' => 'published', 'published_at' => now()]);

        return [$a, $quick, $draft, $gradebook];
    }

    public function test_upgrade_moves_quick_entry_results_into_gradebook_fields_without_changing_what_students_see(): void
    {
        [$a, $quick, $draft, $gradebook] = $this->seedOldResults();
        $cgpaBefore = app(GpaCalculator::class)->cgpa($a['student']);
        $gradebookBefore = DB::table('results')->where('id', $gradebook->id)->first();

        $this->migration->up();

        $quick->refresh();
        $this->assertSame(['22.50', '52.50', '75.00', 'A', 'published'], [(string) $quick->ca_score, (string) $quick->exam_score, (string) $quick->total_score, $quick->grade, $quick->status]);
        $this->assertSame('80.00', (string) $quick->assignment_score, 'Original component scores are kept.');
        $this->assertNotNull($quick->quick_entry_migrated_at);
        $draft->refresh();
        $this->assertSame(45.0, (float) $draft->ca_score + (float) $draft->exam_score);
        $this->assertSame('draft', $draft->status);
        $after = (array) DB::table('results')->where('id', $gradebook->id)->first();
        $this->assertNull($after['quick_entry_migrated_at']);
        $this->assertEquals(0, $after['quick_entry_total_derived']);
        unset($after['quick_entry_migrated_at'], $after['quick_entry_total_derived']);
        $this->assertEquals((array) $gradebookBefore, $after);
        $this->assertSame($cgpaBefore, app(GpaCalculator::class)->cgpa($a['student']->fresh()));
        $this->actingAs($a['student']->user)->get(route('student.transcript'))->assertOk()->assertSee('75.00');

        // Re-running changes nothing.
        $snapshot = DB::table('results')->orderBy('id')->get();
        $this->migration->up();
        $this->assertEquals($snapshot, DB::table('results')->orderBy('id')->get());
    }

    public function test_rollback_clears_only_values_the_upgrade_wrote(): void
    {
        [, $quick, $draft, $gradebook] = $this->seedOldResults();
        $this->migration->up();
        $this->assertNotNull($draft->fresh()->total_score);
        $this->migration->down();

        $this->assertFalse(Schema::hasColumn('results', 'quick_entry_migrated_at'));
        $this->assertFalse(Schema::hasColumn('results', 'quick_entry_total_derived'));
        // A total the upgrade derived (the row had none) is put back to empty.
        $this->assertNull($draft->fresh()->total_score);
        $this->assertNull($draft->fresh()->exam_score);
        $this->assertNull($quick->fresh()->ca_score);
        $this->assertSame('75.00', (string) $quick->fresh()->total_score);
        $this->assertSame('20.00', (string) $gradebook->fresh()->ca_score);
    }

    public function test_corrections_on_a_migrated_result_use_the_gradebook_split(): void
    {
        [$a, $quick] = $this->seedOldResults();
        $this->migration->up();
        $this->actingAs($a['lecturer']->user)->post(route('lecturer.results.correction', $quick), ['ca_score' => 25, 'exam_score' => 52.5, 'reason' => 'Late CA script found and marked.'])->assertSessionHas('success');
        $this->assertDatabaseHas('result_corrections', ['result_id' => $quick->id, 'status' => 'pending']);
    }
}
