<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentRegistration extends Model
{
    protected $fillable = [
        'registration_number',
        'classroom_id',
        'name',
        'email',
        'phone',
        'grade_level',
        'school_origin',
        'parent_name',
        'parent_phone',
        'address',
        'notes',
        'status',
        'admin_notes',
        'student_id',
    ];

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}