<?php

namespace App\Support;

use App\Models\GalleryImage;
use App\Models\University;
use Illuminate\Support\Collection;

/**
 * Photographs for an institution's public pages.
 *
 * The institution's own published gallery comes first. When it has none, the
 * licensed illustrative photographs bundled with the platform are used and
 * always shown with their credit and an "illustrative" label, so no page
 * implies the pictured campus belongs to the institution.
 */
class CampusPhotos
{
    /** @var array<string, array{src: string, alt: string, credit: string}> */
    public const STOCK = [
        'senate' => ['src' => 'images/campus/senate-building.jpg', 'alt' => 'A university administrative building on a clear day', 'credit' => 'Illustrative photo · Johnbrainyvisuals, CC BY-SA 4.0'],
        'lecture' => ['src' => 'images/campus/lecture-hall.jpg', 'alt' => 'Students seated in a lecture hall', 'credit' => 'Illustrative photo · Zahraswaty, CC BY 4.0'],
        'library' => ['src' => 'images/campus/library-unn.jpg', 'alt' => 'A university library building', 'credit' => 'Illustrative photo · Udeagbala, CC BY-SA 4.0'],
        'graduation' => ['src' => 'images/campus/graduation.jpg', 'alt' => 'Graduates in academic gowns', 'credit' => 'Illustrative photo · Thepresido, CC BY-SA 4.0'],
        'choir' => ['src' => 'images/campus/campus-choir.jpg', 'alt' => 'A student choir performing on campus', 'credit' => 'Illustrative photo · Chickenandx, CC BY-SA 4.0'],
    ];

    /** @return Collection<int, array{src: string, alt: string, credit: ?string, own: bool, title: ?string, caption: ?string}> */
    public static function for(University $institution, int $limit = 8): Collection
    {
        $own = GalleryImage::withoutGlobalScope('institution')->where('university_id', $institution->id)->where('is_published', true)
            ->orderBy('sort_order')->latest()->limit($limit)->get()
            ->map(fn ($img) => ['src' => $img->imageUrl(), 'alt' => $img->caption ?: $img->title, 'credit' => $img->credit, 'own' => true, 'title' => $img->title, 'caption' => $img->caption]);

        return $own->isNotEmpty() ? $own->values() : self::stock();
    }

    public static function stock(): Collection
    {
        return collect(self::STOCK)->map(fn ($p) => ['src' => asset($p['src']), 'alt' => $p['alt'], 'credit' => $p['credit'], 'own' => false, 'title' => null, 'caption' => null])->values();
    }

    public static function one(string $key): array
    {
        $p = self::STOCK[$key] ?? self::STOCK['senate'];

        return ['src' => asset($p['src']), 'alt' => $p['alt'], 'credit' => $p['credit'], 'own' => false];
    }
}
