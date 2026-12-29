<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\InstitutionSettingsRequest;
use App\Models\GradingScale;
use App\Models\University;
use App\Services\Academic\GradingService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Super administrator: set up an institution's grading scale and academic rules
 * without signing in as its administrator. Band-level edits stay with the
 * institution's own grading page.
 */
class InstitutionSetupController extends Controller
{
    public function show(University $university)
    {
        return view('admin.universities.setup', [
            'university' => $university,
            'scales' => $this->scales($university)->withCount('bands')->orderByDesc('is_default')->orderBy('name')->get(),
            'presets' => GradingScale::PRESETS,
        ]);
    }

    public function storeScale(Request $request, University $university, GradingService $grading)
    {
        $data = $request->validate(['preset' => ['required', Rule::in(array_keys(GradingScale::PRESETS))]]);
        $scale = GradingScale::createFromPreset($university->id, $data['preset'], true);
        $grading->forget();
        $this->logActivity('grading.scale_created', "Grading scale '{$scale->name}' created for {$university->name} by platform administrator", GradingScale::class, $scale->id);

        return back()->with('success', "{$scale->name} created and set as the default for {$university->name}.");
    }

    public function makeDefault(University $university, int $scale, GradingService $grading)
    {
        $model = $this->scales($university)->findOrFail($scale);
        $this->scales($university)->update(['is_default' => false]);
        $model->forceFill(['is_default' => true])->save();
        $grading->forget();
        $this->logActivity('grading.default_changed', "Default grading scale for {$university->name} set to '{$model->name}' by platform administrator", GradingScale::class, $model->id);

        return back()->with('success', "{$model->name} is now the default scale for {$university->name}.");
    }

    public function updateSettings(InstitutionSettingsRequest $request, University $university)
    {
        $before = $university->settings ?? [];
        $university->putSettings($request->settings());
        $this->logActivity('institution.settings_updated', "Settings for {$university->name} updated by platform administrator", University::class, $university->id, $before, $university->settings);

        return back()->with('success', "Settings for {$university->name} saved.");
    }

    private function scales(University $university)
    {
        return GradingScale::withoutGlobalScope('institution')->where('university_id', $university->id);
    }
}
