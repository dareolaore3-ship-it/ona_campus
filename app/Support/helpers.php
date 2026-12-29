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

if (! function_exists('greeting_name')) {
    /** The name to greet someone by: first given name, skipping honorifics such as "Dr." or "Prof.". */
    function greeting_name(?string $fullName): string
    {
        $titles = ['dr', 'prof', 'professor', 'mr', 'mrs', 'ms', 'miss', 'engr', 'chief', 'rev', 'sir', 'dame', 'barr', 'arc', 'pastor', 'alhaji', 'alhaja'];
        $parts = preg_split('/\s+/', trim((string) $fullName)) ?: [];
        foreach ($parts as $part) {
            if (! in_array(strtolower(rtrim($part, '.')), $titles, true)) {
                return $part;
            }
        }

        return $parts[0] ?? '';
    }
}

if (! function_exists('time_greeting')) {
    /** "Good morning/afternoon/evening" in the institution's timezone (West Africa Time unless set). */
    function time_greeting(): string
    {
        $zone = current_institution()?->setting('timezone') ?: 'Africa/Lagos';
        $hour = now(in_array($zone, timezone_identifiers_list(), true) ? $zone : 'Africa/Lagos')->hour;

        return $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    }
}

if (! function_exists('money')) {
    /** Compact money for dashboards: ₦150,000 or ₦1,250.50; other currencies keep their ISO code. */
    function money(float|int|string|null $amount, ?string $currency = null): string
    {
        $currency = strtoupper($currency ?: (current_institution()?->setting('currency') ?? 'NGN'));
        $amount = (float) $amount;
        $decimals = abs($amount - round($amount)) < 0.005 ? 0 : 2;
        $symbols = ['NGN' => '₦', 'GHS' => 'GH₵', 'KES' => 'KSh ', 'USD' => '$', 'GBP' => '£', 'EUR' => '€'];

        return ($symbols[$currency] ?? $currency . ' ') . number_format($amount, $decimals);
    }
}

if (! function_exists('money_exact')) {
    /** Statement money with two decimals in the institution's currency: ₦125,500.00, GH₵ 12.50, USD 3.00. */
    function money_exact(float|int|string|null $amount, ?string $currency = null): string
    {
        $currency = strtoupper($currency ?: (current_institution()?->setting('currency') ?? 'NGN'));
        $symbols = ['NGN' => '₦', 'GHS' => 'GH₵', 'KES' => 'KSh ', 'USD' => '$', 'GBP' => '£', 'EUR' => '€'];

        return ($symbols[$currency] ?? $currency . ' ') . number_format((float) $amount, 2);
    }
}
