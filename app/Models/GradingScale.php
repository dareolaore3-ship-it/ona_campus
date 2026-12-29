<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GradingScale extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['university_id', 'name', 'max_point', 'ca_max', 'exam_max', 'pass_point', 'is_default'];

    protected $casts = ['max_point' => 'float', 'pass_point' => 'float', 'ca_max' => 'integer', 'exam_max' => 'integer', 'is_default' => 'boolean'];

    /**
     * Presets an administrator can start from. They are starting points only:
     * every band remains editable per institution.
     */
    public const PRESETS = [
        'five_point' => [
            'name' => '5.0 scale (common in Nigerian universities)', 'max_point' => 5, 'pass_point' => 1, 'ca_max' => 30, 'exam_max' => 70,
            'bands' => [['A', 70, 100, 5, 'Excellent'], ['B', 60, 69.99, 4, 'Very good'], ['C', 50, 59.99, 3, 'Good'], ['D', 45, 49.99, 2, 'Fair'], ['E', 40, 44.99, 1, 'Pass'], ['F', 0, 39.99, 0, 'Fail']],
        ],
        'four_point' => [
            'name' => '4.0 scale (common in polytechnics)', 'max_point' => 4, 'pass_point' => 2, 'ca_max' => 40, 'exam_max' => 60,
            'bands' => [['A', 75, 100, 4, 'Distinction'], ['AB', 70, 74.99, 3.5, 'Upper credit'], ['B', 65, 69.99, 3.25, 'Credit'], ['BC', 60, 64.99, 3, 'Credit'], ['C', 55, 59.99, 2.75, 'Merit'], ['CD', 50, 54.99, 2.5, 'Merit'], ['D', 45, 49.99, 2.25, 'Pass'], ['E', 40, 44.99, 2, 'Pass'], ['F', 0, 39.99, 0, 'Fail']],
        ],
        'school_percentage' => [
            'name' => 'Percentage bands (schools)', 'max_point' => 5, 'pass_point' => 1, 'ca_max' => 40, 'exam_max' => 60,
            'bands' => [['A', 75, 100, 5, 'Excellent'], ['B', 65, 74.99, 4, 'Very good'], ['C', 50, 64.99, 3, 'Credit'], ['D', 45, 49.99, 2, 'Pass'], ['E', 40, 44.99, 1, 'Weak pass'], ['F', 0, 39.99, 0, 'Fail']],
        ],
    ];

    public function bands(): HasMany
    {
        return $this->hasMany(GradeBand::class)->orderByDesc('min_score');
    }

    public static function createFromPreset(int $institutionId, string $preset, bool $default = true): self
    {
        $data = self::PRESETS[$preset] ?? self::PRESETS['five_point'];

        if ($default) {
            static::withoutGlobalScope('institution')->where('university_id', $institutionId)->update(['is_default' => false]);
        }

        $scale = static::create([
            'university_id' => $institutionId,
            'name' => $data['name'],
            'max_point' => $data['max_point'],
            'pass_point' => $data['pass_point'],
            'ca_max' => $data['ca_max'],
            'exam_max' => $data['exam_max'],
            'is_default' => $default,
        ]);

        foreach ($data['bands'] as [$grade, $min, $max, $points, $remark]) {
            $scale->bands()->create(['grade' => $grade, 'min_score' => $min, 'max_score' => $max, 'points' => $points, 'remark' => $remark]);
        }

        return $scale->load('bands');
    }

    /** @return array{grade: string, points: float, remark: ?string}|null */
    public function gradeFor(float $score): ?array
    {
        $bands = $this->relationLoaded('bands') ? $this->bands : $this->bands()->get();
        foreach ($bands as $band) {
            if ($score >= (float) $band->min_score && $score <= (float) $band->max_score + 0.0001) {
                return ['grade' => $band->grade, 'points' => (float) $band->points, 'remark' => $band->remark];
            }
        }

        return null;
    }
}
