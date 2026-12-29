<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The gradebook (CA + exam) is the only way results are entered.
 *
 * Results written by the retired quick-entry page have component scores (assignment,
 * midterm, final, practical) but no CA/exam split. This copies each one into gradebook
 * fields without changing what students already see: the recorded total is split into
 * CA and exam in the proportions of the institution's grading scale (CA + exam = the
 * same total), and grade, grade points, status and publication are left untouched.
 * The original component scores are kept. Re-running skips rows already moved; rollback
 * clears only the CA/exam values this migration wrote (and a total it derived).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('results', 'quick_entry_migrated_at')) {
            Schema::table('results', function (Blueprint $table) {
                $table->timestamp('quick_entry_migrated_at')->nullable();
            });
        }
        if (! Schema::hasColumn('results', 'quick_entry_total_derived')) {
            Schema::table('results', function (Blueprint $table) {
                // true when the row had no recorded total and this migration derived one
                // from the component scores, so rollback can put the total back to empty.
                $table->boolean('quick_entry_total_derived')->default(false);
            });
        }

        DB::table('results')
            ->whereNull('ca_score')->whereNull('exam_score')->whereNull('quick_entry_migrated_at')
            ->where(fn ($q) => $q->whereNotNull('total_score')->orWhereNotNull('assignment_score')->orWhereNotNull('midterm_score')->orWhereNotNull('final_score')->orWhereNotNull('practical_score'))
            ->orderBy('id')
            ->chunkById(500, function ($rows) {
                foreach ($rows as $row) {
                    $total = $row->total_score;
                    if ($total === null) {
                        $parts = array_filter([$row->assignment_score, $row->midterm_score, $row->final_score, $row->practical_score], fn ($v) => $v !== null);
                        $total = $parts ? round(array_sum($parts) / count($parts), 2) : null;
                    }
                    if ($total === null) {
                        continue;
                    }
                    [$caMax, $examMax] = $this->split($row);
                    $total = max(0, min(100, (float) $total));
                    $ca = round($total * $caMax / max(1, $caMax + $examMax), 2);
                    $exam = round($total - $ca, 2);
                    DB::table('results')->where('id', $row->id)->update([
                        'ca_score' => $ca,
                        'exam_score' => $exam,
                        'total_score' => $row->total_score ?? $total,
                        'quick_entry_total_derived' => $row->total_score === null,
                        'quick_entry_migrated_at' => now(),
                    ]);
                }
            });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('results', 'quick_entry_migrated_at')) {
            return;
        }
        if (Schema::hasColumn('results', 'quick_entry_total_derived')) {
            DB::table('results')->whereNotNull('quick_entry_migrated_at')->where('quick_entry_total_derived', true)->update(['total_score' => null]);
            Schema::table('results', function (Blueprint $table) {
                $table->dropColumn('quick_entry_total_derived');
            });
        }
        DB::table('results')->whereNotNull('quick_entry_migrated_at')->update(['ca_score' => null, 'exam_score' => null]);
        Schema::table('results', function (Blueprint $table) {
            $table->dropColumn('quick_entry_migrated_at');
        });
    }

    /** @return array{0: int, 1: int} CA and exam maxima from the result's scale, the institution default, or 40/60. */
    private function split(object $row): array
    {
        $scale = $row->grading_scale_id ? DB::table('grading_scales')->where('id', $row->grading_scale_id)->first() : null;
        if (! $scale) {
            $institution = DB::table('courses')->where('id', $row->course_id)->value('university_id');
            $scale = $institution ? DB::table('grading_scales')->where('university_id', $institution)->orderByDesc('is_default')->orderBy('id')->first() : null;
        }

        return $scale && ($scale->ca_max + $scale->exam_max) > 0 ? [(int) $scale->ca_max, (int) $scale->exam_max] : [40, 60];
    }
};
