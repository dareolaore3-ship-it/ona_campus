<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Concerns\ActsForInstitution;
use App\Http\Controllers\Controller;
use App\Models\GradingScale;
use App\Services\Academic\GradingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class GradingController extends Controller
{
    use ActsForInstitution;

    public function index()
    {
        return view('academics.grading', [
            'scales' => GradingScale::with('bands')->orderByDesc('is_default')->get(),
            'presets' => GradingScale::PRESETS,
        ]);
    }

    public function storePreset(Request $request)
    {
        $data = $request->validate(['preset' => ['required', Rule::in(array_keys(GradingScale::PRESETS))]]);
        $scale = GradingScale::createFromPreset($this->institutionId(), $data['preset'], ! GradingScale::where('is_default', true)->exists() || $request->boolean('make_default'));
        app(GradingService::class)->forget();
        $this->logActivity('grading.scale_created', "Grading scale '{$scale->name}' created", GradingScale::class, $scale->id);

        return $this->success("Grading scale created. Review the bands below before entering results.");
    }

    public function update(Request $request, GradingScale $scale, GradingService $grading)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'max_point' => 'required|numeric|min:1|max:10',
            'pass_point' => 'required|numeric|min:0|lte:max_point',
            'ca_max' => 'required|integer|min:0|max:100',
            'exam_max' => 'required|integer|min:0|max:100',
            'bands' => 'required|array|min:2|max:15',
            'bands.*.grade' => 'required|string|max:4',
            'bands.*.min_score' => 'required|numeric|min:0|max:100',
            'bands.*.max_score' => 'required|numeric|min:0|max:100',
            'bands.*.points' => 'required|numeric|min:0',
            'bands.*.remark' => 'nullable|string|max:40',
        ]);
        if ((int) $data['ca_max'] + (int) $data['exam_max'] !== 100) {
            return back()->withErrors(['ca_max' => 'Continuous assessment and examination maximums must add up to 100.'])->withInput();
        }
        $bands = array_map(fn ($b) => ['grade' => strtoupper(trim($b['grade'])), 'min_score' => (float) $b['min_score'], 'max_score' => (float) $b['max_score'], 'points' => (float) $b['points'], 'remark' => $b['remark'] ?? null], array_values($data['bands']));
        if ($problems = $grading->bandProblems($bands, (float) $data['max_point'])) {
            return back()->withErrors(['bands' => $problems])->withInput();
        }
        $old = $scale->load('bands')->toArray();
        DB::transaction(function () use ($scale, $data, $bands) {
            $scale->update(collect($data)->except('bands')->all());
            $scale->bands()->delete();
            foreach ($bands as $band) {
                $scale->bands()->create($band);
            }
        });
        $grading->forget();
        $this->logActivity('grading.scale_updated', "Grading scale '{$scale->name}' updated (applies to results graded from now on)", GradingScale::class, $scale->id, $old, $scale->fresh('bands')->toArray());

        return $this->success('Grading scale saved. Results already graded keep the grade they were given; corrections re-grade with the current bands.');
    }

    public function makeDefault(GradingScale $scale, GradingService $grading)
    {
        GradingScale::query()->update(['is_default' => false]);
        $scale->update(['is_default' => true]);
        $grading->forget();
        $this->logActivity('grading.default_changed', "Default grading scale set to '{$scale->name}'", GradingScale::class, $scale->id);

        return $this->success("{$scale->name} is now the default scale.");
    }
}
