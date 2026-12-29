<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GalleryImage extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['university_id','uploaded_by','title','caption','image_path','credit','is_published','sort_order'];

    protected $casts = ['is_published' => 'boolean'];

    public function imageUrl(): string
    {
        return str_starts_with($this->image_path, 'images/') ? asset($this->image_path) : \Illuminate\Support\Facades\Storage::disk('public')->url($this->image_path);
    }
}
