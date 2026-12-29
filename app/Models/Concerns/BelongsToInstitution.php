<?php

namespace App\Models\Concerns;

use App\Models\University;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tenant isolation for models that carry a `university_id` (institution) column.
 *
 * - Adds a global scope restricting queries to the active tenant.
 * - Fills `university_id` on create when it is missing and a tenant is active.
 * - Refuses to create a record for another institution while a tenant is active.
 */
trait BelongsToInstitution
{
    public static function bootBelongsToInstitution(): void
    {
        static::addGlobalScope('institution', function (Builder $builder): void {
            $tenant = app(TenantContext::class);

            if ($tenant->active()) {
                $builder->where($builder->getModel()->qualifyColumn('university_id'), $tenant->id());
            }
        });

        static::creating(function ($model): void {
            $tenant = app(TenantContext::class);

            if (! $tenant->active()) {
                return;
            }

            if ($model->university_id === null) {
                $model->university_id = $tenant->id();
            } elseif ((int) $model->university_id !== $tenant->id()) {
                throw new \DomainException('Cannot create a record for another institution.');
            }
        });
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(University::class, 'university_id');
    }

    public function scopeWithoutInstitutionScope(Builder $query): Builder
    {
        return $query->withoutGlobalScope('institution');
    }
}
