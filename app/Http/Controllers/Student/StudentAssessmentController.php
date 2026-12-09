<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\StudentAssessment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudentAssessmentController extends Controller
{
    public function index(Request $request): Response
    {
        $student = $request->user()->student()->with('classroom:id,name,subject,grade_level')->first();

        $assessments = $student
            ? StudentAssessment::with([
                'classroom:id,name,subject',
                'tutor:id,name',
            ])
                ->where('student_id', $student->id)
                ->orderByDesc('exam_date')
                ->orderByDesc('id')
                ->get()
            : collect();

        $averageScore = $assessments->count() > 0 ? round($assessments->avg('score'), 1) : 0;
        $highestScore = $assessments->count() > 0 ? (float) $assessments->max('score') : 0;

        return Inertia::render('Student/Assessments/Index', [
            'student' => $student,
            'assessments' => $assessments,
            'summary' => [
                'totalExams' => $assessments->count(),
                'averageScore' => $averageScore,
                'highestScore' => $highestScore,
            ],
        ]);
    }

    public function report(Request $request): Response
    {
        $user = $request->user();
        $student = $user->student()->with([
            'classroom:id,name,subject,grade_level,level',
            'academicPeriod:id,name',
        ])->firstOrFail();

        $assessments = StudentAssessment::with([
            'classroom:id,name,subject',
            'tutor:id,name',
        ])
            ->where('student_id', $student->id)
            ->orderBy('exam_date')
            ->get();

        $averageScore = $assessments->count() > 0 ? round($assessments->avg('score'), 1) : 0;

        return Inertia::render('Student/Assessments/Report', [
            'student' => $student,
            'assessments' => $assessments,
            'averageScore' => $averageScore,
        ]);
    }
}