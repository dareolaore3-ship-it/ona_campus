<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'permissions',
        'is_active',
    ];

    protected $casts = [
        'permissions' => 'json',
        'is_active' => 'boolean',
    ];

    const SUPER_ADMIN = 'super-admin';
    const UNIVERSITY_ADMIN = 'university-admin';
    const LECTURER = 'lecturer';
    const STUDENT = 'student';
    const PARENT = 'parent';
    const HOD = 'hod';
    const FACULTY_OFFICER = 'faculty-officer';
    const DEPARTMENT_OFFICER = 'department-officer';
    const COMMUNITY_USER = 'community-user';
    const BURSAR = 'bursar';
    const REGISTRAR = 'registrar';

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
