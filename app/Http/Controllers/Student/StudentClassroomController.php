<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\LearningMaterial;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudentClassroomController extends Controller
{
    public function index(Request $request): Response
    {
        $student = $request->user()->student()->with([
            'classroom.tutor.tutorApplication',
            'classroom.academicPeriod:id,name',
            'classroom.schedules',
        ])->first();

        $materials = $student?->classroom_id
            ? LearningMaterial::with('tutor:id,name')
                ->where('classroom_id', $student->classroom_id)
                ->orderBy('meeting_number')
                ->latest()
                ->get()
            : [];

        return Inertia::render('Student/Classrooms/Index', [
            'student' => $student,
            'classroom' => $student?->classroom,
            'materials' => $materials,
        ]);
    }
}