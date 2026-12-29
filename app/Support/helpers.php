<?php

use App\Models\University;

if (! function_exists('brand_name')) {
    /** Product name, e.g. "Ona Campus". */
    function brand_name(): string
    {
        return (string) config('brand.name', 'Ona Campus');
    }
}

if (! function_exists('current_institution')) {
    /** The institution (tenant) of the signed-in user, if any. */
    function current_institution(): ?University
    {
        $user = auth()->user();

        if (! $user || ! $user->university_id) {
            return null;
        }

        return $user->relationLoaded('university') ? $user->university : $user->university()->first();
    }
}

if (! function_exists('institution_name')) {
    /** Display name of the current institution, falling back to the product name. */
    function institution_name(?University $institution = null): string
    {
        $institution ??= current_institution();

        return $institution?->name ?: brand_name();
    }
}

if (! function_exists('institution_short')) {
    /** Short label (institution code) of the current institution, falling back to the product short name. */
    function institution_short(?University $institution = null): string
    {
        $institution ??= current_institution();

        return $institution?->code ?: (string) config('brand.short', 'Ona');
    }
}
