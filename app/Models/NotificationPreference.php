<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationPreference extends Model
{
    /** Categories a user can tune. Keys are stored in notifications.category. */
    public const CATEGORIES = [
        'admissions' => 'Admission updates',
        'registration' => 'Course registration',
        'results' => 'Results publication',
        'attendance' => 'Attendance alerts',
        'fees' => 'Fees and payments',
        'timetable' => 'Timetable changes',
        'announcements' => 'Announcements',
        'parent' => 'Parent and guardian access',
        'messages' => 'Messages',
    ];

    protected $fillable = ['user_id', 'category', 'in_app', 'email'];

    protected $casts = ['in_app' => 'boolean', 'email' => 'boolean'];
}
