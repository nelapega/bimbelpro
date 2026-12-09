<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(): Response
    {
        $tutors = User::where('role', 'tutor')
            ->with([
                'tutorApplication:id,user_id,education,subject_specialization,experience_years',
                'classrooms' => fn ($q) => $q->where('status', 'aktif')->select('id', 'tutor_id', 'name', 'subject', 'level'),
            ])
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'avatar']);

        $classrooms = Classroom::with([
            'tutor:id,name,avatar',
            'schedules:id,classroom_id,day,start_time,end_time',
        ])
            ->withCount(['students' => fn ($q) => $q->where('status', 'aktif')])
            ->where('status', 'aktif')
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $stats = [
            'activeStudents' => Student::where('status', 'aktif')->count(),
            'activeTutors' => $tutors->count(),
            'activeClassrooms' => $classrooms->count(),
        ];

        return Inertia::render('Welcome', [
            'tutors' => $tutors,
            'classrooms' => $classrooms,
            'stats' => $stats,
        ]);
    }
}